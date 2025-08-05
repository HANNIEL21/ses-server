<?php
// src/models/Sessions.php

class Sessions
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create a new session
     */
    public function create(array $data): bool
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO sessions (uid, token, ip_address, user_agent, expires_at)
            VALUES (:uid, :token, :ip_address, :user_agent, :expires_at)
        ");

        return $stmt->execute([
            'uid'    => $data['uid'],
            'token'      => $data['token'],
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'expires_at' => $data['expires_at'],
        ]);
    }

    /**
     * Find session by token
     */
    public function findByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM sessions WHERE token = :token LIMIT 1");
        $stmt->execute(['token' => $token]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        return $session ?: null;
    }

    /**
     * Delete session by token
     */
    public function deleteByToken(string $token): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE token = :token");
        return $stmt->execute(['token' => $token]);
    }

    /**
     * Delete expired sessions
     */
    public function deleteExpired(): void
    {
        $this->pdo->exec("DELETE FROM sessions WHERE expires_at < NOW()");
    }
}
