<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Staff.php';

class AdminAuthController
{
    private Staff $staffModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->staffModel = new Staff();
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['admin_user'])) {
            header('Location: index.php?page=admin_tables');
            exit;
        }
        require_once __DIR__ . '/../views/admin/login.php';
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin_login');
            exit;
        }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $_SESSION['login_error'] = 'Vui lòng nhập đầy đủ email và mật khẩu.';
            header('Location: index.php?page=admin_login');
            exit;
        }

        $staff = $this->staffModel->authenticate($email, $password);

        if (!$staff) {
            $_SESSION['login_error'] = 'Sai thông tin đăng nhập hoặc tài khoản không ở trạng thái Đang làm việc.';
            header('Location: index.php?page=admin_login');
            exit;
        }

        session_regenerate_id(true);

        $_SESSION['admin_user'] = [
            'staff_id'  => $staff['staff_id'],
            'full_name' => $staff['full_name'],
            'email'     => $staff['email'],
            'role'      => $staff['role'],
        ];

        header('Location: index.php?page=admin_tables');
        exit;
    }

    public function logout(): void
    {
        unset($_SESSION['admin_user']);
        session_destroy();
        header('Location: index.php?page=admin_login');
        exit;
    }

    public static function requireAuth(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['admin_user'])) {
            header('Location: index.php?page=admin_login');
            exit;
        }
    }

    public static function requireAdminRole(): void
    {
        self::requireAuth();
        if (!self::isAdmin()) {
            http_response_code(403);
            exit('403 Forbidden - Chỉ Quản lý / Admin mới được phép thao tác.');
        }
    }

    public static function isAdmin(): bool
    {
        $role = mb_strtolower(trim((string)($_SESSION['admin_user']['role'] ?? '')), 'UTF-8');
        return in_array($role, ['admin', 'quản lý', 'quan ly', 'manager', 'chủ quán'], true);
    }
    // =========================================================================
    // ĐĂNG KÝ TÀI KHOẢN (Mở tự do khi chưa có Admin đầu tiên, sau đó chỉ Admin mới tạo được)
    // =========================================================================
    public function showRegister(): void
    {
        $totalStaff = count($this->staffModel->getAll());
        $isFirstSetup = ($totalStaff === 0);

        // Nếu hệ thống ĐÃ có tài khoản rồi -> bắt buộc phải là Admin đang đăng nhập mới vào tạo tiếp được
        // (Nếu muốn mở cho ai cũng đăng ký test đồ án thì tạm comment 3 dòng if bên dưới)
        if (!$isFirstSetup && !self::isAdmin()) {
            $_SESSION['login_error'] = 'Hệ thống đã có quản trị viên. Vui lòng đăng nhập bằng tài khoản Admin để tạo nhân viên mới.';
            header('Location: index.php?page=admin_login');
            exit;
        }

        require_once __DIR__ . '/../views/admin/register.php';
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin_register');
            exit;
        }

        $totalStaff   = count($this->staffModel->getAll());
        $isFirstSetup = ($totalStaff === 0);

        if (!$isFirstSetup && !self::isAdmin()) {
            http_response_code(403);
            exit('403 Forbidden - Chỉ Admin mới có quyền tạo tài khoản mới.');
        }

        $fullName        = trim($_POST['full_name'] ?? '');
        $email           = strtolower(trim($_POST['email'] ?? ''));
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Nếu là tài khoản đầu tiên -> ép role = 'Admin'. Nếu Admin tạo -> lấy theo form chọn
        $role = $isFirstSetup ? 'Admin' : trim($_POST['role'] ?? 'Nhân viên');

        // Validate dữ liệu
        if ($fullName === '' || $email === '' || $password === '') {
            $_SESSION['register_error'] = 'Vui lòng nhập đầy đủ họ tên, email và mật khẩu.';
            header('Location: index.php?page=admin_register');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['register_error'] = 'Email không đúng định dạng.';
            header('Location: index.php?page=admin_register');
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['register_error'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            header('Location: index.php?page=admin_register');
            exit;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['register_error'] = 'Mật khẩu nhập lại không khớp.';
            header('Location: index.php?page=admin_register');
            exit;
        }

        // Kiểm tra trùng email bằng hàm có sẵn trong Staff.php
        if ($this->staffModel->getByEmail($email)) {
            $_SESSION['register_error'] = 'Email này đã tồn tại trong hệ thống.';
            header('Location: index.php?page=admin_register');
            exit;
        }

        // Tạo tài khoản bằng Staff::create() (đã tự password_hash)
        $this->staffModel->create($fullName, $email, $password, $role);

        if ($isFirstSetup) {
            $_SESSION['login_success'] = 'Tạo tài khoản Admin đầu tiên thành công! Hãy đăng nhập.';
            header('Location: index.php?page=admin_login');
        } else {
            $_SESSION['flash_success'] = "Đã tạo tài khoản cho nhân viên '{$fullName}' ({$role}).";
            header('Location: index.php?page=admin_staff');
        }
        exit;
    }

    // =========================================================================
    // QUẢN LÝ DANH SÁCH NHÂN VIÊN (CHỈ ADMIN)
    // =========================================================================
    public function listStaff(): void
    {
        self::requireAdminRole();
        $staffList = $this->staffModel->getAll();
        require_once __DIR__ . '/../views/admin/staff.php';
    }

    public function toggleStaffStatus(): void
    {
        self::requireAdminRole();
        $staffId = (int)($_GET['id'] ?? 0);

        // Không cho Admin tự khóa chính mình
        if ($staffId === (int)$_SESSION['admin_user']['staff_id']) {
            $_SESSION['flash_error'] = 'Không thể tự khóa tài khoản đang đăng nhập.';
            header('Location: index.php?page=admin_staff');
            exit;
        }

        $staff = $this->staffModel->getById($staffId);
        if ($staff) {
            $newStatus = ($staff['status'] === 'Đang làm việc') ? 'Nghỉ việc' : 'Đang làm việc';
            $this->staffModel->updateStatus($staffId, $newStatus);
            $_SESSION['flash_success'] = "Đã đổi trạng thái nhân viên '{$staff['full_name']}' thành '{$newStatus}'.";
        }

        header('Location: index.php?page=admin_staff');
        exit;
    }
}