<?php

require_once __DIR__ . '/../config/database.php';

class BaseModel
{
    protected PDO $conn;

    public function __construct()
    {
        $database = new Database();

        $this->conn = $database->connect();
    }

    // Execute SELECT query
    protected function query($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    // Get all records
    protected function findAll($sql, $params = [])
    {
        return $this->query($sql, $params)->fetchAll();
    }

    // Get one record
    protected function findOne($sql, $params = [])
    {
        return $this->query($sql, $params)->fetch();
    }

    // Insert, Update, Delete
    protected function execute($sql, $params = [])
    {
        return $this->query($sql, $params);
    }

    // Get last inserted ID
    protected function lastInsertId()
    {
        return $this->conn->lastInsertId();
    }
}