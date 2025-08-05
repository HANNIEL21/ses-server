<?php

class Visitors
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function truncate(): bool
    {
        try {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $this->pdo->exec("TRUNCATE TABLE visitors");
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            return true;
        } catch (PDOException $e) {
            error_log("Failed to truncate visitors: " . $e->getMessage());
            return false;
        }
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO visitors (firstname, lastname, matno, level, department, faculty)
            VALUES (:firstname, :lastname, :matno, :level, :department, :faculty)
        ");

        $stmt->execute([
            'firstname'  => $data['firstname'],
            'lastname'   => $data['lastname'],
            'matno'      => $data['matno'],
            'level'      => $data['level'],
            'department' => $data['department'],
            'faculty'    => $data['faculty'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM visitors WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
