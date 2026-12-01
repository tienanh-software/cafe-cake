<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class OrderItems extends BaseModel
{
    public function getAll(): array
    {
        $sql = "
            SELECT
                oi.order_item_id,
                oi.order_id,
                oi.variant_id,
                oi.quantity,
                oi.unit_price,
                oi.discount_amount,
                oi.note,
                oi.subtotal,
                mv.variant_name,
                mi.item_name
            FROM ORDER_ITEMS oi
            INNER JOIN MENU_VARIANT mv
                ON oi.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            ORDER BY oi.order_item_id DESC
        ";

        return $this->findAll($sql);
    }

    public function getById(int $orderItemId): ?array
    {
        $sql = "
            SELECT
                oi.*,
                mv.variant_name,
                mi.item_name
            FROM ORDER_ITEMS oi
            INNER JOIN MENU_VARIANT mv
                ON oi.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            WHERE oi.order_item_id = :id
            LIMIT 1
        ";

        return $this->findOne($sql, [
            ':id' => $orderItemId
        ]) ?: null;
    }

    public function getByOrderId(int $orderId): array
    {
        $sql = "
            SELECT
                oi.order_item_id,
                oi.order_id,
                oi.variant_id,
                oi.quantity,
                oi.unit_price,
                oi.discount_amount,
                oi.note,
                oi.subtotal,
                mv.variant_name,
                mi.item_name,
                mi.image_url
            FROM ORDER_ITEMS oi
            INNER JOIN MENU_VARIANT mv
                ON oi.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            WHERE oi.order_id = :order_id
            ORDER BY oi.order_item_id ASC
        ";

        return $this->findAll($sql, [
            ':order_id' => $orderId
        ]);
    }

    public function getTotalQuantity(int $orderId): int
    {
        $result = $this->findOne(
            "SELECT COALESCE(SUM(quantity), 0) AS total_quantity
             FROM ORDER_ITEMS
             WHERE order_id = :order_id",
            [':order_id' => $orderId]
        );

        return (int) ($result['total_quantity'] ?? 0);
    }

    public function getSubtotal(int $orderId): float
    {
        $result = $this->findOne(
            "SELECT COALESCE(SUM(subtotal), 0) AS total
             FROM ORDER_ITEMS
             WHERE order_id = :order_id",
            [':order_id' => $orderId]
        );

        return (float) ($result['total'] ?? 0);
    }

    public function delete(int $orderItemId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM ORDER_ITEMS
             WHERE order_item_id = :id",
            [':id' => $orderItemId]
        );

        return $stmt->rowCount() > 0;
    }

    public function deleteByOrderId(int $orderId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM ORDER_ITEMS
             WHERE order_id = :order_id",
            [':order_id' => $orderId]
        );

        return $stmt->rowCount() > 0;
    }
}