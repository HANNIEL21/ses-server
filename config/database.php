<?php

class Database
{
    private static $instance = null;
    private $pdo = null;

    private function __construct()
    {
        // Nothing needed here anymore
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            $this->connect();
        }
        return $this->pdo;
    }

    private function connect(): void
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $dbName = $_ENV['DB_NAME'] ?? 'ses';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        try {
            // Step 1: connect to MySQL server (no DB)
            $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            // Step 2: create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            // Step 3: connect to that database
            $dsn = "mysql:host=$host;dbname=$dbName;charset=utf8mb4";
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            $this->handleError($e);
        }
    }

    private function handleError(PDOException $e): void
    {
        $env = $_ENV['APP_ENV'] ?? 'production';

        if ($env === 'development') {
            die("Database connection failed: " . $e->getMessage());
        } else {
            error_log("Database error: " . $e->getMessage());
            http_response_code(500);
            die("A server error occurred. Please try again later.");
        }
    }
}
