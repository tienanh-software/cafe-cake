<?php
declare(strict_types=1);

$cart = $_SESSION['cart'] ?? [];
$error = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<?php require __DIR__ . '/layouts/users/header.php'; ?>

<main class="page-wrapper">
    <section class="showcase-section">
        <div class="section-header">
            <h1 class="section-title">Xác nhận đơn hàng</h1>
            <a href="index.php" class="section-link">Tiếp tục chọn món</a>
        </div>

        <?php if ($error !== ''): ?>
        <div class="empty-state">
            <?= e($error) ?>
        </div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>
        <div class="empty-state">
            Giỏ hàng của bạn đang trống.
        </div>
        <?php else: ?>

        <div class="product-grid">
            <?php foreach ($cart as $item): ?>
            <?php
                    $name = $item['name'] ?? $item['variant_name'] ?? 'Sản phẩm';
                    $quantity = (int) ($item['quantity'] ?? 0);
                    $price = (float) ($item['price'] ?? 0);
                    $image = $item['image'] ?? 'asset/images/salted-coffee.jpg';
                    ?>

            <article class="product-card">
                <div class="product-thumb">
                    <img src="<?= e($image) ?>" alt="<?= e($name) ?>" class="product-image">
                </div>

                <div class="product-body">
                    <h3 class="product-name"><?= e($name) ?></h3>

                    <p>
                        Số lượng: <?= $quantity ?>
                    </p>

                    <div class="product-footer">
                        <strong class="price-current">
                            <?= number_format($price * $quantity, 0, ',', '.') ?>đ
                        </strong>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <section class="showcase-section">
            <h2 class="section-title">Thông tin nhận đơn</h2>

            <p>
                Loại đơn:
                <strong>
                    <?= ($orderType ?? '') === 'takeaway'
                            ? 'Mang đi'
                            : 'Dùng tại bàn' ?>
                </strong>
            </p>

            <p>
                Mã bàn:
                <strong><?= e($tableNumber ?? '') ?></strong>
            </p>

            <p>
                Tạm tính:
                <strong>
                    <?= number_format((float) $totalAmount, 0, ',', '.') ?>đ
                </strong>
            </p>

            <form action="index.php?action=placeOrder" method="POST">
                <div class="form-group">
                    <label for="customer_name">Tên khách hàng (không bắt buộc)</label>
                    <input type="text" id="customer_name" name="customer_name" maxlength="100"
                        placeholder="Nhập tên của bạn">
                </div>

                <div class="form-group">
                    <label for="customer_phone">Số điện thoại (không bắt buộc)</label>
                    <input type="tel" id="customer_phone" name="customer_phone" maxlength="20"
                        placeholder="Nhập số điện thoại">
                </div>

                <div class="form-group">
                    <label for="note">Ghi chú đơn hàng</label>
                    <textarea id="note" name="note" rows="3" maxlength="500"
                        placeholder="Ví dụ: Ít đá, ít đường..."></textarea>
                </div>

                <div class="form-group">
                    <label for="payment_method">Phương thức thanh toán</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cash">Tiền mặt</option>
                        <option value="bank_transfer">Chuyển khoản</option>
                    </select>
                </div>

                <button type="submit" class="card-action-btn">
                    Xác nhận đặt hàng
                </button>
            </form>
        </section>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/layouts/users/footer.php'; ?>