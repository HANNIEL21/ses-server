<?php
// src/controllers/VisitorsController.php

require_once __DIR__ . '/../models/Visitors.php';
require_once __DIR__ . '/../../core/Logger.php';

class VisitorsController
{
    private Visitors $visitorModel;
    private Logger $logger;

    public function __construct(PDO $pdo)
    {
        $this->visitorModel = new Visitors($pdo);
        $this->logger = new Logger();
    }

    public function index()
    {
        $visitors = $this->visitorModel->getVisitors();
        $this->json($visitors);
    }

    public function show(int $id)
    {
        $visitor = $this->visitorModel->findVisitor($id);

        if (!$visitor) {
            $this->logger->error("Visitor not found: {$id}");
            $this->json(['error' => 'Visitor not found'], 404);
            return;
        }

        $this->json($visitor);
    }

    public function store()
    {
        $data = $this->getJsonBody();

        if (!isset(
            $data['firstname'],
            $data['lastname'],
            $data['matno'],
            $data['level'],
            $data['department'],
            $data['faculty']
        )) {
            $this->json(['error' => 'Missing required fields'], 422);
            return;
        }

        try {
            $id = $this->visitorModel->create($data);
            $this->logger->info("Visitor created successfully: ID {$id}");
            $this->json(['message' => 'Visitor created successfully', 'id' => $id]);
        } catch (PDOException $e) {
            $this->logger->error("Visitor creation error: " . $e->getMessage());
            $this->json(['error' => 'Failed to create visitor'], 500);
        }
    }

    public function destroy(int $id)
    {
        $success = $this->visitorModel->delete($id);

        if ($success) {
            $this->logger->info("Visitor deleted: {$id}");
            $this->json(['message' => 'Visitor deleted']);
        } else {
            $this->logger->error("Failed to delete visitor: {$id}");
            $this->json(['error' => 'Failed to delete visitor'], 500);
        }
    }

    public function truncate()
    {
        $success = $this->visitorModel->truncate();

        if ($success) {
            $this->logger->info("Visitors table truncated");
            $this->json(['message' => 'Visitors table truncated']);
        } else {
            $this->logger->error("Failed to truncate visitors table");
            $this->json(['error' => 'Failed to truncate visitors table'], 500);
        }
    }

    public function today()
    {
        $visitors = $this->visitorModel->getVisitorsToday();

        if (empty($visitors)) {
            $this->json(['message' => 'No visitors found for today']);
            return;
        }

        $this->json($visitors);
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
