<?php
// public/index.php

require_once __DIR__ . '/../src/Database.php';

// Trigger DB connection and auto-create DB if it doesn't exist
Database::getInstance()->getConnection();

// Optional: confirmation message (remove in production)
echo "✅ Database connected successfully.";

// Stop here if you're testing connection only
exit;
