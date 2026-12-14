<!DOCTYPE html>
<html lang="vi">
<?php if (AdminAuthController::isAdmin()): ?>
<a href="index.php?page=admin_staff" style="margin-right: 12px;">Nhân sự</a>
<?php endif; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Bàn & QR Real-time - CoCake</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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
    }

    .live-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        margin-left: 10px;
        background: #28a745;
        color: #fff;
    }

    .live-badge.off {
        background: #dc3545;
    }

    .alert {
        background: #d4edda;
        color: #155724;
        padding: 10px 15px;
        border-radius: 6px;
        margin-bottom: 15px;
    }

    .add-form {
        background: #fff;
        padding: 15px;
        border-radius: 8px;
        display: inline-flex;
        gap: 10px;
        margin-bottom: 20px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    }

    .add-form input {
        padding: 8px 12px;
        border: 1px solid #ccc;
        border-radius: 5px;
        width: 220px;
    }

    .card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 20px;
    }

    .table-card {
        background: #fff;
        padding: 18px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        text-align: center;
        border-top: 5px solid #28a745;
        transition: all 0.2s;
    }

    .table-card.is-busy {
        border-top-color: #fd7e14;
        background: #fffaf3;
    }

    .status-pill {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 14px;
        font-size: 12px;
        font-weight: bold;
    }

    .status-free {
        background: #d4edda;
        color: #155724;
    }

    .status-busy {
        background: #ffe5d0;
        color: #c45100;
    }

    .conn-count {
        font-size: 12px;
        color: #666;
        margin-top: 6px;
        min-height: 16px;
    }

    .qr-box {
        display: flex;
        justify-content: center;
        margin: 14px 0;
    }

    .btn {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 13px;
        cursor: pointer;
        border: none;
        margin: 3px;
    }

    .btn-primary {
        background: #5c3d2e;
        color: #fff;
    }

    .btn-info {
        background: #0275d8;
        color: #fff;
    }

    .btn-danger {
        background: #d9534f;
        color: #fff;
    }
    </style>
</head>

