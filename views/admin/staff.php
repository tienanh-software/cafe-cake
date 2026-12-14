<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý Nhân sự - CoCake</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        padding: 20px;
        background: #f4f6f9;
        margin: 0;
    }

    .topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #5c3d2e;
        color: #fff;
        padding: 14px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .topbar a {
        color: #ffd8a8;
        text-decoration: none;
        font-weight: bold;
        margin-left: 12px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }

    th,
    td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    th {
        background: #efe6dd;
        color: #5c3d2e;
    }

    .btn {
        display: inline-block;
        padding: 7px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 13px;
        color: #fff;
    }

    .btn-primary {
        background: #5c3d2e;
        margin-bottom: 15px;
    }

    .btn-warning {
        background: #f0ad4e;
    }

    .alert {
        background: #d4edda;
        color: #155724;
        padding: 10px 15px;
        border-radius: 6px;
        margin-bottom: 15px;
    }

    .alert-err {
        background: #ffe0e0;
        color: #c00;
        padding: 10px 15px;
        border-radius: 6px;
        margin-bottom: 15px;
    }
    </style>
</head>

<body>
    <div class="topbar">
        <div><strong>CoCake Admin</strong> — Quản lý Nhân sự</div>
        <div>
            <a href="index.php?page=admin_tables">Bàn &amp; QR</a>
            <a href="index.php?page=admin_orders">Đơn hàng &amp; Doanh thu</a>
            <a href="index.php?page=kds">KDS</a>
            <a href="index.php?page=admin_products">Sản phẩm</a>
            <a href="index.php?page=admin_promos">Voucher &amp; Combo</a>
            <a href="index.php?page=admin_logout">Đăng xuất</a>
        </div>
    </div>

    <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert"><?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert-err"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
    <?php endif; ?>

    <a href="index.php?page=admin_register" class="btn btn-primary">+ Tạo tài khoản Nhân viên mới</a>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Họ tên</th>
                <th>Email</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($staffList as $s): ?>
            <tr>
                <td>#<?= (int)$s['staff_id'] ?></td>
                <td><b><?= htmlspecialchars($s['full_name']) ?></b></td>
                <td><?= htmlspecialchars($s['email']) ?></td>
                <td><?= htmlspecialchars($s['role']) ?></td>
                <td><?= htmlspecialchars($s['status']) ?></td>
                <td>
                    <?php if ((int)$s['staff_id'] !== (int)$_SESSION['admin_user']['staff_id']): ?>
                    <a class="btn btn-warning" href="index.php?page=admin_staff_status&id=<?= (int)$s['staff_id'] ?>"
                        onclick="return confirm('Đổi trạng thái làm việc của nhân viên này?')">
                        <?= $s['status'] === 'Đang làm việc' ? 'Khóa tài khoản' : 'Mở lại' ?>
                    </a>
                    <?php else: ?>
                    <small>(Đang đăng nhập)</small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>

</html>