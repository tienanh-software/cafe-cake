<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class PromotionCombos extends BaseModel
{
    public function getAll(): array
    {
        return $this->findAll(
            "SELECT combo_id, combo_name, date_start, date_end
             FROM PROMOTIONS_COMBO
             ORDER BY combo_id DESC"
        );
    }

    public function getActive(): array
    {
        $sql = "
            SELECT combo_id, combo_name, date_start, date_end
            FROM PROMOTIONS_COMBO
            WHERE CURRENT_DATE >= date_start
              AND (date_end IS NULL OR CURRENT_DATE <= date_end)
            ORDER BY combo_id DESC
        ";

        return $this->findAll($sql);
    }

    public function getById(int $comboId): ?array
    {
        return $this->findOne(
            "SELECT *
             FROM PROMOTIONS_COMBO
             WHERE combo_id = :id
             LIMIT 1",
            [':id' => $comboId]
        ) ?: null;
    }

    public function getDetails(int $comboId): ?array
    {
        $combo = $this->getById($comboId);

        if (!$combo) {
            return null;
        }

        $sql = "
            SELECT
                p.promo_id,
                p.promo_type,
                p.promo_value,
                p.variant_id,
                mv.variant_name,
                mv.price,
                mv.discount,
                mi.item_id,
                mi.item_name
            FROM PROMOTIONS p
            INNER JOIN MENU_VARIANT mv
                ON p.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            WHERE p.combo_id = :combo_id
            ORDER BY p.promo_id ASC
        ";

        $combo['promotions'] = $this->findAll($sql, [
            ':combo_id' => $comboId
        ]);

        return $combo;
    }

    public function create(
        string $comboName,
        ?string $dateStart = null,
        ?string $dateEnd = null
    ): int {
        if ($dateStart === null) {
            $this->execute(
                "INSERT INTO PROMOTIONS_COMBO (combo_name, date_end)
                 VALUES (:name, :date_end)",
                [
                    ':name' => trim($comboName),
                    ':date_end' => $dateEnd
                ]
            );
        } else {
            $this->execute(
                "INSERT INTO PROMOTIONS_COMBO (
                    combo_name, date_start, date_end
                ) VALUES (
                    :name, :date_start, :date_end
                )",
                [
                    ':name' => trim($comboName),
                    ':date_start' => $dateStart,
                    ':date_end' => $dateEnd
                ]
            );
        }

        return (int) $this->lastInsertId();
    }

    public function update(
        int $comboId,
        string $comboName,
        string $dateStart,
        ?string $dateEnd
    ): bool {
        $stmt = $this->execute(
            "UPDATE PROMOTIONS_COMBO
             SET combo_name = :name,
                 date_start = :date_start,
                 date_end = :date_end
             WHERE combo_id = :id",
            [
                ':name' => trim($comboName),
                ':date_start' => $dateStart,
                ':date_end' => $dateEnd,
                ':id' => $comboId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function delete(int $comboId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM PROMOTIONS_COMBO
             WHERE combo_id = :id",
            [':id' => $comboId]
        );

        return $stmt->rowCount() > 0;
    }
}