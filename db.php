<?php
class Database
{
    private string $host = '127.0.0.1';
    private string $user = 'root';
    private string $password = '';
    private string $dbName = 'korochki_db';
    private ?mysqli $conn = null;

    public function connect(): mysqli
    {
        if ($this->conn === null) {
            mysqli_report(MYSQLI_REPORT_OFF);
            $this->conn = @new mysqli($this->host, $this->user, $this->password, $this->dbName);
            if ($this->conn->connect_error) {
                die('Ошибка подключения к базе данных: ' . htmlspecialchars($this->conn->connect_error));
            }
            $this->conn->set_charset('utf8mb4');
        }
        return $this->conn;
    }
}

function getDb(): mysqli
{
    static $database = null;
    if ($database === null) {
        $database = new Database();
    }
    return $database->connect();
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
