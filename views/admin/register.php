<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản - CoCake Admin</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        background: #f5efe6;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        margin: 0;
    }

    .box {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        width: 380px;
    }

    h2 {
        text-align: center;
        color: #5c3d2e;
        margin: 0 0 8px;
    }

    .sub {
        text-align: center;
        font-size: 13px;
        color: #666;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 14px;
    }

    label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        font-size: 14px;
    }

    input,
    select {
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
        margin-top: 5px;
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

    .links {
        text-align: center;
        margin-top: 15px;
        font-size: 14px;
    }

    .links a {
        color: #5c3d2e;
        font-weight: bold;
        text-decoration: none;
    }
    </style>
</head>

<body>
    <div class="box">
        <h2><?= $isFirstSetup ? 'Khởi tạo Admin CoCake' : 'Tạo tài khoản Nhân sự' ?></h2>
        <div class="sub">
            <?= $isFirstSetup
                ? 'Chưa có tài khoản nào. Hãy tạo tài khoản Chủ quán đầu tiên.'
                : 'Cấp tài khoản đăng nhập cho nhân viên mới' ?>
        </div>

        <?php if (!empty($_SESSION['register_error'])): ?>
        <div class="error"><?= htmlspecialchars($_SESSION['register_error']); unset($_SESSION['register_error']); ?>
        </div>
        <?php endif; ?>

        <form action="index.php?page=admin_register_post" method="POST">
            <div class="form-group">
                <label>Họ và tên</label>
                <input type="text" name="full_name" required placeholder="VD: Nguyễn Tiến Anh">
            </div>

            <div class="form-group">
                <label>Email đăng nhập</label>
                <input type="email" name="email" required placeholder="staff@cocake.vn">
            </div>

            <?php if (!$isFirstSetup): ?>
            <div class="form-group">
                <label>Chức vụ (Role)</label>
                <select name="role">
                    <option value="Nhân viên">Nhân viên (Phục vụ / Pha chế / Thu ngân)</option>
                    <option value="Admin">Admin (Quản lý)</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Mật khẩu (tối thiểu 6 ký tự)</label>
                <input type="password" name="password" required minlength="6" placeholder="Nhập mật khẩu">
            </div>

            <div class="form-group">
                <label>Nhập lại mật khẩu</label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="Xác nhận mật khẩu">
            </div>

            <button type="submit"><?= $isFirstSetup ? 'Tạo Admin & Bắt đầu' : 'Tạo tài khoản' ?></button>
        </form>

        <div class="links">
            <?php if ($isFirstSetup): ?>
            <a href="index.php?page=admin_login">Quay lại Đăng nhập</a>
            <?php else: ?>
            <a href="index.php?page=admin_staff">Quay lại Danh sách nhân sự</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>