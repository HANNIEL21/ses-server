<?php
// src/controllers/UserController.php

require_once __DIR__ . '/../models/Users.php';
require_once __DIR__ . '/../../core/Logger.php';

class UserController
{
    private User $userModel;
    private Logger $logger;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new User($pdo);
        $this->logger = new Logger();
    }

    public function index()
    {
        $users = $this->userModel->getUsers();
        $this->json($users);
    }

    public function show(int $id)
    {
        $user = $this->userModel->findUser($id);

        if (!$user) {
            $this->logger->error("User not found: {$id}");
            $this->json(['error' => 'User not found'], 404);
            return;
        }

        $this->json($user);
    }

    public function store()
    {
        $data = $this->getJsonBody();

        if (!isset($data['firstname'], $data['lastname'], $data['password'])) {
            $this->json(['error' => 'Missing required fields'], 422);
            return;
        }

        $success = $this->userModel->create($data);

        if (is_array($success) && isset($success['error'])) {
            $this->logger->error("User creation error: " . $success['error']);

            if ($success['code'] == '23000') {
                $this->json(['error' => 'User already exists'], 400);
                return;
            }

            $this->json(['error' => $success['error']], 400);
            return;
        }

        if ($success) {
            $this->logger->info("User created successfully: " . json_encode($data['email']));
            $this->json(['message' => 'User created successfully']);
        } else {
            $this->logger->error("Unknown failure when creating user: " . json_encode($data['email']));
            $this->json(['error' => 'Failed to create user'], 500);
        }
    }

    public function update(int $id)
    {
        $data = $this->getJsonBody();

        $success = $this->userModel->update($id, $data);

        if ($success) {
            $this->json(['message' => 'User updated']);
        } else {
            $this->json(['error' => 'Failed to update user'], 500);
        }
    }

    public function destroy(int $id)
    {
        $success = $this->userModel->delete($id);

        if ($success) {
            $this->json(['message' => 'User deleted']);
        } else {
            $this->json(['error' => 'Failed to delete user'], 500);
        }
    }

    public function truncate()
    {
        $success = $this->userModel->truncate();

        if ($success) {
            $this->json(['message' => 'User table truncated']);
        } else {
            $this->json(['error' => 'Failed to truncate users table'], 500);
        }
    }

<<<<<<< HEAD
    public function stream()
    {
        $this->userModel->stream();

        exit;
    }

=======
>>>>>>> de57e2387d935cd83ab0a382a510e8718bacef2e
    private function getJsonBody(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    private function json($data, int $code = 200)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}