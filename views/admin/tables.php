<?php
declare(strict_types=1);

$pageTitle = 'Quản lý Bàn & QR Real-time - CoCake';
$pageHeading = 'Bàn & Mã QR';
$currentAdminPage = 'admin_tables';
require __DIR__ . '/../layouts/admin/header.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<!-- Thanh công cụ: Trạng thái Live + Thêm bàn -->
<section class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-center gap-2.5">
        <span id="sse-indicator"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            PHP Live: Đang kết nối...
        </span>
        <span class="text-xs font-semibold text-coffee">
            Tổng: <strong class="text-brownie"><?= count($tables) ?></strong> bàn
        </span>
    </div>

    <?php if (AdminAuthController::isAdmin()): ?>
        <form action="index.php?page=admin_table_store" method="POST" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" name="table_number" required placeholder="Nhập số bàn (VD: Bàn 01)"
                class="flex-1 sm:w-56 px-3.5 py-2.5 rounded-xl bg-cream/60 border border-coffee/20 text-sm text-brownie placeholder-coffee/50 focus:outline-none focus:border-caramel">
            <button type="submit"
                class="shrink-0 h-10 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-xs sm:text-sm font-bold shadow-xs flex items-center gap-1.5 transition">
                <i class="fa-solid fa-plus text-caramel"></i>
                <span>Thêm bàn &amp; QR</span>
            </button>
        </form>
    <?php endif; ?>
</section>

<!-- Danh sách Bàn & Mã QR -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if (empty($tables)): ?>
        <div class="sm:col-span-2 lg:col-span-3 bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">
            Chưa có bàn nào trong hệ thống.
        </div>
    <?php else: ?>
        <?php foreach ($tables as $t):
            $tid    = (int)$t['table_id'];
            $cnt    = $activeCounts[$tid] ?? 0;
            $isBusy = ($t['status'] === 'Đang phục vụ');
            $qrUrl  = $baseUrl . '/index.php?page=scan_qr&token=' . urlencode((string)$t['qr_token']);
        ?>
            <div id="table-card-<?= $tid ?>"
                class="bg-ivory border-2 rounded-2xl p-5 shadow-xs flex flex-col justify-between text-center transition <?= $isBusy ? 'border-caramel bg-amber-50/40' : 'border-coffee/15' ?>">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <h3 class="font-extrabold text-lg text-brownie">
                            <?= htmlspecialchars((string)$t['table_number'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <span id="status-badge-<?= $tid ?>"
                            class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $isBusy ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?>">
                            <?= htmlspecialchars((string)$t['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div id="conn-count-<?= $tid ?>" class="text-xs font-medium text-coffee min-h-4 mb-3">
                        <?= $cnt > 0 ? "Đang giữ kết nối: {$cnt} thiết bị" : 'Chưa có thiết bị kết nối' ?>
                    </div>

                    <div class="flex justify-center my-3">
                        <div class="p-3 bg-white rounded-2xl border border-coffee/15 shadow-xs inline-block">
                            <div id="qr-<?= $tid ?>"></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <a href="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                            class="inline-flex items-center gap-1 text-xs font-bold text-caramel hover:text-brownie transition">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            <span>Mở thử menu bàn này</span>
                        </a>
                    </div>
                </div>

                <div class="pt-3 border-t border-coffee/10 flex items-center justify-center gap-2">
                    <button type="button"
                        onclick="printQr(<?= htmlspecialchars(json_encode((string)$t['table_number'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>, 'qr-<?= $tid ?>')"
                        class="flex-1 h-10 px-3 rounded-xl bg-cream hover:bg-caramel/20 text-brownie text-xs font-bold flex items-center justify-center gap-1.5 transition">
                        <i class="fa-solid fa-print text-caramel"></i> In QR
                    </button>
                    <?php if (AdminAuthController::isAdmin()): ?>
                        <a href="index.php?page=admin_table_regen&id=<?= $tid ?>"
                            onclick="return confirm('Đổi QR mới sẽ vô hiệu hóa QR cũ?')"
                            class="h-10 px-3 rounded-xl bg-brownie hover:bg-coffee text-cream text-xs font-bold flex items-center justify-center gap-1 transition">
                            <i class="fa-solid fa-rotate text-[11px]"></i> Đổi QR
                        </a>
                        <a href="index.php?page=admin_table_delete&id=<?= $tid ?>"
                            onclick="return confirm('Xóa bàn này?')"
                            class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 flex items-center justify-center transition" title="Xóa">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <script>
            new QRCode(document.getElementById("qr-<?= $tid ?>"), {
                text: <?= json_encode($qrUrl) ?>,
                width: 140,
                height: 140
            });
            </script>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script>
const indicator = document.getElementById('sse-indicator');
const evtSource = new EventSource('index.php?page=admin_tables_stream');

evtSource.onopen = () => {
    indicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> PHP Live: Connected';
    indicator.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
};

evtSource.addEventListener('tables_update', (e) => {
    const list = JSON.parse(e.data);
    list.forEach((item) => {
        const card = document.getElementById('table-card-' + item.table_id);
        const badge = document.getElementById('status-badge-' + item.table_id);
        const conn = document.getElementById('conn-count-' + item.table_id);
        if (!card || !badge || !conn) return;

        const isBusy = (item.status === 'Đang phục vụ');
        card.className = 'bg-ivory border-2 rounded-2xl p-5 shadow-xs flex flex-col justify-between text-center transition ' +
            (isBusy ? 'border-caramel bg-amber-50/40' : 'border-coffee/15');

        badge.textContent = item.status;
        badge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold border ' +
            (isBusy ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');

        conn.textContent = item.connections > 0
            ? `Đang giữ kết nối: ${item.connections} thiết bị`
            : 'Chưa có thiết bị kết nối';
    });
});

evtSource.onerror = () => {
    indicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500"></span> PHP Live: Đang đồng bộ lại...';
    indicator.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200';
};

function printQr(tableNumber, qrId) {
    const qrHtml = document.getElementById(qrId).innerHTML;
    const win = window.open('', '', 'width=420,height=520');
    win.document.write(`
        <html><head><title>In QR - ${tableNumber}</title></head>
        <body style="text-align:center; font-family:Arial; padding-top:30px;">
            <h2 style="color:#5E3023;">CoCake Coffee & Bakery</h2>
            <h3>${tableNumber}</h3>
            <div style="display:inline-block; padding:16px; border:2px dashed #5E3023; border-radius:12px;">${qrHtml}</div>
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

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
