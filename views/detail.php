<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$product = $product ?? $item ?? [];
$variants = is_array($variants ?? null) ? $variants : [];
$activeCombos = is_array($activeCombos ?? null) ? $activeCombos : [];
$optionsList = is_array($optionsList ?? null) ? $optionsList : [];
$orderContext = is_array($orderContext ?? null) ? $orderContext : [];

function detailEscape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$itemId = (int)($product['item_id'] ?? $product['id'] ?? 0);
$itemName = (string)($product['item_name'] ?? $product['name'] ?? 'Sản phẩm');
$itemDescription = (string)($product['description'] ?? '');
$itemImage = (string)($product['image_url'] ?? $product['image'] ?? '');

$orderType = ($orderContext['type'] ?? '') === 'takeaway'
    ? 'takeaway'
    : 'dine_in';

$tableNumber = (string)($orderContext['table_number'] ?? '');

$availableVariants = [];

foreach ($variants as $variant) {
    if (!is_array($variant)) {
        continue;
    }

    $variantId = (int)($variant['variant_id'] ?? 0);
    $variantPrice = (float)($variant['final_price'] ?? $variant['price'] ?? 0);

    if ($variantId <= 0) {
        continue;
    }

    $variant['variant_id'] = $variantId;
    $variant['final_price'] = $variantPrice;

    $availableVariants[] = $variant;
}

$selectedVariantId = (int)($availableVariants[0]['variant_id'] ?? 0);

$cartQuantity = 0;

foreach (($_SESSION['cart'] ?? []) as $cartItem) {
    $cartQuantity += max(0, (int)($cartItem['quantity'] ?? 0));
}

$cartMessage = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

