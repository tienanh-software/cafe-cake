<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Staff extends BaseModel
{
    public function getAll(): array
    {
        return $this->findAll(
            "SELECT staff_id, full_name, email, role, status, created_at
             FROM STAFF
             ORDER BY staff_id DESC"
        );
    }

    public function getById(int $staffId): ?array
    {
        return $this->findOne(
            "SELECT staff_id, full_name, email, role, status, created_at
             FROM STAFF
             WHERE staff_id = :id
             LIMIT 1",
            [':id' => $staffId]
        ) ?: null;
    }

    public function getByEmail(string $email): ?array
    {
        return $this->findOne(
            "SELECT staff_id, full_name, email, role, status, created_at
             FROM STAFF
             WHERE email = :email
             LIMIT 1",
            [':email' => strtolower(trim($email))]
        ) ?: null;
    }

    public function create(
        string $fullName,
        string $email,
        string $password,
        string $role
    ): int {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $this->execute(
            "INSERT INTO STAFF (full_name, email, password_hash, role)
             VALUES (:full_name, :email, :password_hash, :role)",
            [
                ':full_name' => trim($fullName),
                ':email' => strtolower(trim($email)),
                ':password_hash' => $passwordHash,
                ':role' => trim($role)
            ]
        );

        return (int) $this->lastInsertId();
    }

    public function authenticate(string $email, string $password): ?array
    {
        $staff = $this->findOne(
            "SELECT *
             FROM STAFF
             WHERE email = :email
             LIMIT 1",
            [':email' => strtolower(trim($email))]
        );

        if (!$staff || $staff['status'] !== 'Đang làm việc') {
            return null;
        }

        if (!password_verify($password, $staff['password_hash'])) {
            return null;
        }

        unset($staff['password_hash']);

        return $staff;
    }

    public function updateProfile(
        int $staffId,
        string $fullName,
        string $email,
        string $role
    ): bool {
        $stmt = $this->execute(
            "UPDATE STAFF
             SET full_name = :full_name,
                 email = :email,
                 role = :role
             WHERE staff_id = :id",
            [
                ':full_name' => trim($fullName),
                ':email' => strtolower(trim($email)),
                ':role' => trim($role),
                ':id' => $staffId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function changePassword(int $staffId, string $newPassword): bool
    {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $this->execute(
            "UPDATE STAFF
             SET password_hash = :password_hash
             WHERE staff_id = :id",
            [
                ':password_hash' => $passwordHash,
                ':id' => $staffId
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $staffId, string $status): bool
    {
        $stmt = $this->execute(
            "UPDATE STAFF
             SET status = :status
             WHERE staff_id = :id",
            [':status' => $status, ':id' => $staffId]
        );

        return $stmt->rowCount() > 0;
    }
}