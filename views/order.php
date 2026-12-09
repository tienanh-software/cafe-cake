<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$currentPage = 'order';

$orderContext = $_SESSION['order_context'] ?? [];

if (!is_array($orderContext) || empty($orderContext['table_id'])) {
    header('Location: index.php');
    exit;
}

$contextType = (string)($orderContext['type'] ?? 'dine_in');

$orderTypeValue = in_array($contextType, ['takeaway', 'Mang về'], true)
    ? 'takeaway'
    : 'dine_in';

$currentTable = (string)($orderContext['table_number'] ?? (
    $orderTypeValue === 'takeaway' ? 'TAKE AWAY' : 'Bàn 01'
));

$tableIdValue = (int)$orderContext['table_id'];

/*
|--------------------------------------------------------------------------
| DỮ LIỆU TỪ CONTROLLER
|--------------------------------------------------------------------------
| Controller cần truyền:
| $categories = danh sách danh mục
| $menuItems  = danh sách món, mỗi món có variants
*/

$categories = is_array($categories ?? null) ? $categories : [];
$menuItems = is_array($menuItems ?? null) ? $menuItems : [];

$sessionCart = $_SESSION['cart'] ?? [];

if (!is_array($sessionCart)) {
    $sessionCart = [];
    $_SESSION['cart'] = [];
}

/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/

$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

$formatMoney = static function ($amount): string {
    return number_format((float)$amount, 0, ',', '.') . 'đ';
};

/*
|--------------------------------------------------------------------------
| TÍNH GIỎ HÀNG TỪ SESSION
|--------------------------------------------------------------------------
*/

$totalQuantity = 0;
$finalTotal = 0;

foreach ($sessionCart as $cartItem) {
    $quantity = max(0, (int)($cartItem['quantity'] ?? 0));
    $price = max(0, (float)($cartItem['price'] ?? 0));

    $totalQuantity += $quantity;
    $finalTotal += $quantity * $price;
}

require __DIR__ . '/layouts/users/header.php';
?>

