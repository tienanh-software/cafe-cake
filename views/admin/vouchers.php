<?php
/**
 * === BACKEND CRUD CONTRACT (vouchers.php) ===
 * - READ (Đổ dữ liệu): Truyền mảng $vouchers (voucher_id, code, percent, max_discount, min_order, expiry, status)
 * - CREATE / UPDATE  : POST index.php?action=saveVoucher   | $_POST: voucher_id (rỗng = Thêm, có ID = Sửa), code, discount_percent, max_discount_amout, min_order_amount, expiry_date
 * - DELETE           : POST index.php?action=deleteVoucher | $_POST: voucher_id
 */
$pageTitle = 'Mã Khuyến Mãi - CoCake';
$pageHeading = 'Quản lý mã khuyến mãi';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';

// Dữ liệu mẫu khớp bảng VOUCHER
$vouchers = [
    ['voucher_id' => 1, 'code' => 'CHAOBANMOI', 'percent' => 10, 'max_discount' => 30000, 'min_order' => 80000,  'expiry' => '31/12/2026', 'status' => 'Khả dụng'],
    ['voucher_id' => 2, 'code' => 'GIAM50K',    'percent' => 20, 'max_discount' => 50000, 'min_order' => 200000, 'expiry' => '31/12/2026', 'status' => 'Khả dụng'],
    ['voucher_id' => 3, 'code' => 'SINHNHAT25', 'percent' => 15, 'max_discount' => 45000, 'min_order' => 150000, 'expiry' => '01/11/2026', 'status' => 'Hết hạn'],
];
?>

<main class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <!-- Thanh công cụ -->
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-semibold text-coffee">Hiện có <?= count($vouchers) ?> mã khuyến mãi</p>
        <button type="button" onclick="openVoucherModal()"
            class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center gap-2 transition">
            <i class="fa-solid fa-plus text-caramel"></i>
            <span>Tạo mã mới</span>
        </button>
    </div>

    <!-- Danh sách thẻ Voucher kiểu cuống vé -->
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <?php foreach ($vouchers as $vc): 
            $isAvail = ($vc['status'] === 'Khả dụng');
        ?>
            <div class="bg-ivory border <?= $isAvail ? 'border-caramel/50' : 'border-coffee/15 opacity-75' ?> rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1.5 rounded-xl bg-brownie text-cream font-extrabold tracking-wider text-sm tabular-nums">
                            <?= htmlspecialchars($vc['code']) ?>
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $isAvail ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                            <?= $vc['status'] ?>
                        </span>
                    </div>

                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold text-caramel tabular-nums">Giảm <?= $vc['percent'] ?>%</span>
                        <span class="text-xs font-semibold text-coffee">(Tối đa <?= number_format($vc['max_discount'], 0, ',', '.') ?>đ)</span>
                    </div>

                    <div class="mt-2 text-xs text-coffee space-y-1 font-medium">
                        <div><i class="fa-solid fa-bag-shopping w-4 text-caramel"></i>Đơn tối thiểu: <?= number_format($vc['min_order'], 0, ',', '.') ?>đ</div>
                        <div><i class="fa-regular fa-calendar w-4 text-caramel"></i>Hạn dùng: <?= $vc['expiry'] ?></div>
                    </div>
                </div>

                <div class="pt-3 border-t border-dashed border-coffee/20 flex items-center justify-end gap-2">
                    <button type="button" onclick="openVoucherModal(<?= $vc['voucher_id'] ?>, '<?= $vc['code'] ?>', '<?= $vc['percent'] ?>', '<?= $vc['max_discount'] ?>', '<?= $vc['min_order'] ?>')"
                        class="h-10 px-4 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-pen text-[11px] text-coffee"></i> Sửa
                    </button>
                    <form action="index.php?action=deleteVoucher" method="POST" onsubmit="return confirm('Xóa mã khuyến mãi này?')">
                        <input type="hidden" name="voucher_id" value="<?= $vc['voucher_id'] ?>">
                        <button type="submit"
                            class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

</main>

<!-- MODAL: Tạo / Sửa Mã khuyến mãi -->
<div id="voucherModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('voucherModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 id="vcModalTitle" class="text-lg font-extrabold text-brownie">Tạo mã khuyến mãi</h3>
            <button type="button" onclick="closeModal('voucherModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?action=saveVoucher" method="POST" class="space-y-4">
            <input type="hidden" name="voucher_id" id="vcIdInput" value="">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Mã Code</label>
                    <input id="vcCodeInput" name="code" type="text" placeholder="COCAKE20" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie font-bold uppercase text-base focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giảm (%)</label>
                    <input id="vcPercentInput" name="discount_percent" type="number" min="1" max="100" placeholder="15" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giảm tối đa (đ)</label>
                    <input id="vcMaxInput" name="max_discount_amout" type="number" placeholder="50000" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Đơn tối thiểu (đ)</label>
                    <input id="vcMinInput" name="min_order_amount" type="number" placeholder="100000" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Ngày hết hạn</label>
                <input type="date" name="expiry_date" value="2026-12-31" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('voucherModal')" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu mã</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openVoucherModal(id = '', code = '', percent = '', max = '', min = '') {
        document.getElementById('vcIdInput').value = id;
        document.getElementById('vcModalTitle').textContent = id ? 'Sửa mã ' + code : 'Tạo mã khuyến mãi mới';
        document.getElementById('vcCodeInput').value = code;
        document.getElementById('vcPercentInput').value = percent;
        document.getElementById('vcMaxInput').value = max;
        document.getElementById('vcMinInput').value = min;
        openModal('voucherModal');
    }
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>