<body>

    <div class="topbar">
        <div>
            <strong>CoCake Admin</strong> — Quản lý Bàn & Mã QR
            <span id="sse-indicator" class="live-badge">PHP Live: Đang kết nối...</span>
        </div>
        <div>
            <a href="index.php?page=admin_orders" style="margin-right:10px;">Đơn hàng &amp; Doanh thu</a>
            <a href="index.php?page=kds" style="margin-right:10px;">KDS</a>
            <?php if (AdminAuthController::isAdmin()): ?>
                <a href="index.php?page=admin_products" style="margin-right:10px;">Sản phẩm</a>
                <a href="index.php?page=admin_promos" style="margin-right:10px;">Voucher &amp; Combo</a>
                <a href="index.php?page=admin_staff" style="margin-right:10px;">Nhân sự</a>
            <?php endif; ?>
            Xin chào, <b><?= htmlspecialchars($_SESSION['admin_user']['full_name']) ?></b>
            | <a href="index.php?page=admin_logout">Đăng xuất</a>
        </div>
    </div>

    <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert"><?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
    <?php endif; ?>

    <?php if (AdminAuthController::isAdmin()): ?>
    <form class="add-form" action="index.php?page=admin_table_store" method="POST">
        <input type="text" name="table_number" required placeholder="Nhập số bàn (VD: Bàn 1)">
        <button type="submit" class="btn btn-primary">+ Thêm bàn & Tạo QR</button>
    </form>
    <?php endif; ?>

    <div class="card-grid">
        <?php foreach ($tables as $t):
            $tid    = (int)$t['table_id'];
            $cnt    = $activeCounts[$tid] ?? 0;
            $isBusy = ($t['status'] === 'Đang phục vụ');
            $qrUrl  = $baseUrl . '/index.php?page=scan_qr&token=' . urlencode((string)$t['qr_token']);
        ?>
        <div class="table-card <?= $isBusy ? 'is-busy' : '' ?>" id="table-card-<?= $tid ?>">
            <h3 style="margin: 0 0 8px;"><?= htmlspecialchars($t['table_number']) ?></h3>

            <span id="status-badge-<?= $tid ?>" class="status-pill <?= $isBusy ? 'status-busy' : 'status-free' ?>">
                <?= htmlspecialchars($t['status']) ?>
            </span>

            <div class="conn-count" id="conn-count-<?= $tid ?>">
                <?= $cnt > 0 ? "Đang giữ kết nối: {$cnt} thiết bị" : "Chưa có thiết bị kết nối" ?>
            </div>

            <div class="qr-box" id="qr-<?= $tid ?>"></div>

            <div style="font-size: 12px; margin-bottom: 10px;">
                <a href="<?= htmlspecialchars($qrUrl) ?>" target="_blank">Mở thử menu bàn này (Tab mới)</a>
            </div>

            <div>
                <button class="btn btn-info"
                    onclick="printQr('<?= htmlspecialchars($t['table_number']) ?>', 'qr-<?= $tid ?>')">In QR</button>
                <?php if (AdminAuthController::isAdmin()): ?>
                <a class="btn btn-primary" href="index.php?page=admin_table_regen&id=<?= $tid ?>"
                    onclick="return confirm('Đổi QR mới sẽ vô hiệu hóa QR cũ?')">Đổi QR</a>
                <a class="btn btn-danger" href="index.php?page=admin_table_delete&id=<?= $tid ?>"
                    onclick="return confirm('Xóa bàn này?')">Xóa</a>
                <?php endif; ?>
            </div>
        </div>

        <script>
        new QRCode(document.getElementById("qr-<?= $tid ?>"), {
            text: <?= json_encode($qrUrl) ?>,
            width: 145,
            height: 145
        });
        </script>
        <?php endforeach; ?>
    </div>

    <script>
    const indicator = document.getElementById('sse-indicator');
    const evtSource = new EventSource('index.php?page=admin_tables_stream');

    evtSource.onopen = () => {
        indicator.textContent = 'PHP Live: Connected';
        indicator.classList.remove('off');
    };

    evtSource.addEventListener('tables_update', (e) => {
        const list = JSON.parse(e.data);
        list.forEach((item) => {
            const card = document.getElementById('table-card-' + item.table_id);
            const badge = document.getElementById('status-badge-' + item.table_id);
            const conn = document.getElementById('conn-count-' + item.table_id);
            if (!card || !badge || !conn) return;

            const isBusy = (item.status === 'Đang phục vụ');
            card.classList.toggle('is-busy', isBusy);
            badge.textContent = item.status;
            badge.className = 'status-pill ' + (isBusy ? 'status-busy' : 'status-free');
            conn.textContent = item.connections > 0 ?
                `Đang giữ kết nối: ${item.connections} thiết bị` :
                'Chưa có thiết bị kết nối';
        });
    });

    evtSource.onerror = () => {
        indicator.textContent = 'PHP Live: Đang đồng bộ lại...';
        indicator.classList.add('off');
    };

    function printQr(tableNumber, qrId) {
        const qrHtml = document.getElementById(qrId).innerHTML;
        const win = window.open('', '', 'width=420,height=520');
        win.document.write(`
                <html><head><title>In QR - ${tableNumber}</title></head>
                <body style="text-align:center; font-family:Arial; padding-top:30px;">
                    <h2 style="color:#5c3d2e;">CoCake Coffee & Bakery</h2>
                    <h3>${tableNumber}</h3>
                    <div style="display:inline-block; padding:16px; border:2px dashed #5c3d2e; border-radius:10px;">${qrHtml}</div>
                    <p>Quét mã QR để xem Menu & Gọi món tại bàn</p>
                </body></html>
            `);
        win.document.close();
        win.focus();
        setTimeout(() => {
            win.print();
            win.close();
        }, 300);
    }
    </script>
</body>

</html>