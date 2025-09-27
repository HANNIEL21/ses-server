<?php
// src/controllers/AuthController.php

require_once __DIR__ . '/../models/Users.php';
require_once __DIR__ . '/../models/Sessions.php';
require_once __DIR__ . '/../models/Visitors.php';
require_once __DIR__ . '/../utils/ApiService.php';
require_once __DIR__ . '/../../core/Logger.php';

class AuthController
{
    private PDO $pdo;
    private Logger $logger;
    private ApiService $apiService;
    private Sessions $sessionModel;
    private Visitors $visitorsModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logger = new Logger();
        $this->apiService = new ApiService();
        $this->sessionModel = new Sessions($pdo);
        $this->visitorsModel = new Visitors($pdo);
        $this->initSession();
    }

    private function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function register(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $firstname = trim($input['firstname'] ?? '');
        $lastname = trim($input['lastname'] ?? '');
        $email = trim($input['email'] ?? '');
        $role = trim($input['role'] ?? '');
        $password = $input['password'] ?? '';

        if (!$firstname || !$lastname || !$email || !$password) {
            http_response_code(422);
            echo json_encode(['error' => 'All fields are required']);
            return;
        }

        $userModel = new User($this->pdo);

        if ($userModel->findByEmail($email)) {
            http_response_code(409);
            echo json_encode(['error' => 'Email already exists']);
            return;
        }

        $user = $userModel->create([
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
            'password' => $password,
            'role' => $role
        ]);

        $this->logger->info("User registered: $email");

        http_response_code(201);
        echo json_encode([
            'message' => 'User registered successfully',
            'user' => [
                'id' => $user['id'],
                'firstname' => $user['firstname'],
                'lastname' => $user['lastname'],
                'email' => $user['email'],
            ]
        ]);
    }

    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if (!$email || !$password) {
            http_response_code(422);
            echo json_encode(['error' => 'Email and password are required']);
            return;
        }

        $userModel = new User($this->pdo);
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            $this->logger->warn("Failed login for email: $email");
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];

        setcookie("PHPSESSID", session_id(), [
            'path' => '/',
            'httponly' => true,
            'secure' => false,
            'samesite' => 'Lax'
        ]);

        $this->sessionModel->create([
            'uid' => $user['id'],
            'token' => session_id(),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ]);

        $this->logger->info("User logged in: $email");

        echo json_encode([
            'message' => 'Login successful',
            'token' => session_id(),
            'user' => [
                'id' => $user['id'],
                'firstname' => $user['firstname'],
                'lastname' => $user['lastname'],
                'email' => $user['email'],
                'role' => $user['role'],
            ]
        ]);
    }

    public function visitor(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $matno = trim($input['matno'] ?? '');

        if (!$matno) {
            http_response_code(422);
            echo json_encode(['error' => 'Mat Number is required']);
            return;
        }

        $response = $this->apiService->getUserIdCard($matno);
        $data = $response['data'] ?? null;

        if (!$data || !isset($data['id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'User not found or invalid response from API']);
            return;
        }

        $visitorId = $this->visitorsModel->create([
            'firstname' => $data['first_name'],
            'lastname' => $data['last_name'],
            'matno' => $data['id'],
            'level' => $data['level'],
            'department' => $data['department'],
            'faculty' => $data['faculty'],
        ]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $visitorId;

        $this->sessionModel->create([
            'uid' => $visitorId,
            'token' => session_id(),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ]);

        $this->logger->info("Visitor logged in: $matno");

        echo json_encode([
            'message' => 'Visitor login successful',
            'user' => [
                'id' => $visitorId,
                'firstname' => $data['first_name'],
                'lastname' => $data['last_name'],
                'matno' => $data['id'],
                'role' => 'visitor',
            ]
        ]);
    }

    public function logout(): void
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $token = $matches[1];

        $sessionModel = new Sessions($this->pdo);
        $session = $sessionModel->findByToken($token);

        if (!$session) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid session']);
            return;
        }

        $sessionModel->deleteByToken($token);

        $this->logger->info("User logged out: Session token {$token}");

        echo json_encode(['message' => 'Logged out successfully']);
    }
    
    public function me(): void
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $token = $matches[1];

        $sessionModel = new Sessions($this->pdo);
        $session = $sessionModel->findByToken($token);

        if (!$session || strtotime($session['expires_at']) < time()) {
            http_response_code(401);
            echo json_encode(['error' => 'Session expired or invalid']);
            return;
        }

        $userModel = new User($this->pdo);
        $user = $userModel->findUser($session['user_id'] ?? $session['uid']);

        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        unset($user['password']);

        echo json_encode(['user' => $user]);
    }
}