$checkoutError = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= detailEscape($itemName) ?> | CoCake</title>

    <style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: Arial, Helvetica, sans-serif;
        background: #fffaf5;
        color: #34251f;
    }

    a {
        color: inherit;
        text-decoration: none;
    }

    button {
        font: inherit;
    }

    .detail-header {
        background: #ffffff;
        border-bottom: 1px solid #f0e3d9;
        padding: 17px 6%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
    }

    .brand {
        font-size: 25px;
        font-weight: 800;
        color: #a65b3e;
    }

    .header-right {
        display: flex;
        align-items: center;
        gap: 15px;
        font-size: 14px;
    }

    .cart-link {
        background: #a65b3e;
        color: #fff;
        padding: 11px 17px;
        border-radius: 25px;
        font-weight: 700;
    }

    .page-container {
        width: min(1100px, 92%);
        margin: 35px auto 70px;
    }

    .breadcrumb {
        font-size: 14px;
        color: #927d71;
        margin-bottom: 25px;
    }

    .breadcrumb a:hover {
        color: #a65b3e;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 45px;
        align-items: start;
    }

    .product-image {
        width: 100%;
        aspect-ratio: 1 / 1;
        object-fit: cover;
        border-radius: 20px;
        background: #f1e6dc;
    }

    .image-placeholder {
        aspect-ratio: 1 / 1;
        border-radius: 20px;
        background: #f1e6dc;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #a18b7c;
        font-size: 70px;
    }

    .product-category {
        color: #a65b3e;
        font-weight: 700;
        font-size: 13px;
        text-transform: uppercase;
        margin-bottom: 10px;
    }

    .product-title {
        font-size: 32px;
        line-height: 1.3;
        margin: 0 0 15px;
    }

    .product-description {
        color: #806f65;
        line-height: 1.7;
        margin-bottom: 25px;
    }

    .section-title {
        font-size: 17px;
        font-weight: 700;
        margin: 24px 0 12px;
    }

    .variant-list {
        display: grid;
        gap: 10px;
    }

    .variant-option {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 15px;
        border: 1px solid #e9d8cd;
        border-radius: 12px;
        cursor: pointer;
        transition: .2s;
        background: #fff;
    }

    .variant-option:has(input:checked) {
        border-color: #a65b3e;
        background: #fff3eb;
    }

    .variant-option input {
        accent-color: #a65b3e;
    }

    .detail-cart-form {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 20px;
    }

    .detail-cart-form input,
    .detail-cart-form select {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
    }

    .detail-cart-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .btn-add-cart,
    .btn-view-cart {
        flex: 1;
        min-width: 160px;
        padding: 13px 16px;
        border: none;
        border-radius: 8px;
        text-align: center;
        text-decoration: none;
        font-weight: 700;
        cursor: pointer;
    }

    .btn-add-cart {
        background: #b76e45;
        color: white;
    }

    .btn-view-cart {
        background: #f4eee9;
        color: #805237;
    }

    .btn-add-cart:hover {
        background: #965737;
    }

    .btn-view-cart:hover {
        background: #eadbd0;
    }

    .variant-name {
        font-weight: 700;
    }

    .variant-price {
        color: #a65b3e;
        font-weight: 700;
        white-space: nowrap;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 18px;
        width: fit-content;
        border: 1px solid #e9d8cd;
        border-radius: 30px;
        padding: 7px 12px;
        background: #fff;
    }

    .quantity-control button {
        border: none;
        background: transparent;
        font-size: 22px;
        width: 28px;
        cursor: pointer;
        color: #a65b3e;
    }

    .quantity-control input {
        width: 35px;
        text-align: center;
        border: none;
        outline: none;
        font-size: 16px;
        font-weight: 700;
    }

    .selected-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 25px 0;
        padding: 17px;
        background: #fff1e7;
        border-radius: 12px;
    }

    .total-price {
        font-size: 23px;
        font-weight: 800;
        color: #a65b3e;
    }

    .add-cart-button {
        width: 100%;
        padding: 16px;
        border: none;
        border-radius: 30px;
        background: #a65b3e;
        color: #fff;
        font-weight: 700;
        font-size: 16px;
        cursor: pointer;
        transition: .2s;
    }

    .add-cart-button:hover {
        background: #85452f;
    }

    .add-cart-button:disabled {
        background: #b9aaa2;
        cursor: not-allowed;
    }

    .context-box {
        background: #fff;
        border: 1px solid #f0e3d9;
        padding: 13px 16px;
        border-radius: 12px;
        margin-bottom: 20px;
        color: #806f65;
        font-size: 14px;
    }

    .notice {
        padding: 13px 16px;
        border-radius: 10px;
        margin-bottom: 20px;
        background: #eaf8ed;
        color: #246b36;
    }

    .error-notice {
        background: #fff0ed;
        color: #a33124;
    }

    .combo-list {
        margin-top: 35px;
        padding: 20px;
        background: #fff;
        border-radius: 15px;
        border: 1px solid #f0e3d9;
    }

    .combo-list h3 {
        margin-top: 0;
    }

    .combo-item {
        padding: 10px 0;
        border-bottom: 1px solid #f1e8e2;
        color: #806f65;
    }

    .combo-item:last-child {
        border-bottom: none;
    }

    @media (max-width: 768px) {
        .detail-grid {
            grid-template-columns: 1fr;
            gap: 25px;
        }

        .product-title {
            font-size: 26px;
        }

        .page-container {
            margin-top: 22px;
        }

        .detail-header {
            padding: 14px 4%;
        }

        .brand {
            font-size: 21px;
        }
    }
    </style>
</head>

