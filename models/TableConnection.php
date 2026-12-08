<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class TableConnection extends BaseModel
{
    private static bool $tableEnsured = false;

    // Tự động tạo bảng TABLE_CONNECTIONS nếu database chưa có
    private function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        $this->execute(
            "CREATE TABLE IF NOT EXISTS TABLE_CONNECTIONS (
                connection_id VARCHAR(64) PRIMARY KEY,
                table_id INT NOT NULL,
                last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_table_id (table_id),
                INDEX idx_last_seen (last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        self::$tableEnsured = true;
    }

    // Ghi nhận hoặc gia hạn kết nối đang online của 1 tab khách
    public function upsertHeartbeat(string $connectionId, int $tableId): void
    {
        $this->ensureTable();

        $sql = "INSERT INTO TABLE_CONNECTIONS (connection_id, table_id, last_seen)
                VALUES (:cid, :tid, NOW())
                ON DUPLICATE KEY UPDATE table_id = :tid2, last_seen = NOW()";

        $this->execute($sql, [
            ':cid'  => $connectionId,
            ':tid'  => $tableId,
            ':tid2' => $tableId,
        ]);
    }

    // Xóa kết nối khi khách đóng tab (sendBeacon)
    public function removeConnection(string $connectionId): ?int
    {
        $this->ensureTable();

        $row = $this->findOne(
            "SELECT table_id FROM TABLE_CONNECTIONS WHERE connection_id = :cid LIMIT 1",
            [':cid' => $connectionId]
        );

        if (!$row) {
            return null;
        }

        $this->execute(
            "DELETE FROM TABLE_CONNECTIONS WHERE connection_id = :cid",
            [':cid' => $connectionId]
        );

        return (int)$row['table_id'];
    }

    // Đếm số thiết bị đang mở menu của 1 bàn
    public function countActiveByTable(int $tableId): int
    {
        $this->ensureTable();

        $row = $this->findOne(
            "SELECT COUNT(*) AS total FROM TABLE_CONNECTIONS WHERE table_id = :tid",
            [':tid' => $tableId]
        );
        return (int)($row['total'] ?? 0);
    }

    // Lấy map [table_id => số kết nối] cho Admin
    public function getActiveCountsMap(): array
    {
        $this->ensureTable();

        $rows = $this->findAll(
            "SELECT table_id, COUNT(*) AS total FROM TABLE_CONNECTIONS GROUP BY table_id"
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['table_id']] = (int)$r['total'];
        }
        return $map;
    }

    // Dọn các kết nối quá hạn không heartbeat & trả bàn về 'Trống'
    public function cleanupExpiredAndSyncTables(int $timeoutSeconds = 20): void
    {
        $this->ensureTable();

        $this->execute(
            "DELETE FROM TABLE_CONNECTIONS WHERE last_seen < DATE_SUB(NOW(), INTERVAL {$timeoutSeconds} SECOND)"
        );

        $this->execute(
            "UPDATE TABLES t
             LEFT JOIN TABLE_CONNECTIONS tc ON t.table_id = tc.table_id
             SET t.status = 'Trống'
             WHERE t.status = 'Đang phục vụ' AND tc.connection_id IS NULL"
        );
    }
}