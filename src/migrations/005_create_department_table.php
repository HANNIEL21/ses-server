<?php
// src/migrations/004_create_department_table.php

return [
    'up' => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS department (
                id INT AUTO_INCREMENT PRIMARY KEY,
                faculty_id INT NOT NULL,
<<<<<<< HEAD
                department VARCHAR(100) NOT NULL,
=======
                name VARCHAR(100) NOT NULL,
>>>>>>> de57e2387d935cd83ab0a382a510e8718bacef2e
                lecturer_count INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
            )
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS department");
    },

    'truncate' => function (PDO $pdo) {
        $pdo->exec("TRUNCATE TABLE department");
    }
];
