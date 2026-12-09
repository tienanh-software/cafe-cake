<?php
// Xác định trang hiện tại để tô sáng nút đang chọn trên Menu
$currentAction = $_GET['action'] ?? 'adminDashboard';
$moreActions = ['adminCategories', 'adminVariants', 'adminVouchers'];
$isMoreActive = in_array($currentAction, $moreActions);
?>

<!-- 1. TOP HEADER (Cố định trên cùng) -->
<header class="sticky top-0 z-30 bg-ivory/95 backdrop-blur-md border-b border-coffee/15">
    <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
        <!-- Bên trái: Nút mở Menu + Tên thương hiệu / Tiêu đề trang -->
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" onclick="openDrawer()" aria-label="Mở menu"
                class="w-11 h-11 rounded-xl bg-cream border border-coffee/20 text-brownie flex items-center justify-center active:scale-95 transition">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
            <div class="min-w-0">
                <div class="text-xs font-bold uppercase tracking-wider text-caramel leading-none mb-1">CoCake Admin</div>
                <h1 class="text-base sm:text-lg font-bold text-brownie truncate leading-none">
                    <?= htmlspecialchars($pageHeading ?? 'Quản trị hệ thống') ?>
                </h1>
            </div>
        </div>

        <!-- Bên phải: Nút chuyển nhanh sang KDS / Tài khoản -->
        <div class="flex items-center gap-2 shrink-0">
            <a href="index.php?action=kds"
                class="h-10 px-3 rounded-xl bg-brownie/10 hover:bg-brownie/15 text-brownie text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-fire-burner text-caramel"></i>
                <span class="hidden sm:inline">Quầy Pha Chế</span>
                <span class="sm:hidden">KDS</span>
            </a>
            <a href="index.php?action=login" title="Đăng xuất"
                class="w-10 h-10 rounded-xl bg-cream border border-coffee/20 text-coffee hover:text-brownie flex items-center justify-center transition">
                <i class="fa-solid fa-right-from-bracket text-sm"></i>
            </a>
        </div>
    </div>
</header>

<!-- 2. SLIDE-OUT DRAWER MENU (Ngăn kéo chứa đầy đủ 7 chức năng Admin) -->
<div id="adminDrawer" class="fixed inset-0 z-50 hidden">
    <!-- Lớp nền mờ bấm để đóng -->
    <div onclick="closeDrawer()" class="absolute inset-0 bg-brownie/40 backdrop-blur-xs transition-opacity"></div>

    <!-- Nội dung Menu trượt -->
    <aside class="relative w-72 max-w-[82vw] h-full bg-ivory border-r border-coffee/20 shadow-2xl flex flex-col justify-between p-5 overflow-y-auto">
        <div>
            <!-- Logo đầu Menu -->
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

            <!-- Danh sách 7 Use Case Quản trị -->
            <nav class="space-y-1.5">
                <?php
                $menuItems = [
                    ['action' => 'adminDashboard',  'icon' => 'fa-chart-pie',    'label' => 'Báo cáo thống kê'],
                    ['action' => 'floorMap',        'icon' => 'fa-chair',        'label' => 'Quản lý bàn'],
                    ['action' => 'adminOrders',     'icon' => 'fa-receipt',      'label' => 'Quản lý đơn hàng'],
                    ['action' => 'adminCategories', 'icon' => 'fa-layer-group',  'label' => 'Quản lý danh mục'],
                    ['action' => 'adminProducts',   'icon' => 'fa-cake-candles', 'label' => 'Quản lý sản phẩm'],
                    ['action' => 'adminVariants',   'icon' => 'fa-sliders',      'label' => 'Quản lý biến thể'],
                    ['action' => 'adminVouchers',   'icon' => 'fa-ticket',       'label' => 'Mã khuyến mãi'],
                ];
                foreach ($menuItems as $item):
                    $active = ($currentAction === $item['action']);
                ?>
                    <a href="index.php?action=<?= $item['action'] ?>"
                        class="flex items-center gap-3 px-3.5 py-3 rounded-xl font-semibold text-sm transition <?= $active ? 'bg-brownie text-cream shadow-sm' : 'text-brownie hover:bg-cream' ?>">
                        <i class="fa-solid <?= $item['icon'] ?> w-5 text-center <?= $active ? 'text-caramel' : 'text-coffee' ?>"></i>
                        <span><?= $item['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- Chân Menu -->
        <div class="pt-4 mt-4 border-t border-coffee/15 space-y-2">
            <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-coffee hover:bg-cream transition">
                <i class="fa-solid fa-store w-5 text-center"></i>
                <span>Xem trang Khách hàng</span>
            </a>
            <a href="index.php?action=login" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-red-700 hover:bg-red-50 transition">
                <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                <span>Đăng xuất</span>
            </a>
        </div>
    </aside>
</div>

<!-- 3. BOTTOM NAVIGATION BAR (Cố định dưới đáy cho Mobile & Tablet) -->
<nav class="fixed bottom-0 inset-x-0 z-30 bg-ivory/95 backdrop-blur-md border-t border-coffee/15">
    <div class="max-w-4xl mx-auto grid grid-cols-5 h-16">
        <a href="index.php?action=adminDashboard"
            class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition <?= $currentAction === 'adminDashboard' ? 'text-brownie' : 'text-coffee/75 hover:text-brownie' ?>">
            <i class="fa-solid fa-chart-pie text-lg <?= $currentAction === 'adminDashboard' ? 'text-caramel' : '' ?>"></i>
            <span>Thống kê</span>
        </a>

        <a href="index.php?action=floorMap"
            class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition <?= $currentAction === 'floorMap' ? 'text-brownie' : 'text-coffee/75 hover:text-brownie' ?>">
            <i class="fa-solid fa-chair text-lg <?= $currentAction === 'floorMap' ? 'text-caramel' : '' ?>"></i>
            <span>Bàn</span>
        </a>

        <a href="index.php?action=adminOrders"
            class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition <?= $currentAction === 'adminOrders' ? 'text-brownie' : 'text-coffee/75 hover:text-brownie' ?>">
            <i class="fa-solid fa-receipt text-lg <?= $currentAction === 'adminOrders' ? 'text-caramel' : '' ?>"></i>
            <span>Đơn hàng</span>
        </a>

        <a href="index.php?action=adminProducts"
            class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition <?= $currentAction === 'adminProducts' ? 'text-brownie' : 'text-coffee/75 hover:text-brownie' ?>">
            <i class="fa-solid fa-cake-candles text-lg <?= $currentAction === 'adminProducts' ? 'text-caramel' : '' ?>"></i>
            <span>Sản phẩm</span>
        </a>

        <button type="button" onclick="openDrawer()"
            class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition <?= $isMoreActive ? 'text-brownie' : 'text-coffee/75 hover:text-brownie' ?>">
            <i class="fa-solid fa-ellipsis text-lg <?= $isMoreActive ? 'text-caramel' : '' ?>"></i>
            <span>Khác</span>
        </button>
    </div>
</nav>
