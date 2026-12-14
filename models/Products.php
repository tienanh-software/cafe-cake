<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Products extends BaseModel
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 1. Lấy toàn bộ sản phẩm
     */
    public function getAll(bool $onlyActive = true): array
    {
        $statusCondition = $onlyActive
            ? "WHERE mi.status = 'Còn món'
               AND c.status = 'Hiển thị'"
            : "";

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                mi.status AS item_status,

                c.category_id,
                c.category_name,

                MIN(mv.price - mv.discount) AS min_price,
                MAX(mv.price - mv.discount) AS max_price,

                JSON_ARRAYAGG(
                    JSON_OBJECT(
                        'variant_id', mv.variant_id,
                        'variant_name', mv.variant_name,
                        'original_price', mv.price,
                        'discount', mv.discount,
                        'final_price', mv.price - mv.discount,
                        'status', mv.status
                    )
                ) AS variants_json

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            INNER JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id

            {$statusCondition}

            GROUP BY
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                mi.status,
                c.category_id,
                c.category_name

            ORDER BY mi.item_id DESC
        ";

        $items = $this->findAll($sql);

        return array_map(
            [$this, 'formatItemResponse'],
            $items
        );
    }

    /**
     * 2. Lấy sản phẩm theo ID
     */
    public function getById(int $itemId): ?array
    {
        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                mi.status AS item_status,

                c.category_id,
                c.category_name,

                MIN(mv.price - mv.discount) AS min_price,
                MAX(mv.price - mv.discount) AS max_price

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            LEFT JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id
                AND mv.status = 'Đang bán'

            WHERE mi.item_id = :item_id

            GROUP BY
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                mi.status,
                c.category_id,
                c.category_name

            LIMIT 1
        ";

        $result = $this->findOne($sql, [
            ':item_id' => $itemId
        ]);

        if (!$result) {
            return null;
        }

        $result['variants'] =
            $this->getVariantsByItemId($itemId);

        $result['active_combos'] =
            $this->getActiveCombosByItemId($itemId);

        $result['options_list'] =
            $this->formatOptions($result['options']);

        return $result;
    }

    /**
     * 3. Lấy danh sách biến thể của sản phẩm
     */
    public function getVariantsByItemId(
        int $itemId,
        bool $onlyAvailable = true
    ): array {
        $statusClause = $onlyAvailable
            ? "AND status = 'Đang bán'"
            : "";

        $sql = "
            SELECT
                variant_id,
                variant_name,
                price AS original_price,
                discount,
                (price - discount) AS final_price,
                status,
                item_id

            FROM MENU_VARIANT

            WHERE item_id = :item_id
            {$statusClause}

            ORDER BY price ASC
        ";

        return $this->findAll($sql, [
            ':item_id' => $itemId
        ]);
    }

    /**
     * 4. Lấy sản phẩm theo danh mục
     */
    public function getByCategory(int $categoryId): array
    {
        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                mi.status AS item_status,

                c.category_id,
                c.category_name,

                MIN(mv.price - mv.discount) AS min_price,
                MAX(mv.price - mv.discount) AS max_price

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            INNER JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id

            WHERE mi.category_id = :category_id
                AND mi.status = 'Còn món'
                AND c.status = 'Hiển thị'
                AND mv.status = 'Đang bán'

            GROUP BY
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                mi.status,
                c.category_id,
                c.category_name

            ORDER BY mi.item_id DESC
        ";

        $items = $this->findAll($sql, [
            ':category_id' => $categoryId
        ]);

        return array_map(
            [$this, 'formatItemResponse'],
            $items
        );
    }

    /**
     * 5. Lấy sản phẩm đang giảm giá
     */
    public function getDiscountedProducts(int $limit = 8): array
    {
        $limit = max(1, min($limit, 100));

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,

                c.category_name,

                MIN(mv.price - mv.discount) AS min_price,
                MAX(mv.price - mv.discount) AS max_price,
                MAX(mv.price) AS original_max_price,
                MAX(mv.discount) AS max_discount

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            INNER JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id

            WHERE mi.status = 'Còn món'
                AND c.status = 'Hiển thị'
                AND mv.status = 'Đang bán'
                AND mv.discount > 0

            GROUP BY
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                c.category_name

            ORDER BY max_discount DESC

            LIMIT :limit
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * 6. Lấy danh sách topping
     *
     * $itemId = 0: lấy tất cả topping
     * $itemId > 0: lấy topping trừ sản phẩm đang xem
     */
    public function getToppingsByItemId(int $itemId = 0): array
    {
        $sql = "
            SELECT
                mi.item_id AS topping_id,
                mi.item_name AS topping_name,

                mv.variant_id,
                mv.variant_name,
                mv.price,
                (mv.price - mv.discount) AS final_price,

                mi.status

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            INNER JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id

            WHERE c.category_name LIKE '%Topping%'
                AND mi.status = 'Còn món'
                AND c.status = 'Hiển thị'
                AND mv.status = 'Đang bán'
        ";

        $params = [];

        if ($itemId > 0) {
            $sql .= " AND mi.item_id != :item_id";
            $params[':item_id'] = $itemId;
        }

        $sql .= " ORDER BY mv.price ASC";

        return $this->findAll($sql, $params);
    }

    /**
     * 7. Lấy sản phẩm bán chạy
     */
    public function getBestSellers(int $limit = 8): array
    {
        $limit = max(1, min($limit, 100));

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,

                c.category_name,

                MIN(mv.price - mv.discount) AS min_price,
                MAX(mv.price - mv.discount) AS max_price,

                IFNULL(SUM(oi.quantity), 0) AS total_sold

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            INNER JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id

            LEFT JOIN ORDER_ITEMS oi
                ON mv.variant_id = oi.variant_id

            WHERE mi.status = 'Còn món'
                AND c.status = 'Hiển thị'
                AND mv.status = 'Đang bán'

            GROUP BY
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                c.category_name

            ORDER BY total_sold DESC, mi.item_id DESC

            LIMIT :limit
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * 8. Tìm kiếm sản phẩm
     */
    public function search(string $keyword): array
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            return [];
        }

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,

                c.category_name,

                MIN(mv.price - mv.discount) AS min_price,
                MAX(mv.price - mv.discount) AS max_price

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            LEFT JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id
                AND mv.status = 'Đang bán'

            WHERE (
                mi.item_name LIKE :keyword_name
                OR mi.description LIKE :keyword_desc
            )
                AND mi.status = 'Còn món'
                AND c.status = 'Hiển thị'

            GROUP BY
                mi.item_id,
                mi.item_name,
                mi.description,
                mi.image_url,
                mi.options,
                c.category_name

            ORDER BY mi.item_id DESC
        ";

        $likeKeyword = '%' . $keyword . '%';

        $items = $this->findAll($sql, [
            ':keyword_name' => $likeKeyword,
            ':keyword_desc' => $likeKeyword,
        ]);

        return array_map(
            [$this, 'formatItemResponse'],
            $items
        );
    }

    /**
     * 9. Lấy combo đang hoạt động theo sản phẩm
     */
    public function getActiveCombosByItemId(int $itemId): array
    {
        $sql = "
            SELECT
                pc.combo_id,
                pc.combo_name,
                COALESCE(NULLIF(pc.image_url, ''), mi.image_url) AS image_url,
                pc.date_start,
                pc.date_end,

                mv.variant_id,
                mv.variant_name,
                mv.price AS original_price,

                p.promo_type,
                p.promo_value,

                CASE
                    WHEN p.promo_type = 'Giảm giá trực tiếp'
                        THEN GREATEST(0, mv.price - p.promo_value)

                    WHEN p.promo_type IN ('Phần trăm', 'GIAM_PHAN_TRAM')
                        THEN GREATEST(
                            0,
                            mv.price * (1 - p.promo_value / 100)
                        )

                    ELSE mv.price
                END AS promo_price

            FROM PROMOTIONS_COMBO pc

            INNER JOIN PROMOTIONS p
                ON pc.combo_id = p.combo_id

            INNER JOIN MENU_VARIANT mv
                ON p.variant_id = mv.variant_id

            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id

            WHERE mi.item_id = :item_id
                AND CURRENT_DATE >= pc.date_start
                AND (
                    pc.date_end IS NULL
                    OR CURRENT_DATE <= pc.date_end
                )
                AND mv.status = 'Đang bán'

            ORDER BY pc.combo_id DESC
        ";

        return $this->findAll($sql, [
            ':item_id' => $itemId
        ]);
    }

    /**
     * 10. Tìm combo theo tên sản phẩm
     */
    public function searchCombosByItemName(string $itemName): array
    {
        $sql = "
            SELECT DISTINCT
                pc.combo_id,
                pc.combo_name,
                pc.date_start,
                pc.date_end,

                mi.item_name,
                mv.variant_name

            FROM PROMOTIONS_COMBO pc

            INNER JOIN PROMOTIONS p
                ON pc.combo_id = p.combo_id

            INNER JOIN MENU_VARIANT mv
                ON p.variant_id = mv.variant_id

            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id

            WHERE mi.item_name LIKE :item_name
                AND CURRENT_DATE >= pc.date_start
                AND (
                    pc.date_end IS NULL
                    OR CURRENT_DATE <= pc.date_end
                )
        ";

        return $this->findAll($sql, [
            ':item_name' => '%' . trim($itemName) . '%'
        ]);
    }

    /**
     * 11. Xác thực QR Token
     *
     * Hỗ trợ cả token hash và token plaintext
     * để tương thích dữ liệu cũ.
     */
    public function getTableByToken(string $token): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        $tokenHash = hash('sha256', $token);

        $sql = "
            SELECT
                table_id,
                table_number,
                status

            FROM TABLES

            WHERE qr_token = :token
            LIMIT 1
        ";

        return $this->findOne($sql, [
            ':token' => $tokenHash
        ]);
    }

    /**
     * 12. Format options
     */
    private function formatOptions(?string $options): array
    {
        if (empty($options)) {
            return [];
        }

        return array_values(
            array_filter(
                array_map('trim', explode(',', $options))
            )
        );
    }

    /**
     * 13. Chuẩn hóa dữ liệu sản phẩm
     */
    private function formatItemResponse(array $item): array
    {
        $variants = [];

        if (!empty($item['variants_json'])) {
            $decoded = json_decode(
                $item['variants_json'],
                true
            );

            if (is_array($decoded)) {
                $variants = $decoded;
            }
        }

        $item['variants'] = $variants;

        unset($item['variants_json']);

        $item['options_list'] = $this->formatOptions(
            $item['options'] ?? null
        );

        return $item;
    }

    /**
     * Lấy biến thể mặc định của sản phẩm để thêm vào giỏ.
     * Chọn biến thể đang bán có giá cuối cùng thấp nhất.
     */
    public function getDefaultCartVariant(int $itemId): ?array
    {
        if ($itemId <= 0) {
            return null;
        }

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.image_url,
                mi.status AS item_status,

                c.status AS category_status,

                mv.variant_id,
                mv.variant_name,
                mv.price AS original_price,
                mv.discount,
                (mv.price - mv.discount) AS final_price,
                mv.status AS variant_status

            FROM MENU_ITEM mi

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            INNER JOIN MENU_VARIANT mv
                ON mi.item_id = mv.item_id

            WHERE mi.item_id = :item_id
                AND mi.status = 'Còn món'
                AND c.status = 'Hiển thị'
                AND mv.status = 'Đang bán'

            ORDER BY
                (mv.price - mv.discount) ASC,
                mv.variant_id ASC

            LIMIT 1
        ";

        return $this->findOne($sql, [
            ':item_id' => $itemId
        ]);
    }

    /**
     * Lấy thông tin biến thể theo ID.
     * Dùng để kiểm tra lại món trước khi cập nhật giỏ hàng.
     */
    public function getAvailableCartVariant(int $variantId): ?array
    {
        if ($variantId <= 0) {
            return null;
        }

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.image_url,
                mi.status AS item_status,

                c.status AS category_status,

                mv.variant_id,
                mv.variant_name,
                mv.price AS original_price,
                mv.discount,
                (mv.price - mv.discount) AS final_price,
                mv.status AS variant_status

            FROM MENU_VARIANT mv

            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id

            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id

            WHERE mv.variant_id = :variant_id
                AND mv.status = 'Đang bán'
                AND mi.status = 'Còn món'
                AND c.status = 'Hiển thị'

            LIMIT 1
        ";

        return $this->findOne($sql, [
            ':variant_id' => $variantId
        ]) ?: null;
    }

    /**
     * Lấy danh sách biến thể thuộc một combo đang hoạt động kèm giá khuyến mãi.
     */
    public function getComboVariants(int $comboId): array
    {
        if ($comboId <= 0) {
            return [];
        }

        $sql = "
            SELECT
                mi.item_id,
                mi.item_name,
                mi.image_url,
                mv.variant_id,
                mv.variant_name,
                mv.price AS original_price,
                mv.discount,
                CASE
                    WHEN p.promo_type = 'Giảm giá trực tiếp'
                        THEN GREATEST(0, mv.price - p.promo_value)
                    WHEN p.promo_type IN ('Phần trăm', 'GIAM_PHAN_TRAM')
                        THEN GREATEST(0, mv.price * (1 - p.promo_value / 100))
                    ELSE (mv.price - mv.discount)
                END AS final_price
            FROM PROMOTIONS_COMBO pc
            INNER JOIN PROMOTIONS p
                ON pc.combo_id = p.combo_id
            INNER JOIN MENU_VARIANT mv
                ON p.variant_id = mv.variant_id
            INNER JOIN MENU_ITEM mi
                ON mv.item_id = mi.item_id
            INNER JOIN CATEGORY c
                ON mi.category_id = c.category_id
            WHERE pc.combo_id = :combo_id
                AND CURRENT_DATE >= pc.date_start
                AND (pc.date_end IS NULL OR CURRENT_DATE <= pc.date_end)
                AND mv.status = 'Đang bán'
                AND mi.status = 'Còn món'
                AND c.status = 'Hiển thị'
            ORDER BY mv.variant_id ASC
        ";

        return $this->findAll($sql, [
            ':combo_id' => $comboId,
        ]);
    }

}