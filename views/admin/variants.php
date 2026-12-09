<?php
/**
 * === BACKEND CRUD CONTRACT (variants.php) ===
 * - READ (Đổ dữ liệu): Truyền mảng $variants (variant_id, item_id, item_name, variant_name, price, discount, status)
 * - CREATE / UPDATE  : POST index.php?action=saveVariant   | $_POST: variant_id (rỗng = Thêm, có ID = Sửa), item_id, variant_name, price, discount, status
 * - DELETE           : POST index.php?action=deleteVariant | $_POST: variant_id
 */
$pageTitle = 'Quản Lý Biến Thể - CoCake';
$pageHeading = 'Quản lý biến thể';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';

// Dữ liệu mẫu khớp bảng MENU_VARIANT
$variants = [
    ['variant_id' => 1, 'item_name' => 'Bánh Mousse Choco Brownie', 'variant_name' => 'Cỡ Nhỏ (1 miếng)', 'price' => 45000,  'discount' => 0,     'status' => 'Đang bán'],
    ['variant_id' => 2, 'item_name' => 'Bánh Mousse Choco Brownie', 'variant_name' => 'Ổ 16cm (Sinh nhật)', 'price' => 320000, 'discount' => 20000, 'status' => 'Đang bán'],
    ['variant_id' => 3, 'item_name' => 'Trà Sữa Caramel Muối',      'variant_name' => 'Size M (500ml)',    'price' => 45000,  'discount' => 0,     'status' => 'Đang bán'],
    ['variant_id' => 4, 'item_name' => 'Trà Sữa Caramel Muối',      'variant_name' => 'Size L (700ml)',    'price' => 55000,  'discount' => 0,     'status' => 'Đang bán'],
    ['variant_id' => 5, 'item_name' => 'Tiramisu Cổ Điển',          'variant_name' => 'Hộp lớn gia đình',  'price' => 190000, 'discount' => 0,     'status' => 'Ngưng bán'],
];
?>

<main class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <!-- Thanh công cụ -->
    <div class="flex items-center gap-2.5">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="varSearch" onkeyup="searchVariants()" placeholder="Tìm theo tên món hoặc size..."
                class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-base focus:outline-none focus:border-caramel">
        </div>
        <button type="button" onclick="openVarModal()"
            class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center gap-2 transition">
            <i class="fa-solid fa-plus text-caramel"></i>
            <span class="hidden sm:inline">Thêm biến thể</span>
            <span class="sm:hidden">Thêm</span>
        </button>
    </div>

    <!-- Danh sách Biến thể -->
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <?php foreach ($variants as $v): 
            $active = ($v['status'] === 'Đang bán');
        ?>
            <div data-search="<?= strtolower($v['item_name'] . ' ' . $v['variant_name']) ?>"
                class="var-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-caramel"><?= htmlspecialchars($v['item_name']) ?></div>
                            <h3 class="font-extrabold text-base text-brownie mt-0.5"><?= htmlspecialchars($v['variant_name']) ?></h3>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 <?= $active ? 'bg-emerald-50 text-emerald-800' : 'bg-cream text-coffee' ?>">
                            <?= $v['status'] ?>
                        </span>
                    </div>

                    <div class="flex items-baseline gap-2 mt-2.5">
                        <span class="text-lg font-extrabold text-brownie tabular-nums">
                            <?= number_format($v['price'] - $v['discount'], 0, ',', '.') ?>đ
                        </span>
                        <?php if ($v['discount'] > 0): ?>
                            <span class="text-xs text-coffee/70 line-through tabular-nums">
                                <?= number_format($v['price'], 0, ',', '.') ?>đ
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-3 border-t border-coffee/10 flex items-center justify-end gap-2">
                    <button type="button" onclick="openVarModal(<?= $v['variant_id'] ?>, '<?= $v['item_id'] ?? 1 ?>', '<?= htmlspecialchars($v['variant_name']) ?>', '<?= $v['price'] ?>', '<?= $v['discount'] ?>', '<?= $v['status'] ?>')"
                        class="h-10 px-4 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-pen text-[11px] text-coffee"></i> Sửa
                    </button>
                    <form action="index.php?action=deleteVariant" method="POST" onsubmit="return confirm('Xóa biến thể này?')">
                        <input type="hidden" name="variant_id" value="<?= $v['variant_id'] ?>">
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

<!-- MODAL: Thêm / Sửa Biến thể -->
<div id="varModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('varModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 id="varModalTitle" class="text-lg font-extrabold text-brownie">Thêm biến thể</h3>
            <button type="button" onclick="closeModal('varModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?action=saveVariant" method="POST" class="space-y-4">
            <input type="hidden" name="variant_id" id="varIdInput" value="">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Chọn sản phẩm gốc</label>
                <select id="varProdInput" name="item_id" class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                    <option value="1">Bánh Mousse Choco Brownie</option>
                    <option value="3">Trà Sữa Caramel Muối</option>
                    <option value="2">Tiramisu Cổ Điển</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Tên biến thể (Size / Khối lượng)</label>
                <input id="varNameInput" name="variant_name" type="text" placeholder="Ví dụ: Size L (700ml) hoặc Ổ 20cm" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giá gốc (VNĐ)</label>
                    <input id="varPriceInput" name="price" type="number" placeholder="55000" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giảm trực tiếp</label>
                    <input id="varDiscountInput" name="discount" type="number" value="0"
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Trạng thái</label>
                <select id="varStatusInput" name="status" class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                    <option value="Đang bán">Đang bán</option>
                    <option value="Ngưng bán">Ngưng bán</option>
                </select>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('varModal')" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu biến thể</button>
            </div>
        </form>
    </div>
</div>

<script>
    function searchVariants() {
        const q = document.getElementById('varSearch').value.toLowerCase();
        document.querySelectorAll('.var-card').forEach(el => {
            el.classList.toggle('hidden', !el.dataset.search.includes(q));
        });
    }

    function openVarModal(id = '', prodId = '1', name = '', price = '', discount = '0', status = 'Đang bán') {
        document.getElementById('varIdInput').value = id;
        document.getElementById('varModalTitle').textContent = id ? 'Sửa biến thể' : 'Thêm biến thể mới';
        document.getElementById('varProdInput').value = prodId;
        document.getElementById('varNameInput').value = name;
        document.getElementById('varPriceInput').value = price;
        document.getElementById('varDiscountInput').value = discount;
        document.getElementById('varStatusInput').value = status;
        openModal('varModal');
    }
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>
