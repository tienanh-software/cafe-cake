<?php
declare(strict_types=1);

$currentPage = 'order';
$activeCategoryId = $activeCategoryId ?? 0;
$onlySale = $onlySale ?? false;
$keyword = $keyword ?? '';
$selectedVoucher = $selectedVoucher ?? '';
$categories = $categories ?? [];
$menuItems = $menuItems ?? [];
$selectedItems = $selectedItems ?? [];
$promoGifts = $promoGifts ?? [];
$totalQuantity = $totalQuantity ?? 0;
$subtotalAmount = $subtotalAmount ?? 0.0;
$voucherResult = $voucherResult ?? ['valid' => false, 'code' => '', 'discount' => 0, 'label' => '', 'message' => ''];
$totalDiscount = $totalDiscount ?? 0.0;
$finalTotal = $finalTotal ?? 0.0;
$currentTable = $currentTable ?? 'Bàn 01';
$orderNotice = $orderNotice ?? '';

$baseOrderParams = '';
if ($activeCategoryId > 0) {
    $baseOrderParams .= '&category_id=' . (int)$activeCategoryId;
}
if ($onlySale) {
    $baseOrderParams .= '&sale=1';
}
if ($keyword !== '') {
    $baseOrderParams .= '&keyword=' . urlencode($keyword);
}


require __DIR__ . '/layouts/users/header.php';
?>

