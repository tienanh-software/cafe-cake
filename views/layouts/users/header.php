<?php
declare(strict_types=1);

if (defined('CAFE_HEADER_RENDERED')) {
    return;
}
define('CAFE_HEADER_RENDERED', true);

$currentPage = $currentPage ?? ($_GET['action'] ?? $_GET['page'] ?? 'home');
$orderContext = $_SESSION['order_context'] ?? [];
$currentTable = $currentTable ?? (string)($orderContext['table_number'] ?? 'Bàn 01');
$searchQuery = trim((string)($_GET['keyword'] ?? $_GET['q'] ?? ''));

$pageTitle = $pageTitle ?? match ($currentPage) {
    'order'    => 'Thực đơn gọi món — COCAKE',
    'tracking' => 'Theo dõi đơn hàng — COCAKE',
    default    => 'COCAKE — Đặt món tại bàn',
};

if (!isset($categoryChips) || !is_array($categoryChips) || empty($categoryChips)) {
    $categoryChips = [
        ['href' => 'index.php', 'active' => true, 'label' => 'Tất cả'],
    ];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="views/css/user/home.css">
    <link rel="stylesheet" href="views/css/user/header.css">
    <link rel="stylesheet" href="views/css/user/footer.css">
</head>
<body>
<input type="checkbox" id="menu-drawer-toggle" class="drawer-checkbox" aria-hidden="true">

<header class="site-header">
    <div class="header-container">
        <div class="brand-group">
            <label for="menu-drawer-toggle" class="menu-toggle-btn" aria-label="Mở bộ lọc danh mục">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </label>
           <a href="<?php echo htmlspecialchars($linkBase . '?page=home', ENT_QUOTES, 'UTF-8'); ?>" class="brand-wordmark">
                <img src="assets/images/OG.png" alt="Maison Nâu Cafe & Bakery" class="brand-logo">
            </a>
        </div>

        <form action="index.php" method="GET" class="header-search-form" role="search">
            <input type="hidden" name="action" value="<?= htmlspecialchars($currentPage === 'order' ? 'order' : 'search', ENT_QUOTES, 'UTF-8') ?>">
            <input type="search"
                   name="keyword"
                   value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Tìm cà phê, trà matcha, bánh ngọt..."
                   aria-label="Tìm kiếm món ăn"
                   class="header-search-input">
            <button type="submit" class="header-search-btn">Tìm</button>
        </form>

        <div class="header-action">
            <a href="index.php?action=order" class="header-order-btn">
                Mua ngay
            </a>
        </div>
    </div>

    <!-- Category Filter Panel opened by 3-line icon (connected to ProductController::$categoryChips) -->
    <div class="category-drawer" aria-label="Lọc sản phẩm theo danh mục">
        <div class="drawer-inner">
            <div class="drawer-group">
                <span class="drawer-label">Lọc theo danh mục:</span>
                <?php foreach ($categoryChips as $chip): ?>
                    <a href="<?= htmlspecialchars((string)($chip['href'] ?? 'index.php'), ENT_QUOTES, 'UTF-8') ?>"
                       class="drawer-filter-link <?= !empty($chip['active']) ? 'active' : '' ?>">
                        <?= htmlspecialchars((string)($chip['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="drawer-group">
                <span class="drawer-label">Chuyển nhanh:</span>
                <a href="index.php" class="drawer-filter-link <?= $currentPage === 'home' ? 'active' : '' ?>">Trang chủ</a>
                <a href="index.php?action=order" class="drawer-filter-link <?= $currentPage === 'order' ? 'active' : '' ?>">Gọi món</a>
                <a href="index.php?action=tracking" class="drawer-filter-link <?= $currentPage === 'tracking' ? 'active' : '' ?>">Theo dõi đơn</a>
            </div>
        </div>
    </div>
</header>
