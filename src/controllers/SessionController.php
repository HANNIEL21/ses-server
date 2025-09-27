<?php
// src/controllers/SessionController.php

class SessionController
{
    private PDO $pdo;
    private Logger $logger;

    public function __construct(PDO $pdo, Logger $logger)
    {
        $this->pdo = $pdo;
        $this->logger = $logger;
    }

    /**
     * Delete all expired sessions
     */
    public function deleteExpired(): void
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE expires_at < NOW()");
            $stmt->execute();
            $this->logger->info("Expired sessions deleted successfully.");
            echo json_encode(['message' => 'Expired sessions cleaned.']);
        } catch (Exception $e) {
            $this->logger->error("Failed to delete expired sessions", ['error' => $e->getMessage()]);
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete expired sessions']);
        }
    }

    /**
     * Get session by token (optional utility)
     */
    public function getSessionByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM sessions WHERE token = :token LIMIT 1");
        $stmt->execute(['token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Delete session by token (optional utility)
     */
    public function deleteSessionByToken(string $token): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE token = :token");
        $result = $stmt->execute(['token' => $token]);

        if ($result) {
            $this->logger->info("Session deleted for token: $token");
        } else {
            $this->logger->warn("Failed to delete session for token: $token");
        }

        return $result;
    }
}
