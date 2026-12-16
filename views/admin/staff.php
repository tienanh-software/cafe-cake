<?php
declare(strict_types=1);

$pageTitle = 'Quản lý Nhân sự - CoCake';
$pageHeading = 'Quản lý nhân sự';
$currentAdminPage = 'admin_staff';
require __DIR__ . '/../layouts/admin/header.php';

$currentStaffId = (int)($_SESSION['admin_user']['staff_id'] ?? 0);
?>

<!-- Thanh công cụ: Tìm kiếm + Tạo tài khoản nhân viên -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
    <div class="relative flex-1">
        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-coffee/70 pointer-events-none">
            <i class="fa-solid fa-magnifying-glass"></i>
        </span>
        <input type="text" id="staffSearch" oninput="filterStaff()" placeholder="Tìm tên, email hoặc vai trò nhân viên..."
            class="w-full pl-11 pr-4 py-3 bg-ivory border border-coffee/20 rounded-xl text-brownie placeholder-coffee/50 text-sm sm:text-base focus:outline-none focus:border-caramel">
    </div>
    <a href="index.php?page=admin_register"
        class="shrink-0 h-12 px-4 rounded-xl bg-brownie hover:bg-coffee text-cream text-sm font-bold shadow-sm flex items-center justify-center gap-2 transition">
        <i class="fa-solid fa-user-plus text-caramel"></i>
        <span>Tạo tài khoản nhân viên</span>
    </a>
</div>

<!-- Giao diện Mobile (< 768px): Dạng thẻ -->
<section class="md:hidden space-y-3">
    <?php if (empty($staffList)): ?>
        <div class="bg-ivory border border-coffee/15 rounded-2xl p-8 text-center text-sm text-coffee">Chưa có nhân viên nào.</div>
    <?php else: ?>
        <?php foreach ($staffList as $s):
            $sid = (int)$s['staff_id'];
            $isActive = (($s['status'] ?? '') === 'Đang làm việc');
            $isSelf = ($sid === $currentStaffId);
            $searchText = mb_strtolower((string)$s['full_name'] . ' ' . (string)$s['email'] . ' ' . (string)$s['role'], 'UTF-8');
        ?>
            <div class="staff-item bg-ivory border border-coffee/15 rounded-2xl p-4 shadow-xs space-y-3"
                 data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-extrabold text-brownie text-base truncate">
                            <?= htmlspecialchars((string)$s['full_name'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="text-xs text-coffee truncate mt-0.5">
                            <?= htmlspecialchars((string)$s['email'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 border <?= $isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                        <?= htmlspecialchars((string)$s['status'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div class="pt-3 border-t border-coffee/10 flex items-center justify-between gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-cream text-coffee text-xs font-bold">
                        #<?= $sid ?> &middot; <?= htmlspecialchars((string)$s['role'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <?php if (!$isSelf): ?>
                        <a href="index.php?page=admin_staff_status&id=<?= $sid ?>"
                            onclick="return confirm('Đổi trạng thái làm việc của nhân viên này?')"
                            class="h-9 px-3.5 rounded-xl text-xs font-bold flex items-center gap-1.5 transition <?= $isActive ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' ?>">
                            <i class="fa-solid <?= $isActive ? 'fa-lock' : 'fa-lock-open' ?> text-[11px]"></i>
                            <?= $isActive ? 'Khóa tài khoản' : 'Mở lại' ?>
                        </a>
                    <?php else: ?>
                        <span class="text-xs font-semibold text-caramel">(Đang đăng nhập)</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- Giao diện Desktop/Tablet (>= 768px): Bảng -->
<section class="hidden md:block bg-ivory border border-coffee/15 rounded-2xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-cream/80 text-coffee text-xs uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Họ tên</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Vai trò</th>
                    <th class="px-4 py-3">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-coffee/10">
                <?php if (empty($staffList)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-coffee">Chưa có nhân viên nào.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($staffList as $s):
                        $sid = (int)$s['staff_id'];
                        $isActive = (($s['status'] ?? '') === 'Đang làm việc');
                        $isSelf = ($sid === $currentStaffId);
                        $searchText = mb_strtolower((string)$s['full_name'] . ' ' . (string)$s['email'] . ' ' . (string)$s['role'], 'UTF-8');
                    ?>
                        <tr class="staff-item hover:bg-cream/40 transition"
                            data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>">
                            <td class="px-4 py-3.5 font-bold text-coffee tabular-nums">#<?= $sid ?></td>
                            <td class="px-4 py-3.5 font-extrabold text-brownie">
                                <?= htmlspecialchars((string)$s['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="px-4 py-3.5 text-coffee">
                                <?= htmlspecialchars((string)$s['email'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-1 rounded-lg bg-cream text-brownie text-xs font-bold">
                                    <?= htmlspecialchars((string)$s['role'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold border <?= $isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                                    <?= htmlspecialchars((string)$s['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <?php if (!$isSelf): ?>
                                    <a href="index.php?page=admin_staff_status&id=<?= $sid ?>"
                                        onclick="return confirm('Đổi trạng thái làm việc của nhân viên này?')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition <?= $isActive ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' ?>">
                                        <i class="fa-solid <?= $isActive ? 'fa-lock' : 'fa-lock-open' ?> text-[11px]"></i>
                                        <?= $isActive ? 'Khóa tài khoản' : 'Mở lại' ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-caramel">(Đang đăng nhập)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
function filterStaff() {
    const q = (document.getElementById('staffSearch').value || '').trim().toLowerCase();
    document.querySelectorAll('.staff-item').forEach(el => {
        const text = el.getAttribute('data-search') || '';
        el.style.display = (q === '' || text.includes(q)) ? '' : 'none';
    });
}
</script>

<?php require __DIR__ . '/../layouts/admin/footer.php'; ?>
