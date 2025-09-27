<?php
// src/migrations/001_create_user_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                firstname VARCHAR(100) NOT NULL,
                lastname VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
<<<<<<< HEAD
                role ENUM('SUPER ADMIN', 'ADMIN', 'LECTURER') NOT NULL DEFAULT 'SUPER ADMIN',
=======
                role ENUM('super admin', 'admin') NOT NULL DEFAULT 'super admin',
>>>>>>> de57e2387d935cd83ab0a382a510e8718bacef2e
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS users");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE users");
    }
];
