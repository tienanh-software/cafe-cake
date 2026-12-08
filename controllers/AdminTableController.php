<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Tables.php';
require_once __DIR__ . '/../models/TableConnection.php';
require_once __DIR__ . '/AdminAuthController.php';

class AdminTableController
{
    private Tables $tableModel;
    private TableConnection $connModel;

    public function __construct()
    {
        $this->tableModel = new Tables();
        $this->connModel  = new TableConnection();
    }

    // 1. Trang Admin quản lý bàn & QR real-time
    public function index(): void
    {
        AdminAuthController::requireAuth();

        $this->connModel->cleanupExpiredAndSyncTables(20);
        $tables = $this->tableModel->getAll();

        // Tự sinh qr_token nếu bàn chưa có
        $needReload = false;
        foreach ($tables as $t) {
            if (empty($t['qr_token'])) {
                $this->tableModel->updateQrToken((int)$t['table_id'], bin2hex(random_bytes(16)));
                $needReload = true;
            }
        }
        if ($needReload) {
            $tables = $this->tableModel->getAll();
        }

        $activeCounts = $this->connModel->getActiveCountsMap();

        $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host      = $_SERVER['HTTP_HOST'];
        $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        $baseUrl   = $protocol . $host . $scriptDir;

        require_once __DIR__ . '/../views/admin/tables.php';
    }

    // 2. Tạo bàn mới + sinh token QR
    public function store(): void
    {
        AdminAuthController::requireAdminRole();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tableNumber = trim($_POST['table_number'] ?? '');
            if ($tableNumber !== '') {
                $this->tableModel->create($tableNumber, bin2hex(random_bytes(16)));
                $_SESSION['flash_success'] = "Đã tạo '{$tableNumber}' kèm mã QR.";
            }
        }
        header('Location: index.php?page=admin_tables');
        exit;
    }

    // 3. Đổi mã QR mới (vô hiệu hóa mã cũ)
    public function regenerateQr(): void
    {
        AdminAuthController::requireAdminRole();
        $tableId = (int)($_GET['id'] ?? 0);
        if ($tableId > 0) {
            $this->tableModel->updateQrToken($tableId, bin2hex(random_bytes(16)));
            $_SESSION['flash_success'] = "Đã đổi mã QR mới cho bàn #{$tableId}.";
        }
        header('Location: index.php?page=admin_tables');
        exit;
    }

    // 4. Đổi trạng thái bàn thủ công (Admin/Staff)
    public function changeStatus(): void
    {
        AdminAuthController::requireAuth();
        $tableId = (int)($_GET['id'] ?? 0);
        $status  = trim($_GET['status'] ?? '');
        if ($tableId > 0 && in_array($status, ['Trống', 'Đang phục vụ', 'Đã đặt', 'Bảo trì'], true)) {
            $this->tableModel->updateStatus($tableId, $status);
        }
        header('Location: index.php?page=admin_tables');
        exit;
    }

    public function delete(): void
    {
        AdminAuthController::requireAdminRole();
        $tableId = (int)($_GET['id'] ?? 0);
        if ($tableId > 0) {
            $this->tableModel->delete($tableId);
            $_SESSION['flash_success'] = "Đã xóa bàn #{$tableId}.";
        }
        header('Location: index.php?page=admin_tables');
        exit;
    }

    // 5. KHÁCH QUÉT MÃ QR -> KIỂM TRA TOKEN -> VÀO MENU CỦA BÀN ĐÓ
