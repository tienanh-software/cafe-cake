<?php
require_once "models/Orders.php";
require_once __DIR__ . '/../models/Products.php';
require_once __DIR__ . '/../models/Vouchers.php';
require_once __DIR__ . '/../models/PaymentMethods.php';
class OrderController {
private Orders $orderModel;
private Products $productModel;

public function __construct()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $this->orderModel = new Orders();
    $this->productModel = new Products();
}

    // =========================================================================
    // 1. DÀNH CHO KHÁCH HÀNG (Đặt món, Thanh toán, Theo dõi đơn)
    // =========================================================================

    // Màn hình trang Giỏ hàng / Thanh toán

// Màn hình giỏ hàng / xác nhận đặt món
public function checkout(): void
{
    $cart = $_SESSION['cart'] ?? [];

    if (!is_array($cart) || empty($cart)) {
        header('Location: index.php');
        exit;
    }

    $orderContext = $_SESSION['order_context'] ?? [];

    if (!is_array($orderContext) || empty($orderContext['table_id'])) {
        $orderType = 'takeaway';
        $tableId = null;
        $tableNumber = 'Mang về (Takeaway)';
    } else {
        $orderType = ($orderContext['type'] ?? '') === 'takeaway'
            ? 'takeaway'
            : 'dine_in';
        $tableId = (int) $orderContext['table_id'];
        $tableNumber = (string) ($orderContext['table_number'] ?? '');
    }

    // Chỉ dùng để hiển thị tạm tính.
    // Khi lưu đơn, Model sẽ tự lấy giá từ Database.
    $totalAmount = 0;

    foreach ($cart as $item) {
        $price = (float) ($item['price'] ?? 0);
        $quantity = (int) ($item['quantity'] ?? 0);

        $totalAmount += $price * $quantity;
    }

    $paymentMethods = (new PaymentMethods())->getActive();

    require __DIR__ . '/../views/checkout.php';
}

