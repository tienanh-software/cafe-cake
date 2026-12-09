<?php
/**
 * === BACKEND CRUD CONTRACT (orders.php) ===
 * - READ (Đổ dữ liệu): Truyền mảng $ordersData (id, code, time_in, time_out, minutes_ago, customer, table_label, status, payment_method, payment_verified, total, items[])
 * - CANCEL ORDER     : POST index.php?action=cancelOrder | $_POST: order_id, cancel_reason
 * - UPDATE ITEMS     : POST index.php?action=updateOrder | $_POST: order_id, variant_id[], qty[]
 */
$pageTitle = 'Quản Lý Đơn Hàng - CoCake';
$pageHeading = 'Quản lý đơn hàng';
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/nav.php';

// Dữ liệu mẫu PHP (Chờ xác nhận chưa có Mã đơn & Giờ vào; chỉ có khi Thu tiền & In Bill)
$ordersData = [
    [
        'id' => 1,
        'code' => null,
        'time_in' => null,
        'time_out' => null,
        'minutes_ago' => 2,
        'customer' => 'Khách Bàn 01',
        'table_label' => 'Bàn 01',
        'status' => 'pending', // Chờ xác nhận
        'payment_method' => 'VietQR',
        'payment_verified' => false,
        'total' => 185000,
        'items' => [
            ['name' => 'Bánh Mousse Choco Brownie', 'variant' => 'Cỡ vừa', 'qty' => 2, 'price' => 45000, 'icon' => 'fa-cake-candles'],
            ['name' => 'Trà Sữa Caramel Muối',      'variant' => 'Size L', 'qty' => 1, 'price' => 55000, 'icon' => 'fa-mug-saucer'],
            ['name' => 'Cà Phê Kem Muối CoCake',    'variant' => 'Size M', 'qty' => 1, 'price' => 40000, 'icon' => 'fa-mug-hot'],
        ],
    ],
    [
        'id' => 2,
        'code' => null,
        'time_in' => null,
        'time_out' => null,
        'minutes_ago' => 1,
        'customer' => 'Khách Mang về',
        'table_label' => 'Mang về',
        'status' => 'pending', // Chờ xác nhận
        'payment_method' => 'Tiền mặt',
        'payment_verified' => false,
        'total' => 89000,
        'items' => [
            ['name' => 'Tiramisu Cổ Điển',    'variant' => 'Hộp đơn', 'qty' => 1, 'price' => 50000, 'icon' => 'fa-cheese'],
            ['name' => 'Cà Phê Kem Muối',     'variant' => 'Size M',  'qty' => 1, 'price' => 39000, 'icon' => 'fa-mug-hot'],
        ],
    ],
    [
        'id' => 3,
        'code' => '#ORD-9919',
        'time_in' => date('d/m/Y H:i', time() - (18 * 60)), // Thời gian in bill đầy đủ ngày/tháng/năm
        'time_out' => null,
        'minutes_ago' => 18,
        'customer' => 'Khách Bàn 03',
        'table_label' => 'Bàn 03',
        'status' => 'preparing', // Đang chuẩn bị
        'payment_method' => 'VietQR',
        'payment_verified' => true,
        'total' => 235000,
        'items' => [
            ['name' => 'Set Bánh Ngọt Afternoon',  'variant' => 'Khay 4 bánh', 'qty' => 1, 'price' => 155000, 'icon' => 'fa-gift'],
            ['name' => 'Matcha Latte Kem Cheese',  'variant' => 'Size L',      'qty' => 2, 'price' => 40000,  'icon' => 'fa-mug-saucer'],
        ],
    ],
    [
        'id' => 4,
        'code' => '#ORD-9920',
        'time_in' => date('d/m/Y H:i', time() - (6 * 60)),
        'time_out' => null,
        'minutes_ago' => 6,
        'customer' => 'Lan Phương',
        'table_label' => 'Mang về',
        'status' => 'preparing', // Đang chuẩn bị -> Đã thu tiền trước
        'payment_method' => 'Tiền mặt',
        'payment_verified' => true,
        'total' => 95000,
        'items' => [
            ['name' => 'Croissant Trứng Muối', 'variant' => 'Nóng giòn', 'qty' => 2, 'price' => 38000, 'icon' => 'fa-bread-slice'],
            ['name' => 'Trà Đào Cam Sả',       'variant' => 'Size M',    'qty' => 1, 'price' => 19000, 'icon' => 'fa-glass-water'],
        ],
    ],
    [
        'id' => 5,
        'code' => '#ORD-9915',
        'time_in' => date('d/m/Y H:i', time() - (45 * 60)),
        'time_out' => date('d/m/Y H:i', time() - (33 * 60)),
        'minutes_ago' => 45,
        'customer' => 'Hoàng Nam',
        'table_label' => 'Bàn 02',
        'status' => 'completed', // Hoàn thành
        'payment_method' => 'VietQR',
        'payment_verified' => true,
        'total' => 145000,
        'items' => [
            ['name' => 'Bánh Mousse Choco Brownie', 'variant' => 'Cỡ vừa', 'qty' => 2, 'price' => 45000, 'icon' => 'fa-cake-candles'],
            ['name' => 'Trà Sữa Caramel Muối',      'variant' => 'Size L', 'qty' => 1, 'price' => 55000, 'icon' => 'fa-mug-saucer'],
        ],
    ],
    [
        'id' => 6,
        'code' => null,
        'time_in' => null,
        'time_out' => null,
        'minutes_ago' => 70,
        'customer' => 'Khách Mang về',
        'table_label' => 'Mang về',
        'status' => 'cancelled', // Đã hủy trước khi in bill
        'payment_method' => 'Tiền mặt',
        'payment_verified' => false,
        'cancel_reason' => 'Khách đổi ý đặt món khác',
        'total' => 55000,
        'items' => [
            ['name' => 'Trà Sữa Caramel Muối', 'variant' => 'Size L', 'qty' => 1, 'price' => 55000, 'icon' => 'fa-mug-saucer'],
        ],
    ],
];
?>

