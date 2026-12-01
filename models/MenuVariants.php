<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class MenuVariants extends BaseModel
{
    public function getAll(): array
    {
        $sql = "
            SELECT
                mv.variant_id,
                mv.variant_name,
                mv.price,
                mv.discount,
                (mv.price - mv.discount) AS final_price,
                mv.status,
                mv.created_at,
                mv.item_id,
                mi.item_name
            FROM MENU_VARIANT mv
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            ORDER BY mv.variant_id DESC
        ";

        return $this->findAll($sql);
    }

    public function getById(int $variantId): ?array
    {
        $sql = "
            SELECT
                mv.variant_id,
                mv.variant_name,
                mv.price,
                mv.discount,
                (mv.price - mv.discount) AS final_price,
                mv.status,
                mv.created_at,
                mv.item_id,
                mi.item_name
            FROM MENU_VARIANT mv
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            WHERE mv.variant_id = :id
            LIMIT 1
        ";

        return $this->findOne($sql, [
            ':id' => $variantId
        ]) ?: null;
    }

    public function getByItemId(
        int $itemId,
        bool $onlyActive = false
    ): array {
        $statusCondition = $onlyActive
            ? "AND status = 'Đang bán'"
            : "";

        $sql = "
            SELECT
                variant_id,
                variant_name,
                price,
                discount,
                GREATEST(0, price - discount) AS final_price,
                status,
                created_at,
                item_id
            FROM MENU_VARIANT
            WHERE item_id = :item_id
            {$statusCondition}
            ORDER BY price ASC
        ";

        return $this->findAll($sql, [
            ':item_id' => $itemId
        ]);
    }

    public function create(
        string $variantName,
        float $price,
        int $itemId,
        float $discount = 0,
        string $status = 'Đang bán'
    ): int {
        $this->execute(
            "INSERT INTO MENU_VARIANT (
                variant_name, price, discount, status, item_id
            ) VALUES (
                :name, :price, :discount, :status, :item_id
            )",
            [
                ':name' => trim($variantName),
                ':price' => $price,
                ':discount' => $discount,
                ':status' => $status,
                ':item_id' => $itemId
            ]
        );

        return (int) $this->lastInsertId();
    }

    public function update(
        int $variantId,
        string $variantName,
        float $price,
        float $discount,
        string $status
    ): bool {
        $stmt = $this->execute(
            "UPDATE MENU_VARIANT
             SET variant_name = :name,
                 price = :price,
                 discount = :discount,
                 status = :status
             WHERE variant_id = :id",
            [
                ':name' => trim($variantName),
                ':price' => $price,
                ':discount' => $discount,
                ':status' => $status,
                ':id' => $variantId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $variantId, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE MENU_VARIANT
             SET status = :status
             WHERE variant_id = :id",
            [':status' => $status, ':id' => $variantId]
        );

        return $stmt->rowCount() > 0;
    }

    public function delete(int $variantId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM MENU_VARIANT
             WHERE variant_id = :id",
            [':id' => $variantId]
        );

        return $stmt->rowCount() > 0;
    }
}