<main class="page-wrapper">
    <div class="section-header">
        <h1 class="section-title">Thực đơn gọi món — <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></h1>
        <a href="index.php?action=tracking" class="section-link">
            Theo dõi đơn
        </a>
    </div>

    <?php if ($orderNotice !== ''): ?>
        <div class="filter-status-bar">
            <span><?= htmlspecialchars($orderNotice, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <!-- Category Filter Bar -->
    <nav class="filter-bar" aria-label="Lọc danh mục món">
        <a href="index.php?action=order<?= $keyword !== '' ? '&keyword=' . urlencode($keyword) : '' ?>"
           class="filter-tab <?= ($activeCategoryId === 0 && !$onlySale) ? 'active' : '' ?>">
            Tất cả
        </a>
        <?php foreach ($categories as $cat): ?>
            <?php $cid = (int)($cat['category_id'] ?? $cat['id'] ?? 0); ?>
            <a href="index.php?action=order&category_id=<?= $cid ?><?= $keyword !== '' ? '&keyword=' . urlencode($keyword) : '' ?>"
               class="filter-tab <?= $activeCategoryId === $cid ? 'active' : '' ?>">
                <?= htmlspecialchars((string)($cat['category_name'] ?? $cat['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
        <a href="index.php?action=order&sale=1<?= $keyword !== '' ? '&keyword=' . urlencode($keyword) : '' ?>"
           class="filter-tab <?= $onlySale ? 'active' : '' ?>">
            Đang giảm giá
        </a>
    </nav>

    <!-- Main Order Layout -->
    <div class="order-layout">
        <!-- Menu Items List -->
        <section class="menu-list" aria-label="Danh sách đồ uống và bánh ngọt">
            <?php if (empty($menuItems)): ?>
                <div class="empty-state">
                    Không tìm thấy món phù hợp. <a href="index.php?action=order" class="filter-reset-link">Xem tất cả</a>
                </div>
            <?php else: ?>
                <?php foreach ($menuItems as $item): ?>
                    <?php
                    $itemId = (int)$item['id'];
                    $variants = $item['variants'] ?? [];
                    $baseVariantPrice = (float)($variants[0]['final_price'] ?? $item['unit_price'] ?? 0);
                    $unitPrice = (float)($item['unit_price'] ?? $baseVariantPrice);
                    $itemImg = !empty($item['image']) ? (string)$item['image'] : 'asset/images/salted-coffee.jpg';
                    $noteText = trim((string)($item['note'] ?? '')) !== '' ? (string)$item['note'] : 'Tùy chỉnh ghi chú';
                    ?>
                    <article class="menu-row">
                        <div class="menu-row-thumb">
                            <img src="<?= htmlspecialchars($itemImg, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>"
                                 class="menu-row-img">
                        </div>

                        <div class="menu-row-info">
                            <div class="menu-row-top">
                                <h2 class="menu-row-title"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <span class="menu-row-price"><?= number_format($unitPrice, 0, ',', '.') ?>đ</span>
                            </div>

                            <!-- Collapsible Size Dropdown (defaults to smallest size) -->
                            <details class="size-dropdown">
                                <summary class="size-trigger">
                                    <?= htmlspecialchars((string)$item['selected_size'], ENT_QUOTES, 'UTF-8') ?>
                                </summary>
                                <div class="size-menu">
                                    <?php foreach ($variants as $vIdx => $vOpt): ?>
                                        <?php
                                        $vName = (string)($vOpt['variant_name'] ?? 'Size S');
                                        $vPrice = (float)($vOpt['final_price'] ?? $baseVariantPrice);
                                        $diff = max(0, $vPrice - $baseVariantPrice);
                                        ?>
                                        <a href="index.php?action=updateCart&op=set_size&item_id=<?= $itemId ?>&size=<?= urlencode($vName) ?><?= $baseOrderParams ?>"
                                           class="size-option <?= $item['selected_size'] === $vName ? 'active' : '' ?>">
                                            <span><?= htmlspecialchars($vName, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span><?= $diff > 0 ? '+' . number_format($diff, 0, ',', '.') . 'đ' : 'Mặc định' ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </details>

                            <div class="menu-row-controls">
                                <a href="#note-modal-<?= $itemId ?>" class="note-trigger">
                                    Ghi chú: <?= htmlspecialchars($noteText, ENT_QUOTES, 'UTF-8') ?>
                                </a>

                                <div class="qty-stepper" aria-label="Số lượng <?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>">
                                    <form method="POST" action="index.php?action=updateCart" class="inline-form">
                                        <input type="hidden" name="op" value="dec">
                                        <input type="hidden" name="item_id" value="<?= $itemId ?>">
                                        <input type="hidden" name="size" value="<?= htmlspecialchars((string)$item['selected_size'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="category_id" value="<?= (int)$activeCategoryId ?>">
                                        <?php if ($onlySale): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                                        <?php if ($keyword !== ''): ?><input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                                        <button type="submit" class="qty-btn" aria-label="Giảm số lượng">-</button>
                                    </form>

                                    <span class="qty-value"><?= (int)$item['qty'] ?></span>

                                    <form method="POST" action="index.php?action=updateCart" class="inline-form">
                                        <input type="hidden" name="op" value="inc">
                                        <input type="hidden" name="item_id" value="<?= $itemId ?>">
                                        <input type="hidden" name="size" value="<?= htmlspecialchars((string)$item['selected_size'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="category_id" value="<?= (int)$activeCategoryId ?>">
                                        <?php if ($onlySale): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                                        <?php if ($keyword !== ''): ?><input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                                        <button type="submit" class="qty-btn plus" aria-label="Tăng số lượng">+</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Slim Inline Promo Bar: ONLY rendered when item has promo configured AND qty > 0 -->
                        <?php if (!empty($item['promo']) && (int)$item['qty'] > 0): ?>
                            <div class="inline-promo-bar">
                                <span class="inline-promo-text">
                                    <span class="inline-promo-label">Ưu đãi:</span>
                                    <?= htmlspecialchars((string)$item['promo']['text'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <form method="POST" action="index.php?action=updateCart" class="inline-form">
                                    <input type="hidden" name="op" value="apply_promo">
                                    <input type="hidden" name="item_id" value="<?= $itemId ?>">
                                    <input type="hidden" name="size" value="<?= htmlspecialchars((string)$item['selected_size'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="category_id" value="<?= (int)$activeCategoryId ?>">
                                    <?php if ($onlySale): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                                    <?php if ($keyword !== ''): ?><input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                                    <button type="submit" class="inline-promo-btn">
                                        <?= htmlspecialchars((string)($item['promo']['action'] ?? '+ Thêm ngay'), ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Order Summary, Voucher & Cashless Payment Box -->
        <aside class="order-summary-card" aria-label="Xác nhận đơn hàng">
            <h2 class="summary-heading">Đơn tại <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="summary-items">
                <?php if (empty($selectedItems)): ?>
                    <p class="empty-cart-hint">Chưa có món nào trong giỏ. Hãy bấm "+" để thêm món.</p>
                <?php else: ?>
                    <?php foreach ($selectedItems as $selected): ?>
                        <div class="summary-item">
                            <div>
                                <p class="summary-item-name">
                                    <?= (int)$selected['qty'] ?>x <?= htmlspecialchars((string)$selected['name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$selected['size'], ENT_QUOTES, 'UTF-8') ?>)
                                </p>
                                <?php if (!empty($selected['note'])): ?>
                                    <p class="summary-item-note">
                                        Ghi chú: <?= htmlspecialchars((string)$selected['note'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <span class="summary-item-price">
                                <?= number_format((float)$selected['line_total'], 0, ',', '.') ?>đ
                            </span>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($promoGifts as $gift): ?>
                        <div class="promo-gift-row">
                            <span><?= htmlspecialchars((string)$gift['gift_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= (float)$gift['discount_amount'] > 0 ? '-' . number_format((float)$gift['discount_amount'], 0, ',', '.') . 'đ' : '0đ' ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Voucher Box -->
            <div class="voucher-box">
                <p class="payment-label">Mã Voucher ưu đãi</p>
                <form action="index.php?action=updateCart" method="POST" class="voucher-form">
                    <input type="hidden" name="op" value="apply_voucher">
                    <input type="hidden" name="category_id" value="<?= (int)$activeCategoryId ?>">
                    <?php if ($onlySale): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                    <?php if ($keyword !== ''): ?><input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <input type="text"
                           name="voucher_code"
                           value="<?= htmlspecialchars($selectedVoucher, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Nhập mã (CAFE10, GIAM20K)"
                           class="voucher-input">
                    <button type="submit" class="voucher-apply-btn">Áp dụng</button>
                </form>

                <?php if (!empty($voucherResult['message'])): ?>
                    <span class="voucher-feedback <?= empty($voucherResult['valid']) ? 'error' : '' ?>">
                        <?= htmlspecialchars((string)$voucherResult['message'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>

                <div class="voucher-chips">
                    <a href="index.php?action=updateCart&op=apply_voucher&voucher_code=CAFE10<?= $baseOrderParams ?>"
                       class="voucher-chip <?= $selectedVoucher === 'CAFE10' ? 'active' : '' ?>">CAFE10 (-10%)</a>
                    <a href="index.php?action=updateCart&op=apply_voucher&voucher_code=GIAM20K<?= $baseOrderParams ?>"
                       class="voucher-chip <?= $selectedVoucher === 'GIAM20K' ? 'active' : '' ?>">GIAM20K (-20k)</a>
                    <a href="index.php?action=updateCart&op=apply_voucher&voucher_code=WELCOME15<?= $baseOrderParams ?>"
                       class="voucher-chip <?= $selectedVoucher === 'WELCOME15' ? 'active' : '' ?>">WELCOME15 (-15k)</a>
                </div>
            </div>

            <!-- Cashless Payment Methods Only (Submit Order Form) -->
            <form method="POST" action="index.php?action=submitOrder" class="full-width-form">
                <input type="hidden" name="voucher_code" value="<?= htmlspecialchars($selectedVoucher, ENT_QUOTES, 'UTF-8') ?>">

                <div class="payment-group">
                    <p class="payment-label">Thanh toán không tiền mặt</p>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="qr" checked>
                        <span>Chuyển khoản QR tại bàn</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="ewallet">
                        <span>Ví điện tử (MoMo / ZaloPay)</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="card">
                        <span>Thẻ ngân hàng / Apple Pay</span>
                    </label>
                </div>

                <div class="discount-line">
                    <span>Ưu đãi + Voucher</span>
                    <span>-<?= number_format((float)$totalDiscount, 0, ',', '.') ?>đ</span>
                </div>

                <div class="summary-total-row">
                    <span>Tổng thanh toán (<?= (int)$totalQuantity ?> món)</span>
                    <span class="summary-total-amount"><?= number_format((float)$finalTotal, 0, ',', '.') ?>đ</span>
                </div>

                <button type="submit" class="submit-order-btn">
                    Xác nhận thanh toán &amp; Gửi đơn
                </button>
            </form>
        </aside>
    </div>
</main>

<!-- Fixed Bottom Cart Bar -->
<div class="sticky-cart-bar" role="region" aria-label="Thanh giỏ hàng nhanh">
    <div class="sticky-cart-inner">
        <div class="cart-bar-summary">
            <span class="cart-bar-count">
                <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?> · <?= (int)$totalQuantity ?> món · Giảm <?= number_format((float)$totalDiscount, 0, ',', '.') ?>đ
            </span>
            <span class="cart-bar-total"><?= number_format((float)$finalTotal, 0, ',', '.') ?>đ</span>
        </div>

        <div class="cart-bar-actions">
            <a href="#cart-modal" class="cart-review-btn">Xem giỏ &amp; Voucher</a>
            <form method="POST" action="index.php?action=submitOrder" class="inline-form">
                <input type="hidden" name="payment_method" value="qr">
                <input type="hidden" name="voucher_code" value="<?= htmlspecialchars($selectedVoucher, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="cart-submit-btn">Gửi đơn</button>
            </form>
        </div>
    </div>
</div>

<!-- Pure CSS :target Modal for Reviewing Cart & Applying Voucher -->
<div id="cart-modal" class="modal-overlay" role="dialog" aria-labelledby="cart-modal-title">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="cart-modal-title" class="modal-title">
                Giỏ hàng — <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?>
            </h3>
            <a href="#" class="modal-close" aria-label="Đóng">✕</a>
        </div>

        <div class="summary-items">
            <?php if (empty($selectedItems)): ?>
                <p class="empty-cart-hint">Giỏ hàng hiện đang trống.</p>
            <?php else: ?>
                <?php foreach ($selectedItems as $selected): ?>
                    <div class="summary-item">
                        <div>
                            <p class="summary-item-name">
                                <?= (int)$selected['qty'] ?>x <?= htmlspecialchars((string)$selected['name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$selected['size'], ENT_QUOTES, 'UTF-8') ?>)
                            </p>
                            <?php if (!empty($selected['note'])): ?>
                                <p class="summary-item-note">
                                    <?= htmlspecialchars((string)$selected['note'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <span class="summary-item-price">
                            <?= number_format((float)$selected['line_total'], 0, ',', '.') ?>đ
                        </span>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($promoGifts as $gift): ?>
                    <div class="promo-gift-row">
                        <span><?= htmlspecialchars((string)$gift['gift_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= (float)$gift['discount_amount'] > 0 ? '-' . number_format((float)$gift['discount_amount'], 0, ',', '.') . 'đ' : '0đ' ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="voucher-box">
            <p class="payment-label">Mã Voucher</p>
            <form action="index.php?action=updateCart" method="POST" class="voucher-form">
                <input type="hidden" name="op" value="apply_voucher">
                <input type="hidden" name="from_modal" value="1">
                <input type="text"
                       name="voucher_code"
                       value="<?= htmlspecialchars($selectedVoucher, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Nhập mã Voucher..."
                       class="voucher-input">
                <button type="submit" class="voucher-apply-btn">Áp dụng</button>
            </form>
            <div class="voucher-chips">
                <a href="index.php?action=updateCart&op=apply_voucher&voucher_code=CAFE10&from_modal=1<?= $baseOrderParams ?>" class="voucher-chip <?= $selectedVoucher === 'CAFE10' ? 'active' : '' ?>">CAFE10 (-10%)</a>
                <a href="index.php?action=updateCart&op=apply_voucher&voucher_code=GIAM20K&from_modal=1<?= $baseOrderParams ?>" class="voucher-chip <?= $selectedVoucher === 'GIAM20K' ? 'active' : '' ?>">GIAM20K (-20k)</a>
                <a href="index.php?action=updateCart&op=apply_voucher&voucher_code=WELCOME15&from_modal=1<?= $baseOrderParams ?>" class="voucher-chip <?= $selectedVoucher === 'WELCOME15' ? 'active' : '' ?>">WELCOME15 (-15k)</a>
            </div>
        </div>

        <form method="POST" action="index.php?action=submitOrder" class="full-width-form">
            <input type="hidden" name="voucher_code" value="<?= htmlspecialchars($selectedVoucher, ENT_QUOTES, 'UTF-8') ?>">

            <div class="payment-group">
                <p class="payment-label">Thanh toán không tiền mặt</p>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="qr" checked>
                    <span>Chuyển khoản QR tại bàn</span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="ewallet">
                    <span>Ví điện tử (MoMo / ZaloPay)</span>
                </label>
            </div>

            <div class="discount-line">
                <span>Số tiền được giảm</span>
                <span>-<?= number_format((float)$totalDiscount, 0, ',', '.') ?>đ</span>
            </div>

            <div class="summary-total-row">
                <span>Tổng tạm tính</span>
                <span class="summary-total-amount"><?= number_format((float)$finalTotal, 0, ',', '.') ?>đ</span>
            </div>

            <button type="submit" class="submit-order-btn">
                Xác nhận thanh toán &amp; Gửi đơn
            </button>
        </form>
    </div>
</div>

<!-- Pure CSS :target Modals for Item Notes -->
<?php foreach ($menuItems as $item): ?>
    <?php
    $itemId = (int)$item['id'];
    $itemOptions = !empty($item['options_list']) ? $item['options_list'] : ['Ít đá', 'Ít ngọt (70%)', 'Sữa yến mạch', 'Làm ấm bánh'];
    ?>
    <div id="note-modal-<?= $itemId ?>" class="modal-overlay" role="dialog" aria-labelledby="note-title-<?= $itemId ?>">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="note-title-<?= $itemId ?>" class="modal-title">
                    Tùy chỉnh: <?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>
                </h3>
                <a href="#" class="modal-close" aria-label="Đóng">✕</a>
            </div>

            <form method="POST" action="index.php?action=updateCart" class="full-width-form">
                <input type="hidden" name="op" value="save_note">
                <input type="hidden" name="item_id" value="<?= $itemId ?>">
                <input type="hidden" name="category_id" value="<?= (int)$activeCategoryId ?>">
                <?php if ($onlySale): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                <?php if ($keyword !== ''): ?><input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>

                <div class="note-options">
                    <?php foreach ($itemOptions as $optLabel): ?>
                        <label class="note-choice">
                            <input type="checkbox" name="note_options[]" value="<?= htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <textarea name="custom_note" class="note-textarea" placeholder="Nhập ghi chú thêm cho quầy pha chế..."><?= htmlspecialchars((string)($item['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

                <button type="submit" class="submit-order-btn">Lưu ghi chú</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>
