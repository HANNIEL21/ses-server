<?php
// src/utils/ApiService.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../core/Logger.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ApiService
{
    private string $baseUrl;
    private string $secretKey;
    private string $token;
    private Logger $logger;

    public function __construct()
    {
        $this->baseUrl = "https://ecampus.rsu.edu.ng/php/api/index.php";
        $this->secretKey = 'API-1724408485-ZIIZC';
        $this->token = $this->generateToken();
        $this->logger = new Logger();
    }

    private function generateToken(): string
    {
        $payload = [
            "iss" => "https://ecampus.rsu.edu.ng",
            "aud" => "https://ecampus.rsu.edu.ng",
            "iat" => time(),
            "exp" => time() + 3600,
            "username" => "ict.idcards",
        ];

        return JWT::encode($payload, $this->secretKey, 'HS256');
    }

    public function getUserIdCard(string $userId): array
    {
        try {
            $url = "{$this->baseUrl}/users/idcard?id={$userId}&userid=ict.idcards";

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    "Authorization: Bearer {$this->token}",
                    "Content-Type: application/json"
                ],
                CURLOPT_TIMEOUT => 60,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => '', // API expects POST even without body
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if (curl_errno($ch)) {
                $error = curl_error($ch);
                $this->logger->error("cURL Error: {$error}");
                curl_close($ch);
                return ['error' => 'Failed to connect to remote service.'];
            }

            curl_close($ch);
            $decoded = json_decode($response, true);

            if ($httpCode >= 400) {
                $this->logger->error("API returned HTTP {$httpCode}: {$response}");
                return ['error' => 'Failed to retrieve ID card from server.'];
            }

            return $decoded ?? ['error' => 'Invalid response from ID card service'];

        } catch (Exception $e) {
            $this->logger->error("API Request Exception: " . $e->getMessage());
            return ['error' => 'An unexpected error occurred while retrieving ID card.'];
        }
    }
}