<main class="max-w-5xl mx-auto px-4 pt-5 pb-28 space-y-4">

    <!-- ========================================================= -->
    <!-- 1. PHÂN TẦNG TAB 2 LỚP (Tầng Hành Động & Tầng Lưu Trữ)   -->
    <!-- ========================================================= -->
    <section class="bg-ivory border border-coffee/15 rounded-2xl p-3 space-y-3 shadow-xs">
        <!-- Tầng 1: Cần xử lý ngay (ASC - Cũ nhất lên trên) -->
        <div>
            <div class="flex items-center justify-between px-1 mb-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-brownie flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-caramel animate-pulse"></span>
                    Cần xử lý ngay
                </span>
                <span id="sortIndicator" class="text-[11px] font-semibold text-coffee">Sắp xếp: Cũ → Mới</span>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" data-tab="pending" onclick="switchOrderTab('pending')"
                    class="lifecycle-tab h-13 py-3 px-4 rounded-xl font-bold text-sm sm:text-base flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition">
                    <i class="fa-solid fa-bell text-caramel"></i>
                    <span>Chờ xác nhận</span>
                    <span id="count-pending" class="px-2.5 py-0.5 rounded-full text-xs bg-caramel text-white tabular-nums">0</span>
                </button>
                <button type="button" data-tab="preparing" onclick="switchOrderTab('preparing')"
                    class="lifecycle-tab h-13 py-3 px-4 rounded-xl font-semibold text-sm sm:text-base flex items-center justify-center gap-2 bg-cream/70 text-coffee hover:bg-cream transition">
                    <i class="fa-solid fa-fire-burner"></i>
                    <span>Đang chuẩn bị</span>
                    <span id="count-preparing" class="px-2.5 py-0.5 rounded-full text-xs bg-coffee/15 text-brownie tabular-nums">0</span>
                </button>
            </div>
        </div>

        <!-- Tầng 2: Lưu trữ & Giám sát (DESC - Mới nhất lên trên) -->
        <div class="pt-2.5 border-t border-coffee/10">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <span class="text-[11px] font-bold uppercase tracking-wider text-coffee/75 shrink-0 pr-1">Lưu trữ:</span>
                <button type="button" data-tab="all" onclick="switchOrderTab('all')"
                    class="lifecycle-tab shrink-0 h-11 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                    Tất cả (<span id="count-all">0</span>)
                </button>
                <button type="button" data-tab="completed" onclick="switchOrderTab('completed')"
                    class="lifecycle-tab shrink-0 h-11 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                    Hoàn thành (<span id="count-completed">0</span>)
                </button>
                <button type="button" data-tab="cancelled" onclick="switchOrderTab('cancelled')"
                    class="lifecycle-tab shrink-0 h-11 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition">
                    Đã hủy (<span id="count-cancelled">0</span>)
                </button>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- 2. TÌM KIẾM & LỌC ƯU TIÊN THANH TOÁN (VietQR / Tiền mặt)  -->
    <!-- ========================================================= -->
    <section class="flex flex-col sm:flex-row gap-2.5">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="orderSearch" oninput="renderOrders()" placeholder="Tìm mã đơn, tên khách hoặc số bàn..."
                class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-base focus:outline-none focus:border-caramel">
        </div>

        <button type="button" id="unpaidFilterBtn" onclick="toggleUnpaidFilter()"
            class="h-13 py-3 px-5 rounded-xl bg-ivory border border-coffee/20 text-coffee text-sm font-bold flex items-center justify-center gap-2 shrink-0 transition">
            <i class="fa-solid fa-wallet text-caramel"></i>
            <span>Chờ xác nhận tiền</span>
        </button>
    </section>

    <!-- ========================================================= -->
    <!-- 3A. GIAO DIỆN MOBILE (< 768px): DẠNG THẺ CHẠM TAY         -->
    <!-- ========================================================= -->
    <section id="mobileOrderList" class="md:hidden space-y-3"></section>

    <!-- ========================================================= -->
    <!-- 3B. GIAO DIỆN TABLET (>= 768px): BẢNG 7 CỘT TỐI ƯU       -->
    <!-- ========================================================= -->
    <section class="hidden md:block bg-ivory border border-coffee/15 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-cream/80 border-b border-coffee/15 text-[11px] font-extrabold uppercase tracking-wider text-coffee">
                        <th class="py-3 pl-3 pr-1.5 w-10">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this.checked)"
                                class="w-5 h-5 rounded border-coffee/30 accent-brownie cursor-pointer">
                        </th>
                        <th id="colHeaderCodeSLA" class="py-3 px-2 hidden">Mã & SLA (Vào / Ra)</th>
                        <th class="py-3 px-2">Bàn / Hình thức</th>
                        <th class="py-3 px-2">Món đặt</th>
                        <th class="py-3 px-2">Thanh toán</th>
                        <th class="py-3 px-2">Trạng thái</th>
                        <th class="py-3 pl-2 pr-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="tabletOrderTableBody" class="divide-y divide-coffee/10 text-sm"></tbody>
            </table>
        </div>
    </section>

    <!-- Trạng thái trống khi không có đơn -->
    <div id="emptyState" class="hidden bg-ivory border border-coffee/15 rounded-2xl p-10 text-center">
        <div class="w-14 h-14 rounded-2xl bg-cream text-caramel flex items-center justify-center mx-auto mb-3">
            <i class="fa-solid fa-check-double text-2xl"></i>
        </div>
        <h3 class="font-extrabold text-brownie text-base">Hàng đợi đang trống!</h3>
        <p class="text-xs sm:text-sm text-coffee mt-1">Không có đơn hàng nào phù hợp với bộ lọc hiện tại.</p>
    </div>

</main>

