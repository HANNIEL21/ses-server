<?php
// src/controllers/DepartmentController.php

require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../../core/Logger.php';

class DepartmentController
{
    private Department $departmentModel;
    private Logger $logger;

    public function __construct(PDO $pdo)
    {
        $this->departmentModel = new Department($pdo);
        $this->logger = new Logger();
    }

    public function index()
    {
        $departments = $this->departmentModel->getAll();
        $this->json($departments);
    }

    public function show(int $id)
    {
        $department = $this->departmentModel->find($id);

        if (!$department) {
            $this->logger->error("Department not found: {$id}");
            $this->json(['error' => 'Department not found'], 404);
            return;
        }

        $this->json($department);
    }

    public function store()
    {
        $data = $this->getJsonBody();

        if (empty($data['department']) || empty($data['faculty_id'])) {
            $this->json(['error' => 'Department name and faculty ID are required'], 422);
            return;
        }

        $result = $this->departmentModel->create($data);

        if (is_array($result) && isset($result['error'])) {
            $this->logger->error("Department creation error: " . $result['error']);
            $this->json(['error' => $result['error']], 400);
            return;
        }

        if ($result) {
            $this->logger->info("Department created successfully: " . $data['department']);
            $this->json(['message' => 'Department created successfully']);
        } else {
            $this->logger->error("Failed to create department");
            $this->json(['error' => 'Failed to create department'], 500);
        }
    }

    public function update(int $id)
    {
        $data = $this->getJsonBody();
        $result = $this->departmentModel->update($id, $data);

        if ($result) {
            $this->json(['message' => 'Department updated']);
        } else {
            $this->json(['error' => 'Failed to update department'], 500);
        }
    }

    public function destroy(int $id)
    {
        $result = $this->departmentModel->delete($id);

        if ($result) {
            $this->json(['message' => 'Department deleted']);
        } else {
            $this->json(['error' => 'Failed to delete department'], 500);
        }
    }

    public function truncate()
    {
        $result = $this->departmentModel->truncate();

        if ($result) {
            $this->json(['message' => 'Department table truncated']);
        } else {
            $this->json(['error' => 'Failed to truncate department table'], 500);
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
