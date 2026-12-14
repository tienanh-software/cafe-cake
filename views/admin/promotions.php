<?php
declare(strict_types=1);

$pageTitle = 'Voucher & Combo Khuyến mãi - CoCake';
$pageHeading = 'Voucher & Combo';
$currentAdminPage = 'admin_promos';
require __DIR__ . '/../layouts/admin/header.php';
?>

<!-- VOUCHER -->
<section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs space-y-4">
    <div class="flex items-center gap-2">
        <i class="fa-solid fa-ticket text-caramel"></i>
        <h2 class="font-bold text-brownie text-base">Tạo Mã Giảm Giá (Voucher)</h2>
    </div>

    <form action="index.php?page=admin_voucher_store" method="POST" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1">Mã Voucher</label>
            <input type="text" name="code" required placeholder="COCAKE20"
                class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-bold text-brownie uppercase">
        </div>
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1">Giảm (%)</label>
            <input type="number" name="discount_percent" min="1" max="100" step="0.5" required placeholder="15"
                class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1">Giảm tối đa (đ)</label>
            <input type="number" name="max_discount_amout" min="0" step="1000" value="30000"
                class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1">Đơn tối thiểu (đ)</label>
            <input type="number" name="min_order_amount" min="0" step="1000" value="50000"
                class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-bold text-coffee uppercase mb-1">Hạn sử dụng</label>
            <input type="datetime-local" name="expiry_date" required
                class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-xs text-brownie">
        </div>
        <div>
            <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-brownie text-cream text-sm font-bold hover:opacity-95 transition">
                <i class="fa-solid fa-plus mr-1"></i>Tạo Voucher
            </button>
        </div>
    </form>

    <div class="pt-2 border-t border-coffee/15 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                <tr>
                    <th class="px-3 py-2.5">Mã</th>
                    <th class="px-3 py-2.5">Mức giảm</th>
                    <th class="px-3 py-2.5">Đơn tối thiểu</th>
                    <th class="px-3 py-2.5">Hạn dùng</th>
                    <th class="px-3 py-2.5">Trạng thái</th>
                    <th class="px-3 py-2.5 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-coffee/10">
                <?php foreach ($vouchers as $v): ?>
                    <tr class="hover:bg-cream/40 transition">
                        <td class="px-3 py-2.5 font-extrabold text-brownie"><?= htmlspecialchars((string)$v['code'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-3 py-2.5 tabular-nums">
                            <span class="font-bold text-caramel"><?= (float)$v['discount_percent'] ?>%</span>
                            <?php if ((float)$v['max_discount_amout'] > 0): ?>
                                <span class="text-xs text-coffee">(tối đa <?= number_format((float)$v['max_discount_amout'], 0, ',', '.') ?>đ)</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-2.5 tabular-nums text-coffee"><?= number_format((float)$v['min_order_amount'], 0, ',', '.') ?>đ</td>
                        <td class="px-3 py-2.5 text-xs text-coffee tabular-nums"><?= htmlspecialchars((string)$v['expiry_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-3 py-2.5">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold <?= ($v['status'] ?? '') === 'Khả dụng' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                <?= htmlspecialchars((string)$v['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-right space-x-1">
                            <a href="index.php?page=admin_voucher_status&id=<?= (int)$v['voucher_id'] ?>"
                               class="inline-flex px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 text-xs font-bold hover:bg-amber-200">Đổi trạng thái</a>
                            <a href="index.php?page=admin_voucher_delete&id=<?= (int)$v['voucher_id'] ?>"
                               onclick="return confirm('Xóa voucher này?')"
                               class="inline-flex px-2.5 py-1 rounded-lg bg-red-600 text-white text-xs font-bold hover:bg-red-700">Xóa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <!-- COMBO -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs space-y-4">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-gift text-caramel"></i>
            <h2 class="font-bold text-brownie text-base">Chương trình Combo</h2>
        </div>

        <form action="index.php?page=admin_combo_store" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Tên chương trình Combo</label>
                <input type="text" name="combo_name" required placeholder="VD: Combo Sáng Năng Lượng"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Từ ngày</label>
                <input type="date" name="date_start" class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Đến ngày</label>
                <input type="date" name="date_end" class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brownie text-cream text-sm font-bold hover:opacity-95 transition">
                    Tạo Combo
                </button>
            </div>
        </form>

        <div class="pt-2 border-t border-coffee/15 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                    <tr>
                        <th class="px-3 py-2">Tên Combo</th>
                        <th class="px-3 py-2">Thời gian</th>
                        <th class="px-3 py-2 text-right">Xóa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee/10">
                    <?php foreach ($combos as $c): ?>
                        <tr>
                            <td class="px-3 py-2.5 font-bold text-brownie"><?= htmlspecialchars((string)$c['combo_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-3 py-2.5 text-xs text-coffee tabular-nums">
                                <?= htmlspecialchars((string)($c['date_start'] ?? ''), ENT_QUOTES, 'UTF-8') ?> &rarr;
                                <?= htmlspecialchars((string)($c['date_end'] ?? 'Không giới hạn'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <a href="index.php?page=admin_combo_delete&id=<?= (int)$c['combo_id'] ?>"
                                   onclick="return confirm('Xóa combo này?')"
                                   class="inline-flex px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- CHI TIẾT KHUYẾN MÃI -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs space-y-4">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-tags text-caramel"></i>
            <h2 class="font-bold text-brownie text-base">Gắn Món vào Combo</h2>
        </div>

        <form action="index.php?page=admin_promo_store" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Chọn Combo</label>
                <select name="combo_id" required class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                    <option value="">-- Chọn Combo --</option>
                    <?php foreach ($combos as $c): ?>
                        <option value="<?= (int)$c['combo_id'] ?>"><?= htmlspecialchars((string)$c['combo_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Biến thể món</label>
                <select name="variant_id" required class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                    <option value="">-- Chọn món / size --</option>
                    <?php foreach ($variants as $vr): ?>
                        <option value="<?= (int)$vr['variant_id'] ?>">
                            <?= htmlspecialchars((string)$vr['item_name'] . ' - ' . $vr['variant_name'], ENT_QUOTES, 'UTF-8') ?>
                            (<?= number_format((float)$vr['price'], 0, ',', '.') ?>đ)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Loại giảm</label>
                <select name="promo_type" class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                    <option value="Giảm giá trực tiếp">Giảm giá trực tiếp (đ)</option>
                    <option value="Phần trăm">Phần trăm (%)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Giá trị giảm</label>
                <input type="number" name="promo_value" min="1" step="0.5" required placeholder="10000 hoặc 15"
                    class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie tabular-nums">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-caramel text-white text-sm font-bold hover:opacity-95 transition">
                    Thêm vào Combo
                </button>
            </div>
        </form>

        <div class="pt-2 border-t border-coffee/15 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                    <tr>
                        <th class="px-3 py-2">Combo</th>
                        <th class="px-3 py-2">Món</th>
                        <th class="px-3 py-2">Ưu đãi</th>
                        <th class="px-3 py-2 text-right">Xóa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee/10">
                    <?php foreach ($promos as $p): ?>
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-brownie"><?= htmlspecialchars((string)($p['combo_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-3 py-2.5 text-xs text-coffee"><?= htmlspecialchars((string)($p['item_name'] ?? '') . ' (' . ($p['variant_name'] ?? '') . ')', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-3 py-2.5 text-xs">
                                <?= htmlspecialchars((string)$p['promo_type'], ENT_QUOTES, 'UTF-8') ?>:
                                <strong class="text-caramel"><?= number_format((float)$p['promo_value'], 0, ',', '.') ?></strong>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <a href="index.php?page=admin_promo_delete&id=<?= (int)$p['promo_id'] ?>"
                                   onclick="return confirm('Xóa ưu đãi này?')"
                                   class="inline-flex px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
