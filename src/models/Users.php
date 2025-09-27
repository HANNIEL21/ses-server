<?php
// src/models/User.php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Truncate the users table */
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

    /** Find one user by ID */
    public function findUser(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Get all users */
    public function getUsers(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM users ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Create a new user */
    public function create(array $data): array|false
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO users (firstname, lastname, email, password, role)
                VALUES (:firstname, :lastname, :email, :password, :role)
            ");

            $success = $stmt->execute([
                'firstname' => strtolower(trim($data['firstname'])),
                'lastname' => strtolower(trim($data['lastname'])),
                'email' => $data['email'],
                'password' => password_hash($data['password'], PASSWORD_BCRYPT),
                'role' => $data['role'] ?? 'SUPER ADMIN',
            ]);

            return $success ? $this->findByEmail($data['email']) : false;
        } catch (PDOException $e) {
            return ['error' => $e->getMessage(), 'code' => $e->getCode()];
        }
    }

    /** Update a user */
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

    /** Delete a user */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Find user by email */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** 
     * Stream users with SSE 
     */

    public function stream(): void
{
    // SSE headers
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('Access-Control-Allow-Origin: *');

    $lastId = 0;

    // Send all existing users first
    $stmt = $this->pdo->query("SELECT * FROM users ORDER BY created_at ASC");
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "event: initUsers\n";
    echo "data: " . json_encode($allUsers) . "\n\n";
    ob_flush();
    flush();

    if (!empty($allUsers)) {
        $lastUser = end($allUsers);
        $lastId = (int) $lastUser['id'];
    }

    // Stream loop
    while (true) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id > ? ORDER BY id ASC");
        $stmt->execute([$lastId]);
        $newUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($newUsers)) {
            foreach ($newUsers as $user) {
                $lastId = (int) $user['id'];

                echo "event: userUpdate\n";
                echo "data: " . json_encode($user) . "\n\n";
                ob_flush();
                flush();
            }
        }

        // heartbeat
        echo ": keep-alive\n\n";
        ob_flush();
        flush();

        sleep(5);

        if (connection_aborted()) {
            break;
        }
    }
}




    /** 
     * Helper: send SSE event 
     */
    private function sendEvent(string $event, mixed $data): void
    {
        echo "event: {$event}\n";
        echo "data: " . json_encode($data) . "\n\n";
        flush();
    }
}
