<?php
declare(strict_types=1);

$pageTitle = 'Mã Khuyến Mãi - CoCake';
$pageHeading = 'Quản lý mã khuyến mãi';
$currentAdminPage = 'admin_promos';
require __DIR__ . '/../layouts/admin/header.php';
?>

<!-- 2 TAB CHUYỂN ĐỔI: [Mã khuyến mãi] | [Combo & Ưu đãi] -->
<div class="grid grid-cols-2 gap-2 p-1.5 bg-ivory border border-coffee/15 rounded-2xl">
    <button type="button" id="tabBtnVouchers" onclick="switchPromoTab('vouchers')"
        class="h-11 rounded-xl font-bold text-sm flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition">
        <i class="fa-solid fa-ticket text-caramel"></i>
        <span>Mã khuyến mãi (<?= count($vouchers) ?>)</span>
    </button>
    <button type="button" id="tabBtnCombos" onclick="switchPromoTab('combos')"
        class="h-11 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 text-coffee hover:bg-cream transition">
        <i class="fa-solid fa-gift"></i>
        <span>Combo &amp; Ưu đãi (<?= count($combos) ?>)</span>
    </button>
</div>

<!-- ========================================================= -->
<!-- KHU VỰC 1: MÃ KHUYẾN MÃI (VOUCHER)                        -->
<!-- ========================================================= -->
<div id="sectionVouchers" class="space-y-4">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-semibold text-coffee">Hiện có <?= count($vouchers) ?> mã khuyến mãi</p>
        <button type="button" onclick="openVoucherModal()"
            class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center gap-2 transition">
            <i class="fa-solid fa-plus text-caramel"></i>
            <span>Tạo mã mới</span>
        </button>
    </div>

    <section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <?php if (empty($vouchers)): ?>
            <div class="sm:col-span-2 bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">
                Chưa có mã khuyến mãi nào.
            </div>
        <?php else: ?>
            <?php foreach ($vouchers as $v):
                $vid = (int)$v['voucher_id'];
                $isAvail = (($v['status'] ?? '') === 'Khả dụng');
            ?>
                <div class="bg-ivory border <?= $isAvail ? 'border-caramel/50' : 'border-coffee/15 opacity-75' ?> rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1.5 rounded-xl bg-brownie text-cream font-extrabold tracking-wider text-sm tabular-nums">
                                <?= htmlspecialchars((string)$v['code'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $isAvail ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' ?>">
                                <?= htmlspecialchars((string)$v['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-2xl font-extrabold text-caramel tabular-nums">Giảm <?= (float)$v['discount_percent'] ?>%</span>
                            <?php if ((float)($v['max_discount_amout'] ?? 0) > 0): ?>
                                <span class="text-xs font-semibold text-coffee">(Tối đa <?= number_format((float)$v['max_discount_amout'], 0, ',', '.') ?>đ)</span>
                            <?php endif; ?>
                        </div>

                        <div class="mt-2 text-xs text-coffee space-y-1 font-medium tabular-nums">
                            <div><i class="fa-solid fa-bag-shopping w-4 text-caramel"></i>Đơn tối thiểu: <?= number_format((float)$v['min_order_amount'], 0, ',', '.') ?>đ</div>
                            <div><i class="fa-regular fa-calendar w-4 text-caramel"></i>Hạn dùng: <?= htmlspecialchars((string)$v['expiry_date'], ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-dashed border-coffee/20 flex items-center justify-end gap-2">
                        <a href="index.php?page=admin_voucher_status&id=<?= $vid ?>"
                            class="h-10 px-3.5 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-rotate text-[11px] text-coffee"></i> Đổi trạng thái
                        </a>
                        <a href="index.php?page=admin_voucher_delete&id=<?= $vid ?>"
                            onclick="return confirm('Xóa voucher này?')"
                            class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition" title="Xóa">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<!-- ========================================================= -->
<!-- KHU VỰC 2: COMBO & CHI TIẾT KHUYẾN MÃI                    -->
<!-- ========================================================= -->
<div id="sectionCombos" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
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
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Từ ngày</label>
                <input type="date" name="date_start" class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Đến ngày</label>
                <input type="date" name="date_end" class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brownie text-cream text-sm font-bold hover:opacity-95 transition">
                    <i class="fa-solid fa-plus mr-1 text-caramel"></i>Tạo Combo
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
                <select name="combo_id" required class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie focus:outline-none focus:border-caramel">
                    <option value="">-- Chọn Combo --</option>
                    <?php foreach ($combos as $c): ?>
                        <option value="<?= (int)$c['combo_id'] ?>"><?= htmlspecialchars((string)$c['combo_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Biến thể món</label>
                <select name="variant_id" required class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie focus:outline-none focus:border-caramel">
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
                <select name="promo_type" class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie focus:outline-none focus:border-caramel">
                    <option value="Giảm giá trực tiếp">Giảm giá trực tiếp (đ)</option>
                    <option value="Phần trăm">Phần trăm (%)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Giá trị giảm</label>
                <input type="number" name="promo_value" min="1" step="0.5" required placeholder="10000 hoặc 15"
                    class="w-full px-3 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie tabular-nums focus:outline-none focus:border-caramel">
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

<!-- MODAL: Tạo Mã Giảm Giá (Voucher) -->
<div id="voucherModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">
    <div onclick="closeVoucherModal()" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-extrabold text-brownie">Tạo mã khuyến mãi</h3>
            <button type="button" onclick="closeVoucherModal()" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?page=admin_voucher_store" method="POST" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Mã Code</label>
                    <input name="code" type="text" placeholder="COCAKE20" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie font-bold uppercase text-sm sm:text-base focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giảm (%)</label>
                    <input name="discount_percent" type="number" min="1" max="100" step="0.5" placeholder="15" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base tabular-nums focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giảm tối đa (đ)</label>
                    <input name="max_discount_amout" type="number" min="0" step="1000" value="30000"
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base tabular-nums focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Đơn tối thiểu (đ)</label>
                    <input name="min_order_amount" type="number" min="0" step="1000" value="50000"
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base tabular-nums focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Hạn sử dụng</label>
                <input name="expiry_date" type="datetime-local" required
                    class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm focus:outline-none focus:border-caramel">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeVoucherModal()" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Tạo Voucher</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchPromoTab(tab) {
    const secV = document.getElementById('sectionVouchers');
    const secC = document.getElementById('sectionCombos');
    const btnV = document.getElementById('tabBtnVouchers');
    const btnC = document.getElementById('tabBtnCombos');

    if (tab === 'vouchers') {
        secV.classList.remove('hidden');
        secC.classList.add('hidden');
        btnV.className = 'h-11 rounded-xl font-bold text-sm flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition';
        btnC.className = 'h-11 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 text-coffee hover:bg-cream transition';
    } else {
        secV.classList.add('hidden');
        secC.classList.remove('hidden');
        btnC.className = 'h-11 rounded-xl font-bold text-sm flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition';
        btnV.className = 'h-11 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 text-coffee hover:bg-cream transition';
    }
}

function openVoucherModal() {
    const modal = document.getElementById('voucherModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeVoucherModal() {
    const modal = document.getElementById('voucherModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
