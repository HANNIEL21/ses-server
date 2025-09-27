<?php
// src/models/Faculty.php

class Faculty
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Truncate the faculty table
     */
    public function truncate(): bool
    {
        try {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $this->pdo->exec("TRUNCATE TABLE faculty");
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            return true;
        } catch (PDOException $e) {
            error_log("Failed to truncate faculty: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find one faculty by ID
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM faculty WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $faculty = $stmt->fetch(PDO::FETCH_ASSOC);
        return $faculty ?: null;
    }

    /**
     * Get all faculties
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM faculty ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new faculty
     */
    public function create(array $data): array|false
    {
        try {
            $name = strtolower(trim($data['faculty']));

            $stmt = $this->pdo->prepare("
                INSERT INTO faculty (faculty, department_count)
                VALUES (:faculty, :department_count)
            ");

            $success = $stmt->execute([
                'faculty' => $name,
                'department_count' => $data['department_count'] ?? 0,
            ]);

            if ($success) {
                return $this->find((int) $this->pdo->lastInsertId());
            }

            return false;
        } catch (PDOException $e) {
            return ['error' => $e->getMessage(), 'code' => $e->getCode()];
        }
    }

    /**
     * Update a faculty
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[$key] = $value;
        }

        $sql = "UPDATE faculty SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a faculty by id
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM faculty WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
