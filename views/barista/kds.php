<?php
declare(strict_types=1);

$pageTitle = 'Quầy Pha Chế (KDS) - CoCake';
$pageHeading = 'Quầy Pha Chế (KDS)';
$currentAdminPage = 'kds';
require __DIR__ . '/../layouts/admin/header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-coffee font-medium">
        Hiển thị các đơn đang chờ xử lý &amp; đang pha chế (tự động làm mới).
    </p>
    <div class="flex items-center gap-2">
        <span id="kds-countdown" class="px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
            Làm mới sau 5s
        </span>
        <a href="index.php?page=kds" class="px-3.5 py-2 rounded-xl bg-ivory border border-coffee/20 text-brownie text-xs font-bold hover:bg-white transition">
            <i class="fa-solid fa-rotate mr-1"></i>Làm mới ngay
        </a>
    </div>
</div>

<?php if (empty($activeOrders)): ?>
    <div class="bg-ivory border border-coffee/15 rounded-2xl p-12 text-center text-coffee">
        <i class="fa-solid fa-mug-saucer text-3xl text-caramel mb-3"></i>
        <p class="font-semibold">Hiện tại không có đơn hàng nào đang chờ pha chế.</p>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($activeOrders as $ord): ?>
            <?php
                $isTakeaway = (($ord['order_type'] ?? '') === 'Mang về');
                $locationLabel = $isTakeaway
                    ? 'Mang về (Takeaway)'
                    : (string)($ord['table_number'] ?? 'Tại bàn');
                $items = $ord['items'] ?? [];
            ?>
            <article class="bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-dashed border-coffee/20">
                        <div>
                            <div class="text-sm font-extrabold text-brownie">#<?= htmlspecialchars((string)$ord['order_code'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-base font-bold text-caramel mt-0.5"><?= htmlspecialchars($locationLabel, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= ($ord['status'] ?? '') === 'Đang chuẩn bị' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' ?>">
                            <?= htmlspecialchars((string)($ord['status'] ?? 'Chờ xử lý'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="text-xs text-coffee mt-2 mb-3">
                        Đặt lúc: <?= htmlspecialchars((string)($ord['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?> ·
                        <?= htmlspecialchars((string)($ord['payment_status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <ul class="space-y-2">
                        <?php foreach ($items as $it): ?>
                            <li class="p-2.5 rounded-xl bg-cream/60 border border-coffee/10">
                                <div class="text-sm font-bold text-brownie">
                                    <span class="text-caramel"><?= (int)($it['quantity'] ?? 1) ?>x</span>
                                    <?= htmlspecialchars((string)($it['item_name'] ?? 'Món'), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($it['variant_name'])): ?>
                                        <span class="text-xs font-semibold text-coffee">(<?= htmlspecialchars((string)$it['variant_name'], ENT_QUOTES, 'UTF-8') ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($it['note'])): ?>
                                    <div class="text-xs font-semibold text-amber-800 mt-1">
                                        <i class="fa-regular fa-note-sticky mr-1"></i><?= htmlspecialchars((string)$it['note'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <form action="index.php?page=markReady" method="POST">
                    <input type="hidden" name="order_id" value="<?= (int)($ord['order_id'] ?? $ord['id'] ?? 0) ?>">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition shadow-xs">
                        <i class="fa-solid fa-check mr-1.5"></i>ĐÃ XONG MÓN
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
(function () {
    let sec = 5;
    const el = document.getElementById('kds-countdown');
    setInterval(() => {
        sec--;
        if (sec <= 0) {
            window.location.reload();
            return;
        }
        if (el) {
            el.textContent = 'Làm mới sau ' + sec + 's';
        }
    }, 1000);
})();
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
