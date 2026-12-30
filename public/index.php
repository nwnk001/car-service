<?php
declare(strict_types=1);

// CORS — must be before any output
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require __DIR__ . '/../src/config/bootstrap.php';

use App\Core\Database;
use App\Core\Response;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProviderController;
use App\Repository\MySql\MySqlOrderRepository;
use App\Repository\MySql\MySqlProviderRepository;
use App\Service\MatchingService;
use App\Service\OrderService;

$method = $_SERVER['REQUEST_METHOD'];
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$pdo = Database::connect($_ENV);
$orderRepo       = new MySqlOrderRepository($pdo);
$orderService    = new OrderService($orderRepo, $pdo);
$orderController = new OrderController($orderService);

$providerRepo     = new MySqlProviderRepository($pdo);
$matchingService  = new MatchingService($providerRepo);
$providerController = new ProviderController($matchingService, $providerRepo);

// --- Health ---
if ($method === 'GET' && $path === '/health') {
    Response::json(['status' => 'ok'])->send();
    exit;
}

// --- Orders ---
if ($method === 'GET' && $path === '/api/orders') {
    $orderController->index()->send();
    exit;
}
if ($method === 'POST' && $path === '/api/orders') {
    $orderController->create()->send();
    exit;
}
if ($method === 'GET' && preg_match('#^/api/orders/([a-f0-9-]+)$#', $path, $m)) {
    $orderController->show($m[1])->send();
    exit;
}
if ($method === 'POST' && preg_match('#^/api/orders/([a-f0-9-]+)/accept$#', $path, $m)) {
    $orderController->accept($m[1])->send();
    exit;
}

// --- Providers ---
if ($method === 'GET' && $path === '/api/providers') {
    $providerController->index()->send();
    exit;
}
if ($method === 'GET' && $path === '/api/providers/nearby') {
    $providerController->nearby()->send();
    exit;
}

// --- Admin ---
if ($method === 'GET' && $path === '/api/admin/ledger') {
    (new AdminController($pdo))->ledger()->send();
    exit;
}

Response::json(['error' => 'Not found', 'path' => $path], 404)->send();