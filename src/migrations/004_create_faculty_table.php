<?php
// src/migrations/004_create_faculty_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS faculty (
                id INT AUTO_INCREMENT PRIMARY KEY,
<<<<<<< HEAD
                faculty VARCHAR(100) NOT NULL,
=======
                name VARCHAR(100) NOT NULL,
>>>>>>> de57e2387d935cd83ab0a382a510e8718bacef2e
                department_count INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS faculty");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE faculty");
    }
];
