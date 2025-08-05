<?php
// src/models/User.php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Truncate the users table
     */
    public function truncate(): bool
    {
        try {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $this->pdo->exec("TRUNCATE TABLE users");
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            return true;
        } catch (PDOException $e) {
            error_log("Failed to truncate users: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find one user by ID
     */
    public function findUser(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    /**
     * Get all users
     */
    public function getUsers(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM users ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new user
     */
    public function create(array $data): array|false
    {
        try{
            $firstname = strtolower(trim($data['firstname']));
        $lastname = strtolower(trim($data['lastname']));

        $stmt = $this->pdo->prepare("
            INSERT INTO users (firstname, lastname, email, password, role)
            VALUES (:firstname, :lastname, :email, :password, :role)
        ");

        $success = $stmt->execute([
            'firstname' => $firstname,
            'lastname'  => $lastname,
            'email'     => $data['email'],
            'password'  => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'      => $data['role'] ?? 'ADMIN',
        ]);

        if ($success) {
            return $this->findByEmail($data['email']);
        }

        return false;
        }catch(PDOException $e){
            return['error'=> $e->getMessage(), 'code'=> $e->getCode()];
        }
    }

    /**
     * Update a user
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[$key] = $key === 'password'
                ? password_hash($value, PASSWORD_BCRYPT)
                : $value;
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a user by id
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }
}
