<?php
$pageTitle = 'Báo Cáo Thống Kê - CoCake';
$pageHeading = 'Báo cáo thống kê';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';

// Dữ liệu mẫu PHP (Sau này Backend chỉ cần truyền biến thật từ Controller vào)
$summary = [
    'revenue'     => 4850000,
    'orders'      => 68,
    'avg_order'   => 71300,
    'cancelled'   => 2,
];

$topProducts = [
    ['name' => 'Bánh Mousse Choco Brownie', 'sold' => 34, 'revenue' => 1530000, 'percent' => 100],
    ['name' => 'Trà Sữa Caramel Muối',      'sold' => 29, 'revenue' => 1160000, 'percent' => 85],
    ['name' => 'Tiramisu Cổ Điển',          'sold' => 21, 'revenue' => 1050000, 'percent' => 62],
    ['name' => 'Cà Phê Kem Muối CoCake',    'sold' => 18, 'revenue' => 702000,  'percent' => 53],
];

$recentOrders = [
    ['code' => 'ORD-2026-068', 'type' => 'Bàn 04',   'total' => 145000, 'status' => 'Đang chuẩn bị', 'time' => '2 phút trước'],
    ['code' => 'ORD-2026-067', 'type' => 'Mang về',  'total' => 89000,  'status' => 'Hoàn thành',    'time' => '12 phút trước'],
    ['code' => 'ORD-2026-066', 'type' => 'Bàn 02',   'total' => 210000, 'status' => 'Hoàn thành',    'time' => '25 phút trước'],
];
?>

<main class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-6">

    <!-- Bộ lọc thời gian (Cuộn ngang mượt trên Mobile) -->
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <button type="button" onclick="selectRange(this, '4.850.000đ', '68')"
            class="range-btn shrink-0 px-4 py-2.5 rounded-xl text-sm font-bold bg-brownie text-cream shadow-sm transition">
            Hôm nay
        </button>
        <button type="button" onclick="selectRange(this, '31.420.000đ', '412')"
            class="range-btn shrink-0 px-4 py-2.5 rounded-xl text-sm font-semibold bg-ivory border border-coffee/20 text-coffee hover:bg-white transition">
            7 ngày qua
        </button>
        <button type="button" onclick="selectRange(this, '128.900.000đ', '1.680')"
            class="range-btn shrink-0 px-4 py-2.5 rounded-xl text-sm font-semibold bg-ivory border border-coffee/20 text-coffee hover:bg-white transition">
            Tháng này
        </button>
    </div>

    <!-- 4 Thẻ chỉ số chính (2 cột trên Mobile, 4 cột trên Tablet) -->
    <section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <!-- Doanh thu -->
        <div class="col-span-2 sm:col-span-1 bg-brownie text-cream rounded-2xl p-4 shadow-md shadow-brownie/15 flex flex-col justify-between">
            <div class="flex items-center justify-between text-cream/80 text-xs font-semibold">
                <span>Doanh thu</span>
                <i class="fa-solid fa-coins text-caramel text-base"></i>
            </div>
            <div id="statRevenue" class="text-2xl font-extrabold tabular-nums mt-2 tracking-tight">
                <?= number_format($summary['revenue'], 0, ',', '.') ?>đ
            </div>
            <div class="text-xs text-caramel font-semibold mt-1">
                <i class="fa-solid fa-arrow-trend-up mr-1"></i>+14% so với hôm qua
            </div>
        </div>

        <!-- Tổng đơn -->
        <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-coffee text-xs font-semibold">
                <span>Tổng đơn</span>
                <i class="fa-solid fa-receipt text-caramel"></i>
            </div>
            <div id="statOrders" class="text-2xl font-extrabold text-brownie tabular-nums mt-2">
                <?= $summary['orders'] ?>
            </div>
            <div class="text-xs text-coffee/80 mt-1">Tại bàn & Mang về</div>
        </div>

        <!-- Trung bình/đơn -->
        <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-coffee text-xs font-semibold">
                <span>TB / Đơn</span>
                <i class="fa-solid fa-scale-balanced text-caramel"></i>
            </div>
            <div class="text-xl sm:text-2xl font-extrabold text-brownie tabular-nums mt-2">
                <?= number_format($summary['avg_order'], 0, ',', '.') ?>đ
            </div>
            <div class="text-xs text-coffee/80 mt-1">Giá trị đơn trung bình</div>
        </div>

        <!-- Đơn hủy -->
        <div class="col-span-2 sm:col-span-1 bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-coffee text-xs font-semibold">
                <span>Đơn đã hủy</span>
                <i class="fa-solid fa-ban text-red-600/80"></i>
            </div>
            <div class="text-2xl font-extrabold text-red-700 tabular-nums mt-2">
                <?= $summary['cancelled'] ?>
            </div>
            <div class="text-xs text-coffee/80 mt-1">Tỷ lệ hủy: 2.9%</div>
        </div>
    </section>

    <!-- Món bán chạy nhất (Thanh tiến độ CSS thuần) -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-brownie flex items-center gap-2">
                <i class="fa-solid fa-fire text-caramel"></i>
                Món bán chạy nhất
            </h2>
            <a href="index.php?action=adminProducts" class="text-xs font-bold text-caramel hover:text-brownie">
                Xem thực đơn <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>

        <div class="space-y-4">
            <?php foreach ($topProducts as $item): ?>
                <div>
                    <div class="flex items-center justify-between text-sm mb-1.5 gap-2">
                        <span class="font-semibold text-brownie truncate"><?= htmlspecialchars($item['name']) ?></span>
                        <span class="text-xs font-bold text-coffee tabular-nums shrink-0">
                            <?= $item['sold'] ?> phần · <?= number_format($item['revenue'], 0, ',', '.') ?>đ
                        </span>
                    </div>
                    <div class="w-full h-2.5 bg-cream rounded-full overflow-hidden">
                        <div class="h-full bg-caramel rounded-full" style="width: <?= $item['percent'] ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Đơn hàng gần đây -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-brownie flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-caramel"></i>
                Đơn hàng gần đây
            </h2>
            <a href="index.php?action=adminOrders" class="text-xs font-bold text-caramel hover:text-brownie">
                Tất cả đơn <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>

        <div class="divide-y divide-coffee/10">
            <?php foreach ($recentOrders as $ord): ?>
                <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-brownie tabular-nums"><?= $ord['code'] ?></span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-cream text-coffee">
                                <?= $ord['type'] ?>
                            </span>
                        </div>
                        <div class="text-xs text-coffee/80 mt-0.5"><?= $ord['time'] ?></div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-bold text-sm text-brownie tabular-nums">
                            <?= number_format($ord['total'], 0, ',', '.') ?>đ
                        </div>
                        <div class="text-[11px] font-semibold <?= $ord['status'] === 'Hoàn thành' ? 'text-emerald-700' : 'text-caramel' ?>">
                            <?= $ord['status'] ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<script>
    function selectRange(btn, rev, ord) {
        document.querySelectorAll('.range-btn').forEach(el => {
            el.className = 'range-btn shrink-0 px-4 py-2.5 rounded-xl text-sm font-semibold bg-ivory border border-coffee/20 text-coffee hover:bg-white transition';
        });
        btn.className = 'range-btn shrink-0 px-4 py-2.5 rounded-xl text-sm font-bold bg-brownie text-cream shadow-sm transition';
        document.getElementById('statRevenue').textContent = rev;
        document.getElementById('statOrders').textContent = ord;
    }
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>
