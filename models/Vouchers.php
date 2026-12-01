<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Vouchers extends BaseModel
{
    public function getAll(): array
    {
        return $this->findAll(
            "SELECT *
             FROM VOUCHER
             ORDER BY voucher_id DESC"
        );
    }

    public function getById(int $voucherId): ?array
    {
        return $this->findOne(
            "SELECT *
             FROM VOUCHER
             WHERE voucher_id = :id
             LIMIT 1",
            [':id' => $voucherId]
        ) ?: null;
    }

    public function getByCode(string $code): ?array
    {
        return $this->findOne(
            "SELECT *
             FROM VOUCHER
             WHERE code = :code
             LIMIT 1",
            [':code' => strtoupper(trim($code))]
        ) ?: null;
    }

    public function create(array $data): int
    {
        $this->execute(
            "INSERT INTO VOUCHER (
                code,
                discount_percent,
                expiry_date,
                max_discount_amout,
                min_order_amount,
                status,
                voucher_sp_id
            ) VALUES (
                :code,
                :discount_percent,
                :expiry_date,
                :max_discount_amout,
                :min_order_amount,
                :status,
                :voucher_sp_id
            )",
            [
                ':code' => strtoupper(trim($data['code'])),
                ':discount_percent' => $data['discount_percent'] ?? 0,
                ':expiry_date' => $data['expiry_date'],
                ':max_discount_amout' => $data['max_discount_amout'] ?? 0,
                ':min_order_amount' => $data['min_order_amount'] ?? 0,
                ':status' => $data['status'] ?? 'Khả dụng',
                ':voucher_sp_id' => $data['voucher_sp_id'] ?? null
            ]
        );

        return (int) $this->lastInsertId();
    }

    public function update(int $voucherId, array $data): bool
    {
        $stmt = $this->execute(
            "UPDATE VOUCHER
             SET code = :code,
                 discount_percent = :discount_percent,
                 expiry_date = :expiry_date,
                 max_discount_amout = :max_discount_amout,
                 min_order_amount = :min_order_amount,
                 status = :status,
                 voucher_sp_id = :voucher_sp_id
             WHERE voucher_id = :id",
            [
                ':code' => strtoupper(trim($data['code'])),
                ':discount_percent' => $data['discount_percent'] ?? 0,
                ':expiry_date' => $data['expiry_date'],
                ':max_discount_amout' => $data['max_discount_amout'] ?? 0,
                ':min_order_amount' => $data['min_order_amount'] ?? 0,
                ':status' => $data['status'] ?? 'Khả dụng',
                ':voucher_sp_id' => $data['voucher_sp_id'] ?? null,
                ':id' => $voucherId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $voucherId, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE VOUCHER
             SET status = :status
             WHERE voucher_id = :id",
            [':status' => $status, ':id' => $voucherId]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Kiểm tra voucher và tính số tiền được giảm.
     * Trả về null nếu voucher không hợp lệ.
     */
    public function validateAndCalculate(
        string $code,
        float $orderAmount
    ): ?array {
        if ($orderAmount < 0) {
            return null;
        }

        $voucher = $this->getByCode($code);

        if (!$voucher || $voucher['status'] !== 'Khả dụng') {
            return null;
        }

        if (strtotime($voucher['expiry_date']) < time()) {
            return null;
        }

        $minimum = (float) $voucher['min_order_amount'];

        if ($orderAmount < $minimum) {
            return null;
        }

        $percent = (float) $voucher['discount_percent'];

        if ($percent < 0 || $percent > 100) {
            return null;
        }

        $discount = $orderAmount * ($percent / 100);
        $maximum = (float) $voucher['max_discount_amout'];

        // Giá trị 0 được hiểu là không giới hạn mức giảm tối đa.
        if ($maximum > 0) {
            $discount = min($discount, $maximum);
        }

        $discount = min($discount, $orderAmount);

        return [
            'voucher' => $voucher,
            'discount_amount' => round($discount, 2),
            'final_amount' => round($orderAmount - $discount, 2)
        ];
    }

    public function delete(int $voucherId): bool
    {
        $stmt = $this->execute(
            "DELETE FROM VOUCHER WHERE voucher_id = :id",
            [':id' => $voucherId]
        );

        return $stmt->rowCount() > 0;
    }
}