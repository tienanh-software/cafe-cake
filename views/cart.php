<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart = $_SESSION['cart'] ?? [];
$cart = is_array($cart) ? $cart : [];

$cartQuantity = 0;
$cartTotal = 0;

foreach ($cart as $item) {
    $quantity = max(0, (int)($item['quantity'] ?? 0));
    $price = max(0, (float)($item['price'] ?? 0));

    $cartQuantity += $quantity;
    $cartTotal += $price * $quantity;
}

$orderContext = $_SESSION['order_context'] ?? [];
$orderContext = is_array($orderContext) ? $orderContext : [];

$cartMessage = (string)($_SESSION['cart_message'] ?? '');
unset($_SESSION['cart_message']);

$cartError = (string)($_SESSION['cart_error'] ?? '');
unset($_SESSION['cart_error']);

function cartEscape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function cartMoney(float|int $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . 'đ';
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng | CoCake</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="asset/css/style.css">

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

    .cart-container {
        max-width: 1120px;
        margin: 34px auto 64px;
        padding: 0 20px;
    }

    .cart-header-block {
        margin-bottom: 24px;
    }

    .cart-title {
        margin: 0 0 6px;
        font-size: clamp(24px, 3vw, 30px);
        font-weight: 800;
        color: #2f201a;
        letter-spacing: -0.02em;
        line-height: 1.25;
    }

    .cart-subtitle {
        margin: 0;
        font-size: 14px;
        color: #847267;
        line-height: 1.5;
    }

    .cart-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 24px;
        align-items: start;
    }

    .cart-items,
    .cart-summary,
    .cart-empty {
        background: #ffffff;
        border: 1px solid #efe3d8;
        border-radius: 18px;
        box-shadow: 0 6px 24px rgba(59, 41, 34, 0.04);
    }

    .cart-items {
        overflow: hidden;
    }

    .cart-items-list {
        padding: 4px 24px;
    }

    .cart-item {
        display: grid;
        grid-template-columns: 108px minmax(0, 1fr) auto;
        gap: 20px;
        padding: 22px 0;
        border-bottom: 1px solid #f0e4da;
        align-items: start;
    }

    .cart-item:last-child {
        border-bottom: none;
    }

    .cart-item-thumb {
        width: 108px;
        height: 108px;
        border-radius: 14px;
        overflow: hidden;
        background: #f3e9df;
        border: 1px solid #eadcd0;
        flex-shrink: 0;
    }

    .cart-item-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .cart-item-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f3e9df;
        color: #a18b7c;
        font-size: 32px;
    }

    .cart-item-info {
        min-width: 0;
    }

    .cart-item-name {
        font-size: 16.5px;
        font-weight: 700;
        color: #2f201a;
        margin-bottom: 4px;
        line-height: 1.35;
    }

    .cart-item-variant {
        color: #7d6c62;
        font-size: 13.5px;
        margin-bottom: 6px;
        line-height: 1.4;
    }

    .cart-item-price {
        color: #a15536;
        font-size: 14px;
        font-weight: 700;
    }

    .cart-quantity {
        display: inline-flex;
        align-items: center;
        margin-top: 12px;
        height: 36px;
        background: #faf4ed;
        border: 1px solid #eadad0;
        border-radius: 10px;
        overflow: hidden;
    }

    .cart-quantity a {
        display: inline-flex;
        width: 34px;
        height: 100%;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: #5c463b;
        font-size: 16px;
        font-weight: 700;
        transition: background-color 0.16s ease, color 0.16s ease;
    }

    .cart-quantity a:hover {
        background: #f1e3d6;
        color: #2f201a;
    }

    .cart-quantity strong {
        min-width: 32px;
        text-align: center;
        font-size: 14px;
        font-weight: 700;
        color: #2f201a;
    }

    .cart-item-action {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: flex-start;
        gap: 10px;
        text-align: right;
        padding-top: 2px;
        min-width: 92px;
    }

    .cart-item-subtotal {
        font-size: 17px;
        font-weight: 800;
        color: #2f201a;
        white-space: nowrap;
    }

    .cart-remove {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #c24234;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        padding: 4px 6px;
        margin-right: -6px;
        border-radius: 6px;
        transition: background-color 0.16s ease, color 0.16s ease;
    }

    .cart-remove:hover {
        background: #fff1ef;
        color: #a12d20;
    }

    .cart-remove svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
    }

    /* Kitchen Note Bar */
    .cart-note-bar {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px 24px;
        background: #faf5ef;
        border-top: 1px solid #efe3d8;
    }

    .cart-note-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13.5px;
        font-weight: 700;
        color: #5b483d;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .cart-note-label svg {
        width: 15px;
        height: 15px;
        color: #8c7264;
    }

    .cart-note-input {
        flex: 1;
        min-width: 0;
        height: 42px;
        padding: 0 14px;
        background: #ffffff;
        border: 1px solid #e6d8cc;
        border-radius: 10px;
        font-family: inherit;
        font-size: 13.5px;
        color: #34251f;
        outline: none;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .cart-note-input::placeholder {
        color: #a39287;
    }

    .cart-note-input:focus {
        border-color: #a15536;
        box-shadow: 0 0 0 3px rgba(161, 85, 54, 0.1);
    }

    /* Order Summary Card */
    .cart-summary {
        padding: 24px;
        position: sticky;
        top: 88px;
    }

    .cart-summary-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 20px;
    }

    .cart-summary h3 {
        margin: 0;
        font-size: 19px;
        font-weight: 800;
        color: #2f201a;
    }

    .cart-eta-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 9999px;
        background: #faf1e8;
        color: #8c624a;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .cart-eta-badge svg {
        width: 13px;
        height: 13px;
    }

    .cart-summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 14px;
        gap: 12px;
        font-size: 14.5px;
        color: #6c5b51;
    }

    .cart-summary-row strong {
        color: #2f201a;
        font-weight: 700;
    }

    .cart-total {
        font-size: 16px;
        font-weight: 700;
        color: #2f201a;
        border-top: 1px solid #efe3d8;
        padding-top: 18px;
        margin-top: 18px;
        margin-bottom: 20px;
    }

    .cart-total-amount {
        font-size: 20px;
        font-weight: 800;
        color: #8e4f2e;
    }

    .cart-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        min-height: 46px;
        text-align: center;
        padding: 12px 16px;
        border-radius: 11px;
        text-decoration: none;
        border: none;
        cursor: pointer;
        font-family: inherit;
        font-size: 14.5px;
        font-weight: 700;
        margin-top: 10px;
        transition: background-color 0.18s ease, transform 0.15s ease;
    }

    .cart-btn:first-of-type {
        margin-top: 0;
    }

    .cart-btn-primary {
        background: #8e4f2e;
        color: #ffffff;
    }

    .cart-btn-primary:hover {
        background: #774023;
        transform: translateY(-1px);
    }

    .cart-btn-primary svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    .cart-btn-secondary {
        background: #f4ede6;
        color: #3c2a21;
    }

    .cart-btn-secondary:hover {
        background: #eadfd4;
        transform: translateY(-1px);
    }

    .cart-summary-note {
        margin: 16px 0 0;
        font-size: 12.5px;
        line-height: 1.5;
        color: #8b796f;
        text-align: center;
    }

    .cart-empty {
        text-align: center;
        padding: 60px 20px;
    }

    .cart-empty h2 {
        margin: 0 0 10px;
        color: #2f201a;
    }

    .cart-empty p {
        color: #7d6c62;
        margin: 0 0 25px;
    }

    @media (max-width: 900px) {
        .cart-layout {
            grid-template-columns: 1fr;
        }

        .cart-summary {
            position: static;
        }
    }

    @media (max-width: 640px) {
        .cart-container {
            margin: 24px auto 48px;
            padding: 0 14px;
        }

        .cart-items-list {
            padding: 2px 16px;
        }

        .cart-item {
            grid-template-columns: 82px minmax(0, 1fr);
            gap: 14px;
            padding: 18px 0;
        }

        .cart-item-thumb {
            width: 82px;
            height: 82px;
            border-radius: 12px;
        }

        .cart-item-action {
            grid-column: 1 / -1;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            padding-top: 8px;
            border-top: 1px dashed #f0e4da;
        }

        .cart-note-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            padding: 14px 16px;
        }

        .cart-summary {
            padding: 20px 18px;
        }
    }

    .cart-notice {
        padding: 13px 16px;
        border-radius: 12px;
        margin-bottom: 20px;
        background: #eaf8ed;
        border: 1px solid #cdebd4;
        color: #246b36;
        font-size: 14px;
        font-weight: 500;
    }

    .cart-notice-error {
        background: #fff1ee;
        border-color: #f5d3cc;
        color: #a33124;
    }
    </style>
