<?php
/**
 * === BACKEND CRUD CONTRACT (products.php) ===
 * - READ (Đổ dữ liệu): Truyền mảng $products (MENU_ITEM) và $combos (PROMOTIONS_COMBO)
 * - CREATE / UPDATE Sản phẩm : POST index.php?action=saveProduct   (enctype="multipart/form-data") | $_POST: item_id, item_name, category_id, price, status | $_FILES: image
 * - DELETE Sản phẩm          : POST index.php?action=deleteProduct | $_POST: item_id
 * - CREATE / UPDATE Combo    : POST index.php?action=saveCombo     | $_POST: combo_id, combo_name, date_start, date_end, rule_type, condition_category_id, min_qty, variant_id[], promo_type, promo_value, gift_mode, gift_qty, gift_variant_id, no_stack
 * - DELETE Combo             : POST index.php?action=deleteCombo   | $_POST: combo_id
 */
$pageTitle = 'Quản Lý Sản Phẩm & Combo - CoCake';
$pageHeading = 'Quản lý sản phẩm';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';

// 1. Dữ liệu mẫu Sản phẩm lẻ (khớp bảng MENU_ITEM)
$products = [
    ['item_id' => 1, 'item_name' => 'Bánh Mousse Choco Brownie', 'category' => 'Bánh Ngọt', 'price' => 45000, 'status' => 'Còn món', 'icon' => 'fa-cake-candles'],
    ['item_id' => 2, 'item_name' => 'Tiramisu Cổ Điển',          'category' => 'Bánh Ngọt', 'price' => 50000, 'status' => 'Còn món', 'icon' => 'fa-cheese'],
    ['item_id' => 3, 'item_name' => 'Trà Sữa Caramel Muối',      'category' => 'Trà & Trà Sữa', 'price' => 45000, 'status' => 'Còn món', 'icon' => 'fa-mug-saucer'],
    ['item_id' => 4, 'item_name' => 'Cà Phê Kem Muối CoCake',    'category' => 'Cà Phê',    'price' => 39000, 'status' => 'Còn món', 'icon' => 'fa-mug-hot'],
    ['item_id' => 5, 'item_name' => 'Croissant Trứng Muối',      'category' => 'Bánh Ngọt', 'price' => 38000, 'status' => 'Hết món', 'icon' => 'fa-bread-slice'],
];

// 2. Dữ liệu mẫu Combo & Khuyến mãi linh hoạt
$combos = [
    [
        'combo_id'   => 1,
        'combo_name' => 'Mừng Sinh Nhật CoCake - Giảm Toàn Quán',
        'rule_type'  => 'all_menu',
        'rule_label' => 'Toàn thực đơn',
        'date_start' => '2026-11-25',
        'date_end'   => '2026-11-30',
        'status'     => 'Đang chạy',
        'condition'  => 'Áp dụng cho tất cả sản phẩm',
        'reward'     => 'Giảm 10% mỗi món',
        'no_stack'   => true,
    ],
    [
        'combo_id'   => 2,
        'combo_name' => 'Mua 4 Ly Bất Kỳ Tặng 1 Món',
        'rule_type'  => 'any_qty',
        'rule_label' => 'Sản phẩm bất kỳ',
        'date_start' => '2026-01-01',
        'date_end'   => '2026-12-31',
        'status'     => 'Đang chạy',
        'condition'  => 'Mua tối thiểu 4 món bất kỳ',
        'reward'     => 'Tặng 1 món bất kỳ (giá ≤ món đã mua)',
        'no_stack'   => true,
    ],
    [
        'combo_id'   => 3,
        'combo_name' => 'Ưu Đãi Tín Đồ Cà Phê',
        'rule_type'  => 'by_category',
        'rule_label' => 'Theo danh mục',
        'date_start' => '2026-01-01',
        'date_end'   => '2026-12-31',
        'status'     => 'Đang chạy',
        'condition'  => 'Mua 4 món thuộc mục Cà Phê',
        'reward'     => 'Tặng 1 món Cà Phê (giá ≤ món đã mua)',
        'no_stack'   => false,
    ],
    [
        'combo_id'   => 4,
        'combo_name' => 'Combo Trà Chiều Thảnh Thơi',
        'rule_type'  => 'specific_combo',
        'rule_label' => 'Combo món cố định',
        'date_start' => '2026-12-01',
        'date_end'   => '2026-12-25',
        'status'     => 'Sắp tới',
        'condition'  => 'Trà Đào (M) + Bánh Mousse Brownie',
        'reward'     => 'Giảm 15% tổng combo',
        'no_stack'   => false,
    ],
];
?>

