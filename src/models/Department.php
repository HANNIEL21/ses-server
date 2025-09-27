<?php
// src/models/Department.php

class Department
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
            $this->pdo->exec("TRUNCATE TABLE department");
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            return true;
        } catch (PDOException $e) {
            error_log("Failed to truncate department: " . $e->getMessage());
            return false;
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM department WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $department = $stmt->fetch(PDO::FETCH_ASSOC);
        return $department ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM department ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): array|false
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO department (faculty_id, department, lecturer_count)
                VALUES (:faculty_id, :department, :lecturer_count)
            ");

            $success = $stmt->execute([
                'faculty_id' => $data['faculty_id'],
                'department' => strtolower(trim($data['department'])),
                'lecturer_count' => $data['lecturer_count'] ?? 0,
            ]);

            if ($success) {
                return $this->find((int) $this->pdo->lastInsertId());
            }

            return false;
        } catch (PDOException $e) {
            return ['error' => $e->getMessage(), 'code' => $e->getCode()];
        }
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[$key] = $value;
        }

        $sql = "UPDATE department SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM department WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
