<?php
declare(strict_types=1);

$currentPage = 'tracking';
$order = isset($order) && is_array($order) ? $order : [];
$orderContext = $_SESSION['order_context'] ?? [];

$orderStatus = (string)($order['status'] ?? '');
$activeStep = match ($orderStatus) {
    'Chờ xử lý', 'Đã hủy'       => 1,
    'Đang chuẩn bị'               => 2,
    'Đã xong món', 'Hoàn thành'   => 3,
    default                       => 3,
};

$statusLabel = match ($orderStatus) {
    'Chờ xử lý'     => 'Chờ xác nhận',
    'Đang chuẩn bị' => 'Đang pha chế & chuẩn bị bánh',
    'Đã xong món'   => 'Đã xong món',
    'Hoàn thành'    => 'Hoàn thành',
    'Đã hủy'        => 'Đã hủy',
    default         => 'Hoàn thành',
};

$paymentStatus = (string)($order['payment_status'] ?? 'Chưa thanh toán');
$paymentLocked = ($paymentStatus === 'Đã thanh toán');

$orderType = (string)($order['order_type'] ?? 'dine_in');
$currentTable = !empty($order['table_number'])
    ? (string)$order['table_number']
    : ($orderType === 'takeaway'
        ? 'Mang về (Take-away)'
        : (string)($orderContext['table_number'] ?? 'Bàn 01'));

$orderCode = (string)($order['order_code'] ?? 'ORD-DEMO-001');
$createdAtRaw = (string)($order['created_at'] ?? '');
$createdAt = $createdAtRaw !== '' ? date('H:i d/m/Y', strtotime($createdAtRaw)) : date('H:i d/m/Y');
$cancelReason = trim((string)($order['cancel_reason'] ?? ''));

$orderedItems = isset($order['items']) && is_array($order['items']) ? $order['items'] : [];

$subtotalAmount = 0.0;
if (!empty($orderedItems)) {
    foreach ($orderedItems as $it) {
        if (isset($it['subtotal'])) {
            $subtotalAmount += (float)$it['subtotal'];
        } else {
            $q = (int)($it['quantity'] ?? $it['qty'] ?? 1);
            $p = (float)($it['unit_price'] ?? $it['price'] ?? 0);
            $subtotalAmount += ($p * $q);
        }
    }
}

$discountAmount = (float)($order['discount_amount'] ?? 0);
$finalAmount = isset($order['total_amount'])
    ? (float)$order['total_amount']
    : (isset($order['total_price']) ? (float)$order['total_price'] : max(0, $subtotalAmount - $discountAmount));

require __DIR__ . '/layouts/users/header.php';
?>

<main class="page-wrapper">
    <article class="tracking-card">
        <div class="tracking-top">
            <div>
                <h1 class="order-code">Đơn hàng #<?= htmlspecialchars($orderCode, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="order-meta-line">
                    <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?> · Đặt lúc <?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <span class="status-label"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <?php if ($orderStatus === 'Đã hủy' && $cancelReason !== ''): ?>
            <div class="filter-status-bar">
                <span>Lý do hủy đơn: <?= htmlspecialchars($cancelReason, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <!-- Progress Bar -->
        <div class="progress-track" role="progressbar" aria-valuenow="<?= (int)$activeStep ?>" aria-valuemin="1" aria-valuemax="3">
            <div class="progress-fill step-<?= (int)$activeStep ?>"></div>
        </div>

        <!-- 3-Step Order Progress -->
        <div class="tracking-steps">
            <div class="step-box <?= $activeStep > 1 ? 'completed' : 'current' ?>">
                <span class="step-number">Bước 01</span>
                <span class="step-name">Chờ xác nhận</span>
                <span class="step-desc">Đơn hàng đã được ghi nhận từ <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="step-box <?= $activeStep > 2 ? 'completed' : ($activeStep === 2 ? 'current' : '') ?>">
                <span class="step-number">Bước 02</span>
                <span class="step-name">Đang làm</span>
                <span class="step-desc">Barista pha chế &amp; chuẩn bị bánh ngọt</span>
            </div>

            <div class="step-box <?= $activeStep === 3 ? 'current' : '' ?>">
                <span class="step-number">Bước 03</span>
                <span class="step-name">Hoàn thành</span>
                <span class="step-desc">Đơn hàng đã sẵn sàng hoặc hoàn tất phục vụ</span>
            </div>
        </div>

        <!-- Ordered Items & Payment Details -->
        <div class="tracking-details">
            <section>
                <h2 class="summary-heading">Danh sách món đã đặt</h2>
                <div class="tracking-list">
                    <?php if (empty($orderedItems)): ?>
                        <div class="empty-state">Chưa có thông tin chi tiết đơn hàng từ mã đơn (?code=...). Hãy quay lại thực đơn hoặc trang chủ.</div>
                    <?php else: ?>
                        <?php foreach ($orderedItems as $item): ?>
                            <?php
                            $qty = (int)($item['quantity'] ?? $item['qty'] ?? 1);
                            $unitPrice = (float)($item['unit_price'] ?? $item['price'] ?? 0);
                            $lineTotal = isset($item['subtotal'])
                                ? (float)$item['subtotal']
                                : (isset($item['item_total']) ? (float)$item['item_total'] : ($unitPrice * $qty));
                            $itemName = (string)($item['item_name'] ?? $item['product_name'] ?? $item['name'] ?? 'Món đã đặt');
                            $variantRaw = trim((string)($item['variant_name'] ?? $item['size'] ?? ''));
                            $sizeInfo = $variantRaw !== '' ? ' (' . $variantRaw . ')' : '';
                            $noteInfo = trim((string)($item['note'] ?? $item['options_note'] ?? ''));
                            ?>
                            <div class="tracking-item">
                                <div>
                                    <p class="summary-item-name">
                                        <?= $qty ?>x <?= htmlspecialchars($itemName . $sizeInfo, ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <?php if ($noteInfo !== ''): ?>
                                        <p class="summary-item-note">
                                            Ghi chú: <?= htmlspecialchars($noteInfo, ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <span class="summary-item-price">
                                    <?= number_format($lineTotal, 0, ',', '.') ?>đ
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <aside class="order-summary-card">
                <h2 class="summary-heading">Chi tiết thanh toán</h2>
                <div class="summary-item">
                    <span>Tạm tính</span>
                    <span class="summary-item-price"><?= number_format($subtotalAmount, 0, ',', '.') ?>đ</span>
                </div>
                <div class="discount-line">
                    <span>Giảm giá đơn hàng</span>
                    <span>-<?= number_format($discountAmount, 0, ',', '.') ?>đ</span>
                </div>
                <div class="summary-total-row">
                    <span>Tổng thanh toán</span>
                    <span class="summary-total-amount"><?= number_format($finalAmount, 0, ',', '.') ?>đ</span>
                </div>

                <?php if ($paymentLocked): ?>
                    <div class="payment-locked-box">
                        Trạng thái thanh toán: <?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?>.
                    </div>
                <?php endif; ?>

                <div class="tracking-actions">
                    <a href="index.php?action=order" class="btn-primary-lg">
                        Gọi thêm món
                    </a>
                    <a href="index.php" class="btn-secondary-lg">
                        Về trang chủ
                    </a>
                </div>
            </aside>
        </div>
    </article>
</main>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>
