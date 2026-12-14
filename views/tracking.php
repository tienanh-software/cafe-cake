<?php
declare(strict_types=1);

$currentPage = 'tracking';
$order = $order ?? [];
$activeStep = $activeStep ?? 3;
if ($activeStep < 1 || $activeStep > 3) {
    $activeStep = 3;
}
$paymentLocked = $paymentLocked ?? true;
$currentTable = $currentTable ?? (string)($order['table_number'] ?? 'Bàn 01');

$statusLabel = match ($activeStep) {
    1 => 'Chờ xác nhận',
    2 => 'Đang pha chế & chuẩn bị bánh',
    default => 'Hoàn thành',
};

$orderCode = (string)($order['order_code'] ?? ('ORD-' . date('ymd') . '-001'));
$createdAt = (string)($order['created_at'] ?? date('H:i d/m/Y'));
$paymentMethodLabel = (string)($order['payment_method_label'] ?? 'Chuyển khoản QR tại bàn');
$orderedItems = isset($order['items']) && is_array($order['items']) ? $order['items'] : [];
$promoGifts = isset($order['promo_gifts']) && is_array($order['promo_gifts']) ? $order['promo_gifts'] : [];
$voucherCode = (string)($order['voucher_code'] ?? '');

$subtotalAmount = (float)($order['subtotal_amount'] ?? 0);
if ($subtotalAmount <= 0 && !empty($orderedItems)) {
    foreach ($orderedItems as $it) {
        $q = (int)($it['qty'] ?? $it['quantity'] ?? 1);
        $p = (float)($it['unit_price'] ?? $it['price'] ?? 0);
        $subtotalAmount += ($p * $q);
    }
}
$discountAmount = (float)($order['discount_amount'] ?? 0);
$finalAmount = isset($order['total_price']) ? (float)$order['total_price'] : max(0, $subtotalAmount - $discountAmount);

require __DIR__ . '/layouts/users/header.php';
?>

<main class="page-wrapper">
    <article class="tracking-card">
        <div class="tracking-top">
            <div>
                <h1 class="order-code">Đơn hàng #<?= htmlspecialchars($orderCode, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="order-meta-line">
                    <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?> · Đặt lúc <?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($paymentMethodLabel, ENT_QUOTES, 'UTF-8') ?> (Đã thanh toán)
                </p>
            </div>
            <span class="status-label"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <!-- Progress Bar -->
        <div class="progress-track" role="progressbar" aria-valuenow="<?= (int)$activeStep ?>" aria-valuemin="1" aria-valuemax="3">
            <div class="progress-fill step-<?= (int)$activeStep ?>"></div>
        </div>

        <!-- 3-Step Order Progress (Defaults to Hoàn thành immediately after cashless payment) -->
        <div class="tracking-steps">
            <div class="step-box <?= $activeStep > 1 ? 'completed' : 'current' ?>">
                <span class="step-number">Bước 01</span>
                <span class="step-name">Chờ xác nhận</span>
                <span class="step-desc">Đã xác nhận thanh toán không tiền mặt từ <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="step-box <?= $activeStep > 2 ? 'completed' : ($activeStep === 2 ? 'current' : '') ?>">
                <span class="step-number">Bước 02</span>
                <span class="step-name">Đang làm</span>
                <span class="step-desc">Barista pha chế &amp; chuẩn bị bánh ngọt</span>
            </div>

            <div class="step-box <?= $activeStep === 3 ? 'current' : '' ?>">
                <span class="step-number">Bước 03</span>
                <span class="step-name">Hoàn thành</span>
                <span class="step-desc">Đơn hàng đã hoàn tất thanh toán và phục vụ xong</span>
            </div>
        </div>

        <!-- Ordered Items & Locked Cashless Payment Receipt -->
        <div class="tracking-details">
            <section>
                <h2 class="summary-heading">Danh sách món đã đặt</h2>
                <div class="tracking-list">
                    <?php if (empty($orderedItems)): ?>
                        <div class="empty-state">Chưa có thông tin món cho đơn hàng này. Hãy chọn món tại thực đơn.</div>
                    <?php else: ?>
                        <?php foreach ($orderedItems as $item): ?>
                            <?php
                            $qty = (int)($item['qty'] ?? $item['quantity'] ?? 1);
                            $unitPrice = (float)($item['unit_price'] ?? $item['price'] ?? 0);
                            $lineTotal = isset($item['item_total']) ? (float)$item['item_total'] : ($unitPrice * $qty);
                            $itemName = (string)($item['product_name'] ?? $item['name'] ?? 'Món đã đặt');
                            $sizeInfo = !empty($item['size']) ? ' (' . (string)$item['size'] . ')' : '';
                            $noteInfo = (string)($item['options_note'] ?? $item['note'] ?? '');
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

                        <?php foreach ($promoGifts as $gift): ?>
                            <div class="promo-gift-row">
                                <span><?= htmlspecialchars((string)($gift['gift_name'] ?? 'Quà ưu đãi'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span>0đ</span>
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
                    <span>Ưu đãi<?= $voucherCode !== '' ? ' &amp; Voucher ' . htmlspecialchars($voucherCode, ENT_QUOTES, 'UTF-8') : '' ?></span>
                    <span>-<?= number_format($discountAmount, 0, ',', '.') ?>đ</span>
                </div>
                <div class="summary-total-row">
                    <span>Đã thanh toán (Không tiền mặt)</span>
                    <span class="summary-total-amount"><?= number_format($finalAmount, 0, ',', '.') ?>đ</span>
                </div>

                <?php if ($paymentLocked): ?>
                    <div class="payment-locked-box">
                        Đã hoàn tất thanh toán không tiền mặt. Thao tác thanh toán lại đã được khóa cho đơn hàng này.
                    </div>
                <?php endif; ?>

                <div class="tracking-actions">
                    <a href="index.php?page=order" class="btn-primary-lg">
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

<script>
(function () {
    const orderCode = <?= json_encode($orderCode) ?>;
    let currentStatus = <?= json_encode((string)($order['status'] ?? '')) ?>;
    if (!orderCode) return;

    setInterval(function () {
        fetch('index.php?page=apiTrackingStatus&code=' + encodeURIComponent(orderCode))
            .then(r => r.json())
            .then(res => {
                if (res && res.success && res.data && res.data.status && res.data.status !== currentStatus) {
                    window.location.reload();
                }
            })
            .catch(() => {});
    }, 5000);
})();
</script>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>
