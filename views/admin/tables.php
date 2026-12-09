<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CoCake - ADMIN TABLE MANAGEMENT
|--------------------------------------------------------------------------
| Data:
| - $tables
| - $activeCounts
| - $baseUrl
|--------------------------------------------------------------------------
*/

$pageTitle = 'Quản lý bàn - CoCake';
$pageHeading = 'Quản lý bàn ăn';

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

if (!function_exists('tableEscape')) {
    function tableEscape(mixed $value): string
    {
        return htmlspecialchars(
            (string)($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

if (!function_exists('tableStatusLabel')) {
    function tableStatusLabel(string $status): string
    {
        return match ($status) {
            'Đang phục vụ' => 'Có khách',
            'Đã đặt'       => 'Đã đặt',
            'Bảo trì'      => 'Bảo trì',
            default        => 'Trống',
        };
    }
}

if (!function_exists('tableStatusClass')) {
    function tableStatusClass(string $status): string
    {
        return match ($status) {
            'Đang phục vụ' => 'bg-orange-100 text-orange-700',
            'Đã đặt'       => 'bg-blue-100 text-blue-700',
            'Bảo trì'      => 'bg-red-100 text-red-700',
            default        => 'bg-green-100 text-green-700',
        };
    }
}

if (!function_exists('tableFilterStatus')) {
    function tableFilterStatus(string $status): string
    {
        return match ($status) {
            'Đang phục vụ' => 'occupied',
            'Đã đặt'       => 'reserved',
            'Bảo trì'      => 'maintenance',
            default        => 'empty',
        };
    }
}

if (!function_exists('tableCardClass')) {
    function tableCardClass(string $status): string
    {
        return match ($status) {
            'Đang phục vụ' => 'status-serving',
            'Đã đặt'       => 'status-reserved',
            'Bảo trì'      => 'status-maintenance',
            default        => 'status-empty',
        };
    }
}

/*
|--------------------------------------------------------------------------
| DATA
|--------------------------------------------------------------------------
*/

$tables = isset($tables) && is_array($tables)
    ? $tables
    : [];

$activeCounts = isset($activeCounts) && is_array($activeCounts)
    ? $activeCounts
    : [];

$protocol = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
) ? 'https://' : 'http://';

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$scriptDir = rtrim(
    dirname($_SERVER['SCRIPT_NAME'] ?? ''),
    '/\\'
);

$baseUrl = $baseUrl ?? ($protocol . $host . $scriptDir);
$baseUrl = rtrim($baseUrl, '/');

/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$totalCount = count($tables);
$emptyCount = 0;
$occupiedCount = 0;
$reservedCount = 0;
$maintenanceCount = 0;

foreach ($tables as $table) {
    $status = (string)($table['status'] ?? 'Trống');

    switch ($status) {
        case 'Đang phục vụ':
            $occupiedCount++;
            break;

        case 'Đã đặt':
            $reservedCount++;
            break;

        case 'Bảo trì':
            $maintenanceCount++;
            break;

        default:
            $emptyCount++;
            break;
    }
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
.table-card {
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}

.table-card:hover {
    transform: translateY(-3px);
}

.table-card.status-serving {
    border: 2px solid #C58B55;
    background: #FFF9F1;
}

.table-card.status-empty {
    border: 1px solid rgba(92, 61, 46, .15);
    background: #FFFDF9;
}

.table-card.status-reserved {
    border: 2px solid #60A5FA;
    background: #EFF6FF;
}

.table-card.status-maintenance {
    border: 2px solid #F87171;
    background: #FEF2F2;
}

.table-tab.active {
    background: #5C3D2E;
    color: #FFF8EE;
    border-color: #5C3D2E;
}

.qr-canvas img,
.qr-canvas canvas {
    display: block;
    margin: auto;
    max-width: 100%;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.table-modal {
    animation: modalFade .2s ease;
}

@keyframes modalFade {
    from {
        opacity: 0;
        transform: translateY(12px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.qr-url {
    word-break: break-all;
    overflow-wrap: anywhere;
}

.realtime-dot {
    animation: realtimePulse 1.5s infinite;
}

@keyframes realtimePulse {

    0%,
    100% {
        opacity: 1;
    }

    50% {
        opacity: .35;
    }
}

@media print {
    body * {
        visibility: hidden;
    }

    #qrPrintArea,
    #qrPrintArea * {
        visibility: visible;
    }

    #qrPrintArea {
        position: absolute;
        inset: 0;
        width: 100%;
        text-align: center;
        padding-top: 40px;
    }
}
</style>

<main class="max-w-5xl mx-auto px-4 pt-5 pb-24 space-y-6">

    <!-- HEADER -->
    <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

        <div>
            <h1 class="text-2xl font-extrabold text-brownie">
                Quản lý bàn ăn
            </h1>

            <p class="text-sm text-coffee/70 mt-1">
                Quản lý sơ đồ bàn và mã QR gọi món CoCake.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">

            <!-- REALTIME INDICATOR -->
            <span id="realtimeIndicator"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-yellow-50 text-yellow-700 text-xs font-bold">

                <span class="w-2 h-2 rounded-full bg-yellow-500 realtime-dot"></span>

                Đang kết nối...

            </span>

            <button type="button" onclick="openTableModal()"
                class="h-11 px-4 rounded-xl bg-brownie hover:bg-coffee text-white text-sm font-bold flex items-center gap-2 transition">

                <i class="fa-solid fa-plus"></i>
                Thêm bàn

            </button>

        </div>

    </section>

    <!-- NOTICE -->
    <div class="flex items-start gap-3 p-4 rounded-2xl bg-blue-50 border border-blue-200">

        <i class="fa-solid fa-circle-info text-blue-600 mt-0.5"></i>

        <div class="text-xs text-blue-800">

            <p class="font-bold mb-1">
                Dữ liệu hệ thống
            </p>

            <p>
                Danh sách bàn và mã QR được lấy trực tiếp từ cơ sở dữ liệu.
                Trạng thái bàn và số thiết bị đang kết nối được đồng bộ
                tự động theo thời gian thực.
            </p>

        </div>

    </div>

    <!-- STATISTICS -->
    <section class="grid grid-cols-2 sm:grid-cols-4 gap-3">

        <div class="bg-ivory rounded-2xl border border-coffee/10 p-4">

            <div class="flex items-center justify-between">

                <span class="text-xs font-semibold text-coffee/70">
                    Tổng số bàn
                </span>

                <i class="fa-solid fa-chair text-caramel"></i>

            </div>

            <p id="statTotal" class="text-2xl font-extrabold text-brownie mt-2">
                <?= $totalCount ?>
            </p>

        </div>

        <div class="bg-ivory rounded-2xl border border-coffee/10 p-4">

            <div class="flex items-center justify-between">

                <span class="text-xs font-semibold text-coffee/70">
                    Bàn trống
                </span>

                <i class="fa-solid fa-circle-check text-green-600"></i>

            </div>

            <p id="statEmpty" class="text-2xl font-extrabold text-green-700 mt-2">
                <?= $emptyCount ?>
            </p>

        </div>

        <div class="bg-ivory rounded-2xl border border-coffee/10 p-4">

            <div class="flex items-center justify-between">

                <span class="text-xs font-semibold text-coffee/70">
                    Đang phục vụ
                </span>

                <i class="fa-solid fa-users text-orange-500"></i>

            </div>

            <p id="statOccupied" class="text-2xl font-extrabold text-orange-600 mt-2">
                <?= $occupiedCount ?>
            </p>

        </div>

        <div class="bg-ivory rounded-2xl border border-coffee/10 p-4">

            <div class="flex items-center justify-between">

                <span class="text-xs font-semibold text-coffee/70">
                    Bảo trì
                </span>

                <i class="fa-solid fa-screwdriver-wrench text-red-500"></i>

            </div>

            <p id="statMaintenance" class="text-2xl font-extrabold text-red-600 mt-2">
                <?= $maintenanceCount ?>
            </p>

        </div>

    </section>

    <!-- FILTER -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">

            <button type="button"
                class="table-tab active shrink-0 px-4 py-2.5 rounded-xl border text-xs font-bold transition"
                data-filter="all" onclick="filterTables('all', this)">

                Tất cả

            </button>

            <button type="button"
                class="table-tab shrink-0 px-4 py-2.5 rounded-xl border border-coffee/20 bg-ivory text-coffee text-xs font-bold transition"
                data-filter="empty" onclick="filterTables('empty', this)">

                <i class="fa-solid fa-circle-check mr-1"></i>
                Trống

            </button>

            <button type="button"
                class="table-tab shrink-0 px-4 py-2.5 rounded-xl border border-coffee/20 bg-ivory text-coffee text-xs font-bold transition"
                data-filter="occupied" onclick="filterTables('occupied', this)">

                <i class="fa-solid fa-users mr-1"></i>
                Có khách

            </button>

            <button type="button"
                class="table-tab shrink-0 px-4 py-2.5 rounded-xl border border-coffee/20 bg-ivory text-coffee text-xs font-bold transition"
                data-filter="reserved" onclick="filterTables('reserved', this)">

                <i class="fa-solid fa-calendar-check mr-1"></i>
                Đã đặt

            </button>

            <button type="button"
                class="table-tab shrink-0 px-4 py-2.5 rounded-xl border border-coffee/20 bg-ivory text-coffee text-xs font-bold transition"
                data-filter="maintenance" onclick="filterTables('maintenance', this)">

                <i class="fa-solid fa-screwdriver-wrench mr-1"></i>
                Bảo trì

            </button>

        </div>

        <div class="relative">

            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-coffee/50 text-sm"></i>

            <input id="tableSearch" type="text" placeholder="Tìm kiếm bàn..." oninput="applyFilters()"
                class="w-full sm:w-56 pl-9 pr-4 py-2.5 rounded-xl bg-ivory border border-coffee/15 text-sm text-brownie outline-none focus:border-caramel">

        </div>

    </section>

    <!-- TABLE GRID -->
    <section>

        <div class="flex items-center justify-between mb-4">

            <h2 class="font-extrabold text-brownie">

                <i class="fa-solid fa-border-all text-caramel mr-2"></i>
                Sơ đồ bàn

            </h2>

            <span id="visibleCount" class="text-xs text-coffee/60">
                <?= $totalCount ?> bàn
            </span>

        </div>

        <div id="tableGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3.5">

            <?php foreach ($tables as $table): ?>

            <?php
                    $id = (int)($table['table_id'] ?? 0);
                    $name = (string)($table['table_number'] ?? '');
                    $status = (string)($table['status'] ?? 'Trống');
                    $token = (string)($table['qr_token'] ?? '');

                    $isTakeaway = strtoupper(trim($name)) === 'TAKE AWAY';

                    $filterStatus = tableFilterStatus($status);
                    $cardClass = tableCardClass($status);

                    $qrUrl = $token !== ''
                        ? $baseUrl . '/index.php?page=home&token=' . urlencode($token)
                        : '';

                    $connections = (int)($activeCounts[$id] ?? 0);
                ?>

            <article class="table-card <?= $cardClass ?> rounded-2xl p-4 flex flex-col justify-between min-h-[390px]"
                data-id="<?= $id ?>" data-status="<?= tableEscape($filterStatus) ?>"
                data-name="<?= tableEscape(mb_strtolower($name, 'UTF-8')) ?>">

                <div>

                    <!-- TABLE INFO -->
                    <div class="flex items-start justify-between gap-2">

                        <div>

                            <h3 class="font-extrabold text-base text-brownie">
                                <?= tableEscape($name) ?>
                            </h3>

                            <p class="text-[10px] text-coffee/60 mt-1">

                                <?= $isTakeaway
                                        ? 'Điểm nhận đơn mang về'
                                        : 'Mã bàn #' . str_pad((string)$id, 3, '0', STR_PAD_LEFT) ?>

                            </p>

                        </div>

                        <span data-role="status-badge"
                            class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 <?= tableStatusClass($status) ?>">

                            <?= tableEscape(tableStatusLabel($status)) ?>

                        </span>

                    </div>

                    <!-- STATUS DESCRIPTION -->
                    <div class="mt-4">

                        <p data-role="status-description"
                            class="text-xs <?= $status === 'Bảo trì' ? 'text-red-600' : 'text-coffee/70' ?>">

                            <?php
                                echo match ($status) {
                                    'Đang phục vụ' => 'Bàn đang được phục vụ.',
                                    'Đã đặt' => 'Bàn đã được đặt trước.',
                                    'Bảo trì' => 'Bàn hiện không nhận khách.',
                                    default => 'Sẵn sàng đón khách.',
                                };
                                ?>

                        </p>

                    </div>

                    <!-- QR CODE -->
                    <div class="mt-4 flex justify-center">

                        <?php if ($qrUrl !== ''): ?>

                        <div class="qr-canvas bg-white p-2 rounded-xl border border-coffee/10"
                            data-qr="<?= tableEscape($qrUrl) ?>" data-table-name="<?= tableEscape($name) ?>">
                        </div>

                        <?php else: ?>

                        <div
                            class="w-[121px] h-[121px] rounded-xl bg-gray-100 flex flex-col items-center justify-center text-gray-400">

                            <i class="fa-solid fa-qrcode text-3xl"></i>

                            <span class="text-[10px] mt-2">
                                Chưa có QR
                            </span>

                        </div>

                        <?php endif; ?>

                    </div>

                    <p class="text-center text-[10px] text-coffee/60 mt-2">

                        <i class="fa-solid fa-qrcode mr-1"></i>
                        Quét QR để gọi món

                    </p>

                    <!-- CONNECTION COUNT -->
                    <p data-role="connection-count" class="text-center text-[10px] text-coffee/60 mt-1">

                        <?= $connections > 0
                                ? 'Đang kết nối: ' . $connections . ' thiết bị'
                                : 'Chưa có thiết bị kết nối' ?>

                    </p>

                    <!-- QR URL -->
                    <?php if ($qrUrl !== ''): ?>

                    <div class="mt-3 p-2.5 rounded-xl bg-white border border-coffee/10">

                        <p class="text-[10px] font-bold text-coffee/70 mb-1">

                            <i class="fa-solid fa-link mr-1"></i>
                            Đường dẫn QR

                        </p>

                        <p class="qr-url text-[10px] leading-relaxed text-blue-700" title="<?= tableEscape($qrUrl) ?>">

                            <?= tableEscape($qrUrl) ?>

                        </p>

                        <button type="button" onclick="copyQrUrl(this)" data-url="<?= tableEscape($qrUrl) ?>"
                            class="w-full mt-2 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-bold hover:bg-blue-100 transition">

                            <i class="fa-solid fa-copy mr-1"></i>
                            Sao chép đường dẫn

                        </button>

                    </div>

                    <a href="<?= tableEscape($qrUrl) ?>" target="_blank" rel="noopener noreferrer"
                        class="block text-center text-xs font-bold text-caramel hover:text-brownie mt-2 transition">

                        <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i>
                        Xem thử menu

                    </a>

                    <?php endif; ?>

                </div>

                <!-- ACTIONS -->
                <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-coffee/10">

                    <button type="button" onclick="printQr(this)"
                        class="h-9 rounded-xl bg-cream text-brownie text-xs font-bold hover:bg-caramel/20 transition"
                        <?= $qrUrl === '' ? 'disabled' : '' ?>>

                        <i class="fa-solid fa-print mr-1"></i>
                        In QR

                    </button>

                    <a href="index.php?page=admin_table_regen&id=<?= $id ?>"
                        onclick="return confirm('Đổi mã QR của <?= tableEscape($name) ?>? QR cũ sẽ không còn sử dụng được.')"
                        class="h-9 rounded-xl bg-cream text-brownie text-xs font-bold hover:bg-caramel/20 transition flex items-center justify-center">

                        <i class="fa-solid fa-rotate mr-1"></i>
                        Đổi QR

                    </a>

                    <?php if (!$isTakeaway): ?>

                    <!-- UPDATE STATUS -->
                    <form method="GET" action="index.php" class="col-span-2 grid grid-cols-[1fr_auto] gap-2">

                        <input type="hidden" name="page" value="admin_table_status">

                        <input type="hidden" name="id" value="<?= $id ?>">

                        <select name="status"
                            class="min-w-0 h-9 px-2 rounded-xl bg-ivory border border-coffee/15 text-xs text-coffee">

                            <option value="Trống" <?= $status === 'Trống' ? 'selected' : '' ?>>
                                Trống
                            </option>

                            <option value="Đang phục vụ" <?= $status === 'Đang phục vụ' ? 'selected' : '' ?>>
                                Đang phục vụ
                            </option>

                            <option value="Đã đặt" <?= $status === 'Đã đặt' ? 'selected' : '' ?>>
                                Đã đặt
                            </option>

                            <option value="Bảo trì" <?= $status === 'Bảo trì' ? 'selected' : '' ?>>
                                Bảo trì
                            </option>

                        </select>

                        <button type="submit"
                            class="h-9 px-3 rounded-xl bg-brownie text-white text-xs font-bold hover:bg-coffee">

                            Cập nhật

                        </button>

                    </form>

                    <!-- DELETE TABLE -->
                    <a href="index.php?page=admin_table_delete&id=<?= $id ?>"
                        onclick="return confirm('Bạn có chắc chắn muốn xóa <?= tableEscape($name) ?>?')"
                        class="col-span-2 h-9 rounded-xl bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100 transition flex items-center justify-center">

                        <i class="fa-solid fa-trash mr-1"></i>
                        Xóa bàn

                    </a>

                    <?php else: ?>

                    <div
                        class="col-span-2 rounded-xl bg-amber-50 text-amber-700 text-center py-2 text-[10px] font-bold">

                        <i class="fa-solid fa-lock mr-1"></i>
                        Bàn đặc biệt - không thể xóa

                    </div>

                    <?php endif; ?>

                </div>

            </article>

            <?php endforeach; ?>

        </div>

        <!-- EMPTY RESULT -->
        <div id="emptyResult" class="<?= $totalCount > 0 ? 'hidden' : '' ?> text-center py-12">

            <i class="fa-solid fa-chair text-4xl text-coffee/20"></i>

            <p class="font-bold text-brownie mt-3">
                <?= $totalCount > 0 ? 'Không tìm thấy bàn' : 'Chưa có bàn nào' ?>
            </p>

            <p class="text-xs text-coffee/60 mt-1">
                <?= $totalCount > 0
                    ? 'Thử thay đổi từ khóa hoặc bộ lọc.'
                    : 'Hãy thêm bàn mới để tạo mã QR gọi món.' ?>
            </p>

        </div>

    </section>

</main>

<!-- ADD TABLE MODAL -->
<div id="tableModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center">

    <div class="absolute inset-0 bg-brownie/50 backdrop-blur-sm" onclick="closeTableModal()">
    </div>

    <div
        class="table-modal relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl border border-coffee/10">

        <div class="flex items-center justify-between mb-5">

            <div>

                <h3 class="text-lg font-extrabold text-brownie">
                    Thêm bàn mới
                </h3>

                <p class="text-xs text-coffee/60 mt-1">
                    Tạo bàn và mã QR gọi món
                </p>

            </div>

            <button type="button" onclick="closeTableModal()"
                class="w-10 h-10 rounded-xl bg-cream text-coffee hover:bg-caramel/20">

                <i class="fa-solid fa-xmark"></i>

            </button>

        </div>

        <form method="POST" action="index.php?page=admin_table_store" class="space-y-4">

            <div>

                <label class="block text-xs font-bold text-coffee mb-2">
                    Tên / Số bàn
                </label>

                <input name="table_number" type="text" maxlength="50" required placeholder="Ví dụ: Bàn 07"
                    class="w-full px-4 py-3 rounded-xl bg-cream/60 border border-coffee/20 text-brownie outline-none focus:border-caramel">

            </div>

            <div class="flex gap-3 pt-2">

                <button type="button" onclick="closeTableModal()"
                    class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">

                    Hủy

                </button>

                <button type="submit"
                    class="flex-1 h-12 rounded-xl bg-brownie hover:bg-coffee text-white font-bold text-sm">

                    <i class="fa-solid fa-floppy-disk mr-1"></i>
                    Lưu bàn

                </button>

            </div>

        </form>

    </div>

</div>

<script>
/*
|--------------------------------------------------------------------------
| TABLE FILTER
|--------------------------------------------------------------------------
*/

let currentFilter = 'all';

function filterTables(status, button) {
    currentFilter = status;

    document.querySelectorAll('.table-tab').forEach(tab => {
        tab.classList.remove('active');
    });

    button.classList.add('active');

    applyFilters();
}

function applyFilters() {
    const searchInput = document.getElementById('tableSearch');

    const keyword = searchInput ?
        searchInput.value.trim().toLocaleLowerCase('vi-VN') :
        '';

    let visible = 0;

    document.querySelectorAll('.table-card').forEach(card => {
        const status = card.dataset.status || '';
        const name = card.dataset.name || '';

        const matchesFilter =
            currentFilter === 'all' ||
            status === currentFilter;

        const matchesSearch =
            name.toLocaleLowerCase('vi-VN').includes(keyword);

        const show = matchesFilter && matchesSearch;

        card.classList.toggle('hidden', !show);

        if (show) {
            visible++;
        }
    });

    const visibleCount = document.getElementById('visibleCount');
    const emptyResult = document.getElementById('emptyResult');

    if (visibleCount) {
        visibleCount.textContent = visible + ' bàn';
    }

    if (emptyResult) {
        emptyResult.classList.toggle('hidden', visible > 0);
    }
}

/*
|--------------------------------------------------------------------------
| ADD TABLE MODAL
|--------------------------------------------------------------------------
*/

function openTableModal() {
    const modal = document.getElementById('tableModal');

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeTableModal() {
    const modal = document.getElementById('tableModal');

    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

/*
|--------------------------------------------------------------------------
| RENDER QR
|--------------------------------------------------------------------------
*/

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.qr-canvas[data-qr]').forEach(element => {
        const qrUrl = element.dataset.qr;

        if (!qrUrl) {
            element.textContent = 'Thiếu đường dẫn QR';
            return;
        }

        if (typeof QRCode === 'undefined') {
            element.textContent = 'Không tải được thư viện QR';
            return;
        }

        new QRCode(element, {
            text: qrUrl,
            width: 105,
            height: 105,
            correctLevel: QRCode.CorrectLevel.H
        });
    });
});

/*
|--------------------------------------------------------------------------
| COPY QR URL
|--------------------------------------------------------------------------
*/

async function copyQrUrl(button) {
    const url = button.dataset.url || '';

    if (!url) {
        alert('Không tìm thấy đường dẫn QR.');
        return;
    }

    try {
        await navigator.clipboard.writeText(url);

        const oldText = button.innerHTML;

        button.innerHTML =
            '<i class="fa-solid fa-check mr-1"></i> Đã sao chép';

        setTimeout(() => {
            button.innerHTML = oldText;
        }, 1800);

    } catch (error) {
        const textarea = document.createElement('textarea');

        textarea.value = url;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';

        document.body.appendChild(textarea);

        textarea.select();

        const copied = document.execCommand('copy');

        textarea.remove();

        if (copied) {
            alert('Đã sao chép đường dẫn QR.');
        } else {
            prompt('Hãy sao chép đường dẫn này:', url);
        }
    }
}

/*
|--------------------------------------------------------------------------
| PRINT QR
|--------------------------------------------------------------------------
*/

function printQr(button) {
    const card = button.closest('.table-card');

    if (!card) return;

    const qrElement = card.querySelector('.qr-canvas');

    if (!qrElement) {
        alert('Bàn này chưa có mã QR.');
        return;
    }

    const tableName =
        qrElement.dataset.tableName || 'CoCake';

    const qrUrl =
        qrElement.dataset.qr || '';

    const qrImage = qrElement.querySelector('img');
    const qrCanvas = qrElement.querySelector('canvas');

    let imageUrl = '';

    if (qrImage && qrImage.src) {
        imageUrl = qrImage.src;
    } else if (qrCanvas) {
        imageUrl = qrCanvas.toDataURL('image/png');
    }

    if (!imageUrl) {
        alert('QR Code chưa được tạo. Vui lòng thử lại.');
        return;
    }

    const printWindow = window.open(
        '',
        '_blank',
        'width=500,height=650'
    );

    if (!printWindow) {
        alert('Trình duyệt đang chặn cửa sổ in. Hãy cho phép popup.');
        return;
    }

    const escapeHtml = value => {
        return String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    };

    const safeName = escapeHtml(tableName);
    const safeUrl = escapeHtml(qrUrl);

    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <title>In QR - ${safeName}</title>

            <style>
                * {
                    box-sizing: border-box;
                }

                body {
                    font-family: Arial, sans-serif;
                    text-align: center;
                    padding: 35px;
                    color: #5c3d2e;
                }

                h2 {
                    margin-bottom: 8px;
                }

                h3 {
                    font-size: 24px;
                    margin: 12px 0;
                }

                img {
                    width: 220px;
                    height: 220px;
                    padding: 12px;
                    border: 2px dashed #5c3d2e;
                    border-radius: 12px;
                }

                p {
                    font-size: 14px;
                    margin-top: 20px;
                }

                .url {
                    font-size: 11px;
                    line-height: 1.5;
                    overflow-wrap: anywhere;
                    margin-top: 16px;
                }
            </style>
        </head>

        <body>
            <h2>CoCake Coffee & Bakery</h2>

            <h3>${safeName}</h3>

            <img src="${imageUrl}" alt="QR Code">

            <p>Quét mã QR để xem Menu và gọi món tại bàn.</p>

            <div class="url">${safeUrl}</div>
        </body>
        </html>
    `);

    printWindow.document.close();

    const image = printWindow.document.querySelector('img');

    let printed = false;

    const doPrint = () => {
        if (printed) return;

        printed = true;
        printWindow.focus();
        printWindow.print();
    };

    image.onload = doPrint;

    image.onerror = () => {
        alert('Không thể tải hình ảnh QR để in.');
    };

    if (image.complete && image.naturalWidth > 0) {
        doPrint();
    }
}

/*
|--------------------------------------------------------------------------
| REALTIME SSE
|--------------------------------------------------------------------------
*/

(() => {
    const indicator = document.getElementById('realtimeIndicator');

    const setIndicator = (status) => {
        if (!indicator) return;

        const states = {
            connected: {
                html: `
                    <span class="w-2 h-2 rounded-full bg-green-500 realtime-dot"></span>
                    Realtime đang hoạt động
                `,
                className: 'inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-green-50 text-green-700 text-xs font-bold'
            },

            connecting: {
                html: `
                    <span class="w-2 h-2 rounded-full bg-yellow-500 realtime-dot"></span>
                    Đang kết nối...
                `,
                className: 'inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-yellow-50 text-yellow-700 text-xs font-bold'
            },

            disconnected: {
                html: `
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    Mất kết nối realtime
                `,
                className: 'inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-red-50 text-red-700 text-xs font-bold'
            }
        };

        const state = states[status] || states.connecting;

        indicator.innerHTML = state.html;
        indicator.className = state.className;
    };

    function getStatusInfo(status) {
        const map = {
            'Trống': {
                label: 'Trống',
                filter: 'empty',
                cardClass: 'status-empty',
                badgeClass: ['bg-green-100', 'text-green-700'],
                description: 'Sẵn sàng đón khách.'
            },

            'Đang phục vụ': {
                label: 'Có khách',
                filter: 'occupied',
                cardClass: 'status-serving',
                badgeClass: ['bg-orange-100', 'text-orange-700'],
                description: 'Bàn đang được phục vụ.'
            },

            'Đã đặt': {
                label: 'Đã đặt',
                filter: 'reserved',
                cardClass: 'status-reserved',
                badgeClass: ['bg-blue-100', 'text-blue-700'],
                description: 'Bàn đã được đặt trước.'
            },

            'Bảo trì': {
                label: 'Bảo trì',
                filter: 'maintenance',
                cardClass: 'status-maintenance',
                badgeClass: ['bg-red-100', 'text-red-700'],
                description: 'Bàn hiện không nhận khách.'
            }
        };

        return map[status] || map['Trống'];
    }

    function updateTable(tableData) {
        const tableId = Number(tableData.table_id);

        if (!Number.isInteger(tableId) || tableId <= 0) {
            return;
        }

        const card = [...document.querySelectorAll('.table-card')]
            .find(element => Number(element.dataset.id) === tableId);

        if (!card) {
            return;
        }

        const status = String(tableData.status || 'Trống');
        const connections = Math.max(
            0,
            Number(tableData.connections || 0)
        );

        const info = getStatusInfo(status);

        // Cập nhật filter.
        card.dataset.status = info.filter;

        // Cập nhật màu card.
        card.classList.remove(
            'status-serving',
            'status-empty',
            'status-reserved',
            'status-maintenance'
        );

        card.classList.add(info.cardClass);

        // Cập nhật badge.
        const badge = card.querySelector('[data-role="status-badge"]');

        if (badge) {
            badge.textContent = info.label;

            badge.classList.remove(
                'bg-orange-100',
                'text-orange-700',
                'bg-green-100',
                'text-green-700',
                'bg-blue-100',
                'text-blue-700',
                'bg-red-100',
                'text-red-700'
            );

            info.badgeClass.forEach(className => {
                badge.classList.add(className);
            });
        }

        // Cập nhật mô tả.
        const description = card.querySelector(
            '[data-role="status-description"]'
        );

        if (description) {
            description.textContent = info.description;

            description.classList.toggle(
                'text-red-600',
                status === 'Bảo trì'
            );

            description.classList.toggle(
                'text-coffee/70',
                status !== 'Bảo trì'
            );
        }

        // Cập nhật số thiết bị.
        const connectionText = card.querySelector(
            '[data-role="connection-count"]'
        );

        if (connectionText) {
            connectionText.textContent = connections > 0 ?
                `Đang kết nối: ${connections} thiết bị` :
                'Chưa có thiết bị kết nối';
        }
    }

    function updateStatistics() {
        const cards = [...document.querySelectorAll('.table-card')];

        let empty = 0;
        let occupied = 0;
        let maintenance = 0;

        cards.forEach(card => {
            switch (card.dataset.status) {
                case 'empty':
                    empty++;
                    break;

                case 'occupied':
                    occupied++;
                    break;

                case 'maintenance':
                    maintenance++;
                    break;
            }
        });

        document.getElementById('statTotal').textContent = cards.length;
        document.getElementById('statEmpty').textContent = empty;
        document.getElementById('statOccupied').textContent = occupied;
        document.getElementById('statMaintenance').textContent = maintenance;
    }

    // URL phải trùng với route trong index.php.
    const streamUrl = new URL('index.php', window.location.href);

    streamUrl.searchParams.set(
        'page',
        'api_admin_tables_stream'
    );

    const eventSource = new EventSource(streamUrl.toString());

    window.cocakeTableStream = eventSource;

    eventSource.onopen = () => {
        setIndicator('connected');
    };

    eventSource.addEventListener('tables_update', event => {
        try {
            const tables = JSON.parse(event.data);

            if (!Array.isArray(tables)) {
                console.error('Dữ liệu SSE không đúng định dạng.');
                return;
            }

            tables.forEach(updateTable);

            updateStatistics();

            // Giữ bộ lọc và từ khóa đang sử dụng.
            applyFilters();

        } catch (error) {
            console.error('Lỗi xử lý SSE:', error);
        }
    });

    eventSource.onerror = () => {
        // EventSource tự động thử kết nối lại.
        setIndicator('connecting');
    };

    window.addEventListener('pagehide', () => {
        eventSource.close();
    });

})();
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>