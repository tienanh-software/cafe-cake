<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Orders.php';
require_once __DIR__ . '/AdminAuthController.php';

class AdminOrderController
{
    private Orders $orderModel;

    public function __construct()
    {
        $this->orderModel = new Orders();
    }

    public function dashboard(): void
    {
        AdminAuthController::requireAuth();

        $range = trim((string)($_GET['range'] ?? 'today'));
        if (!in_array($range, ['today', '7days', 'month', 'all'], true)) {
            $range = 'today';
        }

        $dateWhere = match ($range) {
            'today' => "DATE(o.created_at) = CURRENT_DATE",
            '7days' => "o.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY)",
            'month' => "YEAR(o.created_at) = YEAR(CURRENT_DATE) AND MONTH(o.created_at) = MONTH(CURRENT_DATE)",
            default => "1=1",
        };

        $pdo = (new Database())->connect();

        $statSql = "
            SELECT
                COALESCE(SUM(CASE WHEN o.status = 'Hoàn thành' THEN o.total_amount ELSE 0 END), 0) AS revenue,
                COUNT(CASE WHEN o.status != 'Đã hủy' THEN 1 END) AS orders,
                COUNT(CASE WHEN o.status = 'Đã hủy' THEN 1 END) AS cancelled,
                COUNT(*) AS total_all
            FROM `ORDER` o
            WHERE {$dateWhere}
        ";
        $statRow = $pdo->query($statSql)->fetch() ?: [];
        $revenue = (float)($statRow['revenue'] ?? 0);
        $ordersCount = (int)($statRow['orders'] ?? 0);
        $cancelledCount = (int)($statRow['cancelled'] ?? 0);
        $totalAll = (int)($statRow['total_all'] ?? 0);
        $completedCount = (int)$pdo->query("SELECT COUNT(*) FROM `ORDER` o WHERE {$dateWhere} AND o.status = 'Hoàn thành'")->fetchColumn();

        $summary = [
            'revenue' => $revenue,
            'orders' => $ordersCount,
            'avg_order' => $completedCount > 0 ? ($revenue / $completedCount) : 0,
            'cancelled' => $cancelledCount,
            'cancel_rate' => $totalAll > 0 ? round(($cancelledCount / $totalAll) * 100, 1) : 0,
        ];

        $topSql = "
            SELECT
                mi.item_name AS name,
                SUM(oi.quantity) AS sold,
                SUM(oi.subtotal) AS revenue
            FROM ORDER_ITEMS oi
            INNER JOIN `ORDER` o ON oi.order_id = o.order_id
            INNER JOIN MENU_VARIANT mv ON oi.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi ON mv.item_id = mi.item_id
            WHERE {$dateWhere} AND o.status != 'Đã hủy'
            GROUP BY mi.item_id, mi.item_name
            ORDER BY revenue DESC, sold DESC
            LIMIT 5
        ";
        $topRows = $pdo->query($topSql)->fetchAll();
        $maxTopRev = !empty($topRows) ? max(1.0, (float)$topRows[0]['revenue']) : 1.0;
        $topProducts = [];
        foreach ($topRows as $r) {
            $rev = (float)$r['revenue'];
            $topProducts[] = [
                'name' => (string)$r['name'],
                'sold' => (int)$r['sold'],
                'revenue' => $rev,
                'percent' => (int)round(($rev / $maxTopRev) * 100),
            ];
        }

        $recentOrders = array_slice($this->orderModel->getAll(), 0, 5);

        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    public function index(): void
    {
        AdminAuthController::requireAuth();

        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $typeFilter = trim((string)($_GET['order_type'] ?? ''));

        $orders = $this->orderModel->getAll(
            $statusFilter !== '' ? $statusFilter : null,
            $typeFilter !== '' ? $typeFilter : null
        );

        $todayStats = $this->orderModel->getTodayRevenue();
        $totalRevenue = $this->orderModel->getRevenue();
        $statusCounts = $this->orderModel->countByStatus();

        $orderItemsByOrder = [];
        foreach ($orders as $ord) {
            $oid = (int)($ord['order_id'] ?? 0);
            if ($oid > 0) {
                $orderItemsByOrder[$oid] = $this->orderModel->getItemsByOrderId($oid);
            }
        }

        require_once __DIR__ . '/../views/admin/orders.php';
    }

    public function updateStatus(): void
    {
        AdminAuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $status = trim((string)($_POST['status'] ?? ''));
            $allowed = ['Chờ xử lý', 'Đang chuẩn bị', 'Đã xong món', 'Hoàn thành'];
            if ($orderId > 0 && in_array($status, $allowed, true)) {
                $this->orderModel->updateStatus($orderId, $status);
                $staffId = (int)($_SESSION['admin_user']['staff_id'] ?? 0);
                if ($staffId > 0) {
                    $this->orderModel->assignStaff($orderId, $staffId);
                }
                $_SESSION['flash_success'] = "Đã cập nhật trạng thái đơn #{$orderId} thành '{$status}'.";
            }
        }
        header('Location: index.php?page=admin_orders');
        exit;
    }

    public function updatePaymentStatus(): void
    {
        AdminAuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $paymentStatus = trim((string)($_POST['payment_status'] ?? ''));
            if ($orderId > 0 && in_array($paymentStatus, ['Chưa thanh toán', 'Đã thanh toán'], true)) {
                $this->orderModel->updatePaymentStatus($orderId, $paymentStatus);
                $_SESSION['flash_success'] = "Đã cập nhật thanh toán đơn #{$orderId}.";
            }
        }
        header('Location: index.php?page=admin_orders');
        exit;
    }

    public function cancel(): void
    {
        AdminAuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $reason = trim((string)($_POST['cancel_reason'] ?? 'Nhân viên hủy đơn'));
            if ($orderId > 0) {
                try {
                    $this->orderModel->cancelOrder($orderId, $reason);
                    $_SESSION['flash_success'] = "Đã hủy đơn #{$orderId}.";
                } catch (Throwable $e) {
                    $_SESSION['flash_error'] = $e->getMessage();
                }
            }
        }
        header('Location: index.php?page=admin_orders');
        exit;
    }
}