<main class="page-wrapper">

    <div class="section-header">
        <div>
            <h1 class="section-title">
                Thực đơn gọi món
            </h1>

            <p>
                <?= $e($currentTable) ?>
                ·
                <?= $orderTypeValue === 'takeaway' ? 'Mang về' : 'Dùng tại bàn' ?>
            </p>
        </div>

        <a href="index.php?action=cart" class="section-link">
            Xem giỏ hàng
            (<span id="header-cart-count"><?= $totalQuantity ?></span>)
        </a>
    </div>

    <!-- DANH MỤC -->
    <nav class="filter-bar" aria-label="Lọc danh mục món">

        <button type="button" class="filter-tab active" data-category="all">
            Tất cả
        </button>

        <?php foreach ($categories as $category): ?>
        <?php
                $categoryId = (int)($category['category_id'] ?? 0);
            ?>

        <button type="button" class="filter-tab" data-category="<?= $categoryId ?>">
            <?= $e($category['category_name'] ?? '') ?>
        </button>
        <?php endforeach; ?>

    </nav>

    <div class="order-layout">

        <!-- DANH SÁCH MÓN -->
        <section class="menu-list" aria-label="Danh sách món">

            <?php if (empty($menuItems)): ?>

            <div class="empty-cart-hint">
                Hiện chưa có món ăn hoặc đồ uống nào.
            </div>

            <?php else: ?>

            <?php foreach ($menuItems as $item): ?>

            <?php
                        $itemId = (int)($item['item_id'] ?? $item['id'] ?? 0);

                        $itemName = (string)(
                            $item['item_name'] ?? $item['name'] ?? 'Sản phẩm'
                        );

                        $itemImage = (string)(
                            $item['image_url'] ?? $item['image'] ?? ''
                        );

                        $categoryId = (int)($item['category_id'] ?? 0);

                        $variants = is_array($item['variants'] ?? null)
                            ? $item['variants']
                            : [];

                        // Chỉ hiển thị các biến thể có ID hợp lệ.
                        $variants = array_values(array_filter(
                            $variants,
                            static fn($variant) =>
                                is_array($variant)
                                && (int)($variant['variant_id'] ?? 0) > 0
                        ));

                        $firstVariant = $variants[0] ?? null;

                        $firstPrice = (float)(
                            $firstVariant['final_price'] ?? 0
                        );
                    ?>

            <?php if ($itemId <= 0 || empty($variants)): ?>
            <?php continue; ?>
            <?php endif; ?>

            <article class="menu-row" data-menu-item data-category="<?= $categoryId ?>">

                <div class="menu-row-thumb">

                    <?php if ($itemImage !== ''): ?>
                    <img src="<?= $e($itemImage) ?>" alt="<?= $e($itemName) ?>" class="menu-row-img" loading="lazy">
                    <?php else: ?>
                    <div class="menu-row-img">
                        Chưa có ảnh
                    </div>
                    <?php endif; ?>

                </div>

                <div class="menu-row-info">

                    <div class="menu-row-top">

                        <h2 class="menu-row-title">
                            <?= $e($itemName) ?>
                        </h2>

                        <span class="menu-row-price" data-item-price>
                            <?= $formatMoney($firstPrice) ?>
                        </span>

                    </div>

                    <!-- CHỌN BIẾN THỂ -->
                    <div class="size-dropdown">

                        <label class="size-trigger">
                            Phân loại:

                            <select class="variant-select" aria-label="Chọn phân loại <?= $e($itemName) ?>">

                                <?php foreach ($variants as $variant): ?>

                                <?php
                                                $variantId = (int)$variant['variant_id'];

                                                $variantName = (string)(
                                                    $variant['variant_name'] ?? 'Mặc định'
                                                );

                                                $variantPrice = (float)(
                                                    $variant['final_price'] ?? 0
                                                );
                                            ?>

                                <option value="<?= $variantId ?>" data-price="<?= $variantPrice ?>"
                                    data-variant-name="<?= $e($variantName) ?>">

                                    <?= $e($variantName) ?>
                                    -
                                    <?= $formatMoney($variantPrice) ?>

                                </option>

                                <?php endforeach; ?>

                            </select>
                        </label>

                    </div>

                    <div class="menu-row-controls">

                        <span class="selected-price">
                            Giá:
                            <strong data-selected-price>
                                <?= $formatMoney($firstPrice) ?>
                            </strong>
                        </span>

                        <button type="button" class="submit-order-btn add-to-cart-btn" data-add-to-cart>

                            <span class="button-text">
                                Thêm vào giỏ
                            </span>

                        </button>

                    </div>

                </div>

            </article>

            <?php endforeach; ?>

            <?php endif; ?>

        </section>

        <!-- TÓM TẮT GIỎ HÀNG -->
        <aside class="order-summary-card" aria-label="Tóm tắt giỏ hàng">

            <h2 class="summary-heading">
                Giỏ hàng — <?= $e($currentTable) ?>
            </h2>

            <div class="summary-items" id="order-cart-items">

                <?php if (empty($sessionCart)): ?>

                <p class="empty-cart-hint">
                    Chưa có món nào trong giỏ hàng.
                </p>

                <?php else: ?>

                <?php foreach ($sessionCart as $cartItem): ?>

                <?php
                            $variantId = (int)($cartItem['variant_id'] ?? 0);
                            $quantity = (int)($cartItem['quantity'] ?? 0);
                            $price = (float)($cartItem['price'] ?? 0);

                            if ($variantId <= 0 || $quantity <= 0) {
                                continue;
                            }
                        ?>

                <div class="summary-item">

                    <div>
                        <p class="summary-item-name">
                            <?= $quantity ?>x
                            <?= $e($cartItem['name'] ?? 'Sản phẩm') ?>
                        </p>

                        <p class="summary-item-note">
                            <?= $e($cartItem['variant_name'] ?? '') ?>
                        </p>
                    </div>

                    <span class="summary-item-price">
                        <?= $formatMoney($price * $quantity) ?>
                    </span>

                </div>

                <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="summary-total-row">

                <span>
                    Tổng cộng
                    (<span id="summary-cart-count"><?= $totalQuantity ?></span> món)
                </span>

                <span class="summary-total-amount" id="summary-cart-total">
                    <?= $formatMoney($finalTotal) ?>
                </span>

            </div>

            <a href="index.php?action=cart" class="submit-order-btn full-width-form"
                style="display:block;text-align:center;text-decoration:none">

                Xem giỏ hàng và thanh toán

            </a>

        </aside>

    </div>

</main>

<!-- THANH GIỎ HÀNG CỐ ĐỊNH -->
<div class="sticky-cart-bar" role="region" aria-label="Giỏ hàng nhanh">

    <div class="sticky-cart-inner">

        <div class="cart-bar-summary">

            <span class="cart-bar-count">
                <?= $e($currentTable) ?>
                ·
                <span id="sticky-cart-count"><?= $totalQuantity ?></span>
                món
            </span>

            <span class="cart-bar-total" id="sticky-cart-total">
                <?= $formatMoney($finalTotal) ?>
            </span>

        </div>

        <div class="cart-bar-actions">

            <a href="index.php?action=cart" class="cart-review-btn">
                Xem giỏ hàng
            </a>

            <a href="index.php?action=checkout" class="cart-submit-btn">
                Thanh toán
            </a>

        </div>

    </div>

</div>

