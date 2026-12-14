<?php
declare(strict_types=1);

    require __DIR__ . '/layouts/users/header.php';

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


    <style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: 'Be Vietnam Pro', Arial, Helvetica, sans-serif;
        background: #fdf9f4;
        color: #34251f;
        -webkit-font-smoothing: antialiased;
    }

    a {
        color: inherit;
        text-decoration: none;
    }

    button,
    input,
    select {
        font: inherit;
    }

    .detail-header {
        background: #ffffff;
        border-bottom: 1px solid #efe3d8;
        padding: 15px 6%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
    }

    .brand {
        font-size: 24px;
        font-weight: 800;
        color: #9e5838;
        letter-spacing: -0.02em;
    }

    .header-right {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
    }

    .header-table-pill {
        background: #f5ebdd;
        color: #3b2922;
        padding: 8px 16px;
        border-radius: 9999px;
        font-weight: 600;
        font-size: 13px;
        white-space: nowrap;
    }

    .cart-link {
        background: #9e5838;
        color: #fff;
        padding: 10px 18px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        white-space: nowrap;
        transition: background-color 0.18s ease;
    }

    .cart-link:hover {
        background: #7f4328;
    }

    .page-container {
        width: min(1060px, 92%);
        margin: 28px auto 64px;
    }

    .breadcrumb {
        font-size: 13px;
        color: #978276;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .breadcrumb a {
        transition: color 0.18s ease;
    }

    .breadcrumb a:hover {
        color: #9e5838;
    }

    .breadcrumb-current {
        color: #5b3e31;
        font-weight: 600;
    }

    .context-box {
        background: #ffffff;
        border: 1px solid #efe3d8;
        padding: 13px 18px;
        border-radius: 12px;
        margin-bottom: 24px;
        color: #6e5c52;
        font-size: 13.5px;
        line-height: 1.5;
    }

    .context-box strong {
        color: #34251f;
        font-weight: 700;
    }

    .notice {
        padding: 13px 16px;
        border-radius: 12px;
        margin-bottom: 20px;
        background: #eaf8ed;
        border: 1px solid #cdebd4;
        color: #246b36;
        font-size: 14px;
        font-weight: 500;
    }

    .error-notice {
        background: #fff1ee;
        border-color: #f5d3cc;
        color: #a33124;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 44px;
        align-items: start;
    }

    .product-media {
        width: 100%;
    }

    .product-image {
        width: 100%;
        aspect-ratio: 1 / 1;
        object-fit: cover;
        display: block;
        border-radius: 22px;
        background: #f1e6dc;
        border: 1px solid rgba(59, 41, 34, 0.06);
        box-shadow: 0 12px 30px rgba(59, 41, 34, 0.06);
    }

    .image-placeholder {
        width: 100%;
        aspect-ratio: 1 / 1;
        border-radius: 22px;
        background: #f3e9df;
        border: 1px solid #eadcd0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #a18b7c;
        font-size: 72px;
    }

    .product-info {
        padding-top: 6px;
    }

    .product-category {
        color: #a15536;
        font-weight: 700;
        font-size: 12px;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin-bottom: 10px;
    }

    .product-title {
        font-size: clamp(26px, 3vw, 33px);
        font-weight: 800;
        line-height: 1.24;
        letter-spacing: -0.02em;
        color: #2f201a;
        margin: 0 0 10px;
    }

    .product-description {
        color: #7c6b61;
        font-size: 15px;
        line-height: 1.65;
        margin-bottom: 16px;
    }

    .product-price-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding-bottom: 18px;
        margin-bottom: 18px;
        border-bottom: 1px solid #ede0d5;
    }

    .product-price {
        font-size: 27px;
        font-weight: 800;
        color: #462a1d;
        letter-spacing: -0.02em;
        line-height: 1.1;
    }

    .variant-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 12px;
        border-radius: 9999px;
        background: #ffffff;
        border: 1px solid #eadad0;
        color: #8a7568;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
    }

    .detail-cart-form {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .form-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .field-label {
        font-size: 13.5px;
        font-weight: 700;
        color: #34251f;
    }

    .quantity-control {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        height: 44px;
        border: 1px solid #e6d7cb;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
    }

    .qty-btn {
        width: 40px;
        height: 100%;
        border: none;
        background: transparent;
        color: #6c5548;
        font-size: 18px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.16s ease, color 0.16s ease;
    }

    .qty-btn:hover {
        background: #faf3ec;
        color: #34251f;
    }

    .qty-btn:active {
        background: #f1e4d8;
    }

    .quantity-control input[type="number"] {
        width: 44px;
        height: 100%;
        border: none;
        outline: none;
        background: transparent;
        text-align: center;
        font-size: 15px;
        font-weight: 700;
        color: #34251f;
        padding: 0;
        -moz-appearance: textfield;
    }

    .quantity-control input[type="number"]::-webkit-inner-spin-button,
    .quantity-control input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .variant-select-wrap {
        position: relative;
        width: 100%;
    }

    .variant-select {
        width: 100%;
        height: 46px;
        padding: 0 40px 0 14px;
        border: 1px solid #e6d7cb;
        border-radius: 12px;
        background-color: #ffffff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236c5548' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 15px;
        color: #34251f;
        font-size: 14px;
        font-weight: 500;
        appearance: none;
        -webkit-appearance: none;
        cursor: pointer;
        outline: none;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .variant-select:focus {
        border-color: #b16a43;
        box-shadow: 0 0 0 3px rgba(177, 106, 67, 0.12);
    }

    .detail-cart-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 2px;
    }

    .btn-add-cart,
    .btn-view-cart {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 46px;
        padding: 12px 16px;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        text-align: center;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.18s ease, transform 0.15s ease;
    }

    .btn-add-cart {
        background: #b16a43;
        color: #ffffff;
    }

    .btn-add-cart:hover {
        background: #965737;
        transform: translateY(-1px);
    }

    .btn-view-cart {
        background: #f2ece6;
        color: #4b352a;
    }

    .btn-view-cart:hover {
        background: #e8ddd3;
        transform: translateY(-1px);
    }

    .combo-list {
        margin-top: 38px;
        padding: 0;
        background: transparent;
        border: none;
    }

    .combo-list h3 {
        margin: 0 0 14px;
        font-size: 18px;
        font-weight: 800;
        color: #2f201a;
    }

    .combo-items-wrap {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .combo-item {
        display: flex;
        align-items: stretch;
        gap: 20px;
        padding: 18px 20px;
        background: #ffffff;
        border: 1px solid #efe3d8;
        border-radius: 18px;
        box-shadow: 0 4px 16px rgba(59, 41, 34, 0.03);
    }

    .combo-thumb {
        width: 112px;
        height: 112px;
        border-radius: 14px;
        flex-shrink: 0;
        overflow: hidden;
    }

    .combo-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .combo-thumb-placeholder {
        width: 100%;
        height: 100%;
        border-radius: 14px;
        background: #f2e6da;
        border: 1.5px dashed #d7c3b2;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 10px;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.35;
        color: #8c7669;
    }

    .combo-info {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .combo-name {
        display: block;
        font-size: 16.5px;
        font-weight: 800;
        color: #2f201a;
        line-height: 1.35;
    }

    .combo-desc {
        margin-top: 4px;
        font-size: 13.5px;
        line-height: 1.5;
        color: #7e6d63;
    }

    .combo-price-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 8px;
    }

    .combo-price {
        font-size: 20px;
        font-weight: 800;
        color: #2f201a;
        line-height: 1.15;
    }

    .combo-original-price {
        font-size: 13.5px;
        color: #9b887d;
        text-decoration: line-through;
    }

    .combo-save-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 9999px;
        background: #e3f5e8;
        color: #1f7a3f;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.2;
    }

    .combo-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: auto;
        padding-top: 12px;
    }

    .combo-detail-link {
        font-size: 13.5px;
        font-weight: 500;
        color: #6f5d52;
        text-decoration: underline;
        text-underline-offset: 3px;
        transition: color 0.16s ease;
    }

    .combo-detail-link:hover {
        color: #9e5838;
    }

    .combo-view-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 22px;
        border-radius: 11px;
        background: #9c5633;
        border: none;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color 0.18s ease, transform 0.15s ease;
    }

    .combo-view-btn:hover {
        background: #804325;
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .detail-header {
            padding: 13px 4%;
        }

        .brand {
            font-size: 20px;
        }

        .page-container {
            margin: 20px auto 48px;
        }

        .detail-grid {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .product-title {
            font-size: 25px;
        }

        .product-price {
            font-size: 24px;
        }

        .detail-cart-actions {
            grid-template-columns: 1fr;
        }

        .combo-list {
            margin-top: 28px;
        }

        .combo-item {
            flex-direction: column;
            align-items: stretch;
            gap: 14px;
            padding: 16px;
        }

        .combo-thumb {
            width: 88px;
            height: 88px;
        }

        .combo-actions {
            flex-wrap: wrap;
        }

        .combo-view-btn {
            padding: 10px 18px;
        }
    }
    </style>

<body>


    <main class="page-container">

        <div class="breadcrumb">
            <a href="index.php?page=home">Trang chủ</a>
            <span>/</span>
            <span class="breadcrumb-current">Chi tiết sản phẩm</span>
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

            <div class="product-media">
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

            <div class="product-info">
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

                <?php if (!empty($availableVariants)): ?>
                <?php
                    $firstVariant = $availableVariants[0];
                    $firstVariantName = (string)($firstVariant['variant_name'] ?? 'Phần tiêu chuẩn');
                    $firstVariantPrice = (float)($firstVariant['final_price'] ?? $firstVariant['price'] ?? 0);
                ?>
                <div class="product-price-row">
                    <span class="product-price" id="selectedVariantPrice">
                        <?= number_format($firstVariantPrice, 0, ',', '.') ?>đ
                    </span>
                    <span class="variant-badge" id="selectedVariantBadge">
                        <?= detailEscape($firstVariantName) ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if (empty($availableVariants)): ?>

                <div class="notice error-notice">
                    Sản phẩm hiện chưa có biến thể khả dụng.
                </div>

                <?php else: ?>
                <form action="index.php" method="GET" class="detail-cart-form">
                    <input type="hidden" name="page" value="updateCart">
                    <input type="hidden" name="op" value="add">

                    <div class="form-field">
                        <label for="cartQuantity" class="field-label">Số lượng</label>
                        <div class="quantity-control">
                            <button type="button" id="decreaseQuantity" class="qty-btn" aria-label="Giảm số lượng">−</button>
                            <input type="number" id="cartQuantity" name="quantity" value="1" min="1" max="99" required>
                            <button type="button" id="increaseQuantity" class="qty-btn" aria-label="Tăng số lượng">+</button>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="cartVariant" class="field-label">Chọn phân loại</label>
                        <div class="variant-select-wrap">
                            <select name="variant_id" id="cartVariant" class="variant-select" required>
                                <?php foreach ($variants as $variant): ?>
                                <?php
                    $variantId = (int)($variant['variant_id'] ?? 0);
                    $variantName = $variant['variant_name'] ?? 'Mặc định';
                    $variantPrice = (float)($variant['final_price'] ?? $variant['price'] ?? 0);
                    ?>

                                <?php if ($variantId > 0): ?>
                                <option value="<?= $variantId ?>"
                                    data-price="<?= $variantPrice ?>"
                                    data-name="<?= detailEscape($variantName) ?>">
                                    <?= htmlspecialchars($variantName, ENT_QUOTES, 'UTF-8') ?>
                                    - <?= number_format($variantPrice, 0, ',', '.') ?>đ
                                </option>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="detail-cart-actions">
                        <button type="submit" class="btn-add-cart">
                            Thêm vào giỏ hàng
                        </button>

                        <a href="index.php?page=cart" class="btn-view-cart">
                            Xem giỏ hàng
                        </a>
                    </div>
                </form>

                <?php endif; ?>

            </div>

        </div>

        <?php if (!empty($activeCombos)): ?>

        <section class="combo-list">
            <h3>Mua theo Combo tiết kiệm hơn</h3>

            <div class="combo-items-wrap">
                <?php foreach ($activeCombos as $combo): ?>
                <?php
                    $comboId = (int)($combo['combo_id'] ?? $combo['id'] ?? 0);
                    $comboHref = !empty($combo['href'])
                        ? (string)$combo['href']
                        : ($comboId > 0 ? 'index.php?page=combo&id=' . $comboId : 'index.php?page=home');
                    $comboImage = (string)($combo['image_url'] ?? $combo['image'] ?? '');
                    $comboPrice = (float)($combo['combo_price'] ?? $combo['promo_price'] ?? $combo['final_price'] ?? $combo['price'] ?? 0);
                    $comboOriginalPrice = (float)($combo['original_price'] ?? $combo['total_price'] ?? 0);
                    $comboSave = (float)($combo['discount_amount'] ?? $combo['save_amount'] ?? ($comboOriginalPrice > $comboPrice && $comboPrice > 0 ? $comboOriginalPrice - $comboPrice : 0));
                ?>
                <div class="combo-item">
                    <div class="combo-thumb">
                        <?php if ($comboImage !== ''): ?>
                        <img src="<?= detailEscape($comboImage) ?>" alt="<?= detailEscape($combo['combo_name'] ?? 'Combo') ?>"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="combo-thumb-placeholder" style="display:none;">Ảnh<br>combo</div>
                        <?php else: ?>
                        <div class="combo-thumb-placeholder">Ảnh<br>combo</div>
                        <?php endif; ?>
                    </div>

                    <div class="combo-info">
                        <strong class="combo-name">
                            <?= detailEscape($combo['combo_name'] ?? 'Combo') ?>
                        </strong>

                        <?php if (!empty($combo['description'])): ?>
                        <div class="combo-desc">
                            <?= detailEscape($combo['description']) ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($comboPrice > 0): ?>
                        <div class="combo-price-row">
                            <span class="combo-price">
                                <?= number_format($comboPrice, 0, ',', '.') ?>đ
                            </span>

                            <?php if ($comboOriginalPrice > $comboPrice): ?>
                            <span class="combo-original-price">
                                <?= number_format($comboOriginalPrice, 0, ',', '.') ?>đ
                            </span>
                            <?php endif; ?>

                            <?php if ($comboSave > 0): ?>
                            <span class="combo-save-badge">
                                Tiết kiệm <?= number_format($comboSave, 0, ',', '.') ?>đ
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php
                            $comboId = (int)($combo['combo_id'] ?? $combo['id'] ?? 0);
                            $comboVariantId = (int)($combo['variant_id'] ?? $combo['default_variant_id'] ?? 0);
                        ?>
                <div class="combo-actions">

                    <form action="index.php" method="GET" class="combo-cart-form">
                        <input type="hidden" name="page" value="updateCart">
                        <input type="hidden" name="op" value="add">
                        <input type="hidden" name="quantity" value="1">
                        <?php if ($comboId > 0): ?>
                        <input type="hidden" name="combo_id" value="<?= $comboId ?>">
                        <?php endif; ?>
                        <?php if ($comboVariantId > 0): ?>
                        <input type="hidden" name="variant_id" value="<?= $comboVariantId ?>">
                        <?php endif; ?>
                        <button type="submit" class="btn-add-cart combo-view-btn"<?= ($comboId <= 0 && $comboVariantId <= 0) ? ' disabled' : '' ?>>
                            Thêm combo
                        </button>
                    </form>
                </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php endif; ?>

    </main>

    </main>

    <script>
    (function() {
        const variantSelect = document.getElementById('cartVariant');
        const quantityInput = document.getElementById('cartQuantity');
        const totalPriceElement = document.getElementById('selectedVariantPrice');
        const variantBadgeElement = document.getElementById('selectedVariantBadge');

        const decreaseButton = document.getElementById('decreaseQuantity');
        const increaseButton = document.getElementById('increaseQuantity');

        if (!quantityInput) {
            return;
        }

        function getSelectedVariant() {
            if (!variantSelect) {
                return { price: 0, name: '' };
            }

            const selected = variantSelect.options[variantSelect.selectedIndex];
            return {
                price: selected ? Number(selected.dataset.price || 0) : 0,
                name: selected ? (selected.dataset.name || '') : ''
            };
        }

        function formatMoney(value) {
            return new Intl.NumberFormat('vi-VN').format(value) + 'đ';
        }

        function clampQuantity(val) {
            const parsed = parseInt(val, 10);
            if (Number.isNaN(parsed) || parsed < 1) return 1;
            if (parsed > 99) return 99;
            return parsed;
        }

        function updateTotal() {
            const quantity = clampQuantity(quantityInput.value);
            quantityInput.value = quantity;

            const { price, name } = getSelectedVariant();

            if (totalPriceElement) {
                totalPriceElement.textContent = formatMoney(price * quantity);
            }

            if (variantBadgeElement && name) {
                variantBadgeElement.textContent = name;
            }
        }

        variantSelect?.addEventListener('change', updateTotal);
        quantityInput.addEventListener('input', updateTotal);

        decreaseButton?.addEventListener('click', function() {
            const current = clampQuantity(quantityInput.value);
            if (current > 1) {
                quantityInput.value = current - 1;
                updateTotal();
            }
        });

        increaseButton?.addEventListener('click', function() {
            const current = clampQuantity(quantityInput.value);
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