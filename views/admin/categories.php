<?php
declare(strict_types=1);

$pageTitle = 'Quản Lý Danh Mục - CoCake';
$pageHeading = 'Quản lý danh mục';
$currentAdminPage = 'admin_categories';
require __DIR__ . '/../layouts/admin/header.php';
?>

<!-- Thanh công cụ: Tìm kiếm + Nút Thêm -->
<div class="flex items-center gap-2.5">
    <div class="relative flex-1">
        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
            <i class="fa-solid fa-magnifying-glass"></i>
        </span>
        <input type="text" id="catSearch" onkeyup="searchCategories()" placeholder="Tìm tên danh mục..."
            class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-sm sm:text-base focus:outline-none focus:border-caramel">
    </div>
    <button type="button" onclick="openCatModal()"
        class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center gap-2 transition">
        <i class="fa-solid fa-plus text-caramel"></i>
        <span class="hidden sm:inline">Thêm danh mục</span>
        <span class="sm:hidden">Thêm</span>
    </button>
</div>

<!-- Danh sách thẻ Danh mục -->
<section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <?php if (empty($categories)): ?>
        <div class="sm:col-span-2 bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">
            Chưa có danh mục nào.
        </div>
    <?php else: ?>
        <?php foreach ($categories as $cat):
            $cid = (int)$cat['category_id'];
            $isVisible = (($cat['status'] ?? '') === 'Hiển thị');
            $count = (int)($itemCounts[$cid] ?? 0);
        ?>
            <div data-name="<?= htmlspecialchars(mb_strtolower((string)$cat['category_name'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                class="cat-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-extrabold text-base text-brownie">
                            <?= htmlspecialchars((string)$cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 <?= $isVisible ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' ?>">
                            <?= htmlspecialchars((string)$cat['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <?php if (!empty($cat['description'])): ?>
                        <p class="text-xs sm:text-sm text-coffee mt-1.5 leading-relaxed">
                            <?= htmlspecialchars((string)$cat['description'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="pt-3 border-t border-coffee/10 flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-caramel">
                        <i class="fa-solid fa-layer-group mr-1"></i><?= $count ?> sản phẩm
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button"
                            onclick="openCatModal(<?= $cid ?>, <?= htmlspecialchars(json_encode((string)$cat['category_name'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string)($cat['description'] ?? ''), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string)($cat['status'] ?? 'Hiển thị'), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"
                            class="h-10 px-3.5 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-pen text-[11px] text-coffee"></i> Sửa
                        </button>
                        <a href="index.php?page=admin_category_delete&id=<?= $cid ?>"
                            onclick="return confirm('Xóa danh mục này?')"
                            class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition" title="Xóa">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- MODAL: Thêm / Sửa Danh mục -->
<div id="catModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">
    <div onclick="closeCatModal()" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 id="catModalTitle" class="text-lg font-extrabold text-brownie">Thêm danh mục</h3>
            <button type="button" onclick="closeCatModal()" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="catModalForm" action="index.php?page=admin_category_store" method="POST" class="space-y-4">
            <input type="hidden" name="category_id" id="catIdInput" value="">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Tên danh mục</label>
                <input id="catNameInput" name="category_name" type="text" placeholder="Ví dụ: Bánh Ngọt" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base focus:outline-none focus:border-caramel">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Mô tả ngắn</label>
                <textarea id="catDescInput" name="description" rows="2" placeholder="Mô tả nhóm sản phẩm..."
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base focus:outline-none focus:border-caramel"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Trạng thái</label>
                <select id="catStatusInput" name="status" class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm sm:text-base focus:outline-none focus:border-caramel">
                    <option value="Hiển thị">Hiển thị</option>
                    <option value="Tạm ẩn">Tạm ẩn</option>
                </select>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeCatModal()" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu lại</button>
            </div>
        </form>
    </div>
</div>

<script>
function searchCategories() {
    const q = document.getElementById('catSearch').value.trim().toLowerCase();
    document.querySelectorAll('.cat-card').forEach(card => {
        const name = card.getAttribute('data-name') || '';
        card.style.display = name.includes(q) ? '' : 'none';
    });
}

function openCatModal(id = null, name = '', desc = '', status = 'Hiển thị') {
    const modal = document.getElementById('catModal');
    const form = document.getElementById('catModalForm');
    const title = document.getElementById('catModalTitle');

    if (id) {
        form.action = 'index.php?page=admin_category_update';
        title.textContent = 'Cập nhật danh mục';
        document.getElementById('catIdInput').value = id;
    } else {
        form.action = 'index.php?page=admin_category_store';
        title.textContent = 'Thêm danh mục';
        document.getElementById('catIdInput').value = '';
    }

    document.getElementById('catNameInput').value = name;
    document.getElementById('catDescInput').value = desc;
    document.getElementById('catStatusInput').value = status;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCatModal() {
    const modal = document.getElementById('catModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
