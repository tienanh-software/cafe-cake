<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$adminUser = $_SESSION['admin_user'] ?? [];
$currentAdminPage = $currentAdminPage ?? ($_GET['page'] ?? 'admin_tables');
$pageTitle = $pageTitle ?? 'CoCake Admin';
$pageHeading = $pageHeading ?? 'Quản trị hệ thống';
$isAdminRole = class_exists('AdminAuthController') && AdminAuthController::isAdmin();

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$navItemClass = static function (bool $active): string {
    return $active
        ? 'flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-brownie text-cream font-bold shadow-sm'
        : 'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-coffee hover:bg-cream hover:text-brownie font-semibold transition';
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars((string)$pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cream: '#F3E9DC',
                        ivory: '#FBF8F4',
                        caramel: '#C08552',
                        brownie: '#5E3023',
                        coffee: '#895737',
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="bg-cream text-brownie font-sans antialiased min-h-screen selection:bg-caramel selection:text-white">

<!-- TOP HEADER -->
<header class="sticky top-0 z-30 bg-ivory/95 backdrop-blur-md border-b border-coffee/15">
    <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" onclick="openDrawer()" aria-label="Mở menu"
                class="w-11 h-11 rounded-xl bg-cream border border-coffee/20 text-brownie flex items-center justify-center active:scale-95 transition">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
            <div class="min-w-0">
                <div class="text-xs font-bold uppercase tracking-wider text-caramel leading-none mb-1">CoCake Admin</div>
                <h1 class="text-base sm:text-lg font-bold text-brownie truncate leading-none">
                    <?= htmlspecialchars((string)$pageHeading, ENT_QUOTES, 'UTF-8') ?>
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="index.php?page=kds"
                class="h-10 px-3 rounded-xl bg-brownie/10 hover:bg-brownie/15 text-brownie text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-fire-burner text-caramel"></i>
                <span class="hidden sm:inline">Quầy Pha Chế</span>
                <span class="sm:hidden">KDS</span>
            </a>
            <a href="index.php?page=home" target="_blank" title="Xem Menu Khách"
                class="h-10 px-3 rounded-xl bg-cream border border-coffee/20 text-coffee hover:text-brownie text-xs font-semibold hidden sm:flex items-center gap-1.5 transition">
                <i class="fa-solid fa-store text-caramel"></i>
                <span>Menu Khách</span>
            </a>
            <a href="index.php?page=admin_logout" title="Đăng xuất"
                class="w-10 h-10 rounded-xl bg-cream border border-coffee/20 text-coffee hover:text-brownie flex items-center justify-center transition">
                <i class="fa-solid fa-right-from-bracket text-sm"></i>
            </a>
        </div>
    </div>
</header>

<!-- SLIDE-OUT DRAWER MENU -->
<div id="adminDrawer" class="fixed inset-0 z-50 hidden">
    <div onclick="closeDrawer()" class="absolute inset-0 bg-brownie/40 backdrop-blur-xs transition-opacity"></div>

    <aside class="relative w-72 max-w-[82vw] h-full bg-ivory border-r border-coffee/20 shadow-2xl flex flex-col justify-between p-5 overflow-y-auto">
        <div>
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-coffee/15">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-brownie text-cream flex items-center justify-center shadow-sm">
                        <i class="fa-solid fa-cake-candles text-lg text-caramel"></i>
                    </div>
                    <div>
                        <div class="font-extrabold text-brownie text-lg leading-tight">CoCake</div>
                        <div class="text-xs text-coffee font-medium">Quản lý tiệm bánh</div>
                    </div>
                </div>
                <button type="button" onclick="closeDrawer()" aria-label="Đóng menu"
                    class="w-10 h-10 rounded-xl text-coffee hover:bg-cream flex items-center justify-center">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <nav class="space-y-1.5 text-sm">
                <a href="index.php?page=admin_dashboard" class="<?= $navItemClass($currentAdminPage === 'admin_dashboard') ?>">
                    <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                    <span>Báo cáo thống kê</span>
                </a>
                <a href="index.php?page=admin_tables" class="<?= $navItemClass($currentAdminPage === 'admin_tables') ?>">
                    <i class="fa-solid fa-qrcode w-5 text-center"></i>
                    <span>Bàn &amp; Mã QR</span>
                </a>
                <a href="index.php?page=admin_orders" class="<?= $navItemClass($currentAdminPage === 'admin_orders') ?>">
                    <i class="fa-solid fa-receipt w-5 text-center"></i>
                    <span>Quản lý đơn hàng</span>
                </a>
                <a href="index.php?page=kds" class="<?= $navItemClass($currentAdminPage === 'kds') ?>">
                    <i class="fa-solid fa-fire-burner w-5 text-center"></i>
                    <span>Quầy Pha Chế (KDS)</span>
                </a>
                <?php if ($isAdminRole): ?>
                    <a href="index.php?page=admin_categories" class="<?= $navItemClass($currentAdminPage === 'admin_categories') ?>">
                        <i class="fa-solid fa-layer-group w-5 text-center"></i>
                        <span>Quản lý danh mục</span>
                    </a>
                    <a href="index.php?page=admin_products" class="<?= $navItemClass($currentAdminPage === 'admin_products') ?>">
                        <i class="fa-solid fa-cake-candles w-5 text-center"></i>
                        <span>Quản lý sản phẩm</span>
                    </a>
                    <a href="index.php?page=admin_variants" class="<?= $navItemClass($currentAdminPage === 'admin_variants') ?>">
                        <i class="fa-solid fa-sliders w-5 text-center"></i>
                        <span>Quản lý biến thể</span>
                    </a>
                    <a href="index.php?page=admin_promos" class="<?= $navItemClass($currentAdminPage === 'admin_promos') ?>">
                        <i class="fa-solid fa-ticket w-5 text-center"></i>
                        <span>Mã khuyến mãi</span>
                    </a>
                    <a href="index.php?page=admin_staff" class="<?= $navItemClass($currentAdminPage === 'admin_staff') ?>">
                        <i class="fa-solid fa-users w-5 text-center"></i>
                        <span>Nhân sự</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="pt-4 mt-6 border-t border-coffee/15 text-xs text-coffee space-y-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-user text-caramel text-base"></i>
                <div>
                    <div class="font-bold text-brownie"><?= htmlspecialchars((string)($adminUser['full_name'] ?? 'Nhân viên'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div><?= htmlspecialchars((string)($adminUser['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <a href="index.php?page=admin_logout" class="inline-flex items-center gap-1.5 text-red-700 font-semibold hover:underline">
                <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
            </a>
        </div>
    </aside>
</div>

<main class="max-w-5xl mx-auto px-4 pt-5 pb-20 space-y-6">
    <?php if ($flashSuccess !== ''): ?>
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars((string)$flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
        <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-red-600"></i>
            <span><?= htmlspecialchars((string)$flashError, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>
