<?php
declare(strict_types=1);

$currentPage = 'home';

// Router của dự án sử dụng page, không sử dụng action.
$pageName = trim((string)($_GET['page'] ?? 'home'));

$isDetailView = (
    $pageName === 'detail'
    && isset($product)
    && is_array($product)
    && !empty($product)
);

$isFilteredView = in_array($pageName, ['filter', 'search'], true);

$searchQuery = trim((string)($_GET['keyword'] ?? $_GET['q'] ?? ''));

$promoProducts = isset($promoProducts) && is_array($promoProducts)
    ? $promoProducts
    : [];

$newProducts = isset($newProducts) && is_array($newProducts)
    ? $newProducts
    : [];

$bestsellers = isset($bestsellers) && is_array($bestsellers)
    ? $bestsellers
    : [];

$variants = isset($variants) && is_array($variants)
    ? $variants
    : [];

$promoProducts = isset($promoProducts) && is_array($promoProducts) ? $promoProducts : [];
$newProducts = isset($newProducts) && is_array($newProducts) ? $newProducts : [];
$bestsellers = isset($bestsellers) && is_array($bestsellers) ? $bestsellers : [];
$variants = isset($variants) && is_array($variants) ? $variants : [];

// Slide ảnh tĩnh cho trang chủ (không có hàm lấy danh sách slide/combo toàn cục trong ProductController)
$slides = [];
if (!$isFilteredView && !$isDetailView) {
    $slides = [
        [
            'title' => 'Ưu đãi Cà phê Muối & Bánh Ngọt mỗi sáng',
            'date'  => 'Áp dụng: 01/12/2026 – 15/12/2026',
            'image' => 'asset/images/hero-cafe.jpg',
        ],
        [
            'title' => 'Ra mắt Uji Matcha Yến Mạch Nhật Bản',
            'date'  => 'Áp dụng: 25/11/2026 – 31/12/2026',
            'image' => 'asset/images/matcha-oat.jpg',
        ],
        [
            'title' => 'Giảm giá cuối tuần Bánh Croissant & Tiramisu',
            'date'  => 'Áp dụng: Thứ 6 – Chủ Nhật hàng tuần',
            'image' => 'asset/images/tiramisu.jpg',
        ],
    ];
}

require __DIR__ . '/layouts/users/header.php';
?>
<?php
$orderContext = $_SESSION['order_context'] ?? [];

$orderType = (string)($orderContext['type'] ?? '');
$tableNumber = trim((string)($orderContext['table_number'] ?? ''));

$isDineIn = $orderType === 'dine_in';
$isTakeaway = $orderType === 'takeaway';
?>

<?php if ($isDineIn && $tableNumber !== ''): ?>
<div class="order-location-banner">
    <span class="location-icon">📍</span>
    <div class="location-content">
        <strong>CoCake xin chào!</strong>
        <span>Bạn đang gọi món tại <strong><?= htmlspecialchars($tableNumber, ENT_QUOTES, 'UTF-8') ?></strong></span>
    </div>
</div>

<?php elseif ($isTakeaway): ?>
<div class="order-location-banner takeaway-banner">
    <span class="location-icon">🛍️</span>
    <div class="location-content">
        <strong>CoCake xin chào!</strong>
        <span>Bạn đang đặt đơn hàng <strong>Mang đi (TAKE AWAY)</strong></span>
    </div>