<body>

    <header class="detail-header">
        <a href="index.php?page=home" class="brand">CoCake</a>

        <div class="header-right">
            <?php if ($orderType === 'takeaway'): ?>
            <span>Đơn mang đi</span>
            <?php elseif ($tableNumber !== ''): ?>
            <span>Bàn <?= detailEscape($tableNumber) ?></span>
            <?php endif; ?>

            <a href="index.php?page=checkout" class="cart-link">
                Giỏ hàng (<?= $cartQuantity ?>)
            </a>
        </div>
    </header>

    <main class="page-container">

        <div class="breadcrumb">
            <a href="index.php?page=home">Trang chủ</a>
            / Chi tiết sản phẩm
        </div>

        <?php if ($cartMessage !== ''): ?>
        <div class="notice">
            <?= detailEscape($cartMessage) ?>
        </div>
        <?php endif; ?>

        <?php if ($checkoutError !== ''): ?>
        <div class="notice error-notice">
            <?= detailEscape($checkoutError) ?>
        </div>
        <?php endif; ?>

        <div class="context-box">
            <?php if ($orderType === 'takeaway'): ?>
            Bạn đang đặt món theo hình thức <strong>Mang đi</strong>.
            <?php else: ?>
            Bạn đang đặt món tại
            <strong>
                <?= $tableNumber !== ''
                    ? 'Bàn ' . detailEscape($tableNumber)
                    : 'bàn đã quét QR' ?>
            </strong>.
            <?php endif; ?>
        </div>

        <div class="detail-grid">

            <div>
                <?php if ($itemImage !== ''): ?>
                <img class="product-image" src="<?= detailEscape($itemImage) ?>" alt="<?= detailEscape($itemName) ?>"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                <div class="image-placeholder" style="display:none;">
                    ☕
                </div>
                <?php else: ?>
                <div class="image-placeholder">
                    ☕
                </div>
                <?php endif; ?>
            </div>

            <div>
                <div class="product-category">
                    <?= detailEscape($product['category_name'] ?? 'CoCake Menu') ?>
                </div>

                <h1 class="product-title">
                    <?= detailEscape($itemName) ?>
                </h1>

                <div class="product-description">
                    <?= nl2br(detailEscape($itemDescription !== ''
                    ? $itemDescription
                    : 'Thưởng thức hương vị thơm ngon từ CoCake.')) ?>
                </div>

                <?php if (empty($availableVariants)): ?>

                <div class="notice error-notice">
                    Sản phẩm hiện chưa có biến thể khả dụng.
                </div>

                <?php else: ?>
                <form action="index.php" method="GET" class="detail-cart-form">
                    <input type="hidden" name="page" value="updateCart">
                    <input type="hidden" name="op" value="add">

                    <div class="detail-quantity">
                        <label for="cartQuantity">Số lượng</label>
                        <input type="number" id="cartQuantity" name="quantity" value="1" min="1" max="99" required>
                    </div>

                    <label for="cartVariant">Chọn phân loại</label>
                    <select name="variant_id" id="cartVariant" required>
                        <?php foreach ($variants as $variant): ?>
                        <?php
            $variantId = (int)($variant['variant_id'] ?? 0);
            $variantName = $variant['variant_name'] ?? 'Mặc định';
            $variantPrice = (float)($variant['final_price'] ?? $variant['price'] ?? 0);
            ?>

                        <?php if ($variantId > 0): ?>
                        <option value="<?= $variantId ?>">
                            <?= htmlspecialchars($variantName, ENT_QUOTES, 'UTF-8') ?>
                            - <?= number_format($variantPrice, 0, ',', '.') ?>đ
                        </option>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </select>

                    <div class="detail-cart-actions">
                        <button type="submit" class="btn-add-cart">
                            <i class="fas fa-cart-plus"></i>
                            Thêm vào giỏ hàng
                        </button>

                        <a href="index.php?page=cart" class="btn-view-cart">
                            <i class="fas fa-shopping-cart"></i>
                            Xem giỏ hàng
                        </a>
                    </div>
                </form>

                <?php endif; ?>

            </div>

        </div>

        <?php if (!empty($activeCombos)): ?>

        <section class="combo-list">
            <h3>Combo áp dụng cho sản phẩm</h3>

            <?php foreach ($activeCombos as $combo): ?>
            <div class="combo-item">
                <strong>
                    <?= detailEscape($combo['combo_name'] ?? 'Combo') ?>
                </strong>

                <?php if (!empty($combo['description'])): ?>
                <div>
                    <?= detailEscape($combo['description']) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </section>

        <?php endif; ?>

    </main>

    <script>
    (function() {
        const variantInputs = document.querySelectorAll(
            'input[name="variant_id"]'
        );

        const quantityInput = document.getElementById('quantity');
        const totalPriceElement = document.getElementById('totalPrice');

        const decreaseButton = document.getElementById('decreaseQuantity');
        const increaseButton = document.getElementById('increaseQuantity');

        if (!quantityInput || !totalPriceElement) {
            return;
        }

        function getSelectedPrice() {
            const selected = document.querySelector(
                'input[name="variant_id"]:checked'
            );

            return selected ?
                Number(selected.dataset.price || 0) :
                0;
        }

        function formatMoney(value) {
            return new Intl.NumberFormat('vi-VN').format(value) + 'đ';
        }

        function updateTotal() {
            const quantity = Number(quantityInput.value || 1);
            const price = getSelectedPrice();

            totalPriceElement.textContent = formatMoney(
                price * quantity
            );
        }

        variantInputs.forEach(input => {
            input.addEventListener('change', updateTotal);
        });

        decreaseButton?.addEventListener('click', function() {
            const current = Number(quantityInput.value || 1);

            if (current > 1) {
                quantityInput.value = current - 1;
                updateTotal();
            }
        });

        increaseButton?.addEventListener('click', function() {
            const current = Number(quantityInput.value || 1);

            if (current < 99) {
                quantityInput.value = current + 1;
                updateTotal();
            }
        });

        updateTotal();
    })();
    </script>

</body>

</html>