<script>
(() => {
    'use strict';

    const updateCartUrl = 'index.php?action=updateCart';

    const money = (value) => {
        return new Intl.NumberFormat('vi-VN').format(value) + 'đ';
    };

    /**
     * Gửi yêu cầu cập nhật giỏ hàng đến PHP.
     */
    async function sendCartRequest(data) {
        const formData = new FormData();

        Object.entries(data).forEach(([key, value]) => {
            formData.append(key, value);
        });

        const response = await fetch(updateCartUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData,
            cache: 'no-store'
        });

        if (!response.ok) {
            throw new Error('Không thể kết nối đến máy chủ.');
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Không thể cập nhật giỏ hàng.');
        }

        return result;
    }

    /**
     * Đồng bộ thông tin giỏ hàng trên giao diện.
     */
    function renderCart(result) {
        const count = Number(result.cartQuantity || 0);
        const total = Number(result.cartTotal || 0);
        const cart = Array.isArray(result.cart) ? result.cart : [];

        document.querySelectorAll(
            '#header-cart-count, #summary-cart-count, #sticky-cart-count'
        ).forEach(element => {
            element.textContent = count;
        });

        document.querySelectorAll(
            '#summary-cart-total, #sticky-cart-total'
        ).forEach(element => {
            element.textContent = money(total);
        });

        const cartContainer = document.getElementById('order-cart-items');

        if (!cartContainer) return;

        cartContainer.replaceChildren();

        const items = Object.values(cart);

        if (items.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'empty-cart-hint';
            empty.textContent = 'Chưa có món nào trong giỏ hàng.';
            cartContainer.appendChild(empty);
            return;
        }

        items.forEach(item => {
            const quantity = Number(item.quantity || 0);
            const price = Number(item.price || 0);

            const row = document.createElement('div');
            row.className = 'summary-item';

            const info = document.createElement('div');

            const name = document.createElement('p');
            name.className = 'summary-item-name';
            name.textContent = `${quantity}x ${item.name || 'Sản phẩm'}`;

            const variant = document.createElement('p');
            variant.className = 'summary-item-note';
            variant.textContent = item.variant_name || '';

            const amount = document.createElement('span');
            amount.className = 'summary-item-price';
            amount.textContent = money(price * quantity);

            info.append(name, variant);
            row.append(info, amount);

            cartContainer.appendChild(row);
        });
    }

    /**
     * Thay đổi giá khi chọn biến thể.
     */
    document.querySelectorAll('.menu-row').forEach(row => {
        const select = row.querySelector('.variant-select');
        const priceElement = row.querySelector('[data-selected-price]');
        const mainPrice = row.querySelector('[data-item-price]');

        if (!select) return;

        select.addEventListener('change', () => {
            const option = select.selectedOptions[0];
            const price = Number(option.dataset.price || 0);

            if (priceElement) {
                priceElement.textContent = money(price);
            }

            if (mainPrice) {
                mainPrice.textContent = money(price);
            }
        });
    });

    /**
     * Thêm món vào giỏ hàng.
     */
    document.querySelectorAll('[data-add-to-cart]').forEach(button => {
        button.addEventListener('click', async () => {
            const row = button.closest('.menu-row');
            const select = row?.querySelector('.variant-select');

            if (!select || !select.value) {
                alert('Vui lòng chọn phân loại sản phẩm.');
                return;
            }

            const buttonText = button.querySelector('.button-text');
            const originalText = buttonText?.textContent || 'Thêm vào giỏ';

            button.disabled = true;

            if (buttonText) {
                buttonText.textContent = 'Đang thêm...';
            }

            try {
                const result = await sendCartRequest({
                    op: 'add',
                    variant_id: select.value,
                    quantity: 1
                });

                renderCart(result);

                if (buttonText) {
                    buttonText.textContent = 'Đã thêm ✓';
                }

                setTimeout(() => {
                    if (buttonText) {
                        buttonText.textContent = originalText;
                    }
                }, 1200);

            } catch (error) {
                alert(error.message);
                if (buttonText) {
                    buttonText.textContent = originalText;
                }
            } finally {
                button.disabled = false;
            }
        });
    });

    /**
     * Lọc món theo danh mục.
     */
    const filterButtons = document.querySelectorAll('[data-category]');
    const menuRows = document.querySelectorAll('[data-menu-item]');

    filterButtons.forEach(button => {
        button.addEventListener('click', () => {
            const category = button.dataset.category;

            filterButtons.forEach(item => {
                item.classList.remove('active');
            });

            button.classList.add('active');

            menuRows.forEach(row => {
                const matches = category === 'all' ||
                    row.dataset.category === category;

                row.style.display = matches ? '' : 'none';
            });
        });
    });

})();
</script>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>