<!-- ========================================================= -->
<!-- THANH THAO TÁC HÀNG LOẠT (Hiện khi tích Checkbox)         -->
<!-- ========================================================= -->
<div id="bulkActionBar" class="fixed bottom-20 left-1/2 -translate-x-1/2 z-40 hidden w-[calc(100%-2rem)] max-w-xl bg-brownie text-cream rounded-2xl px-4 py-3 shadow-2xl border border-caramel/40 flex items-center justify-between gap-3">
    <div class="text-xs sm:text-sm font-bold flex items-center gap-2">
        <span id="bulkSelectedCount" class="w-6 h-6 rounded-lg bg-caramel text-white flex items-center justify-center text-xs tabular-nums">0</span>
        <span>đơn đã chọn</span>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" onclick="bulkAdvanceOrders()"
            class="h-11 px-4 rounded-xl bg-caramel hover:bg-coffee text-white text-sm font-bold flex items-center gap-2 transition">
            <i class="fa-solid fa-forward-step"></i>
            <span>Duyệt hàng loạt</span>
        </button>
        <button type="button" onclick="showToast('Đang chuẩn bị in phiếu hàng loạt...')"
            class="h-11 px-4 rounded-xl bg-cream/15 hover:bg-cream/25 text-cream text-sm font-bold flex items-center gap-2 transition">
            <i class="fa-solid fa-print"></i>
            <span class="hidden sm:inline">In phiếu</span>
        </button>
        <button type="button" onclick="clearSelection()" aria-label="Bỏ chọn"
            class="w-11 h-11 rounded-xl bg-cream/10 text-cream/80 hover:text-white flex items-center justify-center">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
</div>

<!-- ========================================================= -->
<!-- TOAST THÔNG BÁO KÈM NÚT HOÀN TÁC (UNDO)                   -->
<!-- ========================================================= -->
<div id="undoToast" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 hidden w-[calc(100%-2rem)] max-w-md bg-brownie text-cream px-4 py-3 rounded-2xl shadow-2xl border border-caramel/50 flex items-center justify-between gap-3">
    <div class="flex items-center gap-2.5 min-w-0 text-xs sm:text-sm font-semibold">
        <i class="fa-solid fa-circle-check text-caramel shrink-0"></i>
        <span id="undoToastText" class="truncate">Đã cập nhật đơn hàng</span>
    </div>
    <button type="button" id="undoActionBtn" onclick="executeUndo()"
        class="hidden shrink-0 px-4 py-2 rounded-xl bg-caramel hover:bg-white hover:text-brownie text-white text-sm font-extrabold transition">
        Hoàn tác
    </button>
</div>

<!-- ========================================================= -->
<!-- MODAL 0: Xem nhanh toàn bộ món trong đơn (Khi bấm Món đặt)-->
<!-- ========================================================= -->
<div id="orderItemsModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('orderItemsModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl max-h-[85vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-lg font-extrabold text-brownie">Chi tiết các món đặt</h3>
                <p id="viewItemsSubtitle" class="text-xs font-bold text-caramel mt-0.5">Bàn 01</p>
            </div>
            <button type="button" onclick="closeModal('orderItemsModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div id="viewItemsList" class="space-y-2.5 mb-4"></div>

        <div class="flex items-center justify-between py-3 px-4 bg-cream/70 rounded-2xl border border-coffee/15 mb-5">
            <span class="text-sm font-bold text-coffee">Tổng cộng đơn hàng</span>
            <span id="viewItemsTotal" class="text-lg font-extrabold text-brownie tabular-nums">0đ</span>
        </div>

        <div id="viewItemsFooter" class="flex gap-3">
            <button type="button" id="viewItemsEditBtn"
                class="flex-1 h-12 rounded-xl bg-cream hover:bg-caramel/20 text-brownie font-bold text-sm flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-pen-to-square text-coffee"></i><span>Chỉnh sửa đơn</span>
            </button>
            <button type="button" id="viewItemsPrimaryBtn"
                class="flex-1 h-12 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm shadow-md flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-check-double"></i><span>Hoàn thành đơn</span>
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 1: Sửa / Thêm / Xóa sản phẩm trong đơn hàng         -->
<!-- ========================================================= -->
<div id="editOrderModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('editOrderModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-lg bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl max-h-[88vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-lg font-extrabold text-brownie">Chi tiết & Chỉnh sửa đơn</h3>
                <p id="editOrderCode" class="text-xs font-bold text-caramel">#ORD-9921</p>
            </div>
            <button type="button" onclick="closeModal('editOrderModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Thêm món mới vào đơn -->
        <div class="mb-4 p-3.5 rounded-2xl bg-cream/70 border border-coffee/15">
            <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Thêm món vào đơn</label>
            <div class="flex gap-2">
                <select class="flex-1 px-3 py-2.5 bg-white border border-coffee/20 rounded-xl text-sm text-brownie focus:outline-none focus:border-caramel">
                    <option>Bánh Mousse Choco Brownie (45.000đ)</option>
                    <option>Trà Sữa Caramel Muối - Size L (55.000đ)</option>
                    <option>Tiramisu Cổ Điển (50.000đ)</option>
                    <option>Cà Phê Kem Muối (39.000đ)</option>
                </select>
                <button type="button" onclick="showToast('Đã thêm món vào đơn!')"
                    class="px-4 h-11 rounded-xl bg-caramel text-white font-bold text-sm shrink-0">
                    + Thêm
                </button>
            </div>
        </div>

        <!-- Danh sách món trong đơn -->
        <div id="editOrderItemsList" class="space-y-2.5 mb-5"></div>

        <div class="flex gap-3">
            <button type="button" onclick="closeModal('editOrderModal')"
                class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Đóng</button>
            <button type="button" onclick="closeModal('editOrderModal'); showToast('Đã lưu thay đổi đơn hàng!');"
                class="flex-1 h-12 rounded-xl bg-brownie text-cream font-bold text-sm shadow-md">Lưu thay đổi</button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 2: Hủy đơn hàng                                     -->
