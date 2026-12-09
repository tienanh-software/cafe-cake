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

    <link rel="stylesheet" href="asset/css/style.css">

    <style>
    .cart-container {
        max-width: 1100px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .cart-title {
        margin-bottom: 25px;
        font-size: 28px;
        font-weight: 700;
    }

    .cart-layout {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 25px;
        align-items: start;
    }

    .cart-items,
    .cart-summary,
    .cart-empty {
        background: #fff;
        border-radius: 14px;
        padding: 22px;
        box-shadow: 0 3px 15px rgba(0, 0, 0, .06);
    }

    .cart-item {
        display: grid;
        grid-template-columns: 100px 1fr auto;
        gap: 18px;
        padding: 18px 0;
        border-bottom: 1px solid #eee;
        align-items: center;
    }

    .cart-item:first-child {
        padding-top: 0;
    }

    .cart-item:last-child {
        border-bottom: none;
    }

    .cart-item img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 10px;
    }

    .cart-item-name {
        font-weight: 700;
        margin-bottom: 6px;
    }

    .cart-item-variant {
        color: #777;
        font-size: 14px;
        margin-bottom: 8px;
    }

    .cart-item-price {
        color: #b76e45;
        font-weight: 700;
    }

    .cart-quantity {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 12px;
    }

    .cart-quantity a {
        display: inline-flex;
        width: 30px;
        height: 30px;
        align-items: center;
        justify-content: center;
        border: 1px solid #ddd;
        border-radius: 6px;
        text-decoration: none;
        color: #333;
        font-weight: 700;
    }

    .cart-remove {
        display: inline-block;
        margin-top: 10px;
        color: #dc3545;
        text-decoration: none;
        font-size: 13px;
    }

    .cart-summary h3 {
        margin: 0 0 20px;
    }

    .cart-summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 15px;
        gap: 12px;
    }

    .cart-total {
        font-size: 20px;
        font-weight: 700;
        color: #b76e45;
        border-top: 1px solid #eee;
        padding-top: 18px;
        margin-top: 18px;
    }

    .cart-btn {
        display: block;
        width: 100%;
        text-align: center;
        padding: 13px 16px;
        border-radius: 8px;
        text-decoration: none;
        border: none;
        cursor: pointer;
        font-size: 15px;
        font-weight: 700;
        margin-top: 12px;
        box-sizing: border-box;
    }

    .cart-btn-primary {
        background: #b76e45;
        color: #fff;
    }

    .cart-btn-secondary {
        background: #f4eee9;
        color: #805237;
    }

    .cart-empty {
        text-align: center;
        padding: 60px 20px;
    }

    .cart-empty h2 {
        margin-bottom: 10px;
    }

    .cart-empty p {
        color: #777;
        margin-bottom: 25px;
    }

    @media (max-width: 768px) {
        .cart-layout {
            grid-template-columns: 1fr;
        }

        .cart-item {
            grid-template-columns: 75px 1fr;
            gap: 12px;
        }

        .cart-item img {
            width: 75px;
            height: 75px;
        }

        .cart-item-action {
            grid-column: 2;
        }
    }
    </style>
</head>

<body>

    <?php require __DIR__ . '/layouts/users/header.php'; ?>

    <main class="cart-container">

        <h1 class="cart-title">
            Giỏ hàng của bạn (<?= $cartQuantity ?>)
        </h1>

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

                    <?php if ($image !== ''): ?>
                    <img src="<?= cartEscape($image) ?>" alt="<?= cartEscape($name) ?>"
                        onerror="this.style.display='none'">
                    <?php else: ?>
                    <div style="width:100px;height:100px;background:#f5f0eb;border-radius:10px;"></div>
                    <?php endif; ?>

                    <div>
                        <div class="cart-item-name">
                            <?= cartEscape($name) ?>
                        </div>

                        <?php if ($variantName !== ''): ?>
                        <div class="cart-item-variant">
                            Phân loại: <?= cartEscape($variantName) ?>
                        </div>
                        <?php endif; ?>

                        <div class="cart-item-price">
                            <?= cartMoney($price) ?>
                        </div>

                        <div class="cart-quantity">
                            <a href="index.php?page=updateCart&op=minus&variant_id=<?= $variantId ?>"
                                aria-label="Giảm số lượng">−</a>

                            <strong><?= $quantity ?></strong>

                            <a href="index.php?page=updateCart&op=plus&variant_id=<?= $variantId ?>"
                                aria-label="Tăng số lượng">+</a>
                        </div>

                        <a class="cart-remove" href="index.php?page=updateCart&op=remove&variant_id=<?= $variantId ?>"
                            onclick="return confirm('Em có chắc muốn xóa món này khỏi giỏ hàng không?')">
                            Xóa món
                        </a>
                    </div>

                    <div class="cart-item-action">
                        <strong><?= cartMoney($price * $quantity) ?></strong>
                    </div>

                </article>

                <?php endforeach; ?>

            </section>

            <aside class="cart-summary">

                <h3>Tóm tắt đơn hàng</h3>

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
                    <span><?= cartMoney($cartTotal) ?></span>
                </div>

                <a href="index.php?page=checkout" class="cart-btn cart-btn-primary">
                    Tiến hành đặt hàng
                </a>

                <a href="index.php?page=home" class="cart-btn cart-btn-secondary">
                    Tiếp tục chọn món
                </a>

            </aside>

        </div>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/layouts/users/footer.php'; ?>

</body>

</html>