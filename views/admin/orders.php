<?php
declare(strict_types=1);

$pageTitle = 'Đơn hàng & Doanh thu - CoCake';
$pageHeading = 'Đơn hàng & Doanh thu';
$currentAdminPage = 'admin_orders';
require __DIR__ . '/../layouts/admin/header.php';

$statusFilter = trim((string)($_GET['status'] ?? ''));
$typeFilter = trim((string)($_GET['order_type'] ?? ''));
?>

<!-- Thống kê nhanh -->
<section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    <div class="col-span-2 sm:col-span-1 bg-brownie text-cream rounded-2xl p-4 shadow-md shadow-brownie/15 flex flex-col justify-between">
        <div class="flex items-center justify-between text-cream/80 text-xs font-semibold">
            <span>Doanh thu hôm nay</span>
            <i class="fa-solid fa-coins text-caramel text-base"></i>
        </div>
        <div class="text-2xl font-extrabold tabular-nums mt-2 tracking-tight">
            <?= number_format((float)($todayStats['total_revenue'] ?? 0), 0, ',', '.') ?>đ
        </div>
        <div class="text-xs text-caramel font-semibold mt-1">Đơn đã hoàn thành</div>
    </div>

    <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between text-coffee text-xs font-semibold">
            <span>Hoàn thành hôm nay</span>
            <i class="fa-solid fa-check-double text-caramel"></i>
        </div>
        <div class="text-2xl font-extrabold text-brownie tabular-nums mt-2">
            <?= (int)($todayStats['total_orders'] ?? 0) ?> <span class="text-sm font-semibold text-coffee">đơn</span>
        </div>
    </div>

    <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between text-coffee text-xs font-semibold">
            <span>Tổng doanh thu</span>
            <i class="fa-solid fa-chart-line text-caramel"></i>
        </div>
        <div class="text-xl font-extrabold text-brownie tabular-nums mt-2">
            <?= number_format((float)($totalRevenue ?? 0), 0, ',', '.') ?>đ
        </div>
    </div>

    <div class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between text-coffee text-xs font-semibold">
            <span>Đang hiển thị</span>
            <i class="fa-solid fa-receipt text-caramel"></i>
        </div>
        <div class="text-2xl font-extrabold text-brownie tabular-nums mt-2">
            <?= count($orders) ?> <span class="text-sm font-semibold text-coffee">đơn</span>
        </div>
    </div>
</section>

