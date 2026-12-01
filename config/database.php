 <!-- $host = "localhost";
 $port = "3306";
 $dbname = "restaurant_db";
 $username = "root";
 $password = "013234656798ntaA@"; -->


 <?php

class Database
{
    private string $host = "localhost";
    private string $port = "3306";
    private string $dbName = "restaurant_db";
    private string $username = "root";
    private string $password = "013234656798ntaA@";

    private ?PDO $connection = null;

    public function connect(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        try {

            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbName};charset=utf8mb4";

            $this->connection = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            return $this->connection;

        } catch (PDOException $e) {

            error_log("Database Error: " . $e->getMessage());

            throw new RuntimeException(
                "Cannot connect to database."
            );
        }
    }
}