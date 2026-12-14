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
