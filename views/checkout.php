<?php
declare(strict_types=1);

$cart = $_SESSION['cart'] ?? [];
$error = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<?php require __DIR__ . '/layouts/users/header.php'; ?>

<?php
$checkoutItemCount = count($cart);
$checkoutTotalQty = 0;
foreach ($cart as $cartRow) {
    $checkoutTotalQty += max(0, (int)($cartRow['quantity'] ?? 0));
}
$resolvedTotalAmount = (float)($totalAmount ?? 0);
if ($resolvedTotalAmount <= 0 && !empty($cart)) {
    foreach ($cart as $cartRow) {
        $resolvedTotalAmount += max(0, (float)($cartRow['price'] ?? 0)) * max(0, (int)($cartRow['quantity'] ?? 0));
    }
}
?>

<style>
.checkout-page {
    background: #fdf9f4;
    padding: 30px 20px 64px;
    color: #2f201a;
    font-family: 'Be Vietnam Pro', Arial, Helvetica, sans-serif;
}

.checkout-container {
    max-width: 1120px;
    margin: 0 auto;
}

.checkout-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.checkout-title {
    margin: 0 0 6px;
    font-size: clamp(24px, 3vw, 30px);
    font-weight: 800;
    color: #2f201a;
    letter-spacing: -0.02em;
    line-height: 1.25;
}

.checkout-subtitle {
    margin: 0;
    font-size: 14px;
    color: #847267;
    line-height: 1.5;
}

.checkout-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 14px;
    border-radius: 10px;
    background: #f4ece4;
    color: #5b3e31;
    font-size: 13.5px;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.18s ease;
}

.checkout-back-link:hover {
    background: #eadfd4;
}

.checkout-alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    background: #fff1ee;
    border: 1px solid #f5d3cc;
    color: #a33124;
    font-size: 14px;
    font-weight: 600;
}

.checkout-empty {
    background: #ffffff;
    border: 1px solid #efe3d8;
    border-radius: 18px;
    padding: 56px 24px;
    text-align: center;
    color: #7d6c62;
    box-shadow: 0 6px 24px rgba(59, 41, 34, 0.04);
}

.checkout-empty p {
    margin: 0 0 18px;
    font-size: 16px;
}

.checkout-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.32fr) minmax(320px, 0.92fr);
    gap: 24px;
    align-items: start;
}

.checkout-card {
    background: #ffffff;
    border: 1px solid #efe3d8;
    border-radius: 18px;
    padding: 26px;
    box-shadow: 0 6px 24px rgba(59, 41, 34, 0.04);
}

.checkout-card-header {
    padding-bottom: 16px;
    margin-bottom: 20px;
    border-bottom: 1px solid #f0e4da;
}

.checkout-card-header--split {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
}

.checkout-card-title {
    margin: 0;
    font-size: 19px;
    font-weight: 800;
    color: #2f201a;
}

.checkout-card-desc {
    margin: 5px 0 0;
    font-size: 13.5px;
    color: #847267;
    line-height: 1.5;
}

.checkout-item-count {
    font-size: 13px;
    font-weight: 600;
    color: #847267;
    white-space: nowrap;
}

/* Order Type & Table Badges */
.order-meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 20px;
}

.order-meta-badge {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    background: #fcf4ec;
    border: 1px solid #f0dfd1;
    border-radius: 14px;
}

.order-meta-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #f5e6d8;
    color: #965132;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.order-meta-icon svg {
    width: 18px;
    height: 18px;
}

.order-meta-text {
    min-width: 0;
}

.order-meta-label {
    display: block;
    font-size: 12px;
    font-weight: 500;
    color: #8c7669;
    margin-bottom: 2px;
}

.order-meta-value {
    display: block;
    font-size: 15px;
    font-weight: 700;
    color: #2f201a;
    line-height: 1.3;
}

/* Form Controls */
.checkout-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 16px;
}

.checkout-field {
    margin-bottom: 16px;
}

.checkout-form-row .checkout-field {
    margin-bottom: 0;
}

.checkout-label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #4a372e;
    margin-bottom: 7px;
}