<!-- Bộ lọc -->
<section class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs">
    <form action="index.php" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
        <input type="hidden" name="page" value="admin_orders">
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1.5">Trạng thái đơn</label>
            <select name="status" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                <option value="">Tất cả trạng thái</option>
                <?php foreach (['Chờ xử lý', 'Đang chuẩn bị', 'Đã xong món', 'Hoàn thành', 'Đã hủy'] as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1.5">Loại đơn</label>
            <select name="order_type" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                <option value="">Tất cả loại</option>
                <option value="Tại bàn" <?= $typeFilter === 'Tại bàn' ? 'selected' : '' ?>>Tại bàn</option>
                <option value="Mang về" <?= $typeFilter === 'Mang về' ? 'selected' : '' ?>>Mang về</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-brownie text-cream text-sm font-bold hover:opacity-95 transition">
                <i class="fa-solid fa-filter mr-1.5"></i>Lọc
            </button>
            <a href="index.php?page=admin_orders" class="px-4 py-2.5 rounded-xl bg-cream border border-coffee/20 text-coffee text-sm font-semibold hover:text-brownie transition">
                Đặt lại
            </a>
        </div>
    </form>
</section>

<!-- Danh sách đơn hàng -->
<section class="bg-ivory border border-coffee/15 rounded-2xl shadow-xs overflow-hidden">
    <div class="px-4 py-3.5 border-b border-coffee/15 flex items-center justify-between">
        <h2 class="font-bold text-brownie text-base">Danh sách đơn hàng</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">Mã đơn</th>
                    <th class="px-4 py-3">Bàn / Loại</th>
                    <th class="px-4 py-3">Tổng tiền</th>
                    <th class="px-4 py-3">Thanh toán</th>
                    <th class="px-4 py-3">Trạng thái</th>
                    <th class="px-4 py-3">Thời gian</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-coffee/10">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-coffee">Chưa có đơn hàng nào khớp bộ lọc.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php $oid = (int)$ord['order_id']; ?>
                        <tr class="hover:bg-cream/40 transition">
                            <td class="px-4 py-3 font-bold text-brownie">
                                <?= htmlspecialchars((string)$ord['order_code'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($ord['voucher_code'])): ?>
                                    <div class="text-xs font-semibold text-emerald-700 mt-0.5">
                                        <i class="fa-solid fa-ticket mr-1"></i><?= htmlspecialchars((string)$ord['voucher_code'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-brownie"><?= htmlspecialchars((string)($ord['table_number'] ?? 'Mang về'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-xs text-coffee"><?= htmlspecialchars((string)$ord['order_type'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                <div class="font-extrabold text-brownie"><?= number_format((float)$ord['total_amount'], 0, ',', '.') ?>đ</div>
                                <?php if ((float)($ord['discount_amount'] ?? 0) > 0): ?>
                                    <div class="text-xs text-coffee">-<?= number_format((float)$ord['discount_amount'], 0, ',', '.') ?>đ</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <form action="index.php?page=admin_order_payment" method="POST">
                                    <input type="hidden" name="order_id" value="<?= $oid ?>">
                                    <select name="payment_status" onchange="this.form.submit()" <?= ($ord['status'] ?? '') === 'Đã hủy' ? 'disabled' : '' ?>
                                        class="px-2.5 py-1.5 rounded-lg bg-cream border border-coffee/20 text-xs font-semibold text-brownie">
                                        <option value="Chưa thanh toán" <?= ($ord['payment_status'] ?? '') === 'Chưa thanh toán' ? 'selected' : '' ?>>Chưa thanh toán</option>
                                        <option value="Đã thanh toán" <?= ($ord['payment_status'] ?? '') === 'Đã thanh toán' ? 'selected' : '' ?>>Đã thanh toán</option>
                                    </select>
                                </form>
                                <div class="text-xs text-coffee mt-1">
                                    <?= htmlspecialchars((string)($ord['payment_method_name'] ?? 'Chưa rõ'), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <?php if (($ord['status'] ?? '') === 'Đã hủy'): ?>
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Đã hủy</span>
                                    <?php if (!empty($ord['cancel_reason'])): ?>
                                        <div class="text-xs text-red-700 mt-1"><?= htmlspecialchars((string)$ord['cancel_reason'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <form action="index.php?page=admin_order_status" method="POST">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <select name="status" onchange="this.form.submit()"
                                            class="px-2.5 py-1.5 rounded-lg bg-cream border border-coffee/20 text-xs font-semibold text-brownie">
                                            <?php foreach (['Chờ xử lý', 'Đang chuẩn bị', 'Đã xong món', 'Hoàn thành'] as $st): ?>
                                                <option value="<?= $st ?>" <?= ($ord['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs text-coffee tabular-nums">
                                <?= htmlspecialchars((string)$ord['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <?php if (!in_array(($ord['status'] ?? ''), ['Hoàn thành', 'Đã hủy'], true)): ?>
                                    <form action="index.php?page=admin_order_cancel" method="POST" onsubmit="return confirm('Xác nhận hủy đơn này?')">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <input type="hidden" name="cancel_reason" value="Quản lý/Thu ngân hủy">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold hover:bg-red-700 transition">Hủy đơn</button>
                                    </form>
                                <?php else: ?>
                                    <a href="index.php?page=tracking&code=<?= urlencode((string)$ord['order_code']) ?>" target="_blank"
                                        class="inline-flex px-3 py-1.5 rounded-lg bg-cream border border-coffee/20 text-brownie text-xs font-semibold hover:bg-white transition">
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

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
