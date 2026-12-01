<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Categories extends BaseModel
{
    public function getAll(): array
    {
        return $this->findAll(
            "SELECT category_id, category_name, description, status
             FROM CATEGORY
             ORDER BY category_id DESC"
        );
    }

    public function getActive(): array
    {
        return $this->findAll(
            "SELECT category_id, category_name, description, status
             FROM CATEGORY
             WHERE status = :status
             ORDER BY category_name ASC",
            [':status' => 'Hiển thị']
        );
    }

    public function getById(int $categoryId): ?array
    {
        return $this->findOne(
            "SELECT *
             FROM CATEGORY
             WHERE category_id = :id
             LIMIT 1",
            [':id' => $categoryId]
        ) ?: null;
    }

    public function create(
        string $categoryName,
        ?string $description = null,
        string $status = 'Hiển thị'
    ): int {
        $this->execute(
            "INSERT INTO CATEGORY (category_name, description, status)
             VALUES (:name, :description, :status)",
            [
                ':name' => trim($categoryName),
                ':description' => $description,
                ':status' => $status
            ]
        );

        return (int) $this->lastInsertId();
    }

    public function update(
        int $categoryId,
        string $categoryName,
        ?string $description,
        string $status
    ): bool {
        $stmt = $this->execute(
            "UPDATE CATEGORY
             SET category_name = :name,
                 description = :description,
                 status = :status
             WHERE category_id = :id",
            [
                ':name' => trim($categoryName),
                ':description' => $description,
                ':status' => $status,
                ':id' => $categoryId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $categoryId, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE CATEGORY
             SET status = :status
             WHERE category_id = :id",
            [':status' => $status, ':id' => $categoryId]
        );

        return $stmt->rowCount() > 0;
    }

    public function delete(int $categoryId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM CATEGORY WHERE category_id = :id",
            [':id' => $categoryId]
        );

        return $stmt->rowCount() > 0;
    }
}