public function scanQr(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $token = trim((string)($_GET['token'] ?? ''));

    if ($token === '') {
        http_response_code(400);
        exit('Thiếu mã QR.');
    }

    $table = $this->tableModel->getByQrToken($token);

    if (!$table) {
        http_response_code(404);
        exit('Mã QR không hợp lệ hoặc đã hết hạn.');
    }

    if ($table['status'] === 'Bảo trì') {
        http_response_code(403);
        exit('Bàn hiện đang bảo trì.');
    }

    $isTakeaway = strtoupper(
        trim($table['table_number'])
    ) === 'TAKE AWAY';

    // Lưu ngữ cảnh đặt hàng đã xác thực.
    $_SESSION['order_context'] = [
        'type' => $isTakeaway ? 'takeaway' : 'dine_in',
        'table_id' => (int)$table['table_id'],
        'table_number' => $table['table_number'],
        'qr_token' => $token,
    ];

    // Không thay đổi trạng thái TAKE AWAY.
    if (!$isTakeaway && $table['status'] === 'Trống') {
        $this->tableModel->updateStatus(
            (int)$table['table_id'],
            'Đang phục vụ'
        );
    }

    // Chuyển đến ProductController::index().
    header('Location: index.php?page=order');
    exit;
}

    // =========================================================================
    // 6. API THUẦN PHP: HEARTBEAT GIỮ KẾT NỐI TỪ MENU KHÁCH
    // =========================================================================
    public function apiHeartbeat(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $tableId = (int)($data['table_id'] ?? 0);
        $token   = trim((string)($data['token'] ?? ''));
        $connId  = trim((string)($data['conn_id'] ?? ''));

        if ($tableId <= 0 || $token === '' || $connId === '') {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            exit;
        }

        $table = $this->tableModel->getByQrToken($token);
        if (!$table || (int)$table['table_id'] !== $tableId) {
            http_response_code(403);
            echo json_encode(['ok' => false]);
            exit;
        }

        $this->connModel->upsertHeartbeat($connId, $tableId);

        if ($table['status'] !== 'Bảo trì' && $table['status'] !== 'Đang phục vụ') {
            $this->tableModel->updateStatus($tableId, 'Đang phục vụ');
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    // =========================================================================
    // 7. API THUẦN PHP: KHÁCH ĐÓNG TAB -> ĐÓNG KẾT NỐI -> TRẢ BÀN VỀ 'TRỐNG'
    // =========================================================================
    public function apiLeave(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $raw  = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $connId  = trim((string)($data['conn_id'] ?? ''));
        $tableId = (int)($data['table_id'] ?? 0);
        $token   = trim((string)($data['token'] ?? ''));

        if ($connId === '' || $tableId <= 0 || $token === '') {
            echo json_encode(['ok' => false]);
            exit;
        }

        $table = $this->tableModel->getByQrToken($token);
        if (!$table || (int)$table['table_id'] !== $tableId) {
            echo json_encode(['ok' => false]);
            exit;
        }

        $this->connModel->removeConnection($connId);

        // Nếu không còn thiết bị nào của bàn này đang mở -> chuyển ngay bàn thành Trống
        $remaining = $this->connModel->countActiveByTable($tableId);
        if ($remaining === 0 && $table['status'] !== 'Bảo trì') {
            $this->tableModel->updateStatus($tableId, 'Trống');
        }

        echo json_encode(['ok' => true, 'remaining' => $remaining]);
        exit;
    }

    // =========================================================================
    // 8. SSE STREAM THUẦN PHP: ĐẨY TRẠNG THÁI BÀN REAL-TIME CHO ADMIN
    // =========================================================================
    public function apiAdminTablesStream(): void
    {
        AdminAuthController::requireAuth();

        // CỰC KỲ QUAN TRỌNG: Giải phóng Session Lock để không treo các tab khác trên XAMPP
        session_write_close();

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', '0');
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        ob_implicit_flush(true);

        $lastHash = '';
        $maxLoops = 20; // Mỗi kết nối giữ ~20 giây rồi EventSource tự nối lại cực kỳ an toàn cho Apache

        for ($i = 0; $i < $maxLoops; $i++) {
            if (connection_aborted()) {
                break;
            }

            $this->connModel->cleanupExpiredAndSyncTables(20);
            $tables = $this->tableModel->getAll();
            $counts = $this->connModel->getActiveCountsMap();

            $payload = [];
            foreach ($tables as $t) {
                $tid = (int)$t['table_id'];
                $payload[] = [
                    'table_id'    => $tid,
                    'status'      => $t['status'],
                    'connections' => $counts[$tid] ?? 0,
                ];
            }

            $currentHash = md5(json_encode($payload));
            if ($currentHash !== $lastHash) {
                echo "event: tables_update\n";
                echo "data: " . json_encode($payload) . "\n\n";
                $lastHash = $currentHash;
            } else {
                // Giữ kết nối sống
                echo ": ping\n\n";
            }

            @flush();
            sleep(1); // Kiểm tra mỗi 1 giây -> đóng tab là Admin đổi màu gần như tức thì
        }
        exit;
    }
}