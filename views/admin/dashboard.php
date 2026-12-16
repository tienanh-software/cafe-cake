<?php
declare(strict_types=1);

$pageTitle = 'Báo Cáo Thống Kê - CoCake';
$pageHeading = 'Báo cáo thống kê';
$currentAdminPage = 'admin_dashboard';
require __DIR__ . '/../layouts/admin/header.php';

$range = $range ?? 'today';
$ranges = [
    'today' => 'Hôm nay',
    '7days' => '7 ngày qua',
    'month' => 'Tháng này',
    'all'   => 'Tất cả',
];
?>

<!-- Bộ lọc thời gian (Cuộn ngang mượt trên Mobile) -->
<div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
    <?php foreach ($ranges as $key => $label):
        $active = ($range === $key);
    ?>
        <a href="index.php?page=admin_dashboard&range=<?= $key ?>"
            class="shrink-0 px-4 py-2.5 rounded-xl text-sm transition <?= $active ? 'font-bold bg-brownie text-cream shadow-sm' : 'font-semibold bg-ivory border border-coffee/20 text-coffee hover:bg-white' ?>">
            <?= $label ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- 4 Thẻ chỉ số chính (2 cột trên Mobile, 4 cột trên Tablet/Desktop) -->
<section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    <!-- Doanh thu -->
    <div class="col-span-2 sm:col-span-1 bg-brownie text-cream rounded-2xl p-4 shadow-md shadow-brownie/15 flex flex-col justify-between">
        <div class="flex items-center justify-between text-cream/80 text-xs font-semibold">
            <span>Doanh thu</span>
            <i class="fa-solid fa-coins text-caramel text-base"></i>
        </div>
        <div class="text-2xl font-extrabold tabular-nums mt-2 tracking-tight">
            <?= number_format((float)($summary['revenue'] ?? 0), 0, ',', '.') ?>đ
        </div>
        <div class="text-xs text-caramel font-semibold mt-1">
            Đơn đã hoàn thành
        </div>
    </div>

    <!-- Tổng đơn -->
    <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between">
        <div class="flex items-center justify-between text-coffee text-xs font-semibold">
            <span>Tổng đơn</span>
            <i class="fa-solid fa-receipt text-caramel"></i>
        </div>
        <div class="text-2xl font-extrabold text-brownie tabular-nums mt-2">
            <?= (int)($summary['orders'] ?? 0) ?>
        </div>
        <div class="text-xs text-coffee/80 mt-1">Tại bàn &amp; Mang về</div>
    </div>

    <!-- Trung bình / đơn -->
    <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between">
        <div class="flex items-center justify-between text-coffee text-xs font-semibold">
            <span>TB / Đơn</span>
            <i class="fa-solid fa-scale-balanced text-caramel"></i>
        </div>
        <div class="text-xl sm:text-2xl font-extrabold text-brownie tabular-nums mt-2">
            <?= number_format((float)($summary['avg_order'] ?? 0), 0, ',', '.') ?>đ
        </div>
        <div class="text-xs text-coffee/80 mt-1">Giá trị đơn trung bình</div>
    </div>

    <!-- Đơn đã hủy -->
    <div class="col-span-2 sm:col-span-1 bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between">
        <div class="flex items-center justify-between text-coffee text-xs font-semibold">
            <span>Đơn đã hủy</span>
            <i class="fa-solid fa-ban text-red-600/80"></i>
        </div>
        <div class="text-2xl font-extrabold text-red-700 tabular-nums mt-2">
            <?= (int)($summary['cancelled'] ?? 0) ?>
        </div>
        <div class="text-xs text-coffee/80 mt-1">Tỷ lệ hủy: <?= (float)($summary['cancel_rate'] ?? 0) ?>%</div>
    </div>
</section>

<!-- Món bán chạy nhất (Thanh tiến độ CSS thuần) -->
<section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-bold text-brownie flex items-center gap-2">
            <i class="fa-solid fa-fire text-caramel"></i>
            <span>Món bán chạy nhất</span>
        </h2>
        <a href="index.php?page=admin_products" class="text-xs font-bold text-caramel hover:text-brownie">
            Xem thực đơn <i class="fa-solid fa-chevron-right text-[10px]"></i>
        </a>
    </div>

    <?php if (empty($topProducts)): ?>
        <div class="py-6 text-center text-sm text-coffee">Chưa có dữ liệu món bán ra trong khoảng thời gian này.</div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($topProducts as $item): ?>
                <div>
                    <div class="flex items-center justify-between text-sm mb-1.5 gap-2">
                        <span class="font-semibold text-brownie truncate"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-xs font-bold text-coffee tabular-nums shrink-0">
                            <?= (int)$item['sold'] ?> phần &middot; <?= number_format((float)$item['revenue'], 0, ',', '.') ?>đ
                        </span>
                    </div>
                    <div class="w-full h-2.5 bg-cream rounded-full overflow-hidden">
                        <div class="h-full bg-caramel rounded-full" style="width: <?= (int)$item['percent'] ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Đơn hàng gần đây -->
<section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-bold text-brownie flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-caramel"></i>
            <span>Đơn hàng gần đây</span>
        </h2>
        <a href="index.php?page=admin_orders" class="text-xs font-bold text-caramel hover:text-brownie">
            Tất cả đơn <i class="fa-solid fa-chevron-right text-[10px]"></i>
        </a>
    </div>

    <?php if (empty($recentOrders)): ?>
        <div class="py-6 text-center text-sm text-coffee">Chưa có đơn hàng nào.</div>
    <?php else: ?>
        <div class="divide-y divide-coffee/10">
            <?php foreach ($recentOrders as $ord):
                $st = (string)($ord['status'] ?? '');
                $statusColor = $st === 'Hoàn thành' ? 'text-emerald-700' : ($st === 'Đã hủy' ? 'text-red-700' : 'text-caramel');
            ?>
                <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-brownie tabular-nums"><?= htmlspecialchars((string)$ord['order_code'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-cream text-coffee">
                                <?= htmlspecialchars((string)($ord['table_number'] ?? 'Mang về'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="text-xs text-coffee/80 mt-0.5 tabular-nums"><?= htmlspecialchars((string)$ord['created_at'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-bold text-sm text-brownie tabular-nums">
                            <?= number_format((float)$ord['total_amount'], 0, ',', '.') ?>đ
                        </div>
                        <div class="text-[11px] font-semibold <?= $statusColor ?>">
                            <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