// Xử lý xác nhận đặt hàng
public function placeOrder(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php');
        exit;
    }

    $cart = $_SESSION['cart'] ?? [];
    $orderContext = $_SESSION['order_context'] ?? [];

    if (!is_array($cart) || empty($cart)) {
        header('Location: index.php');
        exit;
    }

    if (!is_array($orderContext) || empty($orderContext['table_id'])) {
        $orderType = 'takeaway';
        $tableId = null;
    } else {
        $orderType = ($orderContext['type'] ?? '') === 'takeaway'
            ? 'takeaway'
            : 'dine_in';
        // Luôn lấy table_id từ QR context, không lấy từ POST.
        $tableId = (int) $orderContext['table_id'];
    }

    $customerName = trim((string) ($_POST['customer_name'] ?? ''));
    $customerPhone = trim((string) ($_POST['customer_phone'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));

    $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'cash'));
    $isCash = ($paymentMethod === 'cash' || $paymentMethod === '1');
    $paymentStatus = $isCash ? 'Chưa thanh toán' : 'Đã thanh toán';
    $voucherCode = trim((string) ($_POST['voucher_code'] ?? ''));
    $voucherId = null;

    if ($voucherCode !== '') {
        $voucherModel = new Vouchers();
        $voucher = $voucherModel->getByCode($voucherCode);
        if (!$voucher) {
            $_SESSION['checkout_error'] = 'Mã voucher không tồn tại.';
            header('Location: index.php?page=checkout');
            exit;
        }
        $voucherId = (int)$voucher['voucher_id'];
    }

    try {
        $result = $this->orderModel->createOrder([
            'order_type' => $orderType,
            'table_id' => $tableId,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'note' => $note,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'voucher_id' => $voucherId,
            'items' => $cart,
        ]);

        // Chế độ mới của Model trả về order_id.
        $orderId = (int) $result;

        $order = $this->orderModel->getById($orderId);

        if (!$order) {
            throw new RuntimeException('Không thể tải đơn hàng vừa tạo.');
        }

        // Chỉ xóa giỏ hàng sau khi tạo đơn thành công.
        unset($_SESSION['cart']);

        // Lưu mã đơn để trang kết quả có thể hiển thị.
        header(
            'Location: index.php?page=tracking&code=' .
            urlencode($order['order_code'])
        );
        exit;

    } catch (Throwable $exception) {
        $_SESSION['checkout_error'] = $exception->getMessage();

        header('Location: index.php?page=checkout');
        exit;
    }
}


    // API JSON kiểm tra mã voucher ở trang checkout
    public function apiCheckVoucher(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $code = trim((string)($_GET['code'] ?? $_POST['code'] ?? ''));
        $subtotal = $this->getCartTotal();

        if ($code === '' || $subtotal <= 0) {
            echo json_encode([
                'ok' => false,
                'message' => 'Vui lòng nhập mã voucher hợp lệ.',
            ]);
            exit;
        }

        $calc = (new Vouchers())->validateAndCalculate($code, $subtotal);
        if (!$calc) {
            echo json_encode([
                'ok' => false,
                'message' => 'Mã voucher không hợp lệ, đã hết hạn hoặc chưa đạt giá trị tối thiểu.',
            ]);
            exit;
        }

        echo json_encode([
            'ok' => true,
            'voucher_id' => (int)$calc['voucher']['voucher_id'],
            'discount_amount' => (float)$calc['discount_amount'],
            'final_amount' => (float)$calc['final_amount'],
            'message' => 'Áp dụng thành công: giảm ' . number_format((float)$calc['discount_amount'], 0, ',', '.') . 'đ',
        ]);
        exit;
    }

    // Trang Khách kiểm tra đơn hàng (views/tracking.php)
    public function tracking() {
        $orderCode = isset($_GET['code']) ? trim($_GET['code']) : '';
        if (empty($orderCode)) {
            header("Location: index.php");
            exit;
        }

        $order = $this->orderModel->getOrderStatusByCode($orderCode);
        if (!$order) {
            header("Location: index.php");
            exit;
        }

        $fullOrder = $this->orderModel->getById((int)$order['order_id']);
        if ($fullOrder) {
            $order = array_merge($order, $fullOrder);
        }

        $order['items'] = array_map(static function (array $it): array {
            $it['product_name'] = $it['product_name'] ?? $it['item_name'] ?? 'Món đã đặt';
            $it['size'] = $it['size'] ?? $it['variant_name'] ?? '';
            $it['item_total'] = $it['item_total'] ?? $it['subtotal'] ?? 0;
            return $it;
        }, $order['items'] ?? []);

        $activeStep = match ((string)($order['status'] ?? '')) {
            'Chờ xử lý' => 1,
            'Đang chuẩn bị' => 2,
            default => 3,
        };
        $currentTable = (string)($order['table_number'] ?? 'Mang về');
        $order['total_price'] = (float)($order['total_amount'] ?? 0);
        $order['payment_method_label'] = (string)($order['payment_method_name'] ?? 'Thanh toán tại quầy');

        require_once "views/tracking.php";
    }

    // API JSON để trang tracking tự động kiểm tra trạng thái mỗi 3 giây
    public function apiTrackingStatus() {
        header('Content-Type: application/json');
        $orderCode = $_GET['code'] ?? '';
        $order = $this->orderModel->getOrderStatusByCode($orderCode);

        echo json_encode([
            'success' => $order ? true : false,
            'data'    => $order
        ]);
        exit;
    }


    // =========================================================================
    // 2. DÀNH CHO QUẦY PHA CHẾ (views/barista/kds.php)
    // =========================================================================

    // Màn hình KDS cho Barista
    public function kds() {
        $rawOrders = $this->orderModel->getKdsActiveOrders();

        // Gắn danh sách món vào từng đơn để Barista nhìn công thức làm
        $activeOrders = [];
        foreach ($rawOrders as $ord) {
            $ord['items'] = $this->orderModel->getItemsByOrderId($ord['id']);
            $activeOrders[] = $ord;
        }

        require_once "views/barista/kds.php";
    }

    // Barista bấm nút [ ĐÃ XONG MÓN ]
    public function markReady() {
        $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        if ($orderId > 0) {
            $this->orderModel->markOrderReady($orderId);
        }
        header("Location: index.php?action=kds");
        exit;
    }


    // =========================================================================
    // 3. DÀNH CHO ADMIN / THU NGÂN (views/admin/tables.php)
    // =========================================================================

    // Màn hình Sơ đồ bàn & Báo cáo doanh thu
    public function floorMap() {
        $tables = $this->orderModel->getFloorMap();
        $dailyStats = $this->orderModel->getTodayRevenue();

        require_once "views/admin/tables.php";
    }

    // Thu ngân xác nhận thu tiền mặt cho đơn Mang Đi (để đẩy vào quầy Barista)
    public function confirmTakeawayPayment() {
        $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        if ($orderId > 0) {
            $this->orderModel->confirmTakeawayCash($orderId);
        }
        header("Location: index.php?action=floorMap");
        exit;
    }

    // Khách rời quán -> Thu ngân/Nhân viên bấm [ TRẢ BÀN ]
    public function clearTable() {
        $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        $tableId = isset($_POST['table_id']) ? (int)$_POST['table_id'] : 0;

        if ($orderId > 0 && $tableId > 0) {
            $this->orderModel->completeAndClearTable($orderId, $tableId);
        }
        header("Location: index.php?action=floorMap");
        exit;
    }

