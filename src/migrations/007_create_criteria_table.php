<?php
// src/migrations/007_create_appraisal_criteria_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS criteria (
                id INT AUTO_INCREMENT PRIMARY KEY,
                appraisal_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                percentage FLOAT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (appraisal_id) REFERENCES appraisal(id) ON DELETE CASCADE
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS appraisal_criteria");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE appraisal_criteria");
    }
];
