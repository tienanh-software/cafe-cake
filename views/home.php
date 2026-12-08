<?php
    declare(strict_types=1);

    $currentPage = 'home';
    $orderContext = (
        isset($orderContext) && is_array($orderContext)
    )
        ? $orderContext
        : ($_SESSION['order_context'] ?? null);

    $orderContext = is_array($orderContext) ? $orderContext : [];
    $actionName = trim((string)($_GET['page'] ?? $_GET['action'] ?? 'home'));
    $isFilteredView = in_array($actionName, ['filter', 'search'], true);
    $searchQuery = trim((string)($_GET['keyword'] ?? $_GET['q'] ?? ''));

    $promoProducts = isset($promoProducts) && is_array($promoProducts) ? $promoProducts : [];
    $newProducts = isset($newProducts) && is_array($newProducts) ? $newProducts : [];
    $bestsellers = isset($bestsellers) && is_array($bestsellers) ? $bestsellers : [];
    $activeCombos = isset($activeCombos) && is_array($activeCombos) ? $activeCombos : [];

    // Nếu chưa có dữ liệu từ Database (hoặc DB chưa khởi tạo), hiển thị danh sách mẫu dự phòng
    if (!$isFilteredView && empty($promoProducts) && empty($newProducts) && empty($bestsellers)) {
        $promoProducts = [
            [
                'id' => 1, 'category_name' => 'Cà phê', 'name' => 'Cà Phê Muối Kem Béo',
                'min_price' => 45000, 'original_max_price' => 59000, 'max_discount' => 14000,
                'image' => 'asset/images/salted-coffee.jpg',
            ],
            [
                'id' => 5, 'category_name' => 'Bánh ngọt', 'name' => 'Basque Cheesecake Nướng',
                'min_price' => 59000, 'original_max_price' => 75000, 'max_discount' => 16000,
                'image' => 'asset/images/morning-combo.jpg',
            ],
            [
                'id' => 4, 'category_name' => 'Bánh ngọt', 'name' => 'Croissant Hạnh Nhân Nướng',
                'min_price' => 54000, 'original_max_price' => 68000, 'max_discount' => 14000,
                'image' => 'asset/images/almond-croissant.jpg',
            ],
        ];

        $newProducts = [
            [
                'id' => 2, 'category_name' => 'Trà & Matcha', 'name' => 'Uji Matcha Yến Mạch',
                'min_price' => 65000, 'image' => 'asset/images/matcha-oat.jpg',
            ],
            [
                'id' => 4, 'category_name' => 'Bánh ngọt', 'name' => 'Croissant Hạnh Nhân Nướng',
                'min_price' => 54000, 'image' => 'asset/images/almond-croissant.jpg',
            ],
            [
                'id' => 3, 'category_name' => 'Bánh ngọt', 'name' => 'Tiramisu Cacao Cổ Điển',
                'min_price' => 68000, 'image' => 'asset/images/tiramisu.jpg',
            ],
        ];

        $bestsellers = [
            [
                'id' => 1, 'category_name' => 'Cà phê', 'name' => 'Cà Phê Muối Kem Béo',
                'min_price' => 45000, 'image' => 'asset/images/salted-coffee.jpg',
            ],
            [
                'id' => 3, 'category_name' => 'Bánh ngọt', 'name' => 'Tiramisu Cacao Cổ Điển',
                'min_price' => 68000, 'image' => 'asset/images/tiramisu.jpg',
            ],
            [
                'id' => 2, 'category_name' => 'Trà & Matcha', 'name' => 'Uji Matcha Yến Mạch',
                'min_price' => 65000, 'image' => 'asset/images/matcha-oat.jpg',
            ],
        ];
    }

    // Slide ảnh chỉ hiển thị Tên & Ngày áp dụng từ $activeCombos (hoặc mặc định)
    $slides = [];
    foreach (array_slice($activeCombos, 0, 3) as $combo) {
        $start = !empty($combo['date_start']) ? date('d/m/Y', strtotime((string)$combo['date_start'])) : '';
        $end = !empty($combo['date_end']) ? date('d/m/Y', strtotime((string)$combo['date_end'])) : '';
        $dateText = ($start !== '' && $end !== '')
            ? "Áp dụng: {$start} – {$end}"
            : ($start !== '' ? "Áp dụng từ: {$start}" : 'Đang áp dụng tại quán');

        $slides[] = [
            'title' => (string)($combo['combo_name'] ?? 'Chương trình ưu đãi tại quán'),
            'date'  => $dateText,
            'image' => !empty($combo['image_url']) ? (string)$combo['image_url'] : 'asset/images/hero-cafe.jpg',
        ];
    }



    require __DIR__ . '/layouts/users/header.php';
    ?>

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

    <?php if ($isFilteredView): ?>
    <div class="filter-status-bar">
        <span>
            <?= $actionName === 'search'
                        ? 'Kết quả tìm kiếm cho: "' . htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') . '"'
                        : 'Đang lọc sản phẩm theo danh mục đã chọn' ?>
        </span>
        <a href="index.php?page=home" class="filter-reset-link">
            Xem tất cả
        </a>
    </div>

    <section class="showcase-section" aria-labelledby="filtered-heading">
        <div class="section-header">
            <h2 id="filtered-heading" class="section-title">Sản phẩm phù hợp</h2>
            <a href="index.php?page=home" class="section-link">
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
                            ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>" class="product-image">
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Thực đơn'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($price, 0, ',', '.') ?>đ</span>
                        </div>
                        <a href="index.php?page=detail&item_id=<?= (int)$item['id'] ?>" class="card-action-btn">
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
    <!-- Section 1: Ưu đãi (Sale Products - Không dùng combo box) -->
    <section class="showcase-section" aria-labelledby="sale-heading">
        <div class="section-header">
            <h2 id="sale-heading" class="section-title">Khu vực Ưu đãi</h2>
            <a href="index.php?page=home" class="section-link">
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
                            ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>" class="product-image">
                    <span class="product-tag tag-sale"><?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Ưu đãi'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($salePrice, 0, ',', '.') ?>đ</span>
                            <?php if ($origPrice > $salePrice): ?>
                            <span class="price-original"><?= number_format($origPrice, 0, ',', '.') ?>đ</span>
                            <?php endif; ?>
                        </div>
                        <a href="index.php?page=detail&item_id=<?= (int)$item['id'] ?>" class="card-action-btn">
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
            <a href="index.php?page=home" class="section-link">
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
                            ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>" class="product-image">
                    <span class="product-tag tag-new">NEW</span>
                </div>
                <div class="product-body">
                    <span
                        class="product-category"><?= htmlspecialchars((string)($item['category_name'] ?? 'Món mới'), ENT_QUOTES, 'UTF-8') ?></span>
                    <h3 class="product-name"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($price, 0, ',', '.') ?>đ</span>
                        </div>
                        <a href="index.php?page=detail&item_id=<?= (int)$item['id'] ?>" class="card-action-btn">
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
            <a href="index.php?page=home" class="section-link">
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
                            ?>
            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>" class="product-image">
                    <span class="product-tag tag-bestseller">BEST SELLER</span>
                </div>
                <div class="product-body">
                    <h3 class="product-name"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <div class="product-footer">
                        <div class="price-group">
                            <span class="price-current"><?= number_format($price, 0, ',', '.') ?>đ</span>
                        </div>
                        <a href="index.php?page=detail&item_id=<?= (int)$item['id'] ?>" class="card-action-btn">
                            Mua ngay
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

