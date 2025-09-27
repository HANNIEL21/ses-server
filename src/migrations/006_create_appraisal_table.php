<?php
// src/migrations/004_create_appraisal_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS appraisal (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
<<<<<<< HEAD
                description TEXT NULL,
                status ENUM('draft', 'active', 'closed') DEFAULT 'draft',
                criteria JSON,
=======
                year YEAR NOT NULL,
                description TEXT,
                status ENUM('draft', 'active', 'closed') DEFAULT 'draft',
>>>>>>> de57e2387d935cd83ab0a382a510e8718bacef2e
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS appraisal");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE appraisal");
    }
];