<!-- ========================================================= -->
<div id="cancelOrderModal" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center">
    <div onclick="closeModal('cancelOrderModal')" class="absolute inset-0 bg-brownie/45 backdrop-blur-xs"></div>

    <div class="relative w-full sm:max-w-md bg-ivory rounded-t-3xl sm:rounded-3xl p-6 border-t sm:border border-coffee/20 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-extrabold text-red-700">Hủy đơn <span id="cancelOrderCode"></span></h3>
            <button type="button" onclick="closeModal('cancelOrderModal')" class="w-10 h-10 rounded-xl bg-cream text-coffee flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="index.php?action=cancelOrder" method="POST" class="space-y-4">
            <input type="hidden" name="order_id" id="cancelOrderIdInput" value="">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee mb-2">Lý do hủy đơn</label>
                <textarea id="cancelReasonInput" name="cancel_reason" rows="3" placeholder="Ví dụ: Khách đổi ý, Hết nguyên liệu bánh..." required
                    class="w-full px-4 py-3 bg-cream/60 border border-coffee/25 rounded-xl text-brownie text-base focus:outline-none focus:border-caramel"></textarea>
            </div>
            <div class="flex gap-3">
                <button type="button" onclick="closeModal('cancelOrderModal')"
                    class="flex-1 h-12 rounded-xl bg-cream text-coffee font-bold text-sm">Quay lại</button>
                <button type="submit"
                    class="flex-1 h-12 rounded-xl bg-red-600 text-white font-bold text-sm shadow-md">Xác nhận hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Dữ liệu đơn hàng từ PHP đưa sang JS để xử lý tương tác mượt không mất dấu
    let orders = <?= json_encode($ordersData, JSON_UNESCAPED_UNICODE) ?>;
    let currentTab = 'pending';
    let filterUnpaidOnly = false;
    let selectedIds = new Set();
    let lastUndoAction = null;
    let undoTimer = null;

    const SLA_LIMIT_MINUTES = 15;

    function getCurrentHHMM() {
        const now = new Date();
        const dd = String(now.getDate()).padStart(2, '0');
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const yyyy = now.getFullYear();
        const hh = String(now.getHours()).padStart(2, '0');
        const min = String(now.getMinutes()).padStart(2, '0');
        return `${dd}/${mm}/${yyyy} ${hh}:${min}`;
    }

    function getSLABlock(ord) {
        if (!ord.code || ord.status === 'pending') {
            return `<span class="text-[11px] font-semibold text-coffee/70 italic">Chưa in bill</span>`;
        }
        const isOverSLA = (ord.status === 'preparing') && ord.minutes_ago > SLA_LIMIT_MINUTES;
        let timeHtml = '';
        if (ord.time_in) {
            timeHtml += `<div class="text-[11px] font-semibold text-coffee mt-0.5 tabular-nums">Vào: <strong class="text-brownie">${ord.time_in}</strong></div>`;
        }
        if (ord.status === 'preparing') {
            timeHtml += `<div class="text-[11px] font-bold mt-0.5 ${isOverSLA ? 'text-red-600' : 'text-caramel'}">
                            <i class="fa-regular fa-clock mr-0.5"></i>Chờ ${ord.minutes_ago}p${isOverSLA ? ' · Trễ SLA!' : ''}
                         </div>`;
        } else if (ord.time_out) {
            timeHtml += `<div class="text-[11px] font-bold text-emerald-700 mt-0.5 tabular-nums">Ra: ${ord.time_out}</div>`;
        }
        return `
            <div class="font-extrabold text-brownie tabular-nums text-xs sm:text-sm">${ord.code}</div>
            ${timeHtml}
        `;
    }

    function formatMoney(num) {
        return Number(num).toLocaleString('vi-VN') + 'đ';
    }

    function getStatusBadge(status) {
        switch (status) {
            case 'pending':   return '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">Chờ xác nhận</span>';
            case 'preparing': return '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-caramel/20 text-brownie border border-caramel/40">Đang chuẩn bị</span>';
            case 'completed': return '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Hoàn thành</span>';
            case 'cancelled': return '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">Đã hủy</span>';
            default:          return '';
        }
    }

    function getNextActionBtn(ord, fullWidth = false) {
        const wClass = fullWidth ? 'flex-1 h-12 px-4 text-sm' : 'h-11 px-3.5 text-xs';
        if (ord.status === 'pending') {
            if (!ord.payment_verified) {
                return `<button type="button" onclick="payAndAdvance(${ord.id})" class="${wClass} rounded-xl bg-caramel hover:bg-coffee text-white font-bold flex items-center justify-center gap-1.5 shadow-xs active:scale-95 transition">
                            <i class="fa-solid fa-receipt"></i><span>Thu tiền & In Bill</span>
                        </button>`;
            }
            return `<button type="button" onclick="advanceOrder(${ord.id}, 'preparing')" class="${wClass} rounded-xl bg-brownie hover:bg-coffee text-cream font-bold flex items-center justify-center gap-1.5 shadow-xs active:scale-95 transition">
                        <i class="fa-solid fa-print text-caramel"></i><span>In Bill & Làm món</span>
                    </button>`;
        }
        if (ord.status === 'preparing') {
            return `<button type="button" onclick="advanceOrder(${ord.id}, 'completed')" class="${wClass} rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold flex items-center justify-center gap-1.5 shadow-xs active:scale-95 transition">
                        <i class="fa-solid fa-check-double"></i><span>Hoàn thành</span>
                    </button>`;
        }
        return '';
    }

    function getPaymentBlock(ord) {
        const verifiedBadge = ord.payment_verified
            ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 mt-1">
                    <i class="fa-solid fa-circle-check text-[9px]"></i> Đã thu (${ord.payment_method})
               </span>`
            : `<div class="mt-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold ${ord.payment_method === 'VietQR' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-cream text-coffee border border-coffee/20'}">
                        ${ord.payment_method === 'VietQR' ? 'Chờ check VietQR' : 'Tiền mặt · Chưa thu'}
                    </span>
               </div>`;

        return `
            <div class="font-extrabold text-sm text-brownie tabular-nums">${formatMoney(ord.total)}</div>
            ${verifiedBadge}
        `;
    }

    function switchOrderTab(tab) {
        currentTab = tab;
        selectedIds.clear();
        updateBulkBar();

        document.querySelectorAll('.lifecycle-tab').forEach(btn => {
            const isTarget = btn.dataset.tab === tab;
            const isTier1 = (btn.dataset.tab === 'pending' || btn.dataset.tab === 'preparing');
            if (isTier1) {
                btn.className = isTarget
                    ? 'lifecycle-tab h-13 py-3 px-4 rounded-xl font-bold text-sm sm:text-base flex items-center justify-center gap-2 bg-brownie text-cream shadow-sm transition'
                    : 'lifecycle-tab h-13 py-3 px-4 rounded-xl font-semibold text-sm sm:text-base flex items-center justify-center gap-2 bg-cream/70 text-coffee hover:bg-cream transition';
                const badge = document.getElementById('count-' + btn.dataset.tab);
                if (badge) {
                    badge.className = isTarget
                        ? 'px-2.5 py-0.5 rounded-full text-xs bg-caramel text-white tabular-nums'
                        : 'px-2.5 py-0.5 rounded-full text-xs bg-coffee/15 text-brownie tabular-nums';
                }
            } else {
                btn.className = isTarget
                    ? 'lifecycle-tab shrink-0 h-11 px-4 rounded-xl text-xs sm:text-sm font-bold bg-brownie text-cream shadow-xs transition'
                    : 'lifecycle-tab shrink-0 h-11 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-cream/60 text-coffee hover:bg-cream transition';
            }
        });

        const isActionable = (tab === 'pending' || tab === 'preparing');
        document.getElementById('sortIndicator').textContent = isActionable
            ? 'Sắp xếp: Cũ → Mới'
            : 'Sắp xếp: Mới → Cũ';

        renderOrders();
    }

    function toggleUnpaidFilter() {
        filterUnpaidOnly = !filterUnpaidOnly;
        const btn = document.getElementById('unpaidFilterBtn');
        btn.className = filterUnpaidOnly
            ? 'h-13 py-3 px-5 rounded-xl bg-brownie text-cream text-sm font-bold flex items-center justify-center gap-2 shrink-0 shadow-sm transition'
            : 'h-13 py-3 px-5 rounded-xl bg-ivory border border-coffee/20 text-coffee text-sm font-bold flex items-center justify-center gap-2 shrink-0 transition';
        renderOrders();
    }

    function renderOrders() {
        // Cập nhật số đếm trên các Tab
        const counts = { pending: 0, preparing: 0, completed: 0, cancelled: 0, all: orders.length };
        orders.forEach(o => { if (counts[o.status] !== undefined) counts[o.status]++; });
        Object.keys(counts).forEach(k => {
            const el = document.getElementById('count-' + k);
            if (el) el.textContent = counts[k];
        });

        // Ẩn cột Mã & SLA khi đang ở tab Chờ xác nhận (vì chưa thu tiền & chưa in bill)
        const showCodeSLACol = (currentTab !== 'pending');
        const colHeader = document.getElementById('colHeaderCodeSLA');
        if (colHeader) colHeader.classList.toggle('hidden', !showCodeSLACol);

        const keyword = document.getElementById('orderSearch').value.trim().toLowerCase();

        // Lọc dữ liệu
        let list = orders.filter(ord => {
            if (currentTab !== 'all' && ord.status !== currentTab) return false;
            if (filterUnpaidOnly && (ord.payment_verified || ord.status === 'cancelled')) return false;
            if (keyword) {
                const hay = `${ord.code || ''} ${ord.customer} ${ord.table_label}`.toLowerCase();
                if (!hay.includes(keyword)) return false;
            }
            return true;
        });

        // Sắp xếp theo Workflow:
        // Cần xử lý (pending / preparing): ASC (cũ nhất / minutes_ago lớn nhất lên trên đầu)
        // Lưu trữ (all / completed / cancelled): DESC (mới nhất / minutes_ago nhỏ nhất lên trên đầu)
        const isActionable = (currentTab === 'pending' || currentTab === 'preparing');
        list.sort((a, b) => isActionable ? (b.minutes_ago - a.minutes_ago) : (a.minutes_ago - b.minutes_ago));

        const mobileEl = document.getElementById('mobileOrderList');
        const tableEl = document.getElementById('tabletOrderTableBody');
        const emptyEl = document.getElementById('emptyState');

        if (list.length === 0) {
            mobileEl.innerHTML = '';
            tableEl.innerHTML = '';
            emptyEl.classList.remove('hidden');
            return;
        }
        emptyEl.classList.add('hidden');

        // 1. Render Mobile Cards (<768px)
        mobileEl.innerHTML = list.map(ord => {
            const isOverSLA = (ord.status === 'pending' || ord.status === 'preparing') && ord.minutes_ago > SLA_LIMIT_MINUTES;
            const firstItem = ord.items[0];
            const extraCount = ord.items.length - 1;
            const checked = selectedIds.has(ord.id) ? 'checked' : '';

            return `
                <article id="m-row-${ord.id}" class="bg-ivory border ${isOverSLA ? 'border-red-300' : 'border-coffee/15'} rounded-2xl p-4 shadow-xs space-y-3 transition-colors duration-300">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5">
                            <input type="checkbox" ${checked} onchange="toggleSelectOrder(${ord.id}, this.checked)"
                                class="mt-1 w-6 h-6 rounded border-coffee/30 accent-brownie cursor-pointer">
                            <div>
                                ${ord.status !== 'pending' ? getSLABlock(ord) : `
                                    <div class="font-extrabold text-sm text-brownie">${ord.table_label}</div>
                                    <div class="text-[11px] font-semibold text-coffee/75">Chưa in bill</div>
                                `}
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            ${getStatusBadge(ord.status)}
                            ${ord.status !== 'pending' ? `<span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-cream text-coffee">${ord.table_label}</span>` : ''}
                        </div>
                    </div>

                    <!-- Thông tin Bàn / Hình thức -->
                    <div class="flex items-center justify-between bg-cream/55 px-3 py-2 rounded-xl text-xs">
                        <span class="font-bold text-brownie">
                            <i class="fa-solid ${ord.table_label === 'Mang về' ? 'fa-bag-shopping' : 'fa-chair'} text-caramel mr-1.5"></i>
                            ${ord.table_label}
                        </span>
                        <span class="font-semibold text-coffee">${ord.customer}</span>
                    </div>

                    <!-- Tóm tắt món (Bấm vào để xem đầy đủ danh sách món) -->
                    <button type="button" onclick="openOrderItemsModal(${ord.id})"
                        class="w-full text-left flex items-center gap-3 p-2 -mx-2 rounded-xl hover:bg-cream/60 active:bg-cream transition cursor-pointer">
                        <div class="w-11 h-11 rounded-xl bg-cream border border-coffee/15 text-caramel flex items-center justify-center shrink-0">
                            <i class="fa-solid ${firstItem.icon}"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-brownie truncate">${firstItem.qty}x ${firstItem.name}</div>
                            ${extraCount > 0 ? `<span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-caramel/15 text-brownie text-[11px] font-bold">+${extraCount} món khác · Bấm xem</span>` : `<span class="text-xs text-coffee">${firstItem.variant}</span>`}
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-coffee/60 shrink-0 pr-1"></i>
                    </button>

                    <!-- Tổng tiền & Thanh toán -->
                    <div class="pt-2.5 border-t border-coffee/10 flex items-center justify-between gap-2">
                        <div>${getPaymentBlock(ord)}</div>
                    </div>

                    <!-- Nút hành động -->
                    ${ord.status === 'pending' ? `
                        <div class="pt-2 flex items-center gap-2">
                            ${getNextActionBtn(ord, true)}
                            <button type="button" onclick="openEditOrderModal(${ord.id})" class="h-12 px-4 rounded-xl bg-cream text-brownie text-sm font-bold active:scale-95 transition">
                                <i class="fa-solid fa-pen-to-square mr-1"></i>Sửa
                            </button>
                            <button type="button" onclick="openCancelOrderModal(${ord.id})" class="h-12 px-4 rounded-xl bg-red-50 text-red-700 border border-red-200 text-sm font-bold active:scale-95 transition">
                                Hủy
                            </button>
                        </div>
                    ` : ord.status === 'preparing' ? `
                        <div class="pt-2 flex items-center gap-2">
                            <button type="button" onclick="openCancelOrderModal(${ord.id})" class="w-full h-12 px-4 rounded-xl bg-red-50 text-red-700 border border-red-200 text-sm font-bold flex items-center justify-center gap-1.5 active:scale-95 transition">
                                <i class="fa-solid fa-xmark"></i><span>Hủy đơn</span>
                            </button>
                        </div>
                    ` : (ord.status === 'cancelled' && ord.cancel_reason ? `<div class="text-xs text-red-700 bg-red-50 px-3 py-2 rounded-xl font-medium">Lý do: ${ord.cancel_reason}</div>` : '')}
                </article>
            `;
        }).join('');

        // 2. Render Tablet Table (>=768px) đủ 7 cột
        tableEl.innerHTML = list.map(ord => {
            const isOverSLA = (ord.status === 'pending' || ord.status === 'preparing') && ord.minutes_ago > SLA_LIMIT_MINUTES;
            const firstItem = ord.items[0];
            const extraCount = ord.items.length - 1;
            const checked = selectedIds.has(ord.id) ? 'checked' : '';

            return `
                <tr id="t-row-${ord.id}" class="hover:bg-cream/35 transition-colors duration-300">
                    <td class="py-3 pl-3 pr-1.5 align-top">
                        <input type="checkbox" ${checked} onchange="toggleSelectOrder(${ord.id}, this.checked)"
                            class="mt-1 w-5 h-5 rounded border-coffee/30 accent-brownie cursor-pointer">
                    </td>
                    ${showCodeSLACol ? `
                        <td class="py-3 px-2 align-top whitespace-nowrap">
                            ${getSLABlock(ord)}
                        </td>` : ''}
                    <td class="py-3 px-2 align-top">
                        <div class="font-extrabold text-brownie text-xs sm:text-sm">${ord.table_label}</div>
                        <div class="text-[11px] font-medium text-coffee mt-0.5">${ord.customer}</div>
                    </td>
                    <td class="py-3 px-2 align-top">
                        <button type="button" onclick="openOrderItemsModal(${ord.id})" title="Bấm để xem tất cả món trong đơn"
                            class="w-full text-left flex items-center gap-2.5 p-1.5 -m-1.5 rounded-xl hover:bg-cream/70 active:scale-[0.99] transition cursor-pointer group">
                            <div class="w-9 h-9 rounded-lg bg-cream border border-coffee/15 text-caramel flex items-center justify-center shrink-0">
                                <i class="fa-solid ${firstItem.icon} text-xs"></i>
                            </div>
                            <div class="min-w-0 max-w-[185px]">
                                <div class="font-bold text-brownie text-xs group-hover:text-caramel truncate transition">${firstItem.qty}x ${firstItem.name}</div>
                                ${extraCount > 0
                                    ? `<span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded bg-caramel/15 text-brownie text-[10px] font-bold">+${extraCount} món khác <i class="fa-solid fa-eye text-[9px] text-coffee"></i></span>`
                                    : `<span class="text-[11px] text-coffee">${firstItem.variant}</span>`}
                            </div>
                        </button>
                    </td>
                    <td class="py-3 px-2 align-top whitespace-nowrap">
                        ${getPaymentBlock(ord)}
                    </td>
                    <td class="py-3 px-2 align-top whitespace-nowrap">
                        ${getStatusBadge(ord.status)}
                    </td>
                    <td class="py-3 pl-2 pr-3 align-top text-right">
                        ${ord.status === 'pending' ? `
                            <div class="flex flex-col items-end gap-1.5">
                                ${getNextActionBtn(ord, false)}
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick="openEditOrderModal(${ord.id})" title="Sửa món"
                                        class="h-9 px-2.5 rounded-lg bg-cream hover:bg-caramel/20 text-brownie text-[11px] font-bold flex items-center gap-1 active:scale-95 transition">
                                        <i class="fa-solid fa-pen-to-square"></i><span>Sửa</span>
                                    </button>
                                    <button type="button" onclick="openCancelOrderModal(${ord.id})" title="Hủy đơn"
                                        class="h-9 px-2.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition">
                                        <i class="fa-solid fa-xmark"></i><span>Hủy</span>
                                    </button>
                                </div>
                            </div>
                        ` : ord.status === 'preparing' ? `
                            <button type="button" onclick="openCancelOrderModal(${ord.id})" title="Hủy đơn"
                                class="h-11 px-4 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 active:scale-95 transition">
                                <i class="fa-solid fa-xmark"></i><span>Hủy đơn</span>
                            </button>
                        ` : `<span class="text-xs text-coffee/50">—</span>`}
                    </td>
                </tr>
            `;
        }).join('');
    }

    // Nghiệp vụ chuẩn: Bắt buộc Thu tiền trước -> Cấp Mã đơn & Giờ vào (In Receipt) -> Chuyển Đang chuẩn bị
    function payAndAdvance(id) {
        const ord = orders.find(o => o.id === id);
        if (!ord) return;

        lastUndoAction = {
            id,
            prevStatus: ord.status,
            prevPaid: ord.payment_verified,
            prevCode: ord.code,
            prevTimeIn: ord.time_in,
            prevTimeOut: ord.time_out,
            prevMinutes: ord.minutes_ago,
        };

        const generatedCode = ord.code || ('#ORD-' + (9920 + ord.id));

        ['m-row-' + id, 't-row-' + id].forEach(elId => {
            const el = document.getElementById(elId);
            if (el) el.classList.add('!bg-emerald-100', 'ring-2', 'ring-emerald-400');
        });

        showUndoToast(`Đã thu tiền & In Bill ${generatedCode}`, true);

        setTimeout(() => {
            ord.code = generatedCode;
            ord.time_in = getCurrentHHMM();
            ord.minutes_ago = 0;
            ord.payment_verified = true;
            ord.status = 'preparing';
            selectedIds.delete(id);
            updateBulkBar();
            renderOrders();
        }, 850);
    }

    // Highlight dòng 1 giây trước khi chuyển trạng thái (Quy tắc Không để mất dấu + Hoàn tác)
    function advanceOrder(id, nextStatus) {
        const ord = orders.find(o => o.id === id);
        if (!ord) return;

        // Chặn nghiệp vụ: không cho chuyển sang Đang chuẩn bị nếu chưa thu tiền
        if (nextStatus === 'preparing' && !ord.payment_verified) {
            payAndAdvance(id);
            return;
        }

        lastUndoAction = {
            id,
            prevStatus: ord.status,
            prevPaid: ord.payment_verified,
            prevCode: ord.code,
            prevTimeIn: ord.time_in,
            prevTimeOut: ord.time_out,
            prevMinutes: ord.minutes_ago,
        };

        // Highlight xanh nhẹ ngay lập tức
        ['m-row-' + id, 't-row-' + id].forEach(elId => {
            const el = document.getElementById(elId);
            if (el) el.classList.add('!bg-emerald-100', 'ring-2', 'ring-emerald-400');
        });

        const label = nextStatus === 'preparing' ? 'Đã in Receipt & chuyển bếp' : 'Đã hoàn thành đơn';
        showUndoToast(`${label} ${ord.code || ''}`, true);

        setTimeout(() => {
            ord.status = nextStatus;
            if (nextStatus === 'completed') {
                ord.time_out = getCurrentHHMM(); // Ghi nhận Giờ ra khi hoàn thành
            }
            selectedIds.delete(id);
            updateBulkBar();
            renderOrders();
        }, 850);
    }

    function executeUndo() {
        if (!lastUndoAction) return;
        const ord = orders.find(o => o.id === lastUndoAction.id);
        if (ord) {
            ord.status = lastUndoAction.prevStatus;
            ord.payment_verified = lastUndoAction.prevPaid;
            ord.code = lastUndoAction.prevCode;
            ord.time_in = lastUndoAction.prevTimeIn;
            ord.time_out = lastUndoAction.prevTimeOut;
            ord.minutes_ago = lastUndoAction.prevMinutes;
            renderOrders();
            showUndoToast(`Đã hoàn tác thao tác vừa rồi`, false);
        }
        lastUndoAction = null;
    }

    function showUndoToast(msg, canUndo = false) {
        const toast = document.getElementById('undoToast');
        document.getElementById('undoToastText').textContent = msg;
        document.getElementById('undoActionBtn').classList.toggle('hidden', !canUndo);
        toast.classList.remove('hidden');
        clearTimeout(undoTimer);
        undoTimer = setTimeout(() => toast.classList.add('hidden'), 4500);
    }

    function copyPhone(phone) {
        navigator.clipboard?.writeText(phone);
        showUndoToast(`Đã copy SĐT: ${phone}`, false);
    }

    // Bulk Selection
    function toggleSelectOrder(id, checked) {
        if (checked) selectedIds.add(id);
        else selectedIds.delete(id);
        updateBulkBar();
    }

    function toggleSelectAll(checked) {
        document.querySelectorAll('#tabletOrderTableBody input[type="checkbox"]').forEach(cb => {
            cb.checked = checked;
            const tr = cb.closest('tr');
            if (tr) {
                const id = Number(tr.id.replace('t-row-', ''));
                if (checked) selectedIds.add(id);
                else selectedIds.delete(id);
            }
        });
        updateBulkBar();
    }

    function clearSelection() {
        selectedIds.clear();
        const allCb = document.getElementById('selectAllCheckbox');
        if (allCb) allCb.checked = false;
        updateBulkBar();
        renderOrders();
    }

    function updateBulkBar() {
        const bar = document.getElementById('bulkActionBar');
        document.getElementById('bulkSelectedCount').textContent = selectedIds.size;
        bar.classList.toggle('hidden', selectedIds.size === 0);
    }

    function bulkAdvanceOrders() {
        if (selectedIds.size === 0) return;
        const count = selectedIds.size;
        orders.forEach(o => {
            if (selectedIds.has(o.id)) {
                if (o.status === 'pending') {
                    o.payment_verified = true; // Thu tiền & in bill hàng loạt trước khi chuyển bếp
                    o.code = o.code || ('#ORD-' + (9920 + o.id));
                    o.time_in = o.time_in || getCurrentHHMM();
                    o.minutes_ago = 0;
                    o.status = 'preparing';
                } else if (o.status === 'preparing') {
                    o.time_out = getCurrentHHMM();
                    o.status = 'completed';
                }
            }
        });
        clearSelection();
        showUndoToast(`Đã thu tiền, in Bill & xử lý ${count} đơn hàng`, false);
    }

    // Xem chi tiết toàn bộ danh sách món khi bấm vào tên món / badge +X món khác
    function openOrderItemsModal(id) {
        const ord = orders.find(o => o.id === id);
        if (!ord) return;

        document.getElementById('viewItemsSubtitle').textContent = `${ord.table_label} · ${ord.customer}` + (ord.code ? ` · ${ord.code}` : ' · Chưa in bill');
        document.getElementById('viewItemsTotal').textContent = formatMoney(ord.total);

        document.getElementById('viewItemsList').innerHTML = ord.items.map(it => `
            <div class="flex items-center justify-between gap-3 p-3 bg-white rounded-xl border border-coffee/15">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-cream text-caramel flex items-center justify-center shrink-0">
                        <i class="fa-solid ${it.icon} text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-brownie leading-snug">${it.name}</div>
                        <div class="text-xs text-coffee mt-0.5">${it.variant} · ${formatMoney(it.price)}</div>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <div class="text-xs font-extrabold text-caramel">x${it.qty}</div>
                    <div class="text-sm font-extrabold text-brownie tabular-nums">${formatMoney(it.price * it.qty)}</div>
                </div>
            </div>
        `).join('');

        const footer = document.getElementById('viewItemsFooter');
        const editBtn = document.getElementById('viewItemsEditBtn');
        const primaryBtn = document.getElementById('viewItemsPrimaryBtn');

        if (ord.status === 'cancelled' || ord.status === 'completed') {
            footer.classList.add('hidden');
        } else {
            footer.classList.remove('hidden');
            editBtn.onclick = () => {
                closeModal('orderItemsModal');
                openEditOrderModal(id);
            };
            if (ord.status === 'preparing') {
                primaryBtn.className = 'flex-1 h-12 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm shadow-md flex items-center justify-center gap-2 transition';
                primaryBtn.innerHTML = '<i class="fa-solid fa-check-double"></i><span>Hoàn thành đơn</span>';
                primaryBtn.onclick = () => {
                    closeModal('orderItemsModal');
                    advanceOrder(id, 'completed');
                };
            } else {
                primaryBtn.className = 'flex-1 h-12 rounded-xl bg-caramel hover:bg-coffee text-white font-bold text-sm shadow-md flex items-center justify-center gap-2 transition';
                primaryBtn.innerHTML = '<i class="fa-solid fa-receipt"></i><span>Thu tiền & In Bill</span>';
                primaryBtn.onclick = () => {
                    closeModal('orderItemsModal');
                    payAndAdvance(id);
                };
            }
        }

        openModal('orderItemsModal');
    }

    // Modals
    function openEditOrderModal(id) {
        const ord = orders.find(o => o.id === id);
        if (!ord) return;
        document.getElementById('editOrderCode').textContent = `${ord.code} · ${ord.customer} (${ord.table_label})`;
        document.getElementById('editOrderItemsList').innerHTML = ord.items.map(it => `
            <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-coffee/15 gap-2">
                <div class="min-w-0">
                    <div class="font-bold text-sm text-brownie truncate">${it.name}</div>
                    <div class="text-xs text-coffee">${it.variant} · ${formatMoney(it.price)}</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" class="w-9 h-9 rounded-lg bg-cream text-brownie font-bold">-</button>
                    <span class="w-6 text-center font-bold text-sm tabular-nums">${it.qty}</span>
                    <button type="button" class="w-9 h-9 rounded-lg bg-cream text-brownie font-bold">+</button>
                    <button type="button" onclick="showToast('Đã xóa món khỏi đơn')" class="w-9 h-9 rounded-lg bg-red-50 text-red-600 ml-1">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>
        `).join('');
        openModal('editOrderModal');
    }

    function openCancelOrderModal(id) {
        const ord = orders.find(o => o.id === id);
        if (!ord) return;
        document.getElementById('cancelOrderIdInput').value = id;
        document.getElementById('cancelOrderCode').textContent = ord.code;
        document.getElementById('cancelReasonInput').value = '';
        openModal('cancelOrderModal');
    }

    function confirmCancelOrder(e) {
        e.preventDefault();
        const id = Number(document.getElementById('cancelOrderIdInput').value);
        const reason = document.getElementById('cancelReasonInput').value;
        const ord = orders.find(o => o.id === id);
        if (ord) {
            ord.status = 'cancelled';
            ord.cancel_reason = reason;
            renderOrders();
            showUndoToast(`Đã hủy đơn ${ord.code}`, false);
        }
        closeModal('cancelOrderModal');
    }

    // Khởi tạo giao diện lần đầu ở Tab "Chờ xác nhận"
    renderOrders();
</script>

<?php include __DIR__ . '/partials/scripts.php'; ?>
