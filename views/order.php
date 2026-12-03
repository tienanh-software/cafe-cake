<?php
declare(strict_types=1);

$currentPage = 'order';
$orderContext = $_SESSION['order_context'] ?? [];
$currentTable = $currentTable ?? (string)($orderContext['table_number'] ?? 'Bàn 01');
$orderTypeValue = (($orderContext['type'] ?? 'Tại bàn') === 'Mang về') ? 'takeaway' : 'dine_in';
$tableIdValue = $orderTypeValue === 'dine_in' ? (int)($orderContext['table_id'] ?? 1) : '';
$customerNameDefault = 'Khách tại ' . $currentTable;

// Dữ liệu hiển thị giao diện tĩnh cho thực đơn gọi món (do OrderController không có hàm tải thực đơn / cập nhật giỏ hàng)
$categories = $categories ?? [
    ['category_id' => 1, 'category_name' => 'Cà phê'],
    ['category_id' => 2, 'category_name' => 'Trà & Matcha'],
    ['category_id' => 3, 'category_name' => 'Bánh ngọt'],
];

$menuItems = $menuItems ?? [
    [
        'id' => 1,
        'name' => 'Cà Phê Muối Kem Béo',
        'unit_price' => 45000,
        'selected_size' => 'Size S',
        'qty' => 0,
        'note' => '',
        'image' => 'asset/images/salted-coffee.jpg',
        'options_list' => ['Ít đá', 'Ít ngọt (70%)', 'Thêm kem muối'],
        'variants' => [
            ['variant_name' => 'Size S', 'final_price' => 45000],
            ['variant_name' => 'Size M', 'final_price' => 52000],
            ['variant_name' => 'Size L', 'final_price' => 59000],
        ],
    ],
    [
        'id' => 2,
        'name' => 'Uji Matcha Yến Mạch',
        'unit_price' => 65000,
        'selected_size' => 'Size S',
        'qty' => 0,
        'note' => '',
        'image' => 'asset/images/matcha-oat.jpg',
        'options_list' => ['Ít đá', 'Ít ngọt (70%)', 'Sữa yến mạch'],
        'variants' => [
            ['variant_name' => 'Size S', 'final_price' => 65000],
            ['variant_name' => 'Size M', 'final_price' => 72000],
        ],
    ],
    [
        'id' => 3,
        'name' => 'Tiramisu Cacao Cổ Điển',
        'unit_price' => 68000,
        'selected_size' => 'Phần tiêu chuẩn',
        'qty' => 0,
        'note' => '',
        'image' => 'asset/images/tiramisu.jpg',
        'options_list' => ['Bánh lạnh', 'Kèm muỗng gỗ'],
        'variants' => [
            ['variant_name' => 'Phần tiêu chuẩn', 'final_price' => 68000],
        ],
    ],
    [
        'id' => 4,
        'name' => 'Croissant Hạnh Nhân Nướng',
        'unit_price' => 54000,
        'selected_size' => '1 Chiếc',
        'qty' => 0,
        'note' => '',
        'image' => 'asset/images/almond-croissant.jpg',
        'options_list' => ['Làm ấm bánh', 'Ăn tại bàn'],
        'variants' => [
            ['variant_name' => '1 Chiếc', 'final_price' => 54000],
        ],
    ],
];

// Nếu $_SESSION['cart'] đã có món hợp lệ từ phiên làm việc, đồng bộ hiển thị để sẵn sàng POST sang OrderController::placeOrder()
$sessionCart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$selectedItems = [];
$totalQuantity = 0;
$finalTotal = 0.0;

