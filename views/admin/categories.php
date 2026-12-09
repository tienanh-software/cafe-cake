<?php
/**
 * === BACKEND CRUD CONTRACT (categories.php) ===
 * - READ (Đổ dữ liệu): Truyền mảng $categories (category_id, category_name, description, item_count, status)
 * - CREATE / UPDATE  : POST index.php?action=saveCategory  | $_POST: category_id (rỗng = Thêm, có ID = Sửa), category_name, description, status
 * - DELETE           : POST index.php?action=deleteCategory | $_POST: category_id
 */
$pageTitle = 'Quản Lý Danh Mục - CoCake';
$pageHeading = 'Quản lý danh mục';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';

// Dữ liệu mẫu khớp bảng CATEGORY
$categories = [
    ['category_id' => 1, 'category_name' => 'Bánh Ngọt Thủ Công', 'description' => 'Mousse, Tiramisu, Cheesecake làm mới mỗi ngày', 'item_count' => 12, 'status' => 'Hiển thị'],
    ['category_id' => 2, 'category_name' => 'Cà Phê Đặc Sản',    'description' => 'Espresso, Cold Brew, Cà phê kem muối',           'item_count' => 8,  'status' => 'Hiển thị'],
    ['category_id' => 3, 'category_name' => 'Trà & Trà Sữa',      'description' => 'Trà trái cây nhiệt đới, Trà sữa Caramel',        'item_count' => 10, 'status' => 'Hiển thị'],
    ['category_id' => 4, 'category_name' => 'Bánh Theo Mùa',      'description' => 'Bộ sưu tập bánh Giáng Sinh & Trung Thu',         'item_count' => 4,  'status' => 'Ẩn'],
];
?>

<main class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <!-- Thanh công cụ: Tìm kiếm + Nút Thêm -->
    <div class="flex items-center gap-2.5">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="catSearch" onkeyup="searchCategories()" placeholder="Tìm tên danh mục..."
                class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-base focus:outline-none focus:border-caramel">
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
        <?php foreach ($categories as $cat): 
            $isVisible = ($cat['status'] === 'Hiển thị');
        ?>
            <div data-name="<?= strtolower($cat['category_name']) ?>"
                class="cat-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-extrabold text-base text-brownie"><?= htmlspecialchars($cat['category_name']) ?></h3>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 <?= $isVisible ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-cream text-coffee' ?>">
                            <?= $cat['status'] ?>
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-coffee mt-1.5 leading-relaxed">
                        <?= htmlspecialchars($cat['description']) ?>
                    </p>
                </div>

                <div class="pt-3 border-t border-coffee/10 flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-caramel">
                        <i class="fa-solid fa-layer-group mr-1"></i><?= $cat['item_count'] ?> sản phẩm
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openCatModal(<?= $cat['category_id'] ?>, '<?= htmlspecialchars($cat['category_name']) ?>', '<?= htmlspecialchars($cat['description']) ?>', '<?= $cat['status'] ?>')"
                            class="h-10 px-3.5 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-pen text-[11px] text-coffee"></i> Sửa
                        </button>
                        <form action="index.php?action=deleteCategory" method="POST" onsubmit="return confirm('Xóa danh mục này?')">
                            <input type="hidden" name="category_id" value="<?= $cat['category_id'] ?>">
                            <button type="submit"
                                class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

</main>

<!-- MODAL: Thêm / Sửa Danh mục -->
<div id="catModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('catModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 id="catModalTitle" class="text-lg font-extrabold text-brownie">Thêm danh mục</h3>
            <button type="button" onclick="closeModal('catModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?action=saveCategory" method="POST" class="space-y-4">
            <input type="hidden" name="category_id" id="catIdInput" value="">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Tên danh mục</label>
                <input id="catNameInput" name="category_name" type="text" placeholder="Ví dụ: Bánh Mousse" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Mô tả ngắn</label>
                <textarea id="catDescInput" name="description" rows="2" placeholder="Mô tả nhóm sản phẩm..."
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Trạng thái</label>
                <select id="catStatusInput" name="status" class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                    <option value="Hiển thị">Hiển thị</option>
                    <option value="Ẩn">Ẩn</option>
                </select>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('catModal')" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu lại</button>
            </div>
        </form>
    </div>
</div>

<script>
    function searchCategories() {
        const q = document.getElementById('catSearch').value.toLowerCase();
        document.querySelectorAll('.cat-card').forEach(el => {
            el.classList.toggle('hidden', !el.dataset.name.includes(q));
        });
    }

    function openCatModal(id = '', name = '', desc = '', status = 'Hiển thị') {
        document.getElementById('catIdInput').value = id;
        document.getElementById('catModalTitle').textContent = id ? 'Sửa danh mục' : 'Thêm danh mục mới';
        document.getElementById('catNameInput').value = name;
        document.getElementById('catDescInput').value = desc;
        document.getElementById('catStatusInput').value = status;
        openModal('catModal');
    }
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>
