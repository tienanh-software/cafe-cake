<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$customerTable = $_SESSION['customer_table'] ?? null;
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Gọi Món - CoCake</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        background: #faf6f0;
    }

    .table-banner {
        background: #5c3d2e;
        color: #fff;
        padding: 12px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #2ecc71;
        margin-right: 6px;
        box-shadow: 0 0 6px #2ecc71;
    }
    </style>
</head>

<body>

    <div class="table-banner">
        <div>
            <?php if ($customerTable): ?>
            <strong>Menu của <?= htmlspecialchars($customerTable['table_number']) ?></strong>
            <div style="font-size: 12px; margin-top: 3px;">
                <span class="dot"></span>Đang kết nối với quầy (Đóng tab để trả bàn)
            </div>
            <?php else: ?>
            <strong>Chế độ xem Menu / Mang đi</strong>
            <?php endif; ?>
        </div>
    </div>

    <main style="padding: 20px;">
        <!-- CODE MENU SẢN PHẨM VÀ GIỎ HÀNG CỦA BẠN ĐẶT TẠI ĐÂY -->
        <h3>Thực đơn CoCake</h3>
    </main>

    <?php if ($customerTable): ?>
    <script>
    const TABLE_ID = <?= (int)$customerTable['table_id'] ?>;
    const TABLE_TOKEN = <?= json_encode($customerTable['qr_token']) ?>;

    // Tạo mã định danh riêng cho từng tab trình duyệt (F5 vẫn giữ nguyên tab)
    let connId = sessionStorage.getItem('cocake_conn_id');
    if (!connId) {
        connId = 'conn_' + Math.random().toString(36).slice(2) + '_' + Date.now();
        sessionStorage.setItem('cocake_conn_id', connId);
    }

    function sendHeartbeat() {
        fetch('index.php?page=api_table_heartbeat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                table_id: TABLE_ID,
                token: TABLE_TOKEN,
                conn_id: connId
            }),
            keepalive: true
        }).catch(() => {});
    }

    // Gửi ngay khi mở trang và lặp lại mỗi 5 giây
    sendHeartbeat();
    setInterval(sendHeartbeat, 5000);

    // Khi khách đóng tab / thoát trình duyệt -> báo PHP ngắt kết nối & trả bàn Trống ngay
    function handleLeave() {
        const payload = JSON.stringify({
            table_id: TABLE_ID,
            token: TABLE_TOKEN,
            conn_id: connId
        });
        const blob = new Blob([payload], {
            type: 'application/json'
        });
        navigator.sendBeacon('index.php?page=api_table_leave', blob);
    }

    window.addEventListener('pagehide', handleLeave);
    </script>
    <?php endif; ?>
</body>

</html>