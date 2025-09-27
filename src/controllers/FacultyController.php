<?php
// src/controllers/FacultyController.php

require_once __DIR__ . '/../models/Faculty.php';
require_once __DIR__ . '/../../core/Logger.php';

class FacultyController
{
    private Faculty $facultyModel;
    private Logger $logger;

    public function __construct(PDO $pdo)
    {
        $this->facultyModel = new Faculty($pdo);
        $this->logger = new Logger();
    }

    public function index()
    {
        $faculties = $this->facultyModel->getAll();
        $this->json($faculties);
    }

    public function show(int $id)
    {
        $faculty = $this->facultyModel->find($id);

        if (!$faculty) {
            $this->logger->error("Faculty not found: {$id}");
            $this->json(['error' => 'Faculty not found'], 404);
            return;
        }

        $this->json($faculty);
    }

    public function store()
    {
        $data = $this->getJsonBody();

        if (empty($data['faculty'])) {
            $this->json(['error' => 'Faculty name is required'], 422);
            return;
        }

        $result = $this->facultyModel->create($data);

        if (is_array($result) && isset($result['error'])) {
            $this->logger->error("Faculty creation error: " . $result['error']);
            $this->json(['error' => $result['error']], 400);
            return;
        }

        if ($result) {
            $this->logger->info("Faculty created successfully: " . $data['faculty']);
            $this->json(['message' => 'Faculty created successfully']);
        } else {
            $this->logger->error("Failed to create faculty");
            $this->json(['error' => 'Failed to create faculty'], 500);
        }
    }

    public function update(int $id)
    {
        $data = $this->getJsonBody();

        $result = $this->facultyModel->update($id, $data);

        if ($result) {
            $this->json(['message' => 'Faculty updated']);
        } else {
            $this->json(['error' => 'Failed to update faculty'], 500);
        }
    }

    public function destroy(int $id)
    {
        $result = $this->facultyModel->delete($id);

        if ($result) {
            $this->json(['message' => 'Faculty deleted']);
        } else {
            $this->json(['error' => 'Failed to delete faculty'], 500);
        }
    }

    public function truncate()
    {
        $result = $this->facultyModel->truncate();

        if ($result) {
            $this->json(['message' => 'Faculty table truncated']);
        } else {
            $this->json(['error' => 'Failed to truncate faculty table'], 500);
        }
    }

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
