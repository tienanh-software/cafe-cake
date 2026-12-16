</main>

<?php
$currentAdminPage = $currentAdminPage ?? ($_GET['page'] ?? 'admin_tables');
$isAdminRole = $isAdminRole ?? (class_exists('AdminAuthController') && AdminAuthController::isAdmin());
$isMorePage = in_array($currentAdminPage, ['admin_categories', 'admin_variants', 'admin_promos', 'admin_staff'], true);

$bottomNavClass = static function (bool $active): string {
    return $active
        ? 'flex flex-col items-center justify-center gap-1 py-2 text-brownie font-bold'
        : 'flex flex-col items-center justify-center gap-1 py-2 text-coffee hover:text-brownie font-medium transition';
};
?>

<nav class="fixed bottom-0 inset-x-0 z-30 bg-ivory/95 backdrop-blur-md border-t border-coffee/15">
    <div class="max-w-5xl mx-auto px-2 grid <?= $isAdminRole ? 'grid-cols-5' : 'grid-cols-4' ?> text-[11px]">
        <a href="index.php?page=admin_dashboard" class="<?= $bottomNavClass($currentAdminPage === 'admin_dashboard') ?>">
            <i class="fa-solid fa-chart-pie text-base <?= $currentAdminPage === 'admin_dashboard' ? 'text-caramel' : '' ?>"></i>
            <span>Thống kê</span>
        </a>
        <a href="index.php?page=admin_tables" class="<?= $bottomNavClass($currentAdminPage === 'admin_tables') ?>">
            <i class="fa-solid fa-chair text-base <?= $currentAdminPage === 'admin_tables' ? 'text-caramel' : '' ?>"></i>
            <span>Bàn</span>
        </a>
        <a href="index.php?page=admin_orders" class="<?= $bottomNavClass($currentAdminPage === 'admin_orders') ?>">
            <i class="fa-solid fa-receipt text-base <?= $currentAdminPage === 'admin_orders' ? 'text-caramel' : '' ?>"></i>
            <span>Đơn hàng</span>
        </a>
        <?php if ($isAdminRole): ?>
            <a href="index.php?page=admin_products" class="<?= $bottomNavClass($currentAdminPage === 'admin_products') ?>">
                <i class="fa-solid fa-cake-candles text-base <?= $currentAdminPage === 'admin_products' ? 'text-caramel' : '' ?>"></i>
                <span>Sản phẩm</span>
            </a>
        <?php endif; ?>
        <button type="button" onclick="openDrawer()" class="<?= $bottomNavClass($isMorePage) ?>">
            <i class="fa-solid fa-ellipsis text-base <?= $isMorePage ? 'text-caramel' : '' ?>"></i>
            <span>Khác</span>
        </button>
    </div>
</nav>

<script>
    function openDrawer() {
        document.getElementById('adminDrawer')?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeDrawer() {
        document.getElementById('adminDrawer')?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
</script>
</body>
</html>