<main class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <!-- 2 TAB CHUYỂN ĐỔI CHÍNH: [Sản phẩm] | [Combo & KM] -->
    <div class="grid grid-cols-2 gap-2 p-1.5 bg-ivory border border-coffee/15 rounded-2xl">
        <button type="button" id="mainTabProducts" onclick="switchMainTab('products')"
            class="h-11 rounded-xl font-bold text-sm flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition">
            <i class="fa-solid fa-cake-candles text-caramel"></i>
            <span>Sản phẩm (<?= count($products) ?>)</span>
        </button>
        <button type="button" id="mainTabCombos" onclick="switchMainTab('combos')"
            class="h-11 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 text-coffee hover:bg-cream transition">
            <i class="fa-solid fa-tags"></i>
            <span>Combo & KM (<?= count($combos) ?>)</span>
        </button>
    </div>

    <!-- ========================================================= -->
    <!-- KHU VỰC 1: DANH SÁCH SẢN PHẨM LẺ                          -->
    <!-- ========================================================= -->
    <div id="sectionProducts" class="space-y-4">
        <div class="flex items-center gap-2.5">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="prodSearch" onkeyup="searchProducts()" placeholder="Tìm tên bánh hoặc đồ uống..."
                    class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-base focus:outline-none focus:border-caramel">
            </div>
            <button type="button" onclick="openProdModal()"
                class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center gap-2 transition">
                <i class="fa-solid fa-plus text-caramel"></i>
                <span class="hidden sm:inline">Thêm sản phẩm</span>
                <span class="sm:hidden">Thêm</span>
            </button>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <button type="button" onclick="filterProdCat('all', this)" class="prod-tab shrink-0 px-4 py-2 rounded-xl text-xs font-bold bg-brownie text-cream">Tất cả</button>
            <button type="button" onclick="filterProdCat('Bánh Ngọt', this)" class="prod-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee">Bánh Ngọt</button>
            <button type="button" onclick="filterProdCat('Cà Phê', this)" class="prod-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee">Cà Phê</button>
            <button type="button" onclick="filterProdCat('Trà & Trà Sữa', this)" class="prod-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee">Trà & Trà Sữa</button>
        </div>

        <section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <?php foreach ($products as $p): 
                $inStock = ($p['status'] === 'Còn món');
            ?>
                <article data-cat="<?= htmlspecialchars($p['category']) ?>" data-name="<?= strtolower($p['item_name']) ?>"
                    class="prod-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex gap-3.5 items-center">
                    <div class="w-20 h-20 rounded-2xl bg-cream border border-coffee/15 flex items-center justify-center shrink-0 text-caramel">
                        <i class="fa-solid <?= $p['icon'] ?> text-2xl"></i>
                    </div>

                    <div class="flex-1 min-w-0">
                        <h3 class="font-extrabold text-sm sm:text-base text-brownie truncate"><?= htmlspecialchars($p['item_name']) ?></h3>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-xs font-semibold text-coffee"><?= $p['category'] ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $inStock ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700' ?>">
                                <?= $p['status'] ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between mt-2.5">
                            <span class="font-extrabold text-base text-brownie tabular-nums">
                                <?= number_format($p['price'], 0, ',', '.') ?>đ
                            </span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="openProdModal(<?= $p['item_id'] ?>, '<?= htmlspecialchars($p['item_name']) ?>', '<?= $p['category_id'] ?? 1 ?>', '<?= $p['price'] ?>', '<?= $p['status'] ?>')"
                                    class="h-9 px-3 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold transition">
                                    Sửa
                                </button>
                                <form action="index.php?action=deleteProduct" method="POST" onsubmit="return confirm('Xóa sản phẩm này?')">
                                    <input type="hidden" name="item_id" value="<?= $p['item_id'] ?>">
                                    <button type="submit"
                                        class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

    <!-- ========================================================= -->
    <!-- KHU VỰC 2: DANH SÁCH COMBO & KHUYẾN MÃI ĐA DẠNG           -->
    <!-- ========================================================= -->
    <div id="sectionCombos" class="hidden space-y-4">
        <div class="flex items-center gap-2.5">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="comboSearch" onkeyup="searchCombos()" placeholder="Tìm tên combo hoặc chương trình..."
                    class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-base focus:outline-none focus:border-caramel">
            </div>
            <button type="button" onclick="openComboModal()"
                class="shrink-0 h-12 px-4 rounded-xl bg-caramel hover:bg-coffee text-white text-sm font-bold shadow-sm flex items-center gap-2 transition">
                <i class="fa-solid fa-plus"></i>
                <span class="hidden sm:inline">Tạo Combo / KM</span>
                <span class="sm:hidden">Tạo</span>
            </button>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <button type="button" onclick="filterComboStatus('all', this)" class="combo-tab shrink-0 px-4 py-2 rounded-xl text-xs font-bold bg-brownie text-cream">Tất cả</button>
            <button type="button" onclick="filterComboStatus('Đang chạy', this)" class="combo-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee">Đang chạy</button>
            <button type="button" onclick="filterComboStatus('Sắp tới', this)" class="combo-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee">Sắp tới</button>
            <button type="button" onclick="filterComboStatus('Hết hạn', this)" class="combo-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee">Hết hạn</button>
        </div>

        <section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <?php foreach ($combos as $cb):
                $badgeStyle = match($cb['status']) {
                    'Đang chạy' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
                    'Sắp tới'   => 'bg-caramel/15 text-brownie border border-caramel/40',
                    'Hết hạn'   => 'bg-red-50 text-red-700 border border-red-200',
                    default     => 'bg-cream text-coffee',
                };
                $typeIcon = match($cb['rule_type']) {
                    'all_menu'       => 'fa-star',
                    'any_qty'        => 'fa-cubes',
                    'by_category'    => 'fa-layer-group',
                    'specific_combo' => 'fa-gift',
                    default          => 'fa-tags',
                };
            ?>
                <article data-status="<?= $cb['status'] ?>" data-name="<?= strtolower($cb['combo_name']) ?>"
                    class="combo-card bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3.5">
                    
                    <div>
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-brownie text-caramel flex items-center justify-center shrink-0">
                                    <i class="fa-solid <?= $typeIcon ?>"></i>
                                </div>
                                <div class="min-w-0">
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-caramel mb-0.5">
                                        <?= $cb['rule_label'] ?>
                                    </span>
                                    <h3 class="font-extrabold text-sm sm:text-base text-brownie leading-snug">
                                        <?= htmlspecialchars($cb['combo_name']) ?>
                                    </h3>
                                    <div class="text-xs text-coffee font-medium mt-1 tabular-nums">
                                        <i class="fa-regular fa-calendar mr-1 text-caramel"></i>
                                        <?= date('d/m/Y', strtotime($cb['date_start'])) ?> - <?= date('d/m/Y', strtotime($cb['date_end'])) ?>
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 <?= $badgeStyle ?>">
                                <?= $cb['status'] ?>
                            </span>
                        </div>

                        <!-- Điều kiện & Quyền lợi -->
                        <div class="mt-3 pt-3 border-t border-coffee/10 space-y-2 text-xs sm:text-sm">
                            <div class="bg-cream/60 px-3 py-2 rounded-xl flex items-center gap-2 text-brownie">
                                <i class="fa-solid fa-filter text-coffee shrink-0"></i>
                                <span><strong>Điều kiện:</strong> <?= htmlspecialchars($cb['condition']) ?></span>
                            </div>
                            <div class="bg-caramel/10 border border-caramel/25 px-3 py-2 rounded-xl flex items-center gap-2 text-brownie font-bold">
                                <i class="fa-solid fa-gift text-caramel shrink-0"></i>
                                <span>Ưu đãi: <?= htmlspecialchars($cb['reward']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-coffee/10 flex items-center justify-between gap-2">
                        <div>
                            <?php if (!empty($cb['no_stack'])): ?>
                                <span class="text-[11px] font-semibold text-coffee/80 flex items-center gap-1">
                                    <i class="fa-solid fa-ban text-[10px] text-red-600/70"></i> Không cộng dồn KM
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="openComboModal(<?= $cb['combo_id'] ?>, '<?= htmlspecialchars($cb['combo_name']) ?>', '<?= $cb['rule_type'] ?>', '<?= $cb['date_start'] ?>', '<?= $cb['date_end'] ?>', <?= !empty($cb['no_stack']) ? 'true' : 'false' ?>)"
                                class="h-10 px-4 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center gap-1.5 transition">
                                <i class="fa-solid fa-pen text-[11px] text-coffee"></i> Sửa
                            </button>
                            <form action="index.php?action=deleteCombo" method="POST" onsubmit="return confirm('Xóa chương trình này?')">
                                <input type="hidden" name="combo_id" value="<?= $cb['combo_id'] ?>">
                                <button type="submit"
                                    class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

</main>

<!-- ========================================================= -->
<!-- MODAL 1: Thêm / Sửa Sản phẩm lẻ                           -->
<!-- ========================================================= -->
<div id="prodModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('prodModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-5">
            <h3 id="prodModalTitle" class="text-lg font-extrabold text-brownie">Thêm sản phẩm</h3>
            <button type="button" onclick="closeModal('prodModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?action=saveProduct" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="item_id" id="prodIdInput" value="">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Tên sản phẩm</label>
                <input id="prodNameInput" name="item_name" type="text" placeholder="Ví dụ: Bánh Red Velvet" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Danh mục</label>
                    <select id="prodCatInput" name="category_id" class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm focus:outline-none focus:border-caramel">
                        <option value="1">Bánh Ngọt</option>
                        <option value="2">Cà Phê</option>
                        <option value="3">Trà & Trà Sữa</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Giá bán (VNĐ)</label>
                    <input id="prodPriceInput" name="price" type="number" placeholder="45000" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Trạng thái</label>
                <select id="prodStatusInput" name="status" class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
                    <option value="Còn món">Còn món</option>
                    <option value="Hết món">Hết món</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Hình ảnh món</label>
                <input type="file" name="image" accept="image/*"
                    class="w-full px-3 py-2.5 bg-cream/60 border border-coffee/25 rounded-xl text-sm text-coffee file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-brownie file:text-cream file:font-bold">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('prodModal')" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu sản phẩm</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 2: Tạo / Sửa Combo & Khuyến mãi đa tình huống       -->
<!-- ========================================================= -->
<div id="comboModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('comboModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-lg bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-5">
            <h3 id="comboModalTitle" class="text-lg font-extrabold text-brownie">Tạo Combo / Khuyến mãi</h3>
            <button type="button" onclick="closeModal('comboModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?action=saveCombo" method="POST" class="space-y-4">
            <input type="hidden" name="combo_id" id="comboIdInput" value="">

            <!-- 1. Tên chương trình -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Tên chương trình / Combo</label>
                <input id="comboNameInput" name="combo_name" type="text" placeholder="VD: Sinh nhật quán giảm 10% hoặc Mua 4 tặng 1" required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel">
            </div>

            <!-- 2. Thời gian áp dụng -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Ngày bắt đầu</label>
                    <input id="comboStartInput" name="date_start" type="date" value="<?= date('Y-m-d') ?>" required
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm focus:outline-none focus:border-caramel">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Ngày kết thúc</label>
                    <input id="comboEndInput" name="date_end" type="date" value="2026-12-31"
                        class="w-full px-3 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-sm focus:outline-none focus:border-caramel">
                </div>
            </div>

            <!-- 3. Chọn tình huống khuyến mãi (Tự động đổi các ô bên dưới) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Hình thức áp dụng</label>
                <select id="ruleTypeSelect" name="rule_type" onchange="toggleRuleFields()"
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie font-semibold text-sm focus:outline-none focus:border-caramel">
                    <option value="all_menu">TH1: Toàn bộ thực đơn (Dịp lễ, Sinh nhật quán...)</option>
                    <option value="any_qty">TH2: Mua X sản phẩm bất kỳ (VD: Mua 4 ly tặng 1)</option>
                    <option value="by_category">TH3: Theo Danh mục (VD: Mua 4 ly Cà phê tặng 1)</option>
                    <option value="specific_combo">TH4: Combo nhóm món cố định cụ thể</option>
                </select>
            </div>

            <!-- 4. Khu vực Điều kiện (Thay đổi linh hoạt theo Hình thức áp dụng) -->
            <div class="p-3.5 bg-cream/60 border border-coffee/15 rounded-2xl space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider text-coffee">Điều kiện áp dụng</div>

                <!-- TH1: Toàn quán -->
                <div id="condAllMenu" class="text-xs sm:text-sm text-brownie font-medium flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-caramel"></i>
                    <span>Tự động áp dụng cho toàn bộ món đang bán tại quán.</span>
                </div>

                <!-- TH2 & TH3: Số lượng tối thiểu + Danh mục -->
                <div id="condQtyCategory" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div id="condCategoryWrap" class="hidden">
                        <label class="block text-xs font-semibold text-coffee mb-1">Thuộc danh mục</label>
                        <select name="condition_category_id" class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-sm text-brownie">
                            <option value="2">Cà Phê Đặc Sản</option>
                            <option value="1">Bánh Ngọt Thủ Công</option>
                            <option value="3">Trà & Trà Sữa</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-coffee mb-1">Số lượng mua tối thiểu</label>
                        <input type="number" name="min_qty" value="4" min="1"
                            class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-sm text-brownie">
                    </div>
                </div>

                <!-- TH4: Chọn các món cố định -->
                <div id="condSpecificCombo" class="hidden space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-coffee">Chọn các món trong combo</span>
                        <button type="button" onclick="addComboItemRow()" class="text-xs font-bold text-caramel">+ Thêm món</button>
                    </div>
                    <div id="comboItemsContainer" class="space-y-2">
                        <div class="combo-item-row flex items-center gap-2">
                            <select name="variant_id[]" class="flex-1 px-3 py-2 bg-white border border-coffee/20 rounded-xl text-xs sm:text-sm text-brownie">
                                <option value="1">Bánh Mousse Choco Brownie (Cỡ vừa)</option>
                                <option value="3">Trà Đào (Size M)</option>
                                <option value="4">Trà Sữa Caramel Muối (Size L)</option>
                                <option value="5">Cà Phê Kem Muối (Size M)</option>
                            </select>
                            <button type="button" onclick="this.closest('.combo-item-row').remove()" class="w-9 h-9 rounded-xl bg-red-50 text-red-600 shrink-0">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Khu vực Quyền lợi / Ưu đãi nhận được -->
            <div class="p-3.5 bg-caramel/10 border border-caramel/30 rounded-2xl space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider text-brownie">Ưu đãi / Quà tặng nhận được</div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-semibold text-coffee mb-1">Loại ưu đãi</label>
                        <select id="rewardTypeSelect" name="promo_type" onchange="toggleRewardFields()"
                            class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-xs sm:text-sm font-semibold text-brownie">
                            <option value="percent">Giảm theo %</option>
                            <option value="fixed">Giảm tiền mặt (đ)</option>
                            <option value="free_item">Tặng món miễn phí</option>
                        </select>
                    </div>

                    <!-- Nhập giá trị giảm (% hoặc VNĐ) -->
                    <div id="rewardValueWrap">
                        <label id="rewardValueLabel" class="block text-xs font-semibold text-coffee mb-1">Mức giảm (%)</label>
                        <input type="number" name="promo_value" placeholder="VD: 10" value="10"
                            class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-sm text-brownie">
                    </div>

                    <!-- Hoặc chọn số lượng tặng nếu Tặng món -->
                    <div id="rewardGiftQtyWrap" class="hidden">
                        <label class="block text-xs font-semibold text-coffee mb-1">Số lượng tặng</label>
                        <input type="number" name="gift_qty" value="1" min="1"
                            class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-sm text-brownie">
                    </div>
                </div>

                <!-- Chọn kiểu tặng món (chỉ hiện khi chọn "Tặng món miễn phí") -->
                <div id="rewardGiftItemWrap" class="hidden space-y-2.5">
                    <div>
                        <label class="block text-xs font-semibold text-coffee mb-1">Cách chọn món tặng</label>
                        <select id="giftModeSelect" name="gift_mode" onchange="toggleGiftMode()"
                            class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-xs sm:text-sm font-semibold text-brownie">
                            <option value="any_cheaper">Khách tự chọn món bất kỳ (giá ≤ món đã mua)</option>
                            <option value="same_cat_cheaper">Khách tự chọn món cùng danh mục (giá ≤ món đã mua)</option>
                            <option value="fixed_item">Admin chỉ định cố định 1 món</option>
                        </select>
                    </div>
                    <div id="fixedGiftSelectWrap" class="hidden">
                        <label class="block text-xs font-semibold text-coffee mb-1">Món tặng cố định</label>
                        <select name="gift_variant_id" class="w-full px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-sm text-brownie">
                            <option value="4">Trà Sữa Caramel Muối (Size M)</option>
                            <option value="5">Cà Phê Kem Muối CoCake (Size M)</option>
                            <option value="1">Bánh Mousse Choco Brownie</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 6. Nút gạt chống cộng dồn khuyến mãi -->
            <label class="flex items-center justify-between gap-3 p-3.5 bg-cream/60 border border-coffee/15 rounded-2xl cursor-pointer select-none">
                <div class="min-w-0">
                    <div class="text-sm font-bold text-brownie">Không áp dụng chung KM khác</div>
                    <div class="text-xs text-coffee/80">Chặn cộng dồn với Voucher hoặc ưu đãi khác</div>
                </div>
                <input id="comboNoStackInput" type="checkbox" name="no_stack" value="1" checked
                    class="w-5 h-5 rounded border-coffee/30 accent-brownie shrink-0">
            </label>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('comboModal')" class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Hủy</button>
                <button type="submit" class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu chương trình</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Chuyển đổi giữa 2 Tab: [Sản phẩm] và [Combo]
    function switchMainTab(tab) {
        const isProd = (tab === 'products');
        document.getElementById('sectionProducts').classList.toggle('hidden', !isProd);
        document.getElementById('sectionCombos').classList.toggle('hidden', isProd);

        document.getElementById('mainTabProducts').className = isProd
            ? 'h-11 rounded-xl font-bold text-sm flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition'
            : 'h-11 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 text-coffee hover:bg-cream transition';

        document.getElementById('mainTabCombos').className = !isProd
            ? 'h-11 rounded-xl font-bold text-sm flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition'
            : 'h-11 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 text-coffee hover:bg-cream transition';
    }

    // Lọc & Tìm kiếm Sản phẩm
    function searchProducts() {
        const q = document.getElementById('prodSearch').value.toLowerCase();
        document.querySelectorAll('.prod-card').forEach(el => {
            el.classList.toggle('hidden', !el.dataset.name.includes(q));
        });
    }

    function filterProdCat(cat, btn) {
        document.querySelectorAll('.prod-tab').forEach(el => {
            el.className = 'prod-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee';
        });
        btn.className = 'prod-tab shrink-0 px-4 py-2 rounded-xl text-xs font-bold bg-brownie text-cream';

        document.querySelectorAll('.prod-card').forEach(el => {
            el.classList.toggle('hidden', !(cat === 'all' || el.dataset.cat === cat));
        });
    }

    function openProdModal(id = '', name = '', catId = '1', price = '', status = 'Còn món') {
        document.getElementById('prodIdInput').value = id;
        document.getElementById('prodModalTitle').textContent = id ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới';
        document.getElementById('prodNameInput').value = name;
        document.getElementById('prodCatInput').value = catId;
        document.getElementById('prodPriceInput').value = price;
        document.getElementById('prodStatusInput').value = status;
        openModal('prodModal');
    }

    // Lọc & Tìm kiếm Combo
    function searchCombos() {
        const q = document.getElementById('comboSearch').value.toLowerCase();
        document.querySelectorAll('.combo-card').forEach(el => {
            el.classList.toggle('hidden', !el.dataset.name.includes(q));
        });
    }

    function filterComboStatus(status, btn) {
        document.querySelectorAll('.combo-tab').forEach(el => {
            el.className = 'combo-tab shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-ivory border border-coffee/20 text-coffee';
        });
        btn.className = 'combo-tab shrink-0 px-4 py-2 rounded-xl text-xs font-bold bg-brownie text-cream';

        document.querySelectorAll('.combo-card').forEach(el => {
            el.classList.toggle('hidden', !(status === 'all' || el.dataset.status === status));
        });
    }

    function openComboModal(id = '', name = '', ruleType = 'all_menu', start = '', end = '', noStack = true) {
        document.getElementById('comboIdInput').value = id;
        document.getElementById('comboModalTitle').textContent = id ? 'Sửa chương trình' : 'Tạo Combo / Khuyến mãi';
        document.getElementById('comboNameInput').value = name;
        document.getElementById('ruleTypeSelect').value = ruleType;
        document.getElementById('comboNoStackInput').checked = !!noStack;
        if (start) document.getElementById('comboStartInput').value = start;
        if (end) document.getElementById('comboEndInput').value = end;
        toggleRuleFields();
        openModal('comboModal');
    }

    // Bật/tắt các ô Điều kiện theo đúng Tình huống (TH1, TH2, TH3, TH4)
    function toggleRuleFields() {
        const type = document.getElementById('ruleTypeSelect').value;
        document.getElementById('condAllMenu').classList.toggle('hidden', type !== 'all_menu');
        document.getElementById('condQtyCategory').classList.toggle('hidden', type !== 'any_qty' && type !== 'by_category');
        document.getElementById('condCategoryWrap').classList.toggle('hidden', type !== 'by_category');
        document.getElementById('condSpecificCombo').classList.toggle('hidden', type !== 'specific_combo');
    }

    // Bật/tắt các ô Quyền lợi (Giảm % / Tiền mặt / Tặng món)
    function toggleRewardFields() {
        const rType = document.getElementById('rewardTypeSelect').value;
        const isGift = (rType === 'free_item');
        document.getElementById('rewardValueWrap').classList.toggle('hidden', isGift);
        document.getElementById('rewardGiftQtyWrap').classList.toggle('hidden', !isGift);
        document.getElementById('rewardGiftItemWrap').classList.toggle('hidden', !isGift);
        document.getElementById('rewardValueLabel').textContent = (rType === 'percent') ? 'Mức giảm (%)' : 'Số tiền giảm (đ)';
        if (isGift) toggleGiftMode();
    }

    function toggleGiftMode() {
        const gMode = document.getElementById('giftModeSelect').value;
        document.getElementById('fixedGiftSelectWrap').classList.toggle('hidden', gMode !== 'fixed_item');
    }

    function addComboItemRow() {
        const container = document.getElementById('comboItemsContainer');
        const firstRow = container.querySelector('.combo-item-row');
        if (!firstRow) return;
        container.appendChild(firstRow.cloneNode(true));
    }
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>
