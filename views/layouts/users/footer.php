<?php
declare(strict_types=1);

if (defined('CAFE_FOOTER_RENDERED')) {
    return;
}
define('CAFE_FOOTER_RENDERED', true);

$orderContext = $_SESSION['order_context'] ?? [];
$currentTable = $currentTable ?? (string)($orderContext['table_number'] ?? 'Bàn 01');
?>
<footer class="site-footer">
    <div class="footer-container">
        <div>
            <p class="footer-brand">Cocake &amp; Cake</p>
            <p class="footer-desc">
                Cà phê rang xay thủ công mỗi sáng cùng bánh ngọt nướng mới tại lò. Đặt món nhanh chóng ngay tại bàn của bạn.
            </p>
        </div>

        <div>
            <p class="footer-heading">Điều hướng nhanh</p>
            <ul class="footer-list">
                <li>
                    <a href="index.php" class="footer-link">
                        Trang chủ &amp; Ưu đãi
                    </a>
                </li>
                <li>
                    <a href="index.php?action=order" class="footer-link">
                        Thực đơn gọi món
                    </a>
                </li>
                <li>
                    <a href="index.php?action=tracking" class="footer-link">
                        Theo dõi tiến độ đơn
                    </a>
                </li>
            </ul>
        </div>

        <div>
            <p class="footer-heading">Thông tin phục vụ</p>
            <ul class="footer-list">
                <li>Giờ mở cửa: 07:00 – 22:30</li>
                <li>Phục vụ tại bàn · Wi-Fi: Cocake_Free</li>
                <li>Địa chỉ: 48 Nguyễn Du, Quận 1</li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <span>Cocake &amp; Cake — Table Order System</span>
        <span>Đang phục vụ: <?= htmlspecialchars($currentTable, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
</footer>
<?php
$hbTableId = (int)($orderContext['table_id'] ?? 0);
$hbToken = (string)($orderContext['qr_token'] ?? '');
$hbType = (string)($orderContext['type'] ?? '');
if ($hbType === 'dine_in' && $hbTableId > 0 && $hbToken !== ''):
?>
<script>
(function () {
    const TABLE_ID = <?= $hbTableId ?>;
    const TABLE_TOKEN = <?= json_encode($hbToken) ?>;

    let connId = sessionStorage.getItem('cocake_conn_id');
    if (!connId) {
        connId = 'conn_' + Math.random().toString(36).slice(2) + '_' + Date.now();
        sessionStorage.setItem('cocake_conn_id', connId);
    }

    function sendHeartbeat() {
        fetch('index.php?page=api_table_heartbeat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ table_id: TABLE_ID, token: TABLE_TOKEN, conn_id: connId }),
            keepalive: true
        }).catch(() => {});
    }

    sendHeartbeat();
    setInterval(sendHeartbeat, 5000);

    window.addEventListener('pagehide', function () {
        const payload = JSON.stringify({ table_id: TABLE_ID, token: TABLE_TOKEN, conn_id: connId });
        navigator.sendBeacon('index.php?page=api_table_leave', new Blob([payload], { type: 'application/json' }));
    });
})();
</script>
<?php endif; ?>
</body>
</html>
