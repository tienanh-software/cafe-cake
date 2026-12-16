<?php
declare(strict_types=1);

$pageTitle = 'Quản Lý Đơn Hàng - CoCake';
$pageHeading = 'Quản lý đơn hàng';
$currentAdminPage = 'admin_orders';
require __DIR__ . '/../layouts/admin/header.php';

$statusFilter = trim((string)($_GET['status'] ?? ''));
$initialTab = $statusFilter !== '' ? $statusFilter : 'Chờ xử lý';

$counts = [
    'all' => count($orders),
    'Chờ xử lý' => 0,
    'Đang chuẩn bị' => 0,
    'Đã xong món' => 0,
    'Hoàn thành' => 0,
    'Đã hủy' => 0,
];
foreach ($orders as $o) {
    $st = (string)($o['status'] ?? '');
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}
?>

<!-- 1. PHÂN TẦNG TAB 2 LỚP (Tầng Hành Động & Tầng Lưu Trữ) -->
<section class="bg-ivory border border-coffee/15 rounded-2xl p-3 space-y-3 shadow-xs">
    <!-- Tầng 1: Cần xử lý ngay -->
    <div>
        <div class="flex items-center justify-between px-1 mb-2">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-brownie flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-caramel animate-pulse"></span>
                Cần xử lý ngay
            </span>
            <span class="text-[11px] font-semibold text-coffee">Sắp xếp: Mới nhất</span>
        </div>
        <div class="grid grid-cols-2 gap-2.5">
            <button type="button" data-tab="Chờ xử lý" onclick="switchOrderTab('Chờ xử lý')"
                class="lifecycle-tab py-3 px-4 rounded-xl font-bold text-sm sm:text-base flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition">
                <i class="fa-solid fa-bell text-caramel"></i>
                <span>Chờ xác nhận</span>
                <span class="tab-badge px-2.5 py-0.5 rounded-full text-xs bg-caramel text-white tabular-nums"><?= $counts['Chờ xử lý'] ?></span>
            </button>
            <button type="button" data-tab="Đang chuẩn bị" onclick="switchOrderTab('Đang chuẩn bị')"
                class="lifecycle-tab py-3 px-4 rounded-xl font-semibold text-sm sm:text-base flex items-center justify-center gap-2 bg-cream/70 text-coffee hover:bg-cream transition">
                <i class="fa-solid fa-fire-burner"></i>
                <span>Đang chuẩn bị</span>
                <span class="tab-badge px-2.5 py-0.5 rounded-full text-xs bg-coffee/15 text-brownie tabular-nums"><?= $counts['Đang chuẩn bị'] ?></span>
            </button>
        </div>
    </div>

    <!-- Tầng 2: Lưu trữ & Giám sát -->
    <div class="pt-2.5 border-t border-coffee/10">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <span class="text-[11px] font-bold uppercase tracking-wider text-coffee/75 shrink-0 pr-1">Lưu trữ:</span>
            <button type="button" data-tab="all" onclick="switchOrderTab('all')"
                class="lifecycle-tab shrink-0 h-10 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                Tất cả (<?= $counts['all'] ?>)
            </button>
            <button type="button" data-tab="Đã xong món" onclick="switchOrderTab('Đã xong món')"
                class="lifecycle-tab shrink-0 h-10 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                Đã xong món (<?= $counts['Đã xong món'] ?>)
            </button>
            <button type="button" data-tab="Hoàn thành" onclick="switchOrderTab('Hoàn thành')"
                class="lifecycle-tab shrink-0 h-10 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                Hoàn thành (<?= $counts['Hoàn thành'] ?>)
            </button>
            <button type="button" data-tab="Đã hủy" onclick="switchOrderTab('Đã hủy')"
                class="lifecycle-tab shrink-0 h-10 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                Đã hủy (<?= $counts['Đã hủy'] ?>)
            </button>
        </div>
    </div>
</section>

<!-- 2. TÌM KIẾM & LỌC ƯU TIÊN THANH TOÁN -->
<section class="flex flex-col sm:flex-row gap-2.5">
    <div class="relative flex-1">
        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
            <i class="fa-solid fa-magnifying-glass"></i>
        </span>
        <input type="text" id="orderSearch" oninput="filterOrders()" placeholder="Tìm mã đơn, tên khách hoặc số bàn..."
            class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-sm sm:text-base focus:outline-none focus:border-caramel">
    </div>

    <button type="button" id="unpaidFilterBtn" onclick="toggleUnpaidFilter()"
        class="py-3 px-5 rounded-xl bg-ivory border border-coffee/20 text-coffee text-sm font-bold flex items-center justify-center gap-2 shrink-0 hover:bg-cream/60 transition">
        <i class="fa-solid fa-wallet text-caramel"></i>
        <span>Chờ xác nhận tiền</span>
    </button>
