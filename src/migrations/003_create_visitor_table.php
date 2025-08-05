<?php
// src/migrations/003_create_visitor_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS visitors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                firstname VARCHAR(100) NOT NULL,
                lastname VARCHAR(100) NOT NULL,
                matno VARCHAR(100) NOT NULL,
                level VARCHAR(100) NOT NULL,
                department VARCHAR(100) NOT NULL,
                faculty VARCHAR(100) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS visitors");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE visitors");
    }
];
