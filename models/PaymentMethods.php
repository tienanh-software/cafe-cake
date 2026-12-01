<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class PaymentMethods extends BaseModel
{
    public function getAll(): array
    {
        return $this->findAll(
            "SELECT PAYMENT_ID, Name, Status, Time
             FROM PAYMENT_METHODS
             ORDER BY PAYMENT_ID DESC"
        );
    }

    public function getActive(): array
    {
        return $this->findAll(
            "SELECT PAYMENT_ID, Name, Status, Time
             FROM PAYMENT_METHODS
             WHERE Status = :status
             ORDER BY PAYMENT_ID ASC",
            [':status' => 'Hoạt động']
        );
    }

    public function getById(int $paymentId): ?array
    {
        return $this->findOne(
            "SELECT PAYMENT_ID, Name, Status, Time
             FROM PAYMENT_METHODS
             WHERE PAYMENT_ID = :id
             LIMIT 1",
            [':id' => $paymentId]
        ) ?: null;
    }

    public function create(string $name, string $status = 'Hoạt động'): int
    {
        $this->execute(
            "INSERT INTO PAYMENT_METHODS (Name, Status)
             VALUES (:name, :status)",
            [
                ':name' => trim($name),
                ':status' => $status
            ]
        );

        return (int) $this->lastInsertId();
    }

    public function update(int $paymentId, string $name, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE PAYMENT_METHODS
             SET Name = :name, Status = :status
             WHERE PAYMENT_ID = :id",
            [
                ':name' => trim($name),
                ':status' => $status,
                ':id' => $paymentId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $paymentId, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE PAYMENT_METHODS
             SET Status = :status
             WHERE PAYMENT_ID = :id",
            [':status' => $status, ':id' => $paymentId]
        );

        return $stmt->rowCount() > 0;
    }

    public function delete(int $paymentId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM PAYMENT_METHODS WHERE PAYMENT_ID = :id",
            [':id' => $paymentId]
        );

        return $stmt->rowCount() > 0;
    }
}