</div>
<?php endif; ?>
<main class="page-wrapper">
    <?php if (!empty($slides)): ?>
    <!-- Image Slide Banner (Title & Applicable Dates only) -->
    <section class="hero-slider" aria-label="Slide chương trình nổi bật">
        <?php foreach ($slides as $idx => $s): ?>
        <input type="radio" name="hero-slide" id="slide-<?= $idx + 1 ?>" class="slide-radio"
            <?= $idx === 0 ? 'checked' : '' ?>>
        <?php endforeach; ?>

        <div class="slides-viewport">
            <?php foreach ($slides as $index => $slide): ?>
            <div class="slide-item slide-<?= $index + 1 ?>">
                <img src="<?= htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?>" class="slide-image">
                <div class="slide-overlay">
                    <h1 class="slide-title"><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="slide-date"><?= htmlspecialchars($slide['date'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($slides) > 1): ?>
        <div class="slider-dots" aria-label="Chọn slide">
            <?php foreach ($slides as $idx => $s): ?>
            <label for="slide-<?= $idx + 1 ?>" class="slider-dot" aria-label="Slide <?= $idx + 1 ?>"></label>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($isDetailView): ?>
    <?php
        $detailName = (string)($product['name'] ?? $product['item_name'] ?? 'Chi tiết món');
        $detailCat = (string)($product['category_name'] ?? 'Thực đơn');
        $detailDesc = trim((string)($product['description'] ?? ''));
        $detailImg = !empty($product['image']) ? (string)$product['image'] : 'asset/images/salted-coffee.jpg';
        $detailMinPrice = (float)($product['min_price'] ?? $product['price'] ?? 0);
        $detailOptions = isset($product['options_list']) && is_array($product['options_list']) ? $product['options_list'] : [];
        $detailCombos = isset($product['active_combos']) && is_array($product['active_combos']) ? $product['active_combos'] : [];
        ?>
    <div class="filter-status-bar">
        <span>Chi tiết món: <?= htmlspecialchars($detailName, ENT_QUOTES, 'UTF-8') ?></span>
        <a href="index.php" class="filter-reset-link">Quay lại trang chủ</a>
    </div>

    <section class="showcase-section" aria-labelledby="detail-heading">
        <article class="menu-row">
            <div class="menu-row-thumb">
                <img src="<?= htmlspecialchars($detailImg, ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($detailName, ENT_QUOTES, 'UTF-8') ?>" class="menu-row-img">
            </div>

            <div class="menu-row-info">
                <span class="product-category"><?= htmlspecialchars($detailCat, ENT_QUOTES, 'UTF-8') ?></span>
                <div class="menu-row-top">
                    <h1 id="detail-heading" class="menu-row-title">
                        <?= htmlspecialchars($detailName, ENT_QUOTES, 'UTF-8') ?></h1>
                    <span class="menu-row-price">Từ <?= number_format($detailMinPrice, 0, ',', '.') ?>đ</span>
                </div>

                <?php if ($detailDesc !== ''): ?>
                <p class="menu-row-desc"><?= htmlspecialchars($detailDesc, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if (!empty($variants)): ?>
                <div class="voucher-chips" aria-label="Danh sách kích cỡ">
                    <?php foreach ($variants as $variant): ?>
                    <?php
                                $vName = (string)($variant['variant_name'] ?? 'Mặc định');
                                $vFinal = (float)($variant['final_price'] ?? $variant['original_price'] ?? 0);
                                ?>
                    <span class="voucher-chip">
                        <?= htmlspecialchars($vName, ENT_QUOTES, 'UTF-8') ?> ·
                        <?= number_format($vFinal, 0, ',', '.') ?>đ
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($detailOptions)): ?>
                <div class="note-options" aria-label="Tùy chọn phục vụ">
                    <?php foreach ($detailOptions as $opt): ?>
                    <span class="note-choice"><?= htmlspecialchars((string)$opt, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="tracking-actions">
                    <a href="index.php?action=order" class="btn-primary-lg">Đến trang gọi món</a>
                    <a href="index.php" class="btn-secondary-lg">Xem thực đơn khác</a>
                </div>
            </div>

            <?php if (!empty($detailCombos)): ?>
            <?php foreach ($detailCombos as $combo): ?>
            <div class="inline-promo-bar">
                <span class="inline-promo-text">
                    <span class="inline-promo-label">Ưu đãi áp dụng:</span>
                    <?= htmlspecialchars((string)($combo['combo_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    (<?= htmlspecialchars((string)($combo['variant_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>:
                    <?= number_format((float)($combo['promo_price'] ?? 0), 0, ',', '.') ?>đ)
                </span>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </article>
    </section>
    <?php elseif ($isFilteredView): ?>
    <div class="filter-status-bar">
        <span>
            <?= $pageName === 'search'
    ? 'Kết quả tìm kiếm cho: "' . htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') . '"'
    : 'Đang lọc sản phẩm theo danh mục đã chọn' ?>#region
        </span>
        <a href="index.php" class="filter-reset-link">
            Xem tất cả
        </a>
    </div>

    <section class="showcase-section" aria-labelledby="filtered-heading">
        <div class="section-header">
            <h2 id="filtered-heading" class="section-title">Sản phẩm phù hợp</h2>
            <a href="index.php?page=order" class="section-link">
                Mua ngay
            </a>
        </div>

        <?php if (empty($newProducts)): ?>
        <div class="empty-state">Không tìm thấy sản phẩm phù hợp với yêu cầu của bạn.</div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach ($newProducts as $item): ?>
            <?php
                        $price = (float)($item['min_price'] ?? $item['price'] ?? 0);
                        $img = !empty($item['image']) ? (string)$item['image'] : 'asset/images/salted-coffee.jpg';
                        $itemId = (int)($item['id'] ?? $item['item_id'] ?? 0);
                        ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        class="product-image">
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Thực đơn'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($price, 0, ',', '.') ?>đ</span>
                        </div>
                        <a href="index.php?action=detail&id=<?= $itemId ?>" class="card-action-btn">
                            Chọn món
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php else: ?>
    <!-- Section 1: Ưu đãi (Sale Products) -->
    <section class="showcase-section" aria-labelledby="sale-heading">
        <div class="section-header">
            <h2 id="sale-heading" class="section-title">Khu vực Ưu đãi</h2>
            <a href="index.php?action=order" class="section-link">
                Mua ngay
            </a>
        </div>

        <?php if (empty($promoProducts)): ?>
        <div class="empty-state">Hiện chưa có sản phẩm giảm giá.</div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach ($promoProducts as $item): ?>
            <?php
                        $salePrice = (float)($item['min_price'] ?? $item['price'] ?? 0);
                        $origPrice = (float)($item['original_max_price'] ?? $salePrice);
                        $pct = $origPrice > $salePrice && $origPrice > 0
                            ? (int)round((($origPrice - $salePrice) / $origPrice) * 100)
                            : 0;
                        $badge = $pct > 0 ? "SALE -{$pct}%" : 'SALE';
                        $img = !empty($item['image']) ? (string)$item['image'] : 'asset/images/salted-coffee.jpg';
                        $itemId = (int)($item['id'] ?? $item['item_id'] ?? 0);
                        ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        class="product-image">
                    <span class="product-tag tag-sale"><?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Ưu đãi'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($salePrice, 0, ',', '.') ?>đ</span>
                            <?php if ($origPrice > $salePrice): ?>
                            <span class="price-original"><?= number_format($origPrice, 0, ',', '.') ?>đ</span>
                            <?php endif; ?>
                        </div>
                        <a href="index.php?action=detail&id=<?= $itemId ?>" class="card-action-btn">
                            Chọn món
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Section 2: Món mới (New Arrivals) -->
    <section class="showcase-section" aria-labelledby="new-heading">
        <div class="section-header">
            <h2 id="new-heading" class="section-title">Khu vực Món mới</h2>
            <a href="index.php?action=order" class="section-link">
                Mua ngay
            </a>
        </div>

        <?php if (empty($newProducts)): ?>
        <div class="empty-state">Chưa có món mới được cập nhật.</div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach (array_slice($newProducts, 0, 6) as $item): ?>
            <?php
                        $price = (float)($item['min_price'] ?? $item['price'] ?? 0);
                        $img = !empty($item['image']) ? (string)$item['image'] : 'asset/images/matcha-oat.jpg';
                        $itemId = (int)($item['id'] ?? $item['item_id'] ?? 0);
                        ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        class="product-image">
                    <span class="product-tag tag-new">NEW</span>
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Món mới'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($price, 0, ',', '.') ?>đ</span>
                        </div>
                        <a href="index.php?action=detail&id=<?= $itemId ?>" class="card-action-btn">
                            Chọn món
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Section 3: Bán chạy (Best Sellers) -->
    <section class="showcase-section" aria-labelledby="bestseller-heading">
        <div class="section-header">
            <h2 id="bestseller-heading" class="section-title">Khu vực Bán chạy</h2>
            <a href="index.php?action=order" class="section-link">
                Mua ngay
            </a>
        </div>

        <?php if (empty($bestsellers)): ?>
        <div class="empty-state">Chưa có dữ liệu món bán chạy.</div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach ($bestsellers as $item): ?>
            <?php
                        $price = (float)($item['min_price'] ?? $item['price'] ?? 0);
                        $img = !empty($item['image']) ? (string)$item['image'] : 'asset/images/tiramisu.jpg';
                        $itemId = (int)($item['id'] ?? $item['item_id'] ?? 0);
                        ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        class="product-image">
                    <span class="product-tag tag-bestseller">BEST SELLER</span>
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Bán chạy'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($price, 0, ',', '.') ?>đ</span>
                        </div>
                        <a href="index.php?action=detail&id=<?= $itemId ?>" class="card-action-btn">
                            Chọn món
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php
$orderContext = $_SESSION['order_context'] ?? [];

$isDineIn = ($orderContext['type'] ?? '') === 'dine_in';

$tableId = (int)($orderContext['table_id'] ?? 0);
$qrToken = (string)($orderContext['qr_token'] ?? '');
?>

    <?php if ($isDineIn && $tableId > 0 && $qrToken !== ''): ?>

    <script>
    (() => {
        'use strict';

        const tableId = <?= json_encode($tableId) ?>;
        const token = <?= json_encode($qrToken) ?>;

        const heartbeatUrl = 'index.php?page=api_table_heartbeat';

        // Mỗi tab có một connection_id riêng.
        let connId = sessionStorage.getItem('cocake_conn_id');

        if (!connId) {
            connId = crypto.randomUUID ?
                crypto.randomUUID() :
                'conn_' + Date.now() + '_' + Math.random().toString(36).slice(2);

            sessionStorage.setItem('cocake_conn_id', connId);
        }

        let sending = false;

        async function sendHeartbeat() {
            if (sending) return;

            sending = true;

            try {
                const response = await fetch(heartbeatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        table_id: tableId,
                        token: token,
                        conn_id: connId
                    }),
                    cache: 'no-store'
                });

                const result = await response.json();

                if (!response.ok || !result.ok) {
                    console.error('CoCake heartbeat thất bại:', result);
                    return;
                }

                console.log('CoCake heartbeat thành công:', {
                    table_id: tableId,
                    conn_id: connId
                });

            } catch (error) {
                console.error('Không thể gửi heartbeat:', error);
            } finally {
                sending = false;
            }
        }

        // Gửi ngay khi mở menu.
        sendHeartbeat();

        // Duy trì kết nối mỗi 8 giây.
        setInterval(sendHeartbeat, 8000);

    })();
    </script>

    <?php endif; ?>
</main>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>