/**
 * Chuyển hướng sau thao tác giỏ hàng.
 */
private function redirectAfterCart(): void
{
    header('Location: index.php?page=cart');
    exit;
}
public function cart(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $cart = $_SESSION['cart'] ?? [];

    if (!is_array($cart)) {
        $cart = [];
    }

    $cartQuantity = $this->getCartQuantity();
    $cartTotal = $this->getCartTotal();

    $orderContext = $_SESSION['order_context'] ?? [];

    if (!is_array($orderContext)) {
        $orderContext = [];
    }

    require __DIR__ . '/../views/cart.php';
}
/**
 * Chuẩn hóa thông tin một biến thể thành item trong Session.
 */
private function makeCartItem(array $variant, int $quantity = 1): array
{
    return [
        'item_id'      => (int)$variant['item_id'],
        'variant_id'   => (int)$variant['variant_id'],
        'name'         => (string)$variant['item_name'],
        'variant_name' => (string)$variant['variant_name'],
        'price'        => max(0, (float)$variant['final_price']),
        'quantity'     => $quantity,
        'image'        => (string)($variant['image_url'] ?? ''),
    ];
}

/**
 * Thêm sản phẩm vào giỏ hàng.
 *
 * URL hiện tại trong home.php:
 * index.php?action=updateCart&op=inc&item_id=...
 */
