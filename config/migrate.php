<?php
// config/migrate.php

require_once __DIR__ . '/../core/Logger.php';

class Migrate
{
    private PDO $pdo;
    private string $migrationDir;
    private Logger $logger;

    public function __construct(PDO $pdo, string $migrationDir = __DIR__ . '/../src/migrations')
    {
        $this->pdo = $pdo;
        $this->migrationDir = $migrationDir;
        $this->logger = new Logger();
        $this->ensureMigrationsTableExists();
    }

    private function ensureMigrationsTableExists(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                filename VARCHAR(255) NOT NULL UNIQUE,
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    public function run(): void
    {
        $applied = $this->getAppliedMigrations();
        $files = glob($this->migrationDir . '/*.php');

        foreach ($files as $file) {
            $filename = basename($file);

            if (in_array($filename, $applied)) {
                continue;
            }

            $migration = require $file;

            if (is_array($migration) && isset($migration['up']) && is_callable($migration['up'])) {
                $migration['up']($this->pdo);
                $this->markAsApplied($filename);
                $this->logger->info("✅ Migrated: $filename");
            } else {
                $this->logger->warning("⚠️ Skipped invalid migration format: $filename");
            }
        }
    }

    private function getAppliedMigrations(): array
    {
        $stmt = $this->pdo->query("SELECT filename FROM migrations");
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    private function markAsApplied(string $filename): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO migrations (filename) VALUES (:filename)");
        $stmt->execute(['filename' => $filename]);
    }
}