</main>

<?php
    // Chỉ theo dõi kết nối đối với khách đặt món tại bàn
    $isDineIn = ($orderContext['type'] ?? '') === 'dine_in';

    $tableId = (int)($orderContext['table_id'] ?? 0);
    $qrToken = (string)($orderContext['qr_token'] ?? '');
    ?>

<?php if ($isDineIn && $tableId > 0 && $qrToken !== ''): ?>

<script>
(() => {
    "use strict";

    const tableId = <?= json_encode($tableId) ?>;
    const token = <?= json_encode($qrToken) ?>;

    // Mỗi tab có một mã kết nối riêng
    const storageKey = `cocake_connection_${tableId}`;

    function createConnectionId() {
        if (window.crypto && typeof crypto.randomUUID === "function") {
            return crypto.randomUUID();
        }

        return "conn_" + Date.now() + "_" +
            Math.random().toString(36).substring(2, 12);
    }

    let connId = sessionStorage.getItem(storageKey);

    if (!connId) {
        connId = createConnectionId();
        sessionStorage.setItem(storageKey, connId);
    }

    // Tạo URL API theo thư mục hiện tại của index.php
    const heartbeatUrl = new URL("index.php", window.location.href);
    heartbeatUrl.searchParams.set("page", "api_table_heartbeat");

    const leaveUrl = new URL("index.php", window.location.href);
    leaveUrl.searchParams.set("page", "api_table_leave");

    const payload = {
        table_id: tableId,
        token: token,
        conn_id: connId
    };

    let heartbeatTimer = null;
    let isLeaving = false;

    // =====================================================
    // GỬI HEARTBEAT
    // =====================================================

    async function sendHeartbeat() {
        if (isLeaving) return;

        try {
            const response = await fetch(heartbeatUrl.toString(), {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                credentials: "same-origin",
                cache: "no-store",
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (!response.ok || !result.ok) {
                console.error("CoCake heartbeat thất bại:", result);
                return;
            }

            console.log("CoCake: Thiết bị đã kết nối bàn", tableId);

        } catch (error) {
            console.error("CoCake heartbeat error:", error);
        }
    }

    // Gửi ngay khi khách mở menu
    sendHeartbeat();

    // Gửi lại sau mỗi 20 giây
    heartbeatTimer = setInterval(sendHeartbeat, 20000);

    // =====================================================
    // KHÁCH ĐÓNG TAB / RỜI TRANG
    // =====================================================

    function leaveTable() {
        if (isLeaving) return;

        isLeaving = true;

        if (heartbeatTimer !== null) {
            clearInterval(heartbeatTimer);
        }

        const data = new Blob(
            [JSON.stringify(payload)], {
                type: "application/json"
            }
        );

        const sent = navigator.sendBeacon(
            leaveUrl.toString(),
            data
        );

        // sendBeacon có thể thất bại, thử fetch keepalive
        if (!sent) {
            fetch(leaveUrl.toString(), {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                credentials: "same-origin",
                keepalive: true,
                body: JSON.stringify(payload)
            }).catch(error => {
                console.error("CoCake leave error:", error);
            });
        }

        console.log("CoCake: Đã gửi yêu cầu ngắt kết nối bàn", tableId);
    }

    window.addEventListener("pagehide", leaveTable);

})();
</script>

<?php endif; ?>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>