.checkout-input,
.checkout-textarea {
    width: 100%;
    padding: 11px 14px;
    background: #ffffff;
    border: 1px solid #e6d8cc;
    border-radius: 11px;
    font-family: inherit;
    font-size: 14px;
    color: #2f201a;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}

.checkout-input {
    height: 44px;
}

.checkout-textarea {
    min-height: 92px;
    resize: vertical;
    line-height: 1.5;
}

.checkout-input::placeholder,
.checkout-textarea::placeholder {
    color: #a6958a;
}

.checkout-input:focus,
.checkout-textarea:focus {
    border-color: #965132;
    box-shadow: 0 0 0 3px rgba(150, 81, 50, 0.1);
}

/* Payment Method Radio Cards */
.payment-section {
    padding-top: 18px;
    margin-top: 18px;
    border-top: 1px solid #f0e4da;
}

.payment-cards-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}

.payment-card {
    position: relative;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 13px 12px;
    border: 1.5px solid #e7d9ce;
    border-radius: 12px;
    background: #ffffff;
    cursor: pointer;
    transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
}

.payment-card:hover {
    border-color: #c8a894;
}

.payment-card:has(input:checked),
.payment-card.is-selected {
    border-color: #965132;
    background: #faf2ea;
    box-shadow: 0 2px 10px rgba(150, 81, 50, 0.08);
}

.payment-card input[type="radio"] {
    appearance: none;
    -webkit-appearance: none;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 1.5px solid #bfa99b;
    background: #ffffff;
    margin: 0;
    flex-shrink: 0;
    display: inline-grid;
    place-content: center;
    transition: border-color 0.16s ease;
}

.payment-card input[type="radio"]::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    transform: scale(0);
    background: #965132;
    transition: transform 0.15s ease;
}

.payment-card input[type="radio"]:checked {
    border-color: #965132;
}

.payment-card input[type="radio"]:checked::before {
    transform: scale(1);
}

.payment-card-icon {
    width: 18px;
    height: 18px;
    color: #7c5440;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.payment-card-icon svg {
    width: 17px;
    height: 17px;
}

.payment-card-label {
    font-size: 13.5px;
    font-weight: 700;
    color: #2f201a;
    line-height: 1.25;
}

/* Right Column: Selected Items */
.checkout-right {
    position: sticky;
    top: 86px;
}

.checkout-items-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-bottom: 18px;
    border-bottom: 1px solid #f0e4da;
}

.checkout-item-row {
    display: flex;
    align-items: center;
    gap: 14px;
}

.checkout-item-thumb {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    overflow: hidden;
    background: #f3e9df;
    border: 1px solid #eadcd0;
    flex-shrink: 0;
}

.checkout-item-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.checkout-thumb-fallback {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #a18b7c;
    font-size: 24px;
    background: #f3e9df;
}

.checkout-item-info {
    flex: 1;
    min-width: 0;
}

.checkout-item-name {
    margin: 0 0 4px;
    font-size: 14.5px;
    font-weight: 700;
    color: #2f201a;
    line-height: 1.35;
}

.checkout-item-qty {
    margin: 0;
    font-size: 13px;
    color: #847267;
}

.checkout-item-price {
    font-size: 14.5px;
    font-weight: 700;
    color: #2f201a;
    white-space: nowrap;
}

/* Voucher Box */
.voucher-box {
    padding: 18px 0;
    border-bottom: 1px solid #f0e4da;
}

.voucher-input-group {
    display: flex;
    gap: 8px;
    align-items: center;
}

.voucher-input-group .checkout-input {
    flex: 1;
    min-width: 0;
}

.voucher-apply-btn {
    height: 44px;
    padding: 0 18px;
    border-radius: 11px;
    border: 1px solid #e6d5c5;
    background: #f6ebe0;
    color: #4b352a;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background-color 0.18s ease, border-color 0.18s ease;
}

.voucher-apply-btn:hover {
    background: #ecddd0;
    border-color: #d8c0ad;
}

.voucher-feedback {
    display: block;
    margin-top: 6px;
    font-size: 12.5px;
    font-weight: 500;
}

/* Totals & Submit Button */
.checkout-totals {
    padding-top: 16px;
}

.checkout-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 14.5px;
    color: #7c6b61;
}

.checkout-total-row strong {
    color: #2f201a;
    font-weight: 700;
}

.checkout-discount-row {
    color: #16a34a;
}

.checkout-discount-row strong {
    color: #16a34a;
}

.checkout-final-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding-top: 14px;
    margin-top: 14px;
    margin-bottom: 20px;
    border-top: 1px solid #f0e4da;
    font-size: 16px;
    font-weight: 800;
    color: #2f201a;
}

