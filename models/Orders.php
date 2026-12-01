<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Orders extends BaseModel
{
    /*
    |--------------------------------------------------------------------------
    | QUY ƯỚC TRẠNG THÁI
    |--------------------------------------------------------------------------
    */

    private const STATUS_PENDING = 'Chờ xử lý';
    private const STATUS_PREPARING = 'Đang chuẩn bị';
    private const STATUS_READY = 'Đã xong món';
    private const STATUS_COMPLETED = 'Hoàn thành';
    private const STATUS_CANCELLED = 'Đã hủy';

    private const PAYMENT_UNPAID = 'Chưa thanh toán';
    private const PAYMENT_PAID = 'Đã thanh toán';

    private const TABLE_AVAILABLE = 'Trống';
    private const TABLE_OCCUPIED = 'Đang sử dụng';

    /*
    |--------------------------------------------------------------------------
    | 1. HÀM HỖ TRỢ
    |--------------------------------------------------------------------------
    */

    private function generateOrderCode(): string
    {
        return 'ORD-' . date('YmdHis') . '-' .
            strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Chuyển payment_method dạng cash/bank_transfer
     * thành PAYMENT_ID trong PAYMENT_METHODS.
     *
     * Nếu truyền số nguyên thì kiểm tra PAYMENT_ID tồn tại.
     */
    private function resolvePaymentMethodId(
        mixed $paymentMethod
    ): ?int {
        if ($paymentMethod === null || $paymentMethod === '') {
            return null;
        }

        if (is_numeric($paymentMethod)) {
            $result = $this->findOne(
                "SELECT PAYMENT_ID
                 FROM PAYMENT_METHODS
                 WHERE PAYMENT_ID = :id
                   AND Status = 'Hoạt động'
                 LIMIT 1",
                [':id' => (int) $paymentMethod]
            );

            if (!$result) {
                throw new RuntimeException(
                    'Phương thức thanh toán không tồn tại hoặc đã ngừng hoạt động.'
                );
            }

            return (int) $result['PAYMENT_ID'];
        }

        $aliases = [
            'cash' => ['cash', 'tiền mặt', 'tien mat'],
            'bank_transfer' => [
                'bank_transfer',
                'chuyển khoản',
                'chuyen khoan'
            ]
        ];

        $key = strtolower(trim((string) $paymentMethod));

        $names = $aliases[$key] ?? [$key];

        foreach ($names as $name) {
            $result = $this->findOne(
                "SELECT PAYMENT_ID
                 FROM PAYMENT_METHODS
                 WHERE LOWER(Name) = LOWER(:name)
                   AND Status = 'Hoạt động'
                 LIMIT 1",
                [':name' => $name]
            );

            if ($result) {
                return (int) $result['PAYMENT_ID'];
            }
        }

        throw new RuntimeException(
            'Không tìm thấy phương thức thanh toán: ' . $paymentMethod
        );
    }

    /**
     * Chuẩn hóa loại đơn hàng.
     */
    private function normalizeOrderType(string $orderType): string
    {
        $orderType = strtolower(trim($orderType));

        $allowedTypes = ['dine_in', 'takeaway'];

        if (!in_array($orderType, $allowedTypes, true)) {
            throw new InvalidArgumentException(
                'Loại đơn hàng không hợp lệ.'
            );
        }

        return $orderType;
    }

    /**
     * Lấy giá và thông tin biến thể trực tiếp từ database.
     */
    private function getValidVariant(int $variantId): ?array
    {
        return $this->findOne(
            "SELECT
                variant_id,
                variant_name,
                price,
                discount,
                status,
                item_id
             FROM MENU_VARIANT
             WHERE variant_id = :id
             LIMIT 1",
            [':id' => $variantId]
        ) ?: null;
    }

    /*
    |--------------------------------------------------------------------------
    | 2. LẤY DANH SÁCH ĐƠN HÀNG
    |--------------------------------------------------------------------------
    */

    public function getAll(
        ?string $status = null,
        ?string $orderType = null
    ): array {
        $conditions = [];
        $params = [];

        if ($status !== null && $status !== '') {
            $conditions[] = 'o.status = :status';
            $params[':status'] = $status;
        }

        if ($orderType !== null && $orderType !== '') {
            $conditions[] = 'o.order_type = :order_type';
            $params[':order_type'] = $orderType;
        }

        $where = $conditions
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $sql = "
            SELECT
                o.order_id,
                o.order_id AS id,
                o.order_code,
                o.table_id,
                t.table_number,
                o.order_type,
                o.discount_amount,
                o.payment_method,
                pm.Name AS payment_method_name,
                o.payment_status,
                o.total_amount,
                o.total_amount AS total_price,
                o.cancel_reason,
                o.voucher_id,
                v.code AS voucher_code,
                o.status,
                o.created_at,
                o.updated_at,
                o.staff_id,
                s.full_name AS staff_name

            FROM `ORDER` o

            LEFT JOIN TABLES t
                ON o.table_id = t.table_id

            LEFT JOIN PAYMENT_METHODS pm
                ON o.payment_method = pm.PAYMENT_ID

            LEFT JOIN VOUCHER v
                ON o.voucher_id = v.voucher_id

            LEFT JOIN STAFF s
                ON o.staff_id = s.staff_id

            {$where}

            ORDER BY o.created_at DESC, o.order_id DESC
        ";

        return $this->findAll($sql, $params);
    }

    /**
     * Lấy đơn hàng theo ID.
     */
    public function getById(int $orderId): ?array
    {
        $sql = "
            SELECT
                o.*,
                o.order_id AS id,
                o.total_amount AS total_price,
                t.table_number,
                pm.Name AS payment_method_name,
                v.code AS voucher_code,
                s.full_name AS staff_name

            FROM `ORDER` o

            LEFT JOIN TABLES t
                ON o.table_id = t.table_id

            LEFT JOIN PAYMENT_METHODS pm
                ON o.payment_method = pm.PAYMENT_ID

            LEFT JOIN VOUCHER v
                ON o.voucher_id = v.voucher_id

            LEFT JOIN STAFF s
                ON o.staff_id = s.staff_id

            WHERE o.order_id = :id
            LIMIT 1
        ";

        $order = $this->findOne($sql, [
            ':id' => $orderId
        ]);

        if (!$order) {
            return null;
        }

        $order['items'] = $this->getItemsByOrderId($orderId);

        return $order;
    }

    /**
     * Tìm đơn hàng theo mã đơn.
     */
    public function getByCode(string $orderCode): ?array
    {
        $result = $this->findOne(
            "SELECT order_id
             FROM `ORDER`
             WHERE order_code = :code
             LIMIT 1",
            [':code' => trim($orderCode)]
        );

        if (!$result) {
            return null;
        }

        return $this->getById((int) $result['order_id']);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. CHI TIẾT ĐƠN HÀNG
    |--------------------------------------------------------------------------
    */

    public function getItemsByOrderId(int $orderId): array
    {
        $sql = "
            SELECT
                oi.order_item_id,
                oi.order_id,
                oi.variant_id,
                oi.quantity,
                oi.unit_price,
                oi.discount_amount,
                oi.note,
                oi.subtotal,

                mv.variant_name,
                mi.item_id,
                mi.item_name,
                mi.image_url

            FROM ORDER_ITEMS oi

            INNER JOIN MENU_VARIANT mv
                ON oi.variant_id = mv.variant_id

            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id

            WHERE oi.order_id = :order_id

            ORDER BY oi.order_item_id ASC
        ";

        return $this->findAll($sql, [
            ':order_id' => $orderId
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. TẠO ĐƠN HÀNG
    |--------------------------------------------------------------------------
    |
    | Hỗ trợ hai cách gọi:
    |
    | Cách cũ từ Controller:
    | createOrder($orderData, $_SESSION['cart'])
    | => Trả về array ['status', 'order_code', ...]
    |
    | Cách mới:
    | createOrder($data)
    | => Trả về order_id.
    */

    public function createOrder(
        array $data,
        ?array $cart = null
    ): int|array {
        $legacyMode = $cart !== null;

        try {
            if ($legacyMode) {
                $data['items'] = $cart;
            }

            $items = $data['items'] ?? [];

            if (!is_array($items) || empty($items)) {
                throw new InvalidArgumentException(
                    'Giỏ hàng không có sản phẩm.'
                );
            }

            $orderType = $this->normalizeOrderType(
                (string) ($data['order_type'] ?? 'takeaway')
            );

            $tableId = isset($data['table_id']) &&
                (int) $data['table_id'] > 0
                ? (int) $data['table_id']
                : null;

            if ($orderType === 'dine_in' && $tableId === null) {
                throw new InvalidArgumentException(
                    'Đơn hàng tại bàn cần có mã bàn.'
                );
            }

            if ($orderType === 'takeaway') {
                $tableId = null;
            }

            $paymentMethodId = $this->resolvePaymentMethodId(
                $data['payment_method'] ?? null
            );

            $voucherId = isset($data['voucher_id']) &&
                (int) $data['voucher_id'] > 0
                ? (int) $data['voucher_id']
                : null;

            $staffId = isset($data['staff_id']) &&
                (int) $data['staff_id'] > 0
                ? (int) $data['staff_id']
                : null;

            $commonNote = trim((string) ($data['note'] ?? ''));

            $this->conn->beginTransaction();

            /*
             * Kiểm tra bàn tồn tại và khóa bàn trong transaction.
             */
            if ($tableId !== null) {
                $table = $this->findOne(
                    "SELECT table_id, status
                     FROM TABLES
                     WHERE table_id = :id
                     FOR UPDATE",
                    [':id' => $tableId]
                );

                if (!$table) {
                    throw new RuntimeException(
                        'Bàn không tồn tại.'
                    );
                }
            }

            /*
             * Tính tiền từ giá database.
             * Không sử dụng price frontend gửi lên.
             */
            $calculatedItems = [];
            $itemsSubtotal = 0.0;

            foreach ($items as $item) {
                $variantId = (int) (
                    $item['variant_id'] ??
                    $item['id'] ??
                    0
                );

                $quantity = (int) ($item['quantity'] ?? 0);

                if ($variantId <= 0 || $quantity <= 0) {
                    throw new InvalidArgumentException(
                        'Sản phẩm hoặc số lượng không hợp lệ.'
                    );
                }

                $variant = $this->findOne(
                    "SELECT
                        variant_id,
                        variant_name,
                        price,
                        discount,
                        status
                     FROM MENU_VARIANT
                     WHERE variant_id = :id
                     FOR UPDATE",
                    [':id' => $variantId]
                );

                if (!$variant || $variant['status'] !== 'Đang bán') {
                    throw new RuntimeException(
                        'Một sản phẩm đã ngừng bán hoặc không tồn tại.'
                    );
                }

                $unitPrice = (float) $variant['price'];
                $unitDiscount = (float) $variant['discount'];

                if ($unitPrice < 0 || $unitDiscount < 0) {
                    throw new RuntimeException(
                        'Giá sản phẩm không hợp lệ.'
                    );
                }

                $unitDiscount = min($unitDiscount, $unitPrice);

                $lineDiscount = round(
                    $unitDiscount * $quantity,
                    2
                );

                $subtotal = round(
                    ($unitPrice - $unitDiscount) * $quantity,
                    2
                );

                $itemsSubtotal += $subtotal;

                $itemNote = trim((string) ($item['note'] ?? ''));

                if ($itemNote === '') {
                    $itemNote = $commonNote;
                }

                $calculatedItems[] = [
                    'variant_id' => $variantId,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $lineDiscount,
                    'subtotal' => $subtotal,
                    'note' => $itemNote !== '' ? $itemNote : null
                ];
            }

            $itemsSubtotal = round($itemsSubtotal, 2);

            /*
             * Xử lý voucher nếu khách sử dụng.
             */
            $voucherDiscount = 0.0;

            if ($voucherId !== null) {
                $voucher = $this->findOne(
                    "SELECT *
                     FROM VOUCHER
                     WHERE voucher_id = :id
                     FOR UPDATE",
                    [':id' => $voucherId]
                );

                if (
                    !$voucher ||
                    $voucher['status'] !== 'Khả dụng' ||
                    strtotime($voucher['expiry_date']) < time()
                ) {
                    throw new RuntimeException(
                        'Voucher không hợp lệ hoặc đã hết hạn.'
                    );
                }

                if (
                    $itemsSubtotal <
                    (float) $voucher['min_order_amount']
                ) {
                    throw new RuntimeException(
                        'Đơn hàng chưa đạt giá trị tối thiểu để sử dụng voucher.'
                    );
                }

                $percent = (float) $voucher['discount_percent'];

                if ($percent < 0 || $percent > 100) {
                    throw new RuntimeException(
                        'Mức giảm giá voucher không hợp lệ.'
                    );
                }

                $voucherDiscount = $itemsSubtotal * ($percent / 100);

                $maxDiscount = (float) $voucher['max_discount_amout'];

                if ($maxDiscount > 0) {
                    $voucherDiscount = min(
                        $voucherDiscount,
                        $maxDiscount
                    );
                }

                $voucherDiscount = round(
                    min($voucherDiscount, $itemsSubtotal),
                    2
                );
            }

            $totalAmount = round(
                max(0, $itemsSubtotal - $voucherDiscount),
                2
            );

            /*
             * Tạo đơn hàng.
             */
            $orderCode = $this->generateOrderCode();

            $this->execute(
                "INSERT INTO `ORDER` (
                    order_code,
                    table_id,
                    order_type,
                    discount_amount,
                    payment_method,
                    payment_status,
                    total_amount,
                    voucher_id,
                    status,
                    staff_id
                ) VALUES (
                    :order_code,
                    :table_id,
                    :order_type,
                    :discount_amount,
                    :payment_method,
                    :payment_status,
                    :total_amount,
                    :voucher_id,
                    :status,
                    :staff_id
                )",
                [
                    ':order_code' => $orderCode,
                    ':table_id' => $tableId,
                    ':order_type' => $orderType,
                    ':discount_amount' => $voucherDiscount,
                    ':payment_method' => $paymentMethodId,
                    ':payment_status' => self::PAYMENT_UNPAID,
                    ':total_amount' => $totalAmount,
                    ':voucher_id' => $voucherId,
                    ':status' => self::STATUS_PENDING,
                    ':staff_id' => $staffId
                ]
            );

            $orderId = (int) $this->lastInsertId();

            /*
             * Tạo chi tiết đơn hàng.
             */
            foreach ($calculatedItems as $calculatedItem) {
                $this->execute(
                    "INSERT INTO ORDER_ITEMS (
                        order_id,
                        variant_id,
                        quantity,
                        unit_price,
                        discount_amount,
                        note,
                        subtotal
                    ) VALUES (
                        :order_id,
                        :variant_id,
                        :quantity,
                        :unit_price,
                        :discount_amount,
                        :note,
                        :subtotal
                    )",
                    [
                        ':order_id' => $orderId,
                        ':variant_id' => $calculatedItem['variant_id'],
                        ':quantity' => $calculatedItem['quantity'],
                        ':unit_price' => $calculatedItem['unit_price'],
                        ':discount_amount' => $calculatedItem['discount_amount'],
                        ':note' => $calculatedItem['note'],
                        ':subtotal' => $calculatedItem['subtotal']
                    ]
                );
            }

            /*
             * Đánh dấu bàn đang sử dụng.
             */
            if ($tableId !== null) {
                $this->execute(
                    "UPDATE TABLES
                     SET status = :status
                     WHERE table_id = :table_id",
                    [
                        ':status' => self::TABLE_OCCUPIED,
                        ':table_id' => $tableId
                    ]
                );
            }

            $this->conn->commit();

            /*
             * Tương thích với Controller cũ.
             */
            if ($legacyMode) {
                return [
                    'status' => true,
                    'order_id' => $orderId,
                    'order_code' => $orderCode,
                    'total_amount' => $totalAmount,
                    'message' => 'Đặt hàng thành công.'
                ];
            }

            return $orderId;

        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            if ($legacyMode) {
                return [
                    'status' => false,
                    'order_id' => null,
                    'order_code' => null,
                    'message' => $exception->getMessage()
                ];
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 5. KHÁCH HÀNG THEO DÕI ĐƠN HÀNG
    |--------------------------------------------------------------------------
    */

    public function getOrderStatusByCode(string $orderCode): ?array
    {
        $sql = "
            SELECT
                o.order_id,
                o.order_id AS id,
                o.order_code,
                o.order_type,
                o.table_id,
                t.table_number,
                o.status,
                o.payment_status,
                o.total_amount,
                o.discount_amount,
                o.created_at,
                o.updated_at,
                o.cancel_reason

            FROM `ORDER` o

            LEFT JOIN TABLES t
                ON o.table_id = t.table_id

            WHERE o.order_code = :code
            LIMIT 1
        ";

        $order = $this->findOne($sql, [
            ':code' => trim($orderCode)
        ]);

        if (!$order) {
            return null;
        }

        $order['items'] = $this->getItemsByOrderId(
            (int) $order['order_id']
        );

        return $order;
    }

    /*
    |--------------------------------------------------------------------------
    | 6. KDS - QUẦY PHA CHẾ
    |--------------------------------------------------------------------------
    */

    /**
     * Lấy đơn đang chờ hoặc đang pha chế.
     */
    public function getKdsActiveOrders(): array
    {
        $sql = "
            SELECT
                o.order_id,
                o.order_id AS id,
                o.order_code,
                o.order_type,
                o.table_id,
                t.table_number,
                o.status,
                o.payment_status,
                o.total_amount,
                o.created_at

            FROM `ORDER` o

            LEFT JOIN TABLES t
                ON o.table_id = t.table_id

            WHERE o.status IN (
                :pending,
                :preparing
            )

            ORDER BY o.created_at ASC
        ";

        return $this->findAll($sql, [
            ':pending' => self::STATUS_PENDING,
            ':preparing' => self::STATUS_PREPARING
        ]);
    }

    /**
     * Nhân viên bắt đầu chuẩn bị đơn.
     */
    public function markOrderPreparing(int $orderId): bool
    {
        $stmt = $this->execute(
            "UPDATE `ORDER`
             SET status = :new_status
             WHERE order_id = :id
               AND status = :old_status",
            [
                ':new_status' => self::STATUS_PREPARING,
                ':old_status' => self::STATUS_PENDING,
                ':id' => $orderId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Barista xác nhận đã hoàn thành món.
     */
    public function markOrderReady(int $orderId): bool
    {
        $stmt = $this->execute(
            "UPDATE `ORDER`
             SET status = :new_status
             WHERE order_id = :id
               AND status IN (:pending, :preparing)",
            [
                ':new_status' => self::STATUS_READY,
                ':pending' => self::STATUS_PENDING,
                ':preparing' => self::STATUS_PREPARING,
                ':id' => $orderId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | 7. ADMIN / THU NGÂN - SƠ ĐỒ BÀN
    |--------------------------------------------------------------------------
    */

    /**
     * Lấy sơ đồ bàn kèm đơn hàng đang hoạt động gần nhất.
     */
    public function getFloorMap(): array
    {
        $sql = "
            SELECT
                t.table_id,
                t.table_number,
                t.qr_token,
                t.status AS table_status,

                o.order_id,
                o.order_id AS id,
                o.order_code,
                o.order_type,
                o.status AS order_status,
                o.payment_status,
                o.total_amount,
                o.created_at AS order_created_at

            FROM TABLES t

            LEFT JOIN `ORDER` o
                ON o.order_id = (
                    SELECT o2.order_id
                    FROM `ORDER` o2
                    WHERE o2.table_id = t.table_id
                      AND o2.status NOT IN (
                          'Hoàn thành',
                          'Đã hủy'
                      )
                    ORDER BY o2.order_id DESC
                    LIMIT 1
                )

            ORDER BY t.table_number ASC
        ";

        return $this->findAll($sql);
    }

    /**
     * Tổng doanh thu trong ngày.
     */
    public function getTodayRevenue(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(total_amount), 0) AS total_revenue
            FROM `ORDER`
            WHERE status = :status
              AND DATE(created_at) = CURRENT_DATE
        ";

        return $this->findOne($sql, [
            ':status' => self::STATUS_COMPLETED
        ]) ?: [
            'total_orders' => 0,
            'total_revenue' => 0
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 8. THU NGÂN - XÁC NHẬN THANH TOÁN TAKEAWAY
    |--------------------------------------------------------------------------
    */

    public function confirmTakeawayCash(int $orderId): bool
    {
        $this->conn->beginTransaction();

        try {
            $order = $this->findOne(
                "SELECT order_id, order_type, payment_status, status
                 FROM `ORDER`
                 WHERE order_id = :id
                 FOR UPDATE",
                [':id' => $orderId]
            );

            if (!$order) {
                throw new RuntimeException(
                    'Không tìm thấy đơn hàng.'
                );
            }

            if ($order['order_type'] !== 'takeaway') {
                throw new RuntimeException(
                    'Đơn hàng này không phải đơn mang đi.'
                );
            }

            if ($order['payment_status'] === self::PAYMENT_PAID) {
                throw new RuntimeException(
                    'Đơn hàng đã được thanh toán.'
                );
            }

            if (
                in_array(
                    $order['status'],
                    [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Không thể thanh toán đơn hàng đã kết thúc.'
                );
            }

            $payment = $this->findOne(
                "SELECT PAYMENT_ID
                 FROM PAYMENT_METHODS
                 WHERE LOWER(Name) IN ('cash', 'tiền mặt', 'tien mat')
                   AND Status = 'Hoạt động'
                 LIMIT 1"
            );

            if (!$payment) {
                throw new RuntimeException(
                    'Chưa cấu hình phương thức thanh toán tiền mặt.'
                );
            }

            $this->execute(
                "UPDATE `ORDER`
                 SET payment_method = :payment_method,
                     payment_status = :payment_status
                 WHERE order_id = :id",
                [
                    ':payment_method' => $payment['PAYMENT_ID'],
                    ':payment_status' => self::PAYMENT_PAID,
                    ':id' => $orderId
                ]
            );

            $this->conn->commit();

            return true;

        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 9. THU NGÂN - TRẢ BÀN
    |--------------------------------------------------------------------------
    */

    public function completeAndClearTable(
        int $orderId,
        int $tableId
    ): bool {
        $this->conn->beginTransaction();

        try {
            $order = $this->findOne(
                "SELECT order_id, table_id, status, payment_status
                 FROM `ORDER`
                 WHERE order_id = :order_id
                 FOR UPDATE",
                [':order_id' => $orderId]
            );

            if (!$order) {
                throw new RuntimeException(
                    'Không tìm thấy đơn hàng.'
                );
            }

            if ((int) $order['table_id'] !== $tableId) {
                throw new RuntimeException(
                    'Đơn hàng không thuộc bàn này.'
                );
            }

            if ($order['status'] === self::STATUS_CANCELLED) {
                throw new RuntimeException(
                    'Không thể trả bàn cho đơn đã hủy.'
                );
            }

            if ($order['payment_status'] !== self::PAYMENT_PAID) {
                throw new RuntimeException(
                    'Đơn hàng chưa được thanh toán.'
                );
            }

            $this->execute(
                "UPDATE `ORDER`
                 SET status = :status
                 WHERE order_id = :id",
                [
                    ':status' => self::STATUS_COMPLETED,
                    ':id' => $orderId
                ]
            );

            /*
             * Chỉ trả bàn nếu không còn đơn hoạt động khác.
             */
            $otherActiveOrder = $this->findOne(
                "SELECT order_id
                 FROM `ORDER`
                 WHERE table_id = :table_id
                   AND order_id != :order_id
                   AND status NOT IN (:completed, :cancelled)
                 LIMIT 1",
                [
                    ':table_id' => $tableId,
                    ':order_id' => $orderId,
                    ':completed' => self::STATUS_COMPLETED,
                    ':cancelled' => self::STATUS_CANCELLED
                ]
            );

            if (!$otherActiveOrder) {
                $this->execute(
                    "UPDATE TABLES
                     SET status = :status
                     WHERE table_id = :table_id",
                    [
                        ':status' => self::TABLE_AVAILABLE,
                        ':table_id' => $tableId
                    ]
                );
            }

            $this->conn->commit();

            return true;

        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 10. CẬP NHẬT ĐƠN HÀNG
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        int $orderId,
        string $status
    ): bool {
        $stmt = $this->execute(
            "UPDATE `ORDER`
             SET status = :status
             WHERE order_id = :id",
            [
                ':status' => $status,
                ':id' => $orderId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updatePaymentStatus(
        int $orderId,
        string $paymentStatus
    ): bool {
        $stmt = $this->execute(
            "UPDATE `ORDER`
             SET payment_status = :status
             WHERE order_id = :id",
            [
                ':status' => $paymentStatus,
                ':id' => $orderId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updatePaymentMethod(
        int $orderId,
        ?int $paymentMethodId
    ): bool {
        $stmt = $this->execute(
            "UPDATE `ORDER`
             SET payment_method = :payment_method
             WHERE order_id = :id",
            [
                ':payment_method' => $paymentMethodId,
                ':id' => $orderId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function assignStaff(
        int $orderId,
        ?int $staffId
    ): bool {
        $stmt = $this->execute(
            "UPDATE `ORDER`
             SET staff_id = :staff_id
             WHERE order_id = :id",
            [
                ':staff_id' => $staffId,
                ':id' => $orderId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | 11. HỦY ĐƠN HÀNG
    |--------------------------------------------------------------------------
    */

    public function cancelOrder(
        int $orderId,
        string $reason
    ): bool {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException(
                'Vui lòng nhập lý do hủy đơn.'
            );
        }

        $this->conn->beginTransaction();

        try {
            $order = $this->findOne(
                "SELECT order_id, table_id, status
                 FROM `ORDER`
                 WHERE order_id = :id
                 FOR UPDATE",
                [':id' => $orderId]
            );

            if (!$order) {
                throw new RuntimeException(
                    'Không tìm thấy đơn hàng.'
                );
            }

            if (
                in_array(
                    $order['status'],
                    [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Đơn hàng đã kết thúc, không thể hủy.'
                );
            }

            $this->execute(
                "UPDATE `ORDER`
                 SET status = :status,
                     cancel_reason = :reason
                 WHERE order_id = :id",
                [
                    ':status' => self::STATUS_CANCELLED,
                    ':reason' => $reason,
                    ':id' => $orderId
                ]
            );

            /*
             * Nếu bàn không còn đơn hoạt động nào thì trả bàn.
             */
            if ($order['table_id'] !== null) {
                $otherOrder = $this->findOne(
                    "SELECT order_id
                     FROM `ORDER`
                     WHERE table_id = :table_id
                       AND order_id != :order_id
                       AND status NOT IN (:completed, :cancelled)
                     LIMIT 1",
                    [
                        ':table_id' => $order['table_id'],
                        ':order_id' => $orderId,
                        ':completed' => self::STATUS_COMPLETED,
                        ':cancelled' => self::STATUS_CANCELLED
                    ]
                );

                if (!$otherOrder) {
                    $this->execute(
                        "UPDATE TABLES
                         SET status = :status
                         WHERE table_id = :table_id",
                        [
                            ':status' => self::TABLE_AVAILABLE,
                            ':table_id' => $order['table_id']
                        ]
                    );
                }
            }

            $this->conn->commit();

            return true;

        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 12. THỐNG KÊ VÀ DOANH THU
    |--------------------------------------------------------------------------
    */

    public function countByStatus(): array
    {
        return $this->findAll(
            "SELECT status, COUNT(*) AS total
             FROM `ORDER`
             GROUP BY status
             ORDER BY total DESC"
        );
    }

    public function getRevenue(
        ?string $fromDate = null,
        ?string $toDate = null,
        string $completedStatus = self::STATUS_COMPLETED
    ): float {
        $conditions = ['status = :status'];

        $params = [
            ':status' => $completedStatus
        ];

        if ($fromDate !== null) {
            $conditions[] = 'created_at >= :from_date';
            $params[':from_date'] = $fromDate;
        }

        if ($toDate !== null) {
            $conditions[] = 'created_at <= :to_date';
            $params[':to_date'] = $toDate;
        }

        $result = $this->findOne(
            "SELECT COALESCE(SUM(total_amount), 0) AS revenue
             FROM `ORDER`
             WHERE " . implode(' AND ', $conditions),
            $params
        );

        return (float) ($result['revenue'] ?? 0);
    }
}