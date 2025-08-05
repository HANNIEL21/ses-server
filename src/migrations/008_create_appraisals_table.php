<?php
// src/migrations/008_create_appraisals_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS appraisals (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user JSON NOT NULL,   
                lecturer JSON NOT NULL,
                data JSON NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS appraisals");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE appraisals");
    }
];