foreach ($sessionCart as $cartItem) {
    $qty = (int)($cartItem['quantity'] ?? 0);
    $price = (float)($cartItem['price'] ?? 0);
    if ($qty <= 0) {
        continue;
    }
    $lineTotal = $price * $qty;
    $totalQuantity += $qty;
    $finalTotal += $lineTotal;
    $selectedItems[] = [
        'name'       => (string)($cartItem['name'] ?? $cartItem['item_name'] ?? 'Món đã chọn'),
        'size'       => (string)($cartItem['variant_name'] ?? $cartItem['size'] ?? ''),
        'qty'        => $qty,
        'note'       => (string)($cartItem['note'] ?? ''),
        'line_total' => $lineTotal,
    ];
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

    <!-- Category Filter Bar (Static) -->
    <nav class="filter-bar" aria-label="Lọc danh mục món">
        <span class="filter-tab active">Tất cả</span>
        <?php foreach ($categories as $cat): ?>
            <span class="filter-tab">
                <?= htmlspecialchars((string)($cat['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </span>
        <?php endforeach; ?>
        <span class="filter-tab">Đang giảm giá</span>
    </nav>

    <!-- Main Order Layout -->
    <div class="order-layout">
        <!-- Menu Items List (Static UI) -->
        <section class="menu-list" aria-label="Danh sách đồ uống và bánh ngọt">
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

                        <!-- Collapsible Size Dropdown (Static) -->
                        <details class="size-dropdown">
                            <summary class="size-trigger">
                                <?= htmlspecialchars((string)$item['selected_size'], ENT_QUOTES, 'UTF-8') ?>
                            </summary>
                            <div class="size-menu">
                                <?php foreach ($variants as $vOpt): ?>
                                    <?php
                                    $vName = (string)($vOpt['variant_name'] ?? 'Size S');
                                    $vPrice = (float)($vOpt['final_price'] ?? $baseVariantPrice);
                                    $diff = max(0, $vPrice - $baseVariantPrice);
                                    ?>
                                    <span class="size-option <?= $item['selected_size'] === $vName ? 'active' : '' ?>">
                                        <span><?= htmlspecialchars($vName, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span><?= $diff > 0 ? '+' . number_format($diff, 0, ',', '.') . 'đ' : 'Mặc định' ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </details>

                        <div class="menu-row-controls">
                            <a href="#note-modal-<?= $itemId ?>" class="note-trigger">
                                Ghi chú: <?= htmlspecialchars($noteText, ENT_QUOTES, 'UTF-8') ?>
                            </a>

                            <div class="qty-stepper" aria-label="Số lượng <?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="qty-btn" aria-label="Giảm số lượng">-</span>
                                <span class="qty-value"><?= (int)$item['qty'] ?></span>
                                <span class="qty-btn plus" aria-label="Tăng số lượng">+</span>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <!-- Order Summary & Submit Order Form (Connected to OrderController::placeOrder) -->
        <aside class="order-summary-card" aria-label="Xác nhận đơn hàng">
            <h2 class="summary-heading">Đơn tại <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="summary-items">
                <?php if (empty($selectedItems)): ?>
                    <p class="empty-cart-hint">Chưa có món nào trong giỏ hàng phiên làm việc hiện tại.</p>
                <?php else: ?>
                    <?php foreach ($selectedItems as $selected): ?>
                        <div class="summary-item">
                            <div>
                                <p class="summary-item-name">
                                    <?= (int)$selected['qty'] ?>x <?= htmlspecialchars((string)$selected['name'], ENT_QUOTES, 'UTF-8') ?><?= $selected['size'] !== '' ? ' (' . htmlspecialchars((string)$selected['size'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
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
                <?php endif; ?>
            </div>

            <!-- Voucher Box (Static) -->
            <div class="voucher-box">
                <p class="payment-label">Mã Voucher ưu đãi</p>
                <div class="voucher-form">
                    <input type="text"
                           value=""
                           placeholder="Nhập mã (CAFE10, GIAM20K)"
                           class="voucher-input"
                           aria-label="Mã Voucher ưu đãi">
                    <button type="button" class="voucher-apply-btn">Áp dụng</button>
                </div>

                <div class="voucher-chips">
                    <span class="voucher-chip">CAFE10 (-10%)</span>
                    <span class="voucher-chip">GIAM20K (-20k)</span>
                    <span class="voucher-chip">WELCOME15 (-15k)</span>
                </div>
            </div>

            <!-- Submit Order Form -> OrderController::placeOrder() -->
            <form method="POST" action="index.php?action=placeOrder" class="full-width-form">
                <input type="hidden" name="order_type" value="<?= htmlspecialchars($orderTypeValue, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($tableIdValue !== ''): ?>
                    <input type="hidden" name="table_id" value="<?= (int)$tableIdValue ?>">
                <?php endif; ?>
                <input type="hidden" name="customer_name" value="<?= htmlspecialchars($customerNameDefault, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="customer_phone" value="">
                <input type="hidden" name="note" value="">

                <div class="payment-group">
                    <p class="payment-label">Phương thức thanh toán</p>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="bank_transfer" checked>
                        <span>Chuyển khoản QR tại bàn</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cash">
                        <span>Thanh toán tiền mặt tại quầy</span>
                    </label>
                </div>

                <div class="discount-line">
                    <span>Ưu đãi + Voucher</span>
                    <span>-0đ</span>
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
                <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?> · <?= (int)$totalQuantity ?> món
            </span>
            <span class="cart-bar-total"><?= number_format((float)$finalTotal, 0, ',', '.') ?>đ</span>
        </div>

        <div class="cart-bar-actions">
            <a href="#cart-modal" class="cart-review-btn">Xem giỏ &amp; Voucher</a>
            <form method="POST" action="index.php?action=placeOrder" class="inline-form">
                <input type="hidden" name="order_type" value="<?= htmlspecialchars($orderTypeValue, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($tableIdValue !== ''): ?>
                    <input type="hidden" name="table_id" value="<?= (int)$tableIdValue ?>">
                <?php endif; ?>
                <input type="hidden" name="customer_name" value="<?= htmlspecialchars($customerNameDefault, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="customer_phone" value="">
                <input type="hidden" name="note" value="">
                <input type="hidden" name="payment_method" value="bank_transfer">
                <button type="submit" class="cart-submit-btn">Gửi đơn</button>
            </form>
        </div>
    </div>
</div>

<!-- Pure CSS :target Modal for Reviewing Cart -->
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
                                <?= (int)$selected['qty'] ?>x <?= htmlspecialchars((string)$selected['name'], ENT_QUOTES, 'UTF-8') ?><?= $selected['size'] !== '' ? ' (' . htmlspecialchars((string)$selected['size'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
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
            <?php endif; ?>
        </div>

        <div class="voucher-box">
            <p class="payment-label">Mã Voucher (Static)</p>
            <div class="voucher-form">
                <input type="text"
                       value=""
                       placeholder="Nhập mã Voucher..."
                       class="voucher-input"
                       aria-label="Mã Voucher">
                <button type="button" class="voucher-apply-btn">Áp dụng</button>
            </div>
            <div class="voucher-chips">
                <span class="voucher-chip">CAFE10 (-10%)</span>
                <span class="voucher-chip">GIAM20K (-20k)</span>
                <span class="voucher-chip">WELCOME15 (-15k)</span>
            </div>
        </div>

        <form method="POST" action="index.php?action=placeOrder" class="full-width-form">
            <input type="hidden" name="order_type" value="<?= htmlspecialchars($orderTypeValue, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($tableIdValue !== ''): ?>
                <input type="hidden" name="table_id" value="<?= (int)$tableIdValue ?>">
            <?php endif; ?>
            <input type="hidden" name="customer_name" value="<?= htmlspecialchars($customerNameDefault, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="customer_phone" value="">
            <input type="hidden" name="note" value="">

            <div class="payment-group">
                <p class="payment-label">Phương thức thanh toán</p>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="bank_transfer" checked>
                    <span>Chuyển khoản QR tại bàn</span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cash">
                    <span>Thanh toán tiền mặt tại quầy</span>
                </label>
            </div>

            <div class="discount-line">
                <span>Số tiền được giảm</span>
                <span>-0đ</span>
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

<!-- Pure CSS :target Modals for Item Notes (Static) -->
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

            <div class="full-width-form">
                <div class="note-options">
                    <?php foreach ($itemOptions as $optLabel): ?>
                        <label class="note-choice">
                            <input type="checkbox" value="<?= htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <textarea class="note-textarea" placeholder="Nhập ghi chú thêm cho quầy pha chế..."><?= htmlspecialchars((string)($item['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

                <a href="#" class="submit-order-btn">Đóng tùy chỉnh</a>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>
