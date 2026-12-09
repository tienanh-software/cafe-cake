<?php
declare(strict_types=1);

if (defined('CAFE_HEADER_RENDERED')) {
    return;
}
define('CAFE_HEADER_RENDERED', true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = $currentPage ?? ($_GET['action'] ?? $_GET['page'] ?? 'home');

$orderContext = $_SESSION['order_context'] ?? [];

$currentTable = $currentTable ?? (string)($orderContext['table_number'] ?? 'Bàn 01'
);

$searchQuery = trim((string)(
    $_GET['keyword'] ?? $_GET['q'] ?? ''
));

// ==========================================
// CART SUMMARY
// ==========================================

$cart = $_SESSION['cart'] ?? [];
$cart = is_array($cart) ? $cart : [];

$cartQuantity = 0;
$cartTotal = 0;

foreach ($cart as $item) {
    if (!is_array($item)) {
        continue;
    }

    $quantity = max(0, (int)($item['quantity'] ?? 0));
    $price = max(0, (float)($item['price'] ?? 0));

    $cartQuantity += $quantity;
    $cartTotal += $price * $quantity;
}

// ==========================================
// PAGE TITLE
// ==========================================

$pageTitle = $pageTitle ?? match ($currentPage) {
    'order'    => 'Thực đơn gọi món — COCAKE',
    'tracking' => 'Theo dõi đơn hàng — COCAKE',
    'cart'     => 'Giỏ hàng — COCAKE',
    default    => 'COCAKE — Đặt món tại bàn',
};

// ==========================================
// CATEGORY CHIPS
// ==========================================

if (
    !isset($categoryChips) ||
    !is_array($categoryChips) ||
    empty($categoryChips)
) {
    $categoryChips = [
        [
            'href' => 'index.php',
            'active' => true,
            'label' => 'Tất cả'
        ],
    ];
}

function cafeHeaderEscape(mixed $value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= cafeHeaderEscape($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="views/css/user/home.css">
    <link rel="stylesheet" href="views/css/user/header.css">
    <link rel="stylesheet" href="views/css/user/footer.css">
    <style>
    /* ==========================================
   COCAKE HEADER - NEW ACTIONS
========================================== */

    .site-header {
        position: relative;
        z-index: 100;
        font-family: 'Be Vietnam Pro', sans-serif;
    }

    .header-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
    }

    .brand-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
    }

    .header-search-form {
        flex: 1;
        max-width: 520px;
    }

    .header-action {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        flex-shrink: 0;
    }

    .header-tracking-btn,
    .header-cart-btn {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 43px;
        padding: 0 16px;
        border-radius: 9px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        transition: .2s ease;
    }

    .header-tracking-btn {
        color: #805237;
        background: #f4eee9;
    }

    .header-cart-btn {
        color: white;
        background: #b76e45;
    }

    .header-tracking-btn:hover,
    .header-cart-btn:hover {
        transform: translateY(-2px);
        opacity: .9;
    }

    .header-tracking-btn.active,
    .header-cart-btn.active {
        outline: 2px solid #805237;
        outline-offset: 2px;
    }

    .header-action-icon {
        font-size: 17px;
    }

    .cart-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        min-width: 20px;
        height: 20px;
        padding: 0 5px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 20px;
        background: #dc3545;
        color: #fff;
        font-size: 11px;
        font-weight: 800;
    }

    /* ==========================================
   MOBILE HAMBURGER
========================================== */

    .drawer-checkbox {
        display: none;
    }

    .menu-toggle-btn {
        display: none;
        cursor: pointer;
        width: 38px;
        height: 38px;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 5px;
        border-radius: 8px;
        background: #f4eee9;
    }

    .hamburger-line {
        width: 19px;
        height: 2px;
        background: #805237;
        border-radius: 3px;
    }

    /* ==========================================
   MOBILE DRAWER
========================================== */

    .drawer-heading {
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }

    .drawer-heading strong {
        color: #805237;
        font-size: 15px;
    }

    .drawer-heading p {
        color: #888;
        font-size: 12px;
        margin: 6px 0 0;
    }

    @media (max-width: 768px) {

        .header-container {
            gap: 10px;
            padding: 10px 15px;
        }

        .menu-toggle-btn {
            display: flex;
        }

        .header-search-form {
            display: none;
        }

        .header-action {
            margin-left: auto;
        }

        .header-tracking-btn {
            display: none;
        }

        .header-cart-btn {
            min-height: 38px;
            padding: 0 12px;
            font-size: 12px;
        }

        .header-action-icon {
            font-size: 16px;
        }

        .category-drawer {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            width: 100%;
            background: #fff;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .12);
            z-index: 999;
        }

        .drawer-inner {
            display: flex;
            flex-direction: column;
            gap: 18px;
            padding: 20px;
        }

        .drawer-group {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .drawer-label {
            width: 100%;
            font-weight: 700;
            color: #805237;
            margin-bottom: 4px;
        }

        .drawer-filter-link {
            display: inline-flex;
            align-items: center;
            padding: 9px 13px;
            border-radius: 8px;
            background: #f8f3ef;
            color: #805237;
            font-size: 13px;
            text-decoration: none;
        }

        .drawer-filter-link.active {
            background: #b76e45;
            color: white;
        }

        #menu-drawer-toggle:checked~.site-header .category-drawer {
            display: block;
        }
    }

    @media (min-width: 769px) {
        .category-drawer {
            display: none !important;
        }
    }
    </style>