</section>

<!-- 3A. GIAO DIỆN MOBILE (< 768px): DẠNG THẺ -->
<section class="md:hidden space-y-3">
    <?php if (empty($orders)): ?>
        <div class="bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">Chưa có đơn hàng nào.</div>
    <?php else: ?>
        <?php foreach ($orders as $ord):
            $oid = (int)$ord['order_id'];
            $st = (string)($ord['status'] ?? '');
            $paySt = (string)($ord['payment_status'] ?? 'Chưa thanh toán');
            $payMethod = (string)($ord['payment_method_name'] ?? 'Tiền mặt');
            $tableLabel = (string)($ord['table_number'] ?? 'Mang về');
            $items = $orderItemsByOrder[$oid] ?? [];
            $firstItem = $items[0] ?? null;
            $otherCount = max(0, count($items) - 1);
            $orderCode = (string)$ord['order_code'];
            $searchText = mb_strtolower($orderCode . ' ' . $tableLabel . ' ' . (string)$ord['order_type'], 'UTF-8');
            $orderPayload = htmlspecialchars(json_encode([
                'order_id' => $oid,
                'order_code' => $orderCode,
                'table_label' => $tableLabel,
                'order_type' => (string)$ord['order_type'],
                'status' => $st,
                'payment_status' => $paySt,
                'payment_method' => $payMethod,
                'total_amount' => (float)$ord['total_amount'],
                'items' => $items,
            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        ?>
            <div class="order-item bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs space-y-3"
                 data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                 data-payment="<?= htmlspecialchars($paySt, ENT_QUOTES, 'UTF-8') ?>"
                 data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-extrabold text-brownie text-sm"><?= htmlspecialchars($tableLabel, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-xs text-coffee mt-0.5">
                            <?= htmlspecialchars($orderCode, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string)$ord['order_type'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                    <div class="text-right tabular-nums">
                        <div class="font-extrabold text-brownie text-base"><?= number_format((float)$ord['total_amount'], 0, ',', '.') ?>đ</div>
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold <?= $paySt === 'Đã thanh toán' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' ?>">
                            <?= htmlspecialchars($paySt, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>

                <?php if ($firstItem): ?>
                    <button type="button" onclick='openOrderItemsModal(<?= $orderPayload ?>)'
                        class="w-full text-left px-3 py-2 rounded-xl bg-cream/60 hover:bg-cream border border-coffee/10 flex items-center justify-between gap-2 transition">
                        <span class="text-xs font-bold text-brownie truncate">
                            <?= (int)$firstItem['quantity'] ?>x <?= htmlspecialchars((string)$firstItem['item_name'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="shrink-0 text-[11px] font-bold text-caramel">
                            <?= $otherCount > 0 ? "+{$otherCount} món khác" : 'Xem món' ?> <i class="fa-regular fa-eye ml-0.5"></i>
                        </span>
                    </button>
                <?php endif; ?>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <?php if ($st === 'Chờ xử lý'): ?>
                        <button type="button" onclick="collectAndPrintBill(<?= $oid ?>)"
                            class="flex-1 py-2.5 px-3 rounded-xl bg-caramel text-white text-xs font-bold hover:opacity-95 transition">
                            <i class="fa-solid fa-receipt mr-1"></i>Thu tiền &amp; In Bill
                        </button>
                        <form action="index.php?page=admin_order_cancel" method="POST" onsubmit="return confirm('Xác nhận hủy đơn này?')">
                            <input type="hidden" name="order_id" value="<?= $oid ?>">
                            <input type="hidden" name="cancel_reason" value="Quản lý/Thu ngân hủy">
                            <button type="submit" class="py-2.5 px-3 rounded-xl bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100 transition">
                                <i class="fa-solid fa-xmark mr-1"></i>Hủy
                            </button>
                        </form>
                    <?php elseif ($st === 'Đang chuẩn bị'): ?>
                        <form action="index.php?page=admin_order_cancel" method="POST" class="w-full" onsubmit="return confirm('Xác nhận hủy đơn này?')">
                            <input type="hidden" name="order_id" value="<?= $oid ?>">
                            <input type="hidden" name="cancel_reason" value="Quản lý/Thu ngân hủy">
                            <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-red-50 text-red-700 border border-red-200 text-xs font-bold hover:bg-red-100 transition">
                                <i class="fa-solid fa-xmark mr-1"></i>Hủy đơn
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="index.php?page=tracking&code=<?= urlencode($orderCode) ?>" target="_blank"
                            class="px-3.5 py-2 rounded-xl bg-cream border border-coffee/20 text-brownie text-xs font-bold hover:bg-white transition">
                            Hóa đơn
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 3B. GIAO DIỆN DESKTOP/TABLET (>= 768px): BẢNG DỮ LIỆU -->
<section class="hidden md:block bg-ivory border border-coffee/15 rounded-2xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                <tr>
                    <th class="px-4 py-3 col-code">Mã &amp; Thời gian</th>
                    <th class="px-4 py-3">Bàn / Hình thức</th>
                    <th class="px-4 py-3">Món đặt</th>
                    <th class="px-4 py-3">Thanh toán</th>
                    <th class="px-4 py-3">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-coffee/10">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-coffee">Chưa có đơn hàng nào.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord):
                        $oid = (int)$ord['order_id'];
                        $st = (string)($ord['status'] ?? '');
                        $paySt = (string)($ord['payment_status'] ?? 'Chưa thanh toán');
                        $payMethod = (string)($ord['payment_method_name'] ?? 'Tiền mặt');
                        $tableLabel = (string)($ord['table_number'] ?? 'Mang về');
                        $orderCode = (string)$ord['order_code'];
                        $items = $orderItemsByOrder[$oid] ?? [];
                        $firstItem = $items[0] ?? null;
                        $otherCount = max(0, count($items) - 1);
                        $searchText = mb_strtolower($orderCode . ' ' . $tableLabel . ' ' . (string)$ord['order_type'], 'UTF-8');

                        $orderPayload = htmlspecialchars(json_encode([
                            'order_id' => $oid,
                            'order_code' => $orderCode,
                            'table_label' => $tableLabel,
                            'order_type' => (string)$ord['order_type'],
                            'status' => $st,
                            'payment_status' => $paySt,
                            'payment_method' => $payMethod,
                            'total_amount' => (float)$ord['total_amount'],
                            'items' => $items,
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                        $statusBadgeClass = match ($st) {
                            'Chờ xử lý' => 'bg-amber-50 text-amber-800 border-amber-200',
                            'Đang chuẩn bị' => 'bg-cream text-brownie border-coffee/20',
                            'Đã xong món' => 'bg-sky-50 text-sky-800 border-sky-200',
                            'Hoàn thành' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            'Đã hủy' => 'bg-red-50 text-red-700 border-red-200',
                            default => 'bg-cream text-coffee border-coffee/20',
                        };
                        $statusLabel = $st === 'Chờ xử lý' ? 'Chờ xác nhận' : $st;
                    ?>
                        <tr class="order-item hover:bg-cream/40 transition"
                            data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                            data-payment="<?= htmlspecialchars($paySt, ENT_QUOTES, 'UTF-8') ?>"
                            data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>">
                            <td class="px-4 py-3.5 col-code">
                                <div class="font-extrabold text-brownie tabular-nums"><?= htmlspecialchars($orderCode, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-xs text-coffee mt-0.5 tabular-nums">Vào: <?= htmlspecialchars((string)$ord['created_at'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="font-bold text-brownie"><?= htmlspecialchars($tableLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-xs text-coffee"><?= htmlspecialchars((string)$ord['order_type'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>

                            <td class="px-4 py-3.5">
                                <?php if ($firstItem): ?>
                                    <button type="button" onclick='openOrderItemsModal(<?= $orderPayload ?>)'
                                        class="text-left group flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-xl bg-cream flex items-center justify-center text-caramel shrink-0">
                                            <i class="fa-solid fa-utensils text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="font-bold text-brownie text-xs group-hover:text-caramel transition">
                                                <?= (int)$firstItem['quantity'] ?>&times; <?= htmlspecialchars((string)$firstItem['item_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md bg-cream text-coffee text-[11px] font-bold group-hover:bg-caramel/20 group-hover:text-brownie transition">
                                                <?= $otherCount > 0 ? "+{$otherCount} món khác" : 'Xem món' ?>
                                                <i class="fa-regular fa-eye text-[10px]"></i>
                                            </span>
                                        </div>
                                    </button>
                                <?php else: ?>
                                    <span class="text-xs text-coffee/70">Chưa có món</span>
                                <?php endif; ?>
                            </td>

                            <td class="px-4 py-3.5 tabular-nums">
                                <div class="font-extrabold text-brownie"><?= number_format((float)$ord['total_amount'], 0, ',', '.') ?>đ</div>
                                <?php if ($paySt === 'Đã thanh toán'): ?>
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                        <i class="fa-solid fa-circle-check text-[10px]"></i> Đã thu (<?= htmlspecialchars($payMethod, ENT_QUOTES, 'UTF-8') ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                                        <?= htmlspecialchars($payMethod, ENT_QUOTES, 'UTF-8') ?> &middot; Chưa thu
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold border <?= $statusBadgeClass ?>">
                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($st === 'Đã hủy' && !empty($ord['cancel_reason'])): ?>
                                    <div class="text-[11px] text-red-700 mt-1"><?= htmlspecialchars((string)$ord['cancel_reason'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>

                            <td class="px-4 py-3.5 text-right">
                                <?php if ($st === 'Chờ xử lý'): ?>
                                    <div class="inline-flex flex-col items-end gap-1.5">
                                        <button type="button" onclick="collectAndPrintBill(<?= $oid ?>)"
                                            class="px-3.5 py-2 rounded-xl bg-caramel text-white text-xs font-bold hover:opacity-95 shadow-xs flex items-center gap-1.5 transition">
                                            <i class="fa-solid fa-receipt"></i>
                                            <span>Thu tiền &amp; In Bill</span>
                                        </button>
                                        <form action="index.php?page=admin_order_cancel" method="POST" onsubmit="return confirm('Xác nhận hủy đơn này?')">
                                            <input type="hidden" name="order_id" value="<?= $oid ?>">
                                            <input type="hidden" name="cancel_reason" value="Quản lý/Thu ngân hủy">
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 text-red-700 border border-red-200 text-xs font-bold hover:bg-red-100 transition">
                                                <i class="fa-solid fa-xmark mr-1"></i>Hủy
                                            </button>
                                        </form>
                                    </div>
                                <?php elseif ($st === 'Đang chuẩn bị'): ?>
                                    <form action="index.php?page=admin_order_cancel" method="POST" class="inline-block" onsubmit="return confirm('Xác nhận hủy đơn này?')">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <input type="hidden" name="cancel_reason" value="Quản lý/Thu ngân hủy">
                                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-50 text-red-700 border border-red-200 text-xs font-bold hover:bg-red-100 transition">
                                            <i class="fa-solid fa-xmark mr-1"></i>Hủy đơn
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="index.php?page=tracking&code=<?= urlencode($orderCode) ?>" target="_blank"
                                        class="inline-flex px-3.5 py-2 rounded-xl bg-cream border border-coffee/20 text-brownie text-xs font-bold hover:bg-white transition">
                                        Hóa đơn
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Form ẩn dùng để cập nhật trạng thái khi bấm Thu tiền & In Bill hoặc Hoàn thành đơn -->
<form id="hiddenStatusForm" action="index.php?page=admin_order_status" method="POST" class="hidden">
    <input type="hidden" name="order_id" id="hiddenStatusOrderId" value="">
    <input type="hidden" name="status" id="hiddenStatusValue" value="">
</form>

<!-- MODAL: Chi tiết các món đặt -->
<div id="orderItemsModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">
    <div onclick="closeOrderItemsModal()" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-lg max-h-[90vh] overflow-y-auto bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold text-brownie">Chi tiết các món đặt</h3>
                <p id="modalOrderMeta" class="text-xs font-semibold text-caramel mt-0.5"></p>
            </div>
            <button type="button" onclick="closeOrderItemsModal()" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center shrink-0">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div id="modalItemsList" class="space-y-2.5"></div>

        <div class="p-4 rounded-2xl bg-cream/70 border border-coffee/15 flex items-center justify-between">
            <span class="text-sm font-bold text-coffee">Tổng cộng đơn hàng</span>
            <span id="modalOrderTotal" class="text-xl font-extrabold text-brownie tabular-nums">0đ</span>
        </div>

        <!-- Khu vực chỉnh sửa trạng thái/thanh toán nhanh khi bấm Chỉnh sửa đơn -->
        <div id="modalEditBox" class="hidden p-4 rounded-2xl bg-cream/50 border border-coffee/15 space-y-3">
            <form action="index.php?page=admin_order_payment" method="POST" class="flex items-center gap-2">
                <input type="hidden" name="order_id" id="editPayOrderId" value="">
                <select name="payment_status" id="editPaySelect" class="flex-1 px-3 py-2 rounded-xl bg-ivory border border-coffee/20 text-xs font-semibold text-brownie">
                    <option value="Chưa thanh toán">Chưa thanh toán</option>
                    <option value="Đã thanh toán">Đã thanh toán</option>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-brownie text-cream text-xs font-bold">Lưu TT</button>
            </form>
            <form action="index.php?page=admin_order_status" method="POST" class="flex items-center gap-2">
                <input type="hidden" name="order_id" id="editStOrderId" value="">
                <select name="status" id="editStSelect" class="flex-1 px-3 py-2 rounded-xl bg-ivory border border-coffee/20 text-xs font-semibold text-brownie">
                    <option value="Chờ xử lý">Chờ xử lý</option>
                    <option value="Đang chuẩn bị">Đang chuẩn bị</option>
                    <option value="Đã xong món">Đã xong món</option>
                    <option value="Hoàn thành">Hoàn thành</option>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-brownie text-cream text-xs font-bold">Lưu trạng thái</button>
            </form>
        </div>

        <div id="modalFooterActions" class="flex flex-wrap gap-2.5 pt-1"></div>
    </div>
</div>

<script>
let activeOrderTab = <?= json_encode($initialTab, JSON_UNESCAPED_UNICODE) ?>;
let onlyUnpaid = false;

function formatVnd(num) {
    return new Intl.NumberFormat('vi-VN').format(Math.round(num)) + 'đ';
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function switchOrderTab(tab) {
    activeOrderTab = tab;
    document.querySelectorAll('.lifecycle-tab').forEach(btn => {
        const isTarget = btn.getAttribute('data-tab') === tab;
        const isPrimary = (btn.getAttribute('data-tab') === 'Chờ xử lý' || btn.getAttribute('data-tab') === 'Đang chuẩn bị');
        const badge = btn.querySelector('.tab-badge');

        if (isTarget) {
            btn.classList.remove('bg-cream/70', 'bg-cream/60', 'text-coffee', 'font-semibold');
            btn.classList.add('bg-brownie', 'text-cream', 'font-bold', 'shadow-sm');
            if (badge) {
                badge.classList.remove('bg-coffee/15', 'text-brownie');
                badge.classList.add('bg-caramel', 'text-white');
            }
        } else {
            btn.classList.remove('bg-brownie', 'text-cream', 'font-bold', 'shadow-sm');
            btn.classList.add(isPrimary ? 'bg-cream/70' : 'bg-cream/60', 'text-coffee', 'font-semibold');
            if (badge) {
                badge.classList.remove('bg-caramel', 'text-white');
                badge.classList.add('bg-coffee/15', 'text-brownie');
            }
        }
    });

    // Ẩn cột Mã & Thời gian khi ở tab Chờ xác nhận cho giống mẫu
    document.querySelectorAll('.col-code').forEach(col => {
        col.style.display = (tab === 'Chờ xử lý') ? 'none' : '';
    });

    filterOrders();
}

function toggleUnpaidFilter() {
    onlyUnpaid = !onlyUnpaid;
    const btn = document.getElementById('unpaidFilterBtn');
    if (onlyUnpaid) {
        btn.classList.remove('bg-ivory', 'text-coffee', 'border-coffee/20');
        btn.classList.add('bg-brownie', 'text-cream', 'border-brownie');
    } else {
        btn.classList.remove('bg-brownie', 'text-cream', 'border-brownie');
        btn.classList.add('bg-ivory', 'text-coffee', 'border-coffee/20');
    }
    filterOrders();
}

function filterOrders() {
    const q = (document.getElementById('orderSearch').value || '').trim().toLowerCase();
    document.querySelectorAll('.order-item').forEach(el => {
        const st = el.getAttribute('data-status') || '';
        const pay = el.getAttribute('data-payment') || '';
        const text = el.getAttribute('data-search') || '';

        const matchTab = (activeOrderTab === 'all' || st === activeOrderTab);
        const matchPay = (!onlyUnpaid || pay === 'Chưa thanh toán');
        const matchSearch = (q === '' || text.includes(q));

        el.style.display = (matchTab && matchPay && matchSearch) ? '' : 'none';
    });
}

async function collectAndPrintBill(orderId) {
    const body = new URLSearchParams();
    body.append('order_id', String(orderId));
    body.append('payment_status', 'Đã thanh toán');
    try {
        await fetch('index.php?page=admin_order_payment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        });
    } catch (e) {}

    document.getElementById('hiddenStatusOrderId').value = String(orderId);
    document.getElementById('hiddenStatusValue').value = 'Đang chuẩn bị';
    document.getElementById('hiddenStatusForm').submit();
}

function completeOrder(orderId) {
    document.getElementById('hiddenStatusOrderId').value = String(orderId);
    document.getElementById('hiddenStatusValue').value = 'Hoàn thành';
    document.getElementById('hiddenStatusForm').submit();
}

function toggleModalEdit() {
    document.getElementById('modalEditBox').classList.toggle('hidden');
}

function openOrderItemsModal(order) {
    document.getElementById('modalEditBox').classList.add('hidden');
    document.getElementById('modalOrderMeta').textContent =
        `${order.table_label} · ${order.order_type} · ${order.order_code}`;
    document.getElementById('modalOrderTotal').textContent = formatVnd(order.total_amount);

    document.getElementById('editPayOrderId').value = order.order_id;
    document.getElementById('editPaySelect').value = order.payment_status;
    document.getElementById('editStOrderId').value = order.order_id;
    if (order.status !== 'Đã hủy') {
        document.getElementById('editStSelect').value = order.status;
    }

    const listEl = document.getElementById('modalItemsList');
    if (!order.items || order.items.length === 0) {
        listEl.innerHTML = '<div class="text-sm text-coffee text-center py-4">Không có chi tiết món.</div>';
    } else {
        listEl.innerHTML = order.items.map(it => `
            <div class="p-3.5 rounded-2xl bg-white border border-coffee/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-cream flex items-center justify-center text-caramel shrink-0">
                        <i class="fa-solid fa-cake-candles"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-brownie truncate">${escapeHtml(it.item_name)}</div>
                        <div class="text-xs text-coffee">${escapeHtml(it.variant_name)} &middot; ${formatVnd(it.unit_price)}</div>
                    </div>
                </div>
                <div class="text-right shrink-0 tabular-nums">
                    <div class="text-xs font-bold text-caramel">x${it.quantity}</div>
                    <div class="text-sm font-extrabold text-brownie">${formatVnd(it.subtotal)}</div>
                </div>
            </div>
        `).join('');
    }

    const footerEl = document.getElementById('modalFooterActions');
    let actionsHtml = '';
    if (order.status !== 'Đã hủy') {
        actionsHtml += `
            <button type="button" onclick="toggleModalEdit()"
                class="flex-1 h-12 rounded-xl bg-cream hover:bg-caramel/20 text-brownie font-bold text-sm flex items-center justify-center gap-2 transition">
                <i class="fa-regular fa-pen-to-square"></i> Chỉnh sửa đơn
            </button>
        `;
    }
    if (order.status === 'Chờ xử lý') {
        actionsHtml += `
            <button type="button" onclick="collectAndPrintBill(${order.order_id})"
                class="flex-1 h-12 rounded-xl bg-caramel text-white font-bold text-sm flex items-center justify-center gap-2 shadow-sm hover:opacity-95 transition">
                <i class="fa-solid fa-receipt"></i> Thu tiền &amp; In Bill
            </button>
        `;
    } else if (order.status === 'Đang chuẩn bị' || order.status === 'Đã xong món') {
        actionsHtml += `
            <button type="button" onclick="completeOrder(${order.order_id})"
                class="flex-1 h-12 rounded-xl bg-emerald-700 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-sm hover:bg-emerald-800 transition">
                <i class="fa-solid fa-check-double"></i> Hoàn thành đơn
            </button>
        `;
    } else {
        actionsHtml += `
            <a href="index.php?page=tracking&code=${encodeURIComponent(order.order_code)}" target="_blank"
                class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-receipt"></i> Xem hóa đơn
            </a>
        `;
    }
    footerEl.innerHTML = actionsHtml;

    const modal = document.getElementById('orderItemsModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeOrderItemsModal() {
    const modal = document.getElementById('orderItemsModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

switchOrderTab(activeOrderTab);
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
