<?php
declare(strict_types=1);

$pageTitle = 'Quản Lý Sản Phẩm - CoCake';
$pageHeading = 'Quản lý sản phẩm';
$currentAdminPage = 'admin_products';
require __DIR__ . '/../layouts/admin/header.php';
?>

<!-- Thanh công cụ: Tìm kiếm + Thêm sản phẩm -->
<div class="flex items-center gap-2.5">
    <div class="relative flex-1">
        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
            <i class="fa-solid fa-magnifying-glass"></i>
        </span>
        <input type="text" id="prodSearch" onkeyup="filterProducts()" placeholder="Tìm tên bánh hoặc đồ uống..."
            class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-sm sm:text-base focus:outline-none focus:border-caramel">
    </div>
    <button type="button" onclick="openProdModal()"
        class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center gap-2 transition">
        <i class="fa-solid fa-plus text-caramel"></i>
        <span class="hidden sm:inline">Thêm sản phẩm</span>
        <span class="sm:hidden">Thêm</span>
    </button>
</div>

<!-- Lọc nhanh theo danh mục -->
<div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
    <button type="button" onclick="selectProdCat('all', this)"
        class="prod-cat-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold bg-brownie text-cream transition">
        Tất cả (<?= count($products) ?>)
    </button>
    <?php foreach ($categories as $cat): ?>
    <button type="button" onclick="selectProdCat('<?= (int)$cat['category_id'] ?>', this)"
        class="prod-cat-btn shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee hover:text-brownie transition">
        <?= htmlspecialchars((string)$cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
    </button>
    <?php endforeach; ?>
</div>

<!-- Danh sách thẻ Sản phẩm -->
<section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <?php if (empty($products)): ?>
    <div class="sm:col-span-2 bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">
        Chưa có sản phẩm nào.
    </div>
    <?php else: ?>
    <?php foreach ($products as $prod):
            $itemId = (int)$prod['item_id'];
            $variants = $variantsByItem[$itemId] ?? [];
            $isAvailable = (($prod['status'] ?? '') === 'Còn món');
            $minPrice = !empty($variants) ? min(array_map(static fn($v) => (float)$v['price'], $variants)) : null;
        ?>
    <div data-name="<?= htmlspecialchars(mb_strtolower((string)$prod['item_name'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
        data-cat="<?= (int)$prod['category_id'] ?>"
        class="prod-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
        <div class="flex items-start gap-3">
            <?php if (!empty($prod['image_url'])): ?>
            <img src="<?= htmlspecialchars((string)$prod['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?>"
                class="w-16 h-16 rounded-xl object-cover border border-coffee/15 shrink-0">
            <?php else: ?>
            <div class="w-16 h-16 rounded-xl bg-cream flex items-center justify-center text-coffee/50 shrink-0">
                <i class="fa-solid fa-cake-candles text-xl"></i>
            </div>
            <?php endif; ?>

            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[11px] font-bold text-caramel uppercase tracking-wide">
                            <?= htmlspecialchars((string)($prod['category_name'] ?? 'Chưa phân loại'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <h3 class="font-extrabold text-base text-brownie truncate">
                            <?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                    </div>
                </div>

                <div class="mt-1.5 flex items-center gap-2 text-xs text-coffee">
                    <?php if ($minPrice !== null): ?>
                    <span class="font-extrabold text-brownie tabular-nums">Từ
                        <?= number_format($minPrice, 0, ',', '.') ?>đ</span>
                    <span>&bull;</span>
                    <?php endif; ?>
                    <a href="index.php?page=admin_variants" class="font-semibold text-caramel hover:underline">
                        <?= count($variants) ?> biến thể
                    </a>
                </div>
            </div>
        </div>

        <div class="pt-3 border-t border-coffee/10 flex items-center justify-between gap-2">
            <form action="index.php?page=admin_product_update" method="POST">
                <input type="hidden" name="item_id" value="<?= $itemId ?>">
                <input type="hidden" name="item_name"
                    value="<?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="category_id" value="<?= (int)$prod['category_id'] ?>">
                <input type="hidden" name="description"
                    value="<?= htmlspecialchars((string)($prod['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="options"
                    value="<?= htmlspecialchars((string)($prod['options'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="current_image_url"
                    value="<?= htmlspecialchars((string)($prod['image_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="image_url"
                    value="<?= htmlspecialchars((string)($prod['image_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <select name="status" onchange="this.form.submit()"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition <?= $isAvailable ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>">
                    <option value="Còn món" <?= $isAvailable ? 'selected' : '' ?>>Còn món</option>
                    <option value="Hết món" <?= !$isAvailable ? 'selected' : '' ?>>Hết món</option>
                </select>
            </form>

            <div class="flex items-center gap-2">
                <button type="button" onclick="openEditImageModal(this)" data-item-id="<?= $itemId ?>"
                    data-item-name="<?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?>"
                    data-category-id="<?= (int)$prod['category_id'] ?>"
                    data-description="<?= htmlspecialchars((string)($prod['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    data-options="<?= htmlspecialchars((string)($prod['options'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    data-status="<?= htmlspecialchars((string)($prod['status'] ?? 'Còn món'), ENT_QUOTES, 'UTF-8') ?>"
                    data-image-url="<?= htmlspecialchars((string)($prod['image_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    class="h-10 px-3.5 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-image text-[11px] text-caramel"></i> Đổi ảnh
                </button>

                <a href="index.php?page=admin_product_delete&id=<?= $itemId ?>" onclick="return confirm('Xóa món này?')"
                    class="h-10 px-3.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-trash-can text-[11px]"></i> Xóa
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- MODAL: Thêm Sản phẩm mới -->
<div id="prodModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">
    <div onclick="closeProdModal()" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div
        class="relative w-full sm:max-w-lg max-h-[92vh] overflow-y-auto bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-extrabold text-brownie">Thêm sản phẩm mới</h3>
            <button type="button" onclick="closeProdModal()"
                class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?page=admin_product_store" method="POST" enctype="multipart/form-data"
            class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Tên món</label>
                <input type="text" name="item_name" required placeholder="VD: Latte Hạnh Nhân"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Danh mục</label>
                <select name="category_id" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm font-semibold text-brownie focus:outline-none focus:border-caramel">
                    <option value="">-- Chọn danh mục --</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['category_id'] ?>">
                        <?= htmlspecialchars((string)$cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Size mặc định</label>
                <input type="text" name="default_variant_name" value="Size Vừa (M)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Giá bán (đ)</label>
                <input type="number" name="default_price" min="0" step="1000" value="35000" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie tabular-nums focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Upload ảnh</label>
                <input type="file" name="image_file" accept="image/*"
                    class="w-full px-3 py-2 rounded-xl bg-cream/60 border border-coffee/25 text-xs text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Hoặc URL ảnh</label>
                <input type="text" name="image_url" placeholder="assets/images/..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Tùy chọn
                    (Options)</label>
                <input type="text" name="options" placeholder="Ít đá, 50% đường..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Trạng thái</label>
                <select name="status"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm font-semibold text-brownie focus:outline-none focus:border-caramel">
                    <option value="Còn món">Còn món</option>
                    <option value="Hết món">Hết món</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Mô tả</label>
                <textarea name="description" rows="2" placeholder="Mô tả hương vị món..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie focus:outline-none focus:border-caramel"></textarea>
            </div>
            <div class="sm:col-span-2 flex gap-3 pt-2">
                <button type="button" onclick="closeProdModal()"
                    class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit"
                    class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu món
                    mới</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Cập nhật ảnh sản phẩm -->
<div id="editImageModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">
    <div onclick="closeEditImageModal()" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div
        class="relative w-full sm:max-w-md max-h-[92vh] overflow-y-auto bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-lg font-extrabold text-brownie">Cập nhật ảnh sản phẩm</h3>
                <p id="editImgProdName" class="text-xs text-coffee mt-0.5"></p>
            </div>
            <button type="button" onclick="closeEditImageModal()"
                class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?page=admin_product_update" method="POST" enctype="multipart/form-data"
            class="space-y-3.5">
            <input type="hidden" name="item_id" id="editImgItemId">
            <input type="hidden" name="item_name" id="editImgItemNameInput">
            <input type="hidden" name="category_id" id="editImgCategoryId">
            <input type="hidden" name="description" id="editImgDescription">
            <input type="hidden" name="options" id="editImgOptions">
            <input type="hidden" name="status" id="editImgStatus">
            <input type="hidden" name="current_image_url" id="editImgCurrentUrl">

            <div class="flex items-center justify-center">
                <img id="editImgPreview" src="" alt=""
                    class="w-28 h-28 rounded-2xl object-cover border border-coffee/20 bg-cream hidden">
                <div id="editImgPlaceholder"
                    class="w-28 h-28 rounded-2xl bg-cream border border-coffee/15 flex items-center justify-center text-coffee/40">
                    <i class="fa-solid fa-cake-candles text-3xl"></i>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Upload ảnh
                    mới</label>
                <input type="file" name="image_file" id="editImgFile" accept="image/*"
                    onchange="previewUploadedImage(this)"
                    class="w-full px-3 py-2 rounded-xl bg-cream/60 border border-coffee/25 text-xs text-brownie">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-1.5">Hoặc nhập URL ảnh
                    mới</label>
                <input type="text" name="image_url" id="editImgUrlInput" oninput="previewUrlImage(this.value)"
                    placeholder="assets/images/..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/25 text-sm text-brownie focus:outline-none focus:border-caramel">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeEditImageModal()"
                    class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit"
                    class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu ảnh</button>
            </div>
        </form>
    </div>
</div>

<script>
let selectedProdCat = 'all';

function selectProdCat(catId, btn) {
    selectedProdCat = catId;
    document.querySelectorAll('.prod-cat-btn').forEach(b => {
        b.classList.remove('bg-brownie', 'text-cream', 'font-bold');
        b.classList.add('bg-ivory', 'border', 'border-coffee/20', 'text-coffee', 'font-semibold');
    });
    btn.classList.remove('bg-ivory', 'border', 'border-coffee/20', 'text-coffee', 'font-semibold');
    btn.classList.add('bg-brownie', 'text-cream', 'font-bold');
    filterProducts();
}

function filterProducts() {
    const q = document.getElementById('prodSearch').value.trim().toLowerCase();
    document.querySelectorAll('.prod-card').forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const cat = card.getAttribute('data-cat') || '';
        const matchName = name.includes(q);
        const matchCat = (selectedProdCat === 'all' || cat === selectedProdCat);
        card.style.display = (matchName && matchCat) ? '' : 'none';
    });
}

function openProdModal() {
    const modal = document.getElementById('prodModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeProdModal() {
    const modal = document.getElementById('prodModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function setEditImgPreview(src) {
    const img = document.getElementById('editImgPreview');
    const placeholder = document.getElementById('editImgPlaceholder');
    if (src && src.trim() !== '') {
        img.src = src.trim();
        img.classList.remove('hidden');
        placeholder.classList.add('hidden');
    } else {
        img.src = '';
        img.classList.add('hidden');
        placeholder.classList.remove('hidden');
    }
}

function openEditImageModal(btn) {
    const itemName = btn.getAttribute('data-item-name') || '';
    const imageUrl = btn.getAttribute('data-image-url') || '';

    document.getElementById('editImgItemId').value = btn.getAttribute('data-item-id') || '';
    document.getElementById('editImgItemNameInput').value = itemName;
    document.getElementById('editImgProdName').textContent = itemName;
    document.getElementById('editImgCategoryId').value = btn.getAttribute('data-category-id') || '';
    document.getElementById('editImgDescription').value = btn.getAttribute('data-description') || '';
    document.getElementById('editImgOptions').value = btn.getAttribute('data-options') || '';
    document.getElementById('editImgStatus').value = btn.getAttribute('data-status') || 'Còn món';
    document.getElementById('editImgCurrentUrl').value = imageUrl;
    document.getElementById('editImgUrlInput').value = imageUrl;
    document.getElementById('editImgFile').value = '';

    setEditImgPreview(imageUrl);

    const modal = document.getElementById('editImageModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditImageModal() {
    const modal = document.getElementById('editImageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function previewUploadedImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => setEditImgPreview(e.target.result);
        reader.readAsDataURL(input.files[0]);
    }
}

function previewUrlImage(val) {
    const fileInput = document.getElementById('editImgFile');
    if (!fileInput.files || !fileInput.files.length) {
        setEditImgPreview(val);
    }
}
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>