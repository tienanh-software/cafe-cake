<?php
declare(strict_types=1);

if (defined('CAFE_HEADER_RENDERED')) {
    return;
}
define('CAFE_HEADER_RENDERED', true);

$currentPage = $currentPage ?? ($_GET['action'] ?? $_GET['page'] ?? 'home');
$activeCategoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$orderContext = $_SESSION['order_context'] ?? [];
$currentTable = $currentTable ?? (string)($orderContext['table_number'] ?? 'Bàn 01');
$searchQuery = trim((string)($_GET['keyword'] ?? $_GET['q'] ?? ''));

$pageTitle = $pageTitle ?? match ($currentPage) {
    'order'    => 'Thực đơn gọi món — L\'Atelier Cafe & Cake',
    'tracking' => 'Theo dõi đơn hàng — L\'Atelier Cafe & Cake',
    default    => 'L\'Atelier Cafe & Cake — Đặt món tại bàn',
};

if (!isset($categoryChips) || !is_array($categoryChips) || empty($categoryChips)) {
    $categoryChips = [
        [
            'href'   => 'index.php',
            'active' => ($currentPage === 'home' && $activeCategoryId === 0 && $searchQuery === ''),
            'label'  => 'Tất cả',
        ],
        [
            'href'   => 'index.php?action=filter&category_id=1',
            'active' => ($activeCategoryId === 1),
            'label'  => 'Cà Phê',
        ],
        [
            'href'   => 'index.php?action=filter&category_id=2',
            'active' => ($activeCategoryId === 2),
            'label'  => 'Trà & Matcha',
        ],
        [
            'href'   => 'index.php?action=filter&category_id=3',
            'active' => ($activeCategoryId === 3),
            'label'  => 'Bánh Ngọt',
        ],
    ];
}

$tableOptions = ['01', '02', '03', '04'];

if (!function_exists('cafe_render_drawer_icon')) {
    function cafe_render_drawer_icon(string $label): string {
        $normalized = function_exists('mb_strtolower')
            ? mb_strtolower(trim($label), 'UTF-8')
            : strtolower(trim($label));

        if (str_contains($normalized, 'cà phê') || str_contains($normalized, 'ca phe') || str_contains($normalized, 'coffee') || str_contains($normalized, 'phin')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg>';
        }
        if (str_contains($normalized, 'trà') || str_contains($normalized, 'tra') || str_contains($normalized, 'matcha') || str_contains($normalized, 'uống')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><path d="M6 8h12l-1.2 11a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8Z"/><path d="M5 8h14"/><path d="M12 8V3l3-1"/></svg>';
        }
        if (str_contains($normalized, 'bánh') || str_contains($normalized, 'banh') || str_contains($normalized, 'cake')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"/><path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"/><path d="M2 21h20"/><path d="M7 8v3"/><path d="M12 8v3"/><path d="M17 8v3"/><path d="M7 4h.01"/><path d="M12 4h.01"/><path d="M17 4h.01"/></svg>';
        }
        if (str_contains($normalized, 'giảm') || str_contains($normalized, 'sale') || str_contains($normalized, 'ưu đãi')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29a2.4 2.4 0 0 0 3.42 0l6.58-6.58a2.4 2.4 0 0 0 0-3.42Z"/><path d="M7 7h.01"/></svg>';
        }
        if (str_contains($normalized, 'trang chủ')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>';
        }
        if (str_contains($normalized, 'gọi món')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
        }
        if (str_contains($normalized, 'theo dõi')) {
            return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6"/><path d="M9 16h6"/></svg>';
        }

        return '<svg viewBox="0 0 24 24" class="drawer-item-svg" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>';
    }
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
            <label for="menu-drawer-toggle" class="menu-toggle-btn" title="Bộ lọc sản phẩm" aria-label="Mở bộ lọc sản phẩm">
                <svg viewBox="0 0 24 24" class="filter-funnel-icon" aria-hidden="true">
                    <line x1="4" y1="6.5" x2="20" y2="6.5"/>
                    <line x1="4" y1="12" x2="15.5" y2="12"/>
                    <line x1="4" y1="17.5" x2="20" y2="17.5"/>
                </svg>
            </label>
            <a href="index.php" class="brand-wordmark">
                <img src="assets/images/OG.png" alt="Maison Nâu Cafe & Bakery" class="brand-logo">
            </a>
        </div>

        <form action="index.php" method="GET" class="header-search-form" role="search">
            <input type="hidden" name="action" value="search">
            <input type="search"
                   name="keyword"
                   value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Tìm cà phê, trà matcha, bánh ngọt..."
                   aria-label="Tìm kiếm món ăn"
                   class="header-search-input">
            <button type="submit" class="header-search-btn">Tìm</button>
        </form>
    </div>
</header>

<label for="menu-drawer-toggle" class="filter-backdrop" aria-label="Đóng bộ lọc"></label>

<aside class="category-drawer" role="dialog" aria-modal="true" aria-label="Lọc sản phẩm theo danh mục">
    <div class="drawer-header">
        <span class="drawer-title">Bộ lọc danh mục</span>
        <label for="menu-drawer-toggle" class="drawer-close-btn" aria-label="Đóng bộ lọc">✕</label>
    </div>

    <div class="drawer-inner">
        <nav class="drawer-group" aria-label="Danh mục sản phẩm">
            <?php foreach ($categoryChips as $chip): ?>
                <?php $chipLabel = (string)($chip['label'] ?? ''); ?>
                <a href="<?= htmlspecialchars((string)($chip['href'] ?? 'index.php'), ENT_QUOTES, 'UTF-8') ?>"
                   class="drawer-filter-link <?= !empty($chip['active']) ? 'active' : '' ?>">
                    <span class="drawer-item-icon"><?= cafe_render_drawer_icon($chipLabel) ?></span>
                    <span class="drawer-item-text"><?= htmlspecialchars($chipLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="drawer-group drawer-group-secondary">
            <div class="drawer-table-header">
                <span class="drawer-label">Vị trí bàn</span>
                <span class="drawer-table-badge"><?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="drawer-table-grid" role="group" aria-label="Vị trí bàn">
                <?php foreach ($tableOptions as $tableCode): ?>
                    <?php
                    $tableLabel = 'Bàn ' . $tableCode;
                    $isCurrentTable = str_contains($currentTable, $tableLabel);
                    ?>
                    <span class="drawer-table-btn <?= $isCurrentTable ? 'active' : '' ?>">
                        <svg viewBox="0 0 24 24" class="drawer-table-svg" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span><?= htmlspecialchars($tableLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <nav class="drawer-group drawer-group-secondary" aria-label="Điều hướng nhanh">
            <span class="drawer-label">Chuyển nhanh</span>
            <a href="index.php" class="drawer-filter-link <?= $currentPage === 'home' ? 'active' : '' ?>">
                <span class="drawer-item-icon"><?= cafe_render_drawer_icon('Trang chủ') ?></span>
                <span class="drawer-item-text">Trang chủ</span>
            </a>
            <a href="index.php?action=order" class="drawer-filter-link <?= $currentPage === 'order' ? 'active' : '' ?>">
                <span class="drawer-item-icon"><?= cafe_render_drawer_icon('Gọi món') ?></span>
                <span class="drawer-item-text">Gọi món</span>
            </a>
            <a href="index.php?action=tracking" class="drawer-filter-link <?= $currentPage === 'tracking' ? 'active' : '' ?>">
                <span class="drawer-item-icon"><?= cafe_render_drawer_icon('Theo dõi đơn') ?></span>
                <span class="drawer-item-text">Theo dõi đơn</span>
            </a>
        </nav>
    </div>
</aside>