</head>

<body>

    <?php require __DIR__ . '/layouts/users/header.php'; ?>

    <main class="cart-container">

        <div class="cart-header-block">
            <h1 class="cart-title">
                Giỏ hàng của bạn (<?= $cartQuantity ?>)
            </h1>
            <p class="cart-subtitle">
                Kiểm tra lại món ăn, phân loại và số lượng trước khi tiến hành đặt hàng.
            </p>
        </div>

        <?php if ($cartMessage !== ''): ?>
        <div class="cart-notice">
            <?= cartEscape($cartMessage) ?>
        </div>
        <?php endif; ?>

        <?php if ($cartError !== ''): ?>
        <div class="cart-notice cart-notice-error">
            <?= cartEscape($cartError) ?>
        </div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>

        <section class="cart-empty">
            <h2>Giỏ hàng đang trống 🛒</h2>
            <p>Hãy chọn những món bánh và thức uống yêu thích nhé!</p>

            <a href="index.php?page=home" class="cart-btn cart-btn-primary" style="max-width:240px;margin:0 auto;">
                Khám phá thực đơn
            </a>
        </section>

        <?php else: ?>

        <div class="cart-layout">

            <section class="cart-items">

                <div class="cart-items-list">
                    <?php foreach ($cart as $variantId => $item): ?>

                    <?php
                        $variantId = (int)($item['variant_id'] ?? $variantId);
                        $name = $item['name'] ?? 'Sản phẩm';
                        $variantName = $item['variant_name'] ?? '';
                        $price = (float)($item['price'] ?? 0);
                        $quantity = max(1, (int)($item['quantity'] ?? 1));
                        $image = $item['image'] ?? '';
                        ?>

                    <article class="cart-item">

                        <div class="cart-item-thumb">
                            <?php if ($image !== ''): ?>
                            <img src="<?= cartEscape($image) ?>" alt="<?= cartEscape($name) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="cart-item-placeholder" style="display:none;">☕</div>
                            <?php else: ?>
                            <div class="cart-item-placeholder">☕</div>
                            <?php endif; ?>
                        </div>

                        <div class="cart-item-info">
                            <div class="cart-item-name">
                                <?= cartEscape($name) ?>
                            </div>

                            <?php if ($variantName !== ''): ?>
                            <div class="cart-item-variant">
                                Phân loại: <?= cartEscape($variantName) ?>
                            </div>
                            <?php endif; ?>

                            <div class="cart-item-price">
                                <?= cartMoney($price) ?> / món
                            </div>

                            <div class="cart-quantity">
                                <a href="index.php?page=updateCart&op=minus&variant_id=<?= $variantId ?>"
                                    aria-label="Giảm số lượng">−</a>

                                <strong><?= $quantity ?></strong>

                                <a href="index.php?page=updateCart&op=plus&variant_id=<?= $variantId ?>"
                                    aria-label="Tăng số lượng">+</a>
                            </div>
                        </div>

                        <div class="cart-item-action">
                            <strong class="cart-item-subtotal"><?= cartMoney($price * $quantity) ?></strong>

                            <a class="cart-remove" href="index.php?page=updateCart&op=remove&variant_id=<?= $variantId ?>"
                                onclick="return confirm('Em có chắc muốn xóa món này khỏi giỏ hàng không?')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                    <path d="M10 11v6"></path>
                                    <path d="M14 11v6"></path>
                                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                                </svg>
                                Xóa món
                            </a>
                        </div>

                    </article>

                    <?php endforeach; ?>
                </div>

                <div class="cart-note-bar">
                    <label for="kitchenNote" class="cart-note-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                        Ghi chú cho bếp
                    </label>
                    <input type="text"
                        id="kitchenNote"
                        name="kitchen_note"
                        class="cart-note-input"
                        value="<?= cartEscape((string)($_SESSION['cart_note'] ?? ($orderContext['note'] ?? ''))) ?>"
                        placeholder="Ví dụ: Ít đá, 50% đường, để riêng sốt phô mai...">
                </div>

            </section>

            <aside class="cart-summary">

                <div class="cart-summary-header">
                    <h3>Tóm tắt đơn hàng</h3>
                </div>

                <div class="cart-summary-row">
                    <span>Số lượng món</span>
                    <strong><?= $cartQuantity ?></strong>
                </div>

                <div class="cart-summary-row">
                    <span>Tạm tính</span>
                    <strong><?= cartMoney($cartTotal) ?></strong>
                </div>

                <div class="cart-summary-row cart-total">
                    <span>Tổng cộng</span>
                    <span class="cart-total-amount"><?= cartMoney($cartTotal) ?></span>
                </div>

                <a href="index.php?page=checkout" class="cart-btn cart-btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    Tiến hành đặt hàng
                </a>

                <a href="index.php?page=home" class="cart-btn cart-btn-secondary">
                    Tiếp tục chọn món
                </a>

                <p class="cart-summary-note">
                    Món được chế biến mới ngay khi bạn xác nhận đơn hàng.
                </p>

            </aside>

        </div>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/layouts/users/footer.php'; ?>

    <script>
    (function() {
        const noteInput = document.getElementById('kitchenNote');
        if (!noteInput) {
            return;
        }
        const storageKey = 'cocake_cart_kitchen_note';
        if (noteInput.value === '') {
            try {
                const saved = sessionStorage.getItem(storageKey);
                if (saved) {
                    noteInput.value = saved;
                }
            } catch (e) {}
        }
        noteInput.addEventListener('input', function() {
            try {
                sessionStorage.setItem(storageKey, noteInput.value);
            } catch (e) {}
        });
    })();
    </script>

</body>

</html>