<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Quản trị - CoCake</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        background: #f5efe6;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }

    .login-box {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        width: 360px;
    }

    h2 {
        text-align: center;
        color: #5c3d2e;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    label {
        display: block;
        margin-bottom: 6px;
        font-weight: bold;
    }

    input {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
        box-sizing: border-box;
    }

    button {
        width: 100%;
        padding: 11px;
        background: #5c3d2e;
        color: #fff;
        border: none;
        border-radius: 6px;
        font-size: 16px;
        cursor: pointer;
        font-weight: bold;
    }

    button:hover {
        background: #432b1f;
    }

    .error {
        background: #ffe0e0;
        color: #c00;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 15px;
        font-size: 14px;
    }
    </style>
</head>
<?php if (!empty($_SESSION['login_success'])): ?>
<div style="background:#d4edda; color:#155724; padding:10px; border-radius:6px; margin-bottom:15px; font-size:14px;">
    <?= htmlspecialchars($_SESSION['login_success']); unset($_SESSION['login_success']); ?>
</div>
<?php endif; ?>

<body>
    <div class="login-box">
        <h2>CoCake Admin</h2>
        <?php if (!empty($_SESSION['login_error'])): ?>
        <div class="error"><?= htmlspecialchars($_SESSION['login_error']); unset($_SESSION['login_error']); ?></div>
        <?php endif; ?>

        <form action="index.php?page=admin_login_post" method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="admin@cocake.vn">
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password" name="password" required placeholder="Nhập mật khẩu">
            </div>
            <button type="submit">Đăng nhập</button>
        </form>
        <div style="text-align:center; margin-top:14px; font-size:13px;">
            Chưa có tài khoản Admin đầu tiên?
            <a href="index.php?page=admin_register" style="color:#5c3d2e; font-weight:bold;">Khởi tạo ngay</a>
        </div>
    </div>
</body>

</html>