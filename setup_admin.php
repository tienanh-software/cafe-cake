<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Staff.php';

$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? 'Admin CoCake');
    $email    = strtolower(trim($_POST['email'] ?? 'admin@cocake.vn'));
    $password = $_POST['password'] ?? '123456';
    $role     = trim($_POST['role'] ?? 'Admin');

    if ($fullName === '' || $email === '' || strlen($password) < 6) {
        $error = 'Vui lòng nhập đủ họ tên, email và mật khẩu tối thiểu 6 ký tự.';
    } else {
        try {
            $staffModel = new Staff();
            $existing   = $staffModel->getByEmail($email);

            if ($existing) {
                // Nếu email đã tồn tại -> cập nhật lại mật khẩu mới & kích hoạt 'Đang làm việc'
                $staffId = (int)$existing['staff_id'];
                $staffModel->changePassword($staffId, $password);
                $staffModel->updateStatus($staffId, 'Đang làm việc');

                $message = "Email <b>{$email}</b> đã tồn tại trước đó nên hệ thống đã đặt lại mật khẩu mới cho bạn!";
            } else {
                // Tạo tài khoản mới & đảm bảo status = 'Đang làm việc'
                $staffId = $staffModel->create($fullName, $email, $password, $role);
                $staffModel->updateStatus($staffId, 'Đang làm việc');

                $message = "Tạo tài khoản Admin thành công! (ID: #{$staffId})";
            }
        } catch (Throwable $e) {
            $error = 'Lỗi Database: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Tài khoản Admin - CoCake</title>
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
        width: 400px;
    }

    h2 {
        text-align: center;
        color: #5c3d2e;
        margin-top: 0;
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
        font-size: 15px;
        font-weight: bold;
        cursor: pointer;
    }

    button:hover {
        background: #432b1f;
    }

    .success {
        background: #d4edda;
        color: #155724;
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 15px;
        font-size: 14px;
    }

    .error {
        background: #ffe0e0;
        color: #c00;
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 15px;
        font-size: 14px;
    }

    .btn-login {
        display: block;
        text-align: center;
        margin-top: 15px;
        padding: 10px;
        background: #28a745;
        color: #fff;
        text-decoration: none;
        border-radius: 6px;
        font-weight: bold;
    }

    .note {
        font-size: 12px;
        color: #777;
        margin-top: 12px;
        text-align: center;
    }
    </style>
</head>

<body>
    <div class="box">
        <h2>Khởi tạo Admin CoCake</h2>

        <?php if ($message): ?>
        <div class="success"><?= $message ?></div>
        <a class="btn-login" href="index.php?page=admin_login">Đi tới trang Đăng nhập ngay →</a>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Họ và tên</label>
                <input type="text" name="full_name" value="Admin CoCake" required>
            </div>
            <div class="form-group">
                <label>Email đăng nhập</label>
                <input type="email" name="email" value="admin@cocake.vn" required>
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="text" name="password" value="123456" required minlength="6">
            </div>
            <div class="form-group">
                <label>Vai trò (Role trong DB)</label>
                <input type="text" name="role" value="Admin" required>
            </div>
            <button type="submit">Tạo / Reset Tài khoản Admin</button>
        </form>

        <div class="note">
            * Lưu ý bảo mật: Sau khi tạo xong tài khoản và đăng nhập thành công, hãy xóa file <b>setup_admin.php</b> này
            khi đưa lên hosting thật.
        </div>
    </div>
</body>

</html>