.checkout-final-amount {
    font-size: 22px;
    font-weight: 800;
    color: #965132;
}

.checkout-submit-btn {
    width: 100%;
    min-height: 48px;
    padding: 13px 18px;
    border: none;
    border-radius: 12px;
    background: #965132;
    color: #ffffff;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    cursor: pointer;
    transition: background-color 0.18s ease, transform 0.15s ease;
}

.checkout-submit-btn:hover {
    background: #7d4227;
    transform: translateY(-1px);
}

.checkout-submit-btn svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

@media (max-width: 960px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }

    .checkout-right {
        position: static;
    }
}

@media (max-width: 640px) {
    .checkout-page {
        padding: 20px 14px 48px;
    }

    .checkout-card {
        padding: 20px 16px;
    }

    .order-meta-grid,
    .checkout-form-row,
    .payment-cards-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="checkout-page">
    <div class="checkout-container">
        <div class="checkout-header">
            <div>
                <h1 class="checkout-title">Xác nhận đơn hàng</h1>
                <p class="checkout-subtitle">
                    Điền thông tin nhận đơn, chọn phương thức thanh toán và hoàn tất đặt món.
                </p>
            </div>
            <a href="index.php" class="checkout-back-link">← Tiếp tục chọn món</a>
        </div>

        <?php if ($error !== ''): ?>
        <div class="checkout-alert">
            <?= e($error) ?>
        </div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>
        <div class="checkout-empty">
            <p>Giỏ hàng của bạn đang trống.</p>
            <a href="index.php" class="checkout-back-link">Quay lại thực đơn</a>
        </div>
        <?php else: ?>

        <form action="index.php?page=placeOrder" method="POST" class="checkout-layout">
            <!-- Left Column: Order & Customer Info -->
            <section class="checkout-card checkout-left">
                <div class="checkout-card-header">
                    <h2 class="checkout-card-title">Thông tin nhận đơn</h2>
                    <p class="checkout-card-desc">
                        Xác nhận vị trí bàn và thông tin liên hệ khi cần thiết.
                    </p>
                </div>

                <div class="order-meta-grid">
                    <div class="order-meta-badge">
                        <span class="order-meta-icon" aria-hidden="true">
                            <?php if (($orderType ?? '') === 'takeaway'): ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                <path d="M16 10a4 4 0 0 1-8 0"></path>
                            </svg>
                            <?php else: ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path>
                                <path d="M7 2v20"></path>
                                <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path>
                            </svg>
                            <?php endif; ?>
                        </span>
                        <div class="order-meta-text">
                            <span class="order-meta-label">Loại đơn</span>
                            <strong class="order-meta-value">
                                <?= ($orderType ?? '') === 'takeaway' ? 'Mang đi' : 'Dùng tại bàn' ?>
                            </strong>
                        </div>
                    </div>

                    <div class="order-meta-badge">
                        <span class="order-meta-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 10h16"></path>
                                <path d="M6 10v8"></path>
                                <path d="M18 10v8"></path>
                                <path d="M3 10l2-4h14l2 4"></path>
                            </svg>
                        </span>
                        <div class="order-meta-text">
                            <span class="order-meta-label">Mã bàn</span>
                            <strong class="order-meta-value">
                                <?= ($tableNumber ?? '') !== '' ? e($tableNumber) : 'Chưa chọn bàn' ?>
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="checkout-form-row">
                    <div class="checkout-field">
                        <label for="customer_name" class="checkout-label">Tên khách hàng (không bắt buộc)</label>
                        <input type="text" id="customer_name" name="customer_name" maxlength="100"
                            class="checkout-input" placeholder="Nhập tên của bạn">
                    </div>

                    <div class="checkout-field">
                        <label for="customer_phone" class="checkout-label">Số điện thoại (không bắt buộc)</label>
                        <input type="tel" id="customer_phone" name="customer_phone" maxlength="20"
                            class="checkout-input" placeholder="Nhập số điện thoại">
                    </div>
                </div>

                <div class="checkout-field">
                    <label for="note" class="checkout-label">Ghi chú đơn hàng</label>
                    <textarea id="note" name="note" rows="3" maxlength="500"
                        class="checkout-textarea" placeholder="Ví dụ: Ít đá, ít đường..."></textarea>
                </div>

                <div class="payment-section">
                    <label class="checkout-label">Phương thức thanh toán</label>
                    <div class="payment-cards-grid" role="radiogroup" aria-label="Phương thức thanh toán">
                        <?php if (!empty($paymentMethods)): ?>
                            <?php foreach ($paymentMethods as $pmIndex => $pm): ?>
                            <?php
                                $pmName = (string)($pm['Name'] ?? '');
                                $pmLower = mb_strtolower($pmName, 'UTF-8');
                                $isQr = str_contains($pmLower, 'qr') || str_contains($pmLower, 'chuyển khoản') || str_contains($pmLower, 'ngân hàng');
                                $isWallet = str_contains($pmLower, 'ví') || str_contains($pmLower, 'momo') || str_contains($pmLower, 'zalo') || str_contains($pmLower, 'wallet');
                            ?>
                            <label class="payment-card <?= $pmIndex === 0 ? 'is-selected' : '' ?>">
                                <input type="radio" name="payment_method" value="<?= (int)$pm['PAYMENT_ID'] ?>"
                                    <?= $pmIndex === 0 ? 'checked' : '' ?> required>
                                <span class="payment-card-icon" aria-hidden="true">
                                    <?php if ($isQr): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="3" width="7" height="7"></rect>
                                        <rect x="3" y="14" width="7" height="7"></rect>
                                        <path d="M14 14h3v3h-3z"></path>
                                        <path d="M17 17h4v4h-4z"></path>
                                    </svg>
                                    <?php elseif ($isWallet): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path>
                                        <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>
                                    </svg>
                                    <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                        <circle cx="12" cy="12" r="2"></circle>
                                        <path d="M6 12h.01M18 12h.01"></path>
                                    </svg>
                                    <?php endif; ?>
                                </span>
                                <span class="payment-card-label"><?= e($pmName) ?></span>
                            </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <label class="payment-card is-selected">
                                <input type="radio" name="payment_method" value="cash" checked required>
                                <span class="payment-card-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                        <circle cx="12" cy="12" r="2"></circle>
                                        <path d="M6 12h.01M18 12h.01"></path>
                                    </svg>
                                </span>
                                <span class="payment-card-label">Tiền mặt</span>
                            </label>

                            <label class="payment-card">
                                <input type="radio" name="payment_method" value="bank_transfer" required>
                                <span class="payment-card-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="3" width="7" height="7"></rect>
                                        <rect x="3" y="14" width="7" height="7"></rect>
                                        <path d="M14 14h3v3h-3z"></path>
                                        <path d="M17 17h4v4h-4z"></path>
                                    </svg>
                                </span>
                                <span class="payment-card-label">Chuyển khoản QR</span>
                            </label>

                            <label class="payment-card">
                                <input type="radio" name="payment_method" value="e_wallet" required>
                                <span class="payment-card-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path>
                                        <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>
                                    </svg>
                                </span>
                                <span class="payment-card-label">Ví điện tử</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Right Column: Selected Items & Summary -->
            <aside class="checkout-card checkout-right">
                <div class="checkout-card-header checkout-card-header--split">
                    <h2 class="checkout-card-title">Món đã chọn</h2>
                    <span class="checkout-item-count">
                        <?= $checkoutItemCount ?> món (SL: <?= $checkoutTotalQty ?>)
                    </span>
                </div>

                <div class="checkout-items-list">
                    <?php foreach ($cart as $item): ?>
                    <?php
                        $name = $item['name'] ?? $item['variant_name'] ?? 'Sản phẩm';
                        $quantity = (int) ($item['quantity'] ?? 0);
                        $price = (float) ($item['price'] ?? 0);
                        $image = $item['image'] ?? 'asset/images/salted-coffee.jpg';
                    ?>
                    <article class="checkout-item-row">
                        <div class="checkout-item-thumb">
                            <?php if ($image !== ''): ?>
                            <img src="<?= e($image) ?>" alt="<?= e($name) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="checkout-thumb-fallback" style="display:none;">☕</div>
                            <?php else: ?>
                            <div class="checkout-thumb-fallback">☕</div>
                            <?php endif; ?>
                        </div>

                        <div class="checkout-item-info">
                            <h3 class="checkout-item-name"><?= e($name) ?></h3>
                            <p class="checkout-item-qty">Số lượng: <?= $quantity ?></p>
                        </div>

                        <strong class="checkout-item-price">
                            <?= number_format($price * $quantity, 0, ',', '.') ?>đ
                        </strong>
                    </article>
                    <?php endforeach; ?>
                </div>

                <div class="voucher-box">
                    <label for="voucher_code" class="checkout-label">Mã giảm giá (Voucher - không bắt buộc)</label>
                    <div class="voucher-input-group">
                        <input type="text" id="voucher_code" name="voucher_code" maxlength="50"
                            class="checkout-input" placeholder="VD: CHAOBANMOI">
                        <button type="button" id="btn-check-voucher" class="voucher-apply-btn">Áp dụng</button>
                    </div>
                    <small id="voucher-feedback" class="voucher-feedback"></small>
                </div>

                <div class="checkout-totals">
                    <div class="checkout-total-row">
                        <span>Tạm tính</span>
                        <strong id="checkout-subtotal" data-subtotal="<?= $resolvedTotalAmount ?>">
                            <?= number_format($resolvedTotalAmount, 0, ',', '.') ?>đ
                        </strong>
                    </div>

                    <div id="checkout-discount-row" class="checkout-total-row checkout-discount-row" style="display:none;">
                        <span>Giảm giá voucher</span>
                        <strong id="checkout-discount-val">-0đ</strong>
                    </div>

                    <div class="checkout-final-row">
                        <span>Thành tiền dự kiến</span>
                        <strong id="checkout-final" class="checkout-final-amount">
                            <?= number_format($resolvedTotalAmount, 0, ',', '.') ?>đ
                        </strong>
                    </div>

                    <button type="submit" class="checkout-submit-btn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                        Xác nhận đặt hàng
                    </button>
                </div>
            </aside>
        </form>

        <script>
        (function () {
            // Sync payment card highlight state
            const paymentRadios = document.querySelectorAll('.payment-card input[type="radio"]');
            function syncPaymentHighlight() {
                paymentRadios.forEach(function (radio) {
                    const card = radio.closest('.payment-card');
                    if (card) {
                        card.classList.toggle('is-selected', radio.checked);
                    }
                });
            }
            paymentRadios.forEach(function (radio) {
                radio.addEventListener('change', syncPaymentHighlight);
            });
            syncPaymentHighlight();

            // Carry over kitchen note draft from cart page if present
            const noteField = document.getElementById('note');
            if (noteField && noteField.value.trim() === '') {
                try {
                    const savedNote = sessionStorage.getItem('cocake_cart_kitchen_note');
                    if (savedNote) {
                        noteField.value = savedNote;
                    }
                } catch (e) {}
            }

            // Existing voucher check logic
            const btn = document.getElementById('btn-check-voucher');
            const input = document.getElementById('voucher_code');
            const feedback = document.getElementById('voucher-feedback');
            const discRow = document.getElementById('checkout-discount-row');
            const discVal = document.getElementById('checkout-discount-val');
            const finalEl = document.getElementById('checkout-final');
            const subtotalEl = document.getElementById('checkout-subtotal');
            if (!btn || !input) return;

            btn.addEventListener('click', function () {
                const code = input.value.trim();
                if (!code) {
                    feedback.textContent = 'Vui lòng nhập mã voucher.';
                    feedback.style.color = '#dc2626';
                    return;
                }
                fetch('index.php?page=api_check_voucher&code=' + encodeURIComponent(code))
                    .then(r => r.json())
                    .then(res => {
                        if (res.ok) {
                            feedback.textContent = res.message;
                            feedback.style.color = '#16a34a';
                            discRow.style.display = 'flex';
                            discVal.textContent = '-' + Number(res.discount_amount).toLocaleString('vi-VN') + 'đ';
                            finalEl.textContent = Number(res.final_amount).toLocaleString('vi-VN') + 'đ';
                        } else {
                            feedback.textContent = res.message;
                            feedback.style.color = '#dc2626';
                            discRow.style.display = 'none';
                            const sub = Number(subtotalEl.dataset.subtotal || 0);
                            finalEl.textContent = sub.toLocaleString('vi-VN') + 'đ';
                        }
                    })
                    .catch(() => {
                        feedback.textContent = 'Không thể kiểm tra mã lúc này.';
                        feedback.style.color = '#dc2626';
                    });
            });
        })();
        </script>
        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>