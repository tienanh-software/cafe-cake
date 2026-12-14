<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Vouchers.php';
require_once __DIR__ . '/../models/PromotionCombos.php';
require_once __DIR__ . '/../models/Promotions.php';
require_once __DIR__ . '/../models/MenuVariants.php';
require_once __DIR__ . '/AdminAuthController.php';

class AdminPromoController
{
    private Vouchers $voucherModel;
    private PromotionCombos $comboModel;
    private Promotions $promoModel;
    private MenuVariants $variantModel;

    public function __construct()
    {
        $this->voucherModel = new Vouchers();
        $this->comboModel = new PromotionCombos();
        $this->promoModel = new Promotions();
        $this->variantModel = new MenuVariants();
    }

    public function index(): void
    {
        AdminAuthController::requireAdminRole();

        $vouchers = $this->voucherModel->getAll();
        $combos = $this->comboModel->getAll();
        $promos = $this->promoModel->getAll();
        $variants = $this->variantModel->getAll();

        require_once __DIR__ . '/../views/admin/promotions.php';
    }

    public function storeVoucher(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $percent = (float)($_POST['discount_percent'] ?? 0);
            $maxDiscount = (float)($_POST['max_discount_amout'] ?? 0);
            $minOrder = (float)($_POST['min_order_amount'] ?? 0);
            $expiry = trim((string)($_POST['expiry_date'] ?? ''));

            if ($code === '' || $expiry === '' || $percent <= 0 || $percent > 100) {
                $_SESSION['flash_error'] = 'Vui lòng nhập mã voucher, % giảm (1-100) và ngày hết hạn hợp lệ.';
            } elseif ($this->voucherModel->getByCode($code)) {
                $_SESSION['flash_error'] = "Mã voucher '{$code}' đã tồn tại.";
            } else {
                $this->voucherModel->create([
                    'code' => $code,
                    'discount_percent' => $percent,
                    'expiry_date' => str_replace('T', ' ', $expiry) . (strlen($expiry) === 16 ? ':00' : ''),
                    'max_discount_amout' => $maxDiscount,
                    'min_order_amount' => $minOrder,
                    'status' => 'Khả dụng',
                ]);
                $_SESSION['flash_success'] = "Đã tạo voucher '{$code}'.";
            }
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }

    public function toggleVoucherStatus(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        $voucher = $id > 0 ? $this->voucherModel->getById($id) : null;
        if ($voucher) {
            $newStatus = $voucher['status'] === 'Khả dụng' ? 'Tạm khóa' : 'Khả dụng';
            $this->voucherModel->updateStatus($id, $newStatus);
            $_SESSION['flash_success'] = "Đã đổi trạng thái voucher '{$voucher['code']}' thành '{$newStatus}'.";
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }

    public function deleteVoucher(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->voucherModel->delete($id);
                $_SESSION['flash_success'] = "Đã xóa voucher #{$id}.";
            } catch (Throwable $e) {
                $_SESSION['flash_error'] = 'Không thể xóa voucher đã được sử dụng trong đơn hàng.';
            }
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }

    public function storeCombo(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim((string)($_POST['combo_name'] ?? ''));
            $start = trim((string)($_POST['date_start'] ?? ''));
            $end = trim((string)($_POST['date_end'] ?? ''));
            if ($name !== '') {
                $this->comboModel->create(
                    $name,
                    $start !== '' ? $start : null,
                    $end !== '' ? $end : null
                );
                $_SESSION['flash_success'] = "Đã tạo combo '{$name}'.";
            }
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }

    public function deleteCombo(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->comboModel->delete($id);
            $_SESSION['flash_success'] = "Đã xóa combo #{$id}.";
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }

    public function storePromo(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $comboId = (int)($_POST['combo_id'] ?? 0);
            $variantId = (int)($_POST['variant_id'] ?? 0);
            $type = trim((string)($_POST['promo_type'] ?? 'Giảm giá trực tiếp'));
            $value = (float)($_POST['promo_value'] ?? 0);
            if ($comboId > 0 && $variantId > 0 && $value > 0) {
                $this->promoModel->create($type, $value, $comboId, $variantId);
                $_SESSION['flash_success'] = 'Đã thêm chi tiết khuyến mãi vào combo.';
            }
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }

    public function deletePromo(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->promoModel->delete($id);
            $_SESSION['flash_success'] = "Đã xóa khuyến mãi #{$id}.";
        }
        header('Location: index.php?page=admin_promos');
        exit;
    }
}
