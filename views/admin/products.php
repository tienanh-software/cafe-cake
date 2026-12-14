<?php
declare(strict_types=1);

$pageTitle = 'Sản phẩm & Danh mục - CoCake';
$pageHeading = 'Sản phẩm & Danh mục';
$currentAdminPage = 'admin_products';
require __DIR__ . '/../layouts/admin/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <!-- Quản lý Danh mục -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs space-y-4">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-layer-group text-caramel"></i>
            <h2 class="font-bold text-brownie text-base">Thêm Danh mục</h2>
        </div>

        <form action="index.php?page=admin_category_store" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Tên danh mục</label>
                <input type="text" name="category_name" required placeholder="VD: Bánh Ngọt"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Trạng thái</label>
                <select name="status" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                    <option value="Hiển thị">Hiển thị</option>
                    <option value="Tạm ẩn">Tạm ẩn</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Mô tả</label>
                <input type="text" name="description" placeholder="Mô tả ngắn (không bắt buộc)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brownie text-cream text-sm font-bold hover:opacity-95 transition">
                    <i class="fa-solid fa-plus mr-1.5"></i>Thêm danh mục
                </button>
            </div>
        </form>

        <div class="pt-2 border-t border-coffee/15 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                    <tr>
                        <th class="px-3 py-2.5">Danh mục</th>
                        <th class="px-3 py-2.5">Trạng thái</th>
                        <th class="px-3 py-2.5 text-right">Xóa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee/10">
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="px-3 py-2.5">
                                <div class="font-bold text-brownie"><?= htmlspecialchars((string)$cat['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($cat['description'])): ?>
                                    <div class="text-xs text-coffee"><?= htmlspecialchars((string)$cat['description'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold <?= ($cat['status'] ?? '') === 'Hiển thị' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= htmlspecialchars((string)$cat['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <a href="index.php?page=admin_category_delete&id=<?= (int)$cat['category_id'] ?>"
                                   onclick="return confirm('Xóa danh mục này?')"
                                   class="inline-flex px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Thêm món mới -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-5 shadow-xs space-y-4">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-mug-hot text-caramel"></i>
            <h2 class="font-bold text-brownie text-base">Thêm Món mới</h2>
        </div>

        <form action="index.php?page=admin_product_store" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Tên món</label>
                <input type="text" name="item_name" required placeholder="VD: Latte Hạnh Nhân"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Danh mục</label>
                <select name="category_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                    <option value="">-- Chọn danh mục --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['category_id'] ?>">
                            <?= htmlspecialchars((string)$cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Size mặc định</label>
                <input type="text" name="default_variant_name" value="Size Vừa (M)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Giá bán (đ)</label>
                <input type="number" name="default_price" min="0" step="1000" value="35000" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Upload ảnh</label>
                <input type="file" name="image_file" accept="image/*"
                    class="w-full px-3 py-2 rounded-xl bg-cream/60 border border-coffee/20 text-xs text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Hoặc URL ảnh</label>
                <input type="text" name="image_url" placeholder="assets/images/..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Tùy chọn (Options)</label>
                <input type="text" name="options" placeholder="Ít đá, 50% đường..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie">
            </div>
            <div>
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Trạng thái</label>
                <select name="status" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm font-semibold text-brownie">
                    <option value="Còn món">Còn món</option>
                    <option value="Hết món">Hết món</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-coffee uppercase mb-1">Mô tả</label>
                <textarea name="description" rows="2" placeholder="Mô tả hương vị món..."
                    class="w-full px-3.5 py-2 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie"></textarea>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-caramel text-white text-sm font-bold hover:opacity-95 transition">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i>Lưu món mới
                </button>
            </div>
        </form>
    </section>
</div>

<!-- Danh sách món & biến thể -->
<section class="bg-ivory border border-coffee/15 rounded-2xl shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 border-b border-coffee/15 flex items-center justify-between">
        <h2 class="font-bold text-brownie text-base">Danh sách Món &amp; Biến thể (<?= count($products) ?>)</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">Món</th>
                    <th class="px-4 py-3">Trạng thái</th>
                    <th class="px-4 py-3">Biến thể (Size / Giá)</th>
                    <th class="px-4 py-3">Thêm biến thể</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-coffee/10">
                <?php foreach ($products as $prod): ?>
                    <?php
                        $itemId = (int)$prod['item_id'];
                        $variants = $variantsByItem[$itemId] ?? [];
                    ?>
                    <tr class="hover:bg-cream/40 transition">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($prod['image_url'])): ?>
                                    <img src="<?= htmlspecialchars((string)$prod['image_url'], ENT_QUOTES, 'UTF-8') ?>" alt=""
                                        class="w-12 h-12 rounded-xl object-cover border border-coffee/15 shrink-0">
                                <?php else: ?>
                                    <div class="w-12 h-12 rounded-xl bg-cream flex items-center justify-center text-coffee/50 shrink-0">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="font-bold text-brownie"><?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-xs text-coffee"><?= htmlspecialchars((string)($prod['category_name'] ?? 'Chưa phân loại'), ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <form action="index.php?page=admin_product_update" method="POST">
                                <input type="hidden" name="item_id" value="<?= $itemId ?>">
                                <input type="hidden" name="item_name" value="<?= htmlspecialchars((string)$prod['item_name'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="category_id" value="<?= (int)$prod['category_id'] ?>">
                                <input type="hidden" name="description" value="<?= htmlspecialchars((string)($prod['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="options" value="<?= htmlspecialchars((string)($prod['options'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="image_url" value="<?= htmlspecialchars((string)($prod['image_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <select name="status" onchange="this.form.submit()"
                                    class="px-2.5 py-1.5 rounded-lg bg-cream border border-coffee/20 text-xs font-semibold text-brownie">
                                    <option value="Còn món" <?= ($prod['status'] ?? '') === 'Còn món' ? 'selected' : '' ?>>Còn món</option>
                                    <option value="Hết món" <?= ($prod['status'] ?? '') === 'Hết món' ? 'selected' : '' ?>>Hết món</option>
                                </select>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <?php if (empty($variants)): ?>
                                <span class="text-xs font-semibold text-red-600">Chưa có biến thể</span>
                            <?php else: ?>
                                <div class="space-y-1">
                                    <?php foreach ($variants as $v): ?>
                                        <div class="flex items-center gap-2 text-xs">
                                            <span class="font-bold text-brownie"><?= htmlspecialchars((string)$v['variant_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="tabular-nums text-coffee font-semibold"><?= number_format((float)$v['price'], 0, ',', '.') ?>đ</span>
                                            <?php if ((float)$v['discount'] > 0): ?>
                                                <span class="text-red-600 font-semibold">(-<?= number_format((float)$v['discount'], 0, ',', '.') ?>đ)</span>
                                            <?php endif; ?>
                                            <a href="index.php?page=admin_variant_delete&id=<?= (int)$v['variant_id'] ?>"
                                               onclick="return confirm('Xóa biến thể này?')"
                                               class="text-red-600 hover:underline font-semibold">[Xóa]</a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <form action="index.php?page=admin_variant_store" method="POST" class="flex flex-wrap gap-1.5">
                                <input type="hidden" name="item_id" value="<?= $itemId ?>">
                                <input type="text" name="variant_name" placeholder="Size L" required class="w-20 px-2 py-1 rounded-lg bg-cream/60 border border-coffee/20 text-xs">
                                <input type="number" name="price" placeholder="Giá" min="0" step="1000" required class="w-20 px-2 py-1 rounded-lg bg-cream/60 border border-coffee/20 text-xs tabular-nums">
                                <input type="number" name="discount" placeholder="Giảm" min="0" step="1000" value="0" class="w-16 px-2 py-1 rounded-lg bg-cream/60 border border-coffee/20 text-xs tabular-nums">
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-brownie text-cream text-xs font-bold">+ Thêm</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="index.php?page=admin_product_delete&id=<?= $itemId ?>"
                               onclick="return confirm('Xóa món này?')"
                               class="inline-flex px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold hover:bg-red-700 transition">Xóa món</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
