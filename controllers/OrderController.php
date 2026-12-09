<?php
require_once "models/Orders.php";
require_once __DIR__ . '/../models/Products.php';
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

/**
 * Trang gọi món sau khi khách quét QR.
 */
public function index(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // 1. Kiểm tra thông tin QR.
    $orderContext = $_SESSION['order_context'] ?? [];

    if (
        !is_array($orderContext) ||
        empty($orderContext['table_id'])
    ) {
        header('Location: index.php?page=home');
        exit;
    }

    // 2. Lấy sản phẩm đang được phép bán.
    $menuItems = $this->productModel->getAll(true);

    // 3. Tạo danh sách danh mục từ chính dữ liệu sản phẩm.
    $categoryMap = [];

    foreach ($menuItems as $item) {
        $categoryId = (int)($item['category_id'] ?? 0);

        if ($categoryId <= 0) {
            continue;
        }

        $categoryMap[$categoryId] = [
            'category_id' => $categoryId,
            'category_name' => $item['category_name'] ?? ''
        ];
    }

    $categories = array_values($categoryMap);

    // 4. Chuẩn hóa loại đơn.
    $contextType = (string)($orderContext['type'] ?? 'dine_in');

    $isTakeaway = in_array(
        $contextType,
        ['takeaway', 'Mang về'],
        true
    );

    // 5. Render trang gọi món.
    require __DIR__ . '/../views/order.php';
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
        header('Location: index.php');
        exit;
    }

    $orderType = ($orderContext['type'] ?? '') === 'takeaway'
        ? 'takeaway'
        : 'dine_in';

    $tableId = (int) $orderContext['table_id'];
    $tableNumber = (string) ($orderContext['table_number'] ?? '');

    // Chỉ dùng để hiển thị tạm tính.
    // Khi lưu đơn, Model sẽ tự lấy giá từ Database.
    $totalAmount = 0;

    foreach ($cart as $item) {
        $price = (float) ($item['price'] ?? 0);
        $quantity = (int) ($item['quantity'] ?? 0);

        $totalAmount += $price * $quantity;
    }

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
        header('Location: index.php');
        exit;
    }

    $orderType = ($orderContext['type'] ?? '') === 'takeaway'
        ? 'takeaway'
        : 'dine_in';

    // Luôn lấy table_id từ QR context, không lấy từ POST.
    $tableId = (int) $orderContext['table_id'];

    $customerName = trim((string) ($_POST['customer_name'] ?? ''));
    $customerPhone = trim((string) ($_POST['customer_phone'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));

    // Mô phỏng thanh toán thành công cho bài tập.
    // Không phải giao dịch tiền thật.
    $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'cash'));

    try {
        $result = $this->orderModel->createOrder([
            'order_type' => $orderType,
            'table_id' => $tableId,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'note' => $note,
            'payment_method' => $paymentMethod,
            'payment_status' => 'Đã thanh toán',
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
            'Location: index.php?action=tracking&code=' .
            urlencode($order['order_code'])
        );
        exit;

    } catch (Throwable $exception) {
        $_SESSION['checkout_error'] = $exception->getMessage();

        header('Location: index.php?action=checkout');
        exit;
    }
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
    header('Location: index.php');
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
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $operation = trim((string)(
        $_POST['op'] ?? $_GET['op'] ?? ''
    ));

    $variantId = (int)(
        $_POST['variant_id'] ?? $_GET['variant_id'] ?? 0
    );

    $quantity = max(1, min(99, (int)(
        $_POST['quantity'] ?? $_GET['quantity'] ?? 1
    )));

    $isAjax = (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    );

    $respond = function (
        bool $success,
        string $message
    ) use ($isAjax): void {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');

            $cart = $_SESSION['cart'] ?? [];
            $totalQuantity = 0;
            $totalPrice = 0;

            foreach ($cart as $item) {
                $qty = max(0, (int)($item['quantity'] ?? 0));
                $price = max(0, (float)($item['price'] ?? 0));

                $totalQuantity += $qty;
                $totalPrice += $qty * $price;
            }

            echo json_encode([
                'success' => $success,
                'message' => $message,
                'cart' => $cart,
                'cartQuantity' => $totalQuantity,
                'cartTotal' => $totalPrice
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $_SESSION['cart_message'] = $message;

        header('Location: index.php?page=cart');
        exit;
    };

    // ==========================================
    // ADD: Thêm sản phẩm theo biến thể
    // ==========================================

    if ($operation === 'add') {
        if ($variantId <= 0) {
            $respond(false, 'Vui lòng chọn phân loại sản phẩm.');
        }

        $variant = $this->productModel->getAvailableCartVariant($variantId);

        if (!$variant) {
            $respond(false, 'Sản phẩm hoặc phân loại hiện không còn bán.');
        }

        $currentQuantity = (int)(
            $_SESSION['cart'][$variantId]['quantity'] ?? 0
        );

        $newQuantity = min(99, $currentQuantity + $quantity);

        $_SESSION['cart'][$variantId] = $this->makeCartItem(
            $variant,
            $newQuantity
        );

        $respond(true, 'Đã thêm món vào giỏ hàng.');
    }

    // ==========================================
    // VALIDATE VARIANT
    // ==========================================

    if (
        $variantId <= 0 ||
        !isset($_SESSION['cart'][$variantId])
    ) {
        $respond(false, 'Món này không có trong giỏ hàng.');
    }

    $currentQuantity = (int)(
        $_SESSION['cart'][$variantId]['quantity'] ?? 1
    );

    // ==========================================
    // PLUS
    // ==========================================

    if ($operation === 'plus') {
        $variant = $this->productModel->getAvailableCartVariant($variantId);

        if (!$variant) {
            unset($_SESSION['cart'][$variantId]);
            $respond(false, 'Món đã ngừng bán và được xóa khỏi giỏ.');
        }

        $_SESSION['cart'][$variantId] = $this->makeCartItem(
            $variant,
            min(99, $currentQuantity + 1)
        );

        $respond(true, 'Đã tăng số lượng món.');
    }

    // ==========================================
    // MINUS
    // ==========================================

    if ($operation === 'minus') {
        if ($currentQuantity <= 1) {
            unset($_SESSION['cart'][$variantId]);
            $respond(true, 'Đã xóa món khỏi giỏ hàng.');
        }

        $variant = $this->productModel->getAvailableCartVariant($variantId);

        if (!$variant) {
            unset($_SESSION['cart'][$variantId]);
            $respond(false, 'Món đã ngừng bán và được xóa khỏi giỏ.');
        }

        $_SESSION['cart'][$variantId] = $this->makeCartItem(
            $variant,
            $currentQuantity - 1
        );

        $respond(true, 'Đã giảm số lượng món.');
    }

    // ==========================================
    // REMOVE
    // ==========================================

    if ($operation === 'remove') {
        unset($_SESSION['cart'][$variantId]);

        $respond(true, 'Đã xóa món khỏi giỏ hàng.');
    }

    $respond(false, 'Thao tác giỏ hàng không hợp lệ.');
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