public function updateCart(): void
{
    $operation = trim((string)($_GET['op'] ?? 'inc'));

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Thêm sản phẩm từ trang chi tiết hoặc combo vào giỏ hàng.
    if ($operation === 'add') {
    $comboId = (int)($_GET['combo_id'] ?? 0);
    $variantId = (int)($_GET['variant_id'] ?? 0);
    $quantity = (int)($_GET['quantity'] ?? 1);

    $quantity = max(1, min(99, $quantity));

    if ($comboId > 0) {
        $comboVariants = $this->productModel->getComboVariants($comboId);

        if (empty($comboVariants)) {
            $_SESSION['cart_error'] = 'Combo hiện không còn áp dụng hoặc đã ngừng bán.';
            header('Location: index.php?page=cart');
            exit;
        }

        foreach ($comboVariants as $comboVariant) {
            $cVariantId = (int)($comboVariant['variant_id'] ?? 0);
            if ($cVariantId <= 0) {
                continue;
            }

            if (!isset($_SESSION['cart'][$cVariantId])) {
                $_SESSION['cart'][$cVariantId] = $this->makeCartItem($comboVariant, $quantity);
            } else {
                $currentQuantity = (int)$_SESSION['cart'][$cVariantId]['quantity'];
                $newQty = min(99, $currentQuantity + $quantity);
                $_SESSION['cart'][$cVariantId] = $this->makeCartItem($comboVariant, $newQty);
            }
        }

        $_SESSION['cart_message'] = 'Đã thêm combo vào giỏ hàng.';
        header('Location: index.php?page=cart');
        exit;
    }

    if ($variantId <= 0) {
        $_SESSION['cart_error'] = 'Vui lòng chọn phân loại sản phẩm.';
        header('Location: index.php?page=cart');
        exit;
    }

    $variant = $this->productModel->getAvailableCartVariant($variantId);

    if (!$variant) {
        $_SESSION['cart_error'] = 'Sản phẩm hoặc phân loại hiện không còn bán.';
        header('Location: index.php?page=cart');
        exit;
    }

    $cartItem = $this->makeCartItem($variant, $quantity);

    if (!isset($_SESSION['cart'][$variantId])) {
        $_SESSION['cart'][$variantId] = $cartItem;
    } else {
        $currentQuantity = (int)$_SESSION['cart'][$variantId]['quantity'];

        $_SESSION['cart'][$variantId]['quantity'] = min(
            99,
            $currentQuantity + $quantity
        );
    }

    header('Location: index.php?page=cart');
    exit;
}
    if ($operation === 'inc') {
        $itemId = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT);

        if (!$itemId || $itemId <= 0) {
            $_SESSION['cart_message'] = 'Sản phẩm không hợp lệ.';
            $this->redirectAfterCart();
        }

        // Lấy biến thể đang bán có giá thấp nhất.
        $variant = $this->productModel->getDefaultCartVariant($itemId);

        if (!$variant) {
            $_SESSION['cart_message'] = 'Sản phẩm hiện không khả dụng.';
            $this->redirectAfterCart();
        }

        $variantId = (int)$variant['variant_id'];

        if (isset($_SESSION['cart'][$variantId])) {
            $_SESSION['cart'][$variantId]['quantity']++;

            // Đồng bộ lại giá và thông tin mới nhất từ database.
            $_SESSION['cart'][$variantId] = array_merge(
                $_SESSION['cart'][$variantId],
                $this->makeCartItem(
                    $variant,
                    (int)$_SESSION['cart'][$variantId]['quantity']
                )
            );
        } else {
            $_SESSION['cart'][$variantId] = $this->makeCartItem($variant);
        }

        $_SESSION['cart_message'] = 'Đã thêm món vào giỏ hàng.';
        $this->redirectAfterCart();
    }

    // Các thao tác còn lại sử dụng variant_id.
// Thêm trực tiếp biến thể được khách chọn từ trang chi tiết.
if ($operation === 'add') {
    $variantId = filter_input(
        INPUT_GET,
        'variant_id',
        FILTER_VALIDATE_INT
    );

    $quantity = filter_input(
        INPUT_GET,
        'quantity',
        FILTER_VALIDATE_INT
    );

    $quantity = max(1, min(99, (int)($quantity ?: 1)));

    if (!$variantId || $variantId <= 0) {
        $_SESSION['cart_message'] = 'Vui lòng chọn biến thể sản phẩm.';
        $this->redirectAfterCart();
    }

    $variant = $this->productModel->getAvailableCartVariant($variantId);

    if (!$variant) {
        $_SESSION['cart_message'] = 'Biến thể này hiện không khả dụng.';
        $this->redirectAfterCart();
    }

    $currentQuantity = (int)(
        $_SESSION['cart'][$variantId]['quantity'] ?? 0
    );

    $newQuantity = min(99, $currentQuantity + $quantity);

    $_SESSION['cart'][$variantId] = $this->makeCartItem(
        $variant,
        $newQuantity
    );

    $_SESSION['cart_message'] = 'Đã thêm món vào giỏ hàng.';
    $this->redirectAfterCart();
}

// Các thao tác còn lại sử dụng variant_id.
$variantId = filter_input(INPUT_GET, 'variant_id', FILTER_VALIDATE_INT);
    if (!$variantId || $variantId <= 0) {
        $_SESSION['cart_message'] = 'Biến thể sản phẩm không hợp lệ.';
        $this->redirectAfterCart();
    }

    if (!isset($_SESSION['cart'][$variantId])) {
        $_SESSION['cart_message'] = 'Món này không có trong giỏ hàng.';
        $this->redirectAfterCart();
    }

    switch ($operation) {
        case 'plus':
            $variant = $this->productModel->getAvailableCartVariant($variantId);

            if (!$variant) {
                unset($_SESSION['cart'][$variantId]);
                $_SESSION['cart_message'] = 'Món đã ngừng bán và được xóa khỏi giỏ.';
                $this->redirectAfterCart();
            }

            $quantity = (int)$_SESSION['cart'][$variantId]['quantity'];
            $quantity = min(99, $quantity + 1);

            $_SESSION['cart'][$variantId] = $this->makeCartItem(
                $variant,
                $quantity
            );

            $_SESSION['cart_message'] = 'Đã tăng số lượng món.';
            break;

        case 'minus':
            $quantity = (int)$_SESSION['cart'][$variantId]['quantity'];

            if ($quantity <= 1) {
                unset($_SESSION['cart'][$variantId]);
                $_SESSION['cart_message'] = 'Đã xóa món khỏi giỏ hàng.';
                $this->redirectAfterCart();
            }

            $variant = $this->productModel->getAvailableCartVariant($variantId);

            if (!$variant) {
                unset($_SESSION['cart'][$variantId]);
                $_SESSION['cart_message'] = 'Món đã ngừng bán và được xóa khỏi giỏ.';
                $this->redirectAfterCart();
            }

            $_SESSION['cart'][$variantId] = $this->makeCartItem(
                $variant,
                $quantity - 1
            );

            $_SESSION['cart_message'] = 'Đã giảm số lượng món.';
            break;

        case 'remove':
            unset($_SESSION['cart'][$variantId]);
            $_SESSION['cart_message'] = 'Đã xóa món khỏi giỏ hàng.';
            break;

        default:
            $_SESSION['cart_message'] = 'Thao tác giỏ hàng không hợp lệ.';
            break;
    }

    $this->redirectAfterCart();
}

/**
 * Lấy danh sách món trong giỏ.
 */
public function getCart(): array
{
    if (
        !isset($_SESSION['cart'])
        || !is_array($_SESSION['cart'])
    ) {
        $_SESSION['cart'] = [];
    }

    return $_SESSION['cart'];
}

/**
 * Tính tổng số lượng món.
 */
public function getCartQuantity(): int
{
    $quantity = 0;

    foreach ($this->getCart() as $item) {
        $quantity += max(0, (int)($item['quantity'] ?? 0));
    }

    return $quantity;
}

/**
 * Tính tổng tiền giỏ hàng.
 */
public function getCartTotal(): float
{
    $total = 0;

    foreach ($this->getCart() as $item) {
        $price = max(0, (float)($item['price'] ?? 0));
        $quantity = max(0, (int)($item['quantity'] ?? 0));

        $total += $price * $quantity;
    }

    return $total;
}

/**
 * Xóa toàn bộ giỏ hàng.
 */
public function clearCart(): void
{
    $_SESSION['cart'] = [];
}

}
?>