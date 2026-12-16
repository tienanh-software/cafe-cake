<?php
declare(strict_types=1);

$pageTitle = 'Quản Lý Biến Thể - CoCake';
$pageHeading = 'Quản lý biến thể';
$currentAdminPage = 'admin_variants';
require __DIR__ . '/../layouts/admin/header.php';
?>

<!-- Thanh công cụ -->
<div class="flex items-center gap-2.5">
    <div class="relative flex-1">
        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
            <i class="fa-solid fa-magnifying-glass"></i>
        </span>
        <input type="text" id="varSearch" onkeyup="searchVariants()" placeholder="Tìm theo tên món hoặc size..."
            class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-sm sm:text-base focus:outline-none focus:border-caramel">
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
    <?php if (empty($variants)): ?>
        <div class="sm:col-span-2 bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">
            Chưa có biến thể nào.
        </div>
    <?php else: ?>
        <?php foreach ($variants as $v):
            $vid = (int)$v['variant_id'];
            $active = (($v['status'] ?? '') === 'Đang bán');
            $price = (float)($v['price'] ?? 0);
            $discount = (float)($v['discount'] ?? 0);
            $finalPrice = max(0, $price - $discount);
            $searchKey = mb_strtolower((string)($v['item_name'] ?? '') . ' ' . (string)($v['variant_name'] ?? ''), 'UTF-8');
        ?>
            <div data-search="<?= htmlspecialchars($searchKey, ENT_QUOTES, 'UTF-8') ?>"
                class="var-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-caramel">
                                <?= htmlspecialchars((string)($v['item_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <h3 class="font-extrabold text-base text-brownie mt-0.5">
                                <?= htmlspecialchars((string)$v['variant_name'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 <?= $active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' ?>">
                            <?= htmlspecialchars((string)$v['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="flex items-baseline gap-2 mt-2.5 tabular-nums">
                        <span class="text-lg font-extrabold text-brownie">
                            <?= number_format($finalPrice, 0, ',', '.') ?>đ
                        </span>
                        <?php if ($discount > 0): ?>
                            <span class="text-xs text-coffee line-through"><?= number_format($price, 0, ',', '.') ?>đ</span>
                            <span class="text-xs font-bold text-red-600">-<?= number_format($discount, 0, ',', '.') ?>đ</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-3 border-t border-coffee/10 flex items-center justify-end gap-2">
                    <button type="button"
                        onclick="openVarModal(<?= $vid ?>, <?= (int)$v['item_id'] ?>, <?= htmlspecialchars(json_encode((string)$v['variant_name'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>, <?= $price ?>, <?= $discount ?>, <?= htmlspecialchars(json_encode((string)($v['status'] ?? 'Đang bán'), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"
                        class="h-10 px-3.5 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-pen text-[11px] text-coffee"></i> Sửa
                    </button>
                    <a href="index.php?page=admin_variant_delete&id=<?= $vid ?>"
                        onclick="return confirm('Xóa biến thể này?')"
                        class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition" title="Xóa">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- MODAL: Thêm / Sửa Biến thể -->
<div id="varModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">
    <div onclick="closeVarModal()" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 id="varModalTitle" class="text-lg font-extrabold text-brownie">Thêm biến thể</h3>
            <button type="button" onclick="closeVarModal()" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="varModalForm" action="index.php?page=admin_variant_store" method="POST" class="space-y-4">
            <input type="hidden" name="variant_id" id="varIdInput" value="">

            <div id="varItemGroup">
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Sản phẩm</label>
                <select id="varItemInput" name="item_id" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base focus:outline-none focus:border-caramel">
                    <option value="">-- Chọn sản phẩm --</option>
                    <?php foreach ($products as $prod): ?>
                        <option value="<?= (int)$prod['item_id'] ?>">
                            <?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Tên biến thể (Size)</label>
                <input id="varNameInput" name="variant_name" type="text" placeholder="Ví dụ: Size L (700ml)" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base focus:outline-none focus:border-caramel">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giá bán (đ)</label>
                    <input id="varPriceInput" name="price" type="number" min="0" step="1000" required
                        class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base tabular-nums focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giảm giá (đ)</label>
                    <input id="varDiscountInput" name="discount" type="number" min="0" step="1000" value="0"
                        class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base tabular-nums focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Trạng thái</label>
                <select id="varStatusInput" name="status"
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base focus:outline-none focus:border-caramel">
                    <option value="Đang bán">Đang bán</option>
                    <option value="Hết hàng">Hết hàng</option>
                </select>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeVarModal()" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu lại</button>
            </div>
        </form>
    </div>
</div>

<script>
function searchVariants() {
    const q = document.getElementById('varSearch').value.trim().toLowerCase();
    document.querySelectorAll('.var-card').forEach(card => {
        const text = card.getAttribute('data-search') || '';
        card.style.display = text.includes(q) ? '' : 'none';
    });
}

function openVarModal(id = null, itemId = '', name = '', price = 35000, discount = 0, status = 'Đang bán') {
    const modal = document.getElementById('varModal');
    const form = document.getElementById('varModalForm');
    const title = document.getElementById('varModalTitle');
    const itemGroup = document.getElementById('varItemGroup');
    const itemInput = document.getElementById('varItemInput');

    if (id) {
        form.action = 'index.php?page=admin_variant_update';
        title.textContent = 'Cập nhật biến thể';
        document.getElementById('varIdInput').value = id;
        itemGroup.classList.add('hidden');
        itemInput.required = false;
    } else {
        form.action = 'index.php?page=admin_variant_store';
        title.textContent = 'Thêm biến thể';
        document.getElementById('varIdInput').value = '';
        itemGroup.classList.remove('hidden');
        itemInput.required = true;
    }

    itemInput.value = itemId;
    document.getElementById('varNameInput').value = name;
    document.getElementById('varPriceInput').value = price;
    document.getElementById('varDiscountInput').value = discount;
    document.getElementById('varStatusInput').value = status;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeVarModal() {
    const modal = document.getElementById('varModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
