<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Tables extends BaseModel
{
    public function getAll(): array
    {
        $sql = "
            SELECT table_id, table_number, qr_token, status, created_at
            FROM TABLES
            ORDER BY table_number ASC
        ";

        return $this->findAll($sql);
    }
public function getTakeawayTable(): ?array
{
    return $this->findOne(
        "SELECT table_id, table_number, qr_token, status
         FROM TABLES
         WHERE UPPER(TRIM(table_number)) = 'TAKE AWAY'
         LIMIT 1"
    ) ?: null;
}
    public function getAvailable(): array
    {
        return $this->findAll(
            "SELECT table_id, table_number, status
             FROM TABLES
             WHERE status = :status
             ORDER BY table_number ASC",
            [':status' => 'Trống']
        );
    }

    public function getById(int $tableId): ?array
    {
        return $this->findOne(
            "SELECT * FROM TABLES WHERE table_id = :id LIMIT 1",
            [':id' => $tableId]
        ) ?: null;
    }

    public function getByQrToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        return $this->findOne(
            "SELECT table_id, table_number, status
             FROM TABLES
             WHERE qr_token = :token
             LIMIT 1",
            [':token' => $token]
        ) ?: null;
    }

    public function create(string $tableNumber, ?string $qrToken = null): int
    {
        $sql = "
            INSERT INTO TABLES (table_number, qr_token)
            VALUES (:table_number, :qr_token)
        ";

        $this->execute($sql, [
            ':table_number' => trim($tableNumber),
            ':qr_token' => $qrToken
        ]);

        return (int) $this->lastInsertId();
    }

    public function update(int $tableId, string $tableNumber, ?string $qrToken): bool
    {
        $stmt = $this->execute(
            "UPDATE TABLES
             SET table_number = :table_number, qr_token = :qr_token
             WHERE table_id = :id",
            [
                ':table_number' => trim($tableNumber),
                ':qr_token' => $qrToken,
                ':id' => $tableId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $tableId, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE TABLES SET status = :status WHERE table_id = :id",
            [':status' => $status, ':id' => $tableId]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateQrToken(int $tableId, ?string $qrToken): bool
    {
        $stmt = $this->execute(
            "UPDATE TABLES SET qr_token = :token WHERE table_id = :id",
            [':token' => $qrToken, ':id' => $tableId]
        );

        return $stmt->rowCount() > 0;
    }

    public function delete(int $tableId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM TABLES WHERE table_id = :id",
            [':id' => $tableId]
        );

        return $stmt->rowCount() > 0;
    }
}