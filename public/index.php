<?php
declare(strict_types=1);

require __DIR__ . '/../src/config/bootstrap.php';

use App\Core\Database;
use App\Core\Response;
use App\Http\Controllers\OrderController;
use App\Repository\MySql\MySqlOrderRepository;
use App\Service\OrderService;

$method = $_SERVER['REQUEST_METHOD'];
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$pdo = Database::connect($_ENV);
$orderRepo = new MySqlOrderRepository($pdo);
$orderService = new OrderService($orderRepo, $pdo);
$orderController = new OrderController($orderService);

// POST /api/orders
if ($method === 'POST' && $path === '/api/orders') {
    $orderController->create()->send();
    exit;
}

// GET /api/orders/{id}
if ($method === 'GET' && preg_match('#^/api/orders/([a-f0-9-]+)$#', $path, $m)) {
    $orderController->show($m[1])->send();
    exit;
}

// POST /api/orders/{id}/accept
if ($method === 'POST' && preg_match('#^/api/orders/([a-f0-9-]+)/accept$#', $path, $m)) {
    $orderController->accept($m[1])->send();
    exit;
}

// GET /health
if ($method === 'GET' && $path === '/health') {
    Response::json(['status' => 'ok'])->send();
    exit;
}

Response::json(['error' => 'Not found', 'path' => $path], 404)->send();