<?php
// public/index.php

// Load bootstrap and dependencies
require_once __DIR__ . '/../bootstrap.php';

// Config
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/migrate.php';

// Core
require_once __DIR__ . '/../core/Logger.php';
require_once __DIR__ . '/../core/Router.php';

// Controllers & Middleware
require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/UserController.php';
require_once __DIR__ . '/../src/controllers/FacultyController.php';
require_once __DIR__ . '/../src/controllers/DepartmentController.php';
require_once __DIR__ . '/../src/controllers/VisitorsController.php';
require_once __DIR__ . '/../src/middleware/AuthMiddleware.php';

// Set response headers
header("Access-Control-Allow-Origin: http://localhost:5173"); // or 5173
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");
header('Content-Type: application/json');

// Handle preflight (OPTIONS) requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Logger instance
$logger = new Logger();

// Database connection
try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit;
}

// Run migrations (optional in prod)
try {
    $migrator = new Migrate($db);
    $migrator->run();
} catch (Exception $e) {
    $logger->error('Migration failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Migration failed.']);
    exit;
}

// Controllers
$authController = new AuthController($db);
$userController = new UserController($db);
$facultyController = new FacultyController($db);
$visitorsController = new VisitorsController($db);
$departmentController = new DepartmentController($db);
$authMiddleware = new AuthMiddleware($db, $logger);

// Router
$router = new Router($logger);

// Public
$router->add('GET', '/', function () {
    echo json_encode([
        'message' => 'Welcome to SES API Server',
        'version' => '1.0.0',
        'status' => 'OK'
    ]);
});

$router->add('POST', '/api/register', [$authController, 'register']);
$router->add('POST', '/api/login', [$authController, 'login']);
$router->add('POST', '/api/visitor', [$authController, 'visitor']);
$router->add('POST', '/api/logout', [$authController, 'logout'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/me', [$authController, 'me'], [[$authMiddleware, 'Authorise']]);

$router->add('GET', '/api/users', [$userController, 'index'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/stream/users', [$userController, 'stream'], []);
$router->add('POST', '/api/users', [$userController, 'store'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/users/{id}', [$userController, 'show'], [[$authMiddleware, 'Authorise']]);
$router->add('PUT', '/api/users/{id}', [$userController, 'update'], [[$authMiddleware, 'Authorise']]);
$router->add('DELETE', '/api/users/{id}', [$userController, 'destroy'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/users/truncate', [$userController, 'truncate'], [[$authMiddleware, 'Authorise']]);

$router->add('GET', '/api/faculties', [$facultyController, 'index'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/faculties', [$facultyController, 'store'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/faculties/{id}', [$facultyController, 'show'], [[$authMiddleware, 'Authorise']]);
$router->add('PUT', '/api/faculties/{id}', [$facultyController, 'update'], [[$authMiddleware, 'Authorise']]);
$router->add('DELETE', '/api/faculties/{id}', [$facultyController, 'destroy'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/faculties/truncate', [$facultyController, 'truncate'], [[$authMiddleware, 'Authorise']]);

$router->add('GET', '/api/department', [$departmentController, 'index'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/department', [$departmentController, 'store'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/department/{id}', [$departmentController, 'show'], [[$authMiddleware, 'Authorise']]);
$router->add('PUT', '/api/department/{id}', [$departmentController, 'update'], [[$authMiddleware, 'Authorise']]);
$router->add('DELETE', '/api/department/{id}', [$departmentController, 'destroy'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/department/truncate', [$departmentController, 'truncate'], [[$authMiddleware, 'Authorise']]);


$router->add('GET', '/api/visitors', [$visitorsController, 'index'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/visitors', [$visitorsController, 'store'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/visitors/{id}', [$visitorsController, 'show'], [[$authMiddleware, 'Authorise']]);
$router->add('DELETE', '/api/visitors/{id}', [$visitorsController, 'destroy'], [[$authMiddleware, 'Authorise']]);
$router->add('POST', '/api/visitors/truncate', [$visitorsController, 'truncate'], [[$authMiddleware, 'Authorise']]);
$router->add('GET', '/api/visitors/today', [$visitorsController, 'today'], [[$authMiddleware, 'Authorise']]);


// Dispatch the request
$method = $_SERVER['REQUEST_METHOD'];
$basePath = '/ses_server/public';
$uri = str_replace($basePath, '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$uri = rtrim($uri, '/') ?: '/';

$logger->info('Incoming request', [
    'method' => $method,
    'uri' => $uri,
    'time' => date('Y-m-d H:i:s'),
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
]);

$router->dispatch($method, $uri);