</head>

<body>

    <input type="checkbox" id="menu-drawer-toggle" class="drawer-checkbox" aria-hidden="true">

    <header class="site-header">

        <div class="header-container">

            <!-- LOGO -->
            <div class="brand-group">

                <!-- Hamburger chỉ hiện trên mobile -->
                <label for="menu-drawer-toggle" class="menu-toggle-btn" aria-label="Mở menu">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </label>

                <a href="<?= cafeHeaderEscape($linkBase ?? 'index.php') ?>" class="brand-wordmark">
                    <img src="assets/images/OG.png" alt="COCAKE Cafe & Bakery" class="brand-logo">
                </a>

            </div>

            <!-- SEARCH -->
            <form action="index.php" method="GET" class="header-search-form" role="search">

                <input type="hidden" name="action" value="<?= cafeHeaderEscape(
                    $currentPage === 'order' ? 'order' : 'search'
                ) ?>">

                <input type="search" name="keyword" value="<?= cafeHeaderEscape($searchQuery) ?>"
                    placeholder="Tìm cà phê, trà matcha, bánh ngọt..." aria-label="Tìm kiếm món ăn"
                    class="header-search-input">

                <button type="submit" class="header-search-btn">
                    Tìm
                </button>

            </form>

            <!-- DESKTOP ACTIONS -->
            <div class="header-action">

                <!-- TRACKING -->
                <a href="index.php?action=tracking"
                    class="header-tracking-btn <?= $currentPage === 'tracking' ? 'active' : '' ?>">
                    <span class="header-action-icon">📦</span>
                    <span>Theo dõi đơn</span>
                </a>

                <!-- CART -->
                <a href="index.php?page=cart" class="header-cart-btn <?= $currentPage === 'cart' ? 'active' : '' ?>">

                    <span class="header-action-icon">🛒</span>

                    <span>Giỏ hàng</span>

                    <?php if ($cartQuantity > 0): ?>
                    <span class="cart-badge" id="header-cart-count">
                        <?= $cartQuantity > 99 ? '99+' : $cartQuantity ?>
                    </span>
                    <?php endif; ?>

                </a>

            </div>

        </div>

        <!-- MOBILE MENU / CATEGORY DRAWER -->
        <div class="category-drawer">

            <div class="drawer-inner">

                <div class="drawer-heading">
                    <strong>Xin chào! Chào mừng đến COCAKE</strong>
                    <p>Chọn món ngon và tận hưởng ngày tuyệt vời nhé!</p>
                </div>

                <!-- QUICK NAVIGATION -->
                <div class="drawer-group">

                    <span class="drawer-label">Khám phá</span>

                    <a href="index.php" class="drawer-filter-link <?= $currentPage === 'home' ? 'active' : '' ?>">
                        🏠 Trang chủ
                    </a>

                    <a href="index.php?action=order"
                        class="drawer-filter-link <?= $currentPage === 'order' ? 'active' : '' ?>">
                        ☕ Gọi món
                    </a>

                    <a href="index.php?page=cart"
                        class="drawer-filter-link <?= $currentPage === 'cart' ? 'active' : '' ?>">
                        🛒 Giỏ hàng (<?= $cartQuantity ?>)
                    </a>

                    <a href="index.php?action=tracking"
                        class="drawer-filter-link <?= $currentPage === 'tracking' ? 'active' : '' ?>">
                        📦 Theo dõi đơn hàng
                    </a>

                </div>

                <!-- CATEGORY FILTER -->
                <div class="drawer-group">

                    <span class="drawer-label">Danh mục sản phẩm</span>

                    <?php foreach ($categoryChips as $chip): ?>

                    <a href="<?= cafeHeaderEscape($chip['href'] ?? 'index.php') ?>"
                        class="drawer-filter-link <?= !empty($chip['active']) ? 'active' : '' ?>">
                        <?= cafeHeaderEscape($chip['label'] ?? '') ?>
                    </a>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    </header>
</body>

</html>