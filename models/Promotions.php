<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Promotions extends BaseModel
{
    public function getAll(): array
    {
        $sql = "
            SELECT
                p.promo_id,
                p.promo_type,
                p.promo_value,
                p.combo_id,
                pc.combo_name,
                p.variant_id,
                mv.variant_name,
                mv.price,
                mi.item_name
            FROM PROMOTIONS p
            INNER JOIN PROMOTIONS_COMBO pc
                ON p.combo_id = pc.combo_id
            INNER JOIN MENU_VARIANT mv
                ON p.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            ORDER BY p.promo_id DESC
        ";

        return $this->findAll($sql);
    }

    public function getById(int $promoId): ?array
    {
        $sql = "
            SELECT
                p.promo_id,
                p.promo_type,
                p.promo_value,
                p.combo_id,
                pc.combo_name,
                p.variant_id,
                mv.variant_name,
                mv.price,
                mi.item_name
            FROM PROMOTIONS p
            INNER JOIN PROMOTIONS_COMBO pc
                ON p.combo_id = pc.combo_id
            INNER JOIN MENU_VARIANT mv
                ON p.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            WHERE p.promo_id = :id
            LIMIT 1
        ";

        return $this->findOne($sql, [
            ':id' => $promoId
        ]) ?: null;
    }

    public function getByComboId(int $comboId): array
    {
        return $this->findAll(
            "SELECT *
             FROM PROMOTIONS
             WHERE combo_id = :combo_id
             ORDER BY promo_id ASC",
            [':combo_id' => $comboId]
        );
    }

    public function getByVariantId(int $variantId): array
    {
        return $this->findAll(
            "SELECT
                p.*,
                pc.combo_name,
                pc.date_start,
                pc.date_end
             FROM PROMOTIONS p
             INNER JOIN PROMOTIONS_COMBO pc
                ON p.combo_id = pc.combo_id
             WHERE p.variant_id = :variant_id
             ORDER BY p.promo_id DESC",
            [':variant_id' => $variantId]
        );
    }

    public function create(
        string $promoType,
        float $promoValue,
        int $comboId,
        int $variantId
    ): int {
        $this->execute(
            "INSERT INTO PROMOTIONS (
                promo_type, promo_value, combo_id, variant_id
            ) VALUES (
                :type, :value, :combo_id, :variant_id
            )",
            [
                ':type' => trim($promoType),
                ':value' => $promoValue,
                ':combo_id' => $comboId,
                ':variant_id' => $variantId
            ]
        );

        return (int) $this->lastInsertId();
    }

    public function update(
        int $promoId,
        string $promoType,
        float $promoValue,
        int $comboId,
        int $variantId
    ): bool {
        $stmt = $this->execute(
            "UPDATE PROMOTIONS
             SET promo_type = :type,
                 promo_value = :value,
                 combo_id = :combo_id,
                 variant_id = :variant_id
             WHERE promo_id = :id",
            [
                ':type' => trim($promoType),
                ':value' => $promoValue,
                ':combo_id' => $comboId,
                ':variant_id' => $variantId,
                ':id' => $promoId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function delete(int $promoId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM PROMOTIONS
             WHERE promo_id = :id",
            [':id' => $promoId]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Tính giá khuyến mãi cho một giá gốc.
     * Loại promo_type phải được thống nhất với dữ liệu thực tế.
     */
    public function calculatePromoPrice(
        float $originalPrice,
        string $promoType,
        float $promoValue
    ): float {
        if ($originalPrice < 0 || $promoValue < 0) {
            return 0.0;
        }

        if ($promoType === 'Giảm giá trực tiếp') {
            return round(max(0, $originalPrice - $promoValue), 2);
        }

        if (in_array($promoType, ['Phần trăm', 'GIAM_PHAN_TRAM'], true)) {
            return round(
                max(0, $originalPrice * (1 - $promoValue / 100)),
                2
            );
        }

        return round($originalPrice, 2);
    }
}