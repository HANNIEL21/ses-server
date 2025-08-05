<?php

class AuthMiddleware
{
    protected PDO $pdo;
    protected Logger $logger;

    public function __construct(PDO $pdo, Logger $logger)
    {
        $this->pdo = $pdo;
        $this->logger = $logger;
    }

    public function Authorise()
    {
        // Get token from Authorization header (e.g., Authorization: Bearer <token>)
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7)); // Remove "Bearer " prefix
        } else {
            $token = null;
        }

        if (!$token || !$this->isTokenValid($token)) {
            $this->logger->error("Unauthorized access attempt", [
                "token" => $token,
                "ip" => $_SERVER['REMOTE_ADDR'] ?? null,
                "user_agent" => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);

            http_response_code(401);
            echo json_encode([
                "error" => "Unauthorized",
                "reason" => "Missing or invalid token",
            ]);
            exit;
        }

        // Optional: log success
        $this->logger->info("Authorized access granted", [
            "token" => $token,
            "ip" => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    private function isTokenValid(string $token): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM sessions WHERE token = :token LIMIT 1");
        $stmt->execute(['token' => $token]);
        return (bool) $stmt->fetchColumn();
    }
}
