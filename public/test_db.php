<?php
declare(strict_types=1);

require __DIR__ . '/../src/config/bootstrap.php';

use App\Core\Database;

header('Content-Type: application/json');

try {
    $pdo = Database::connect($_ENV);

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $services = (int) $pdo->query('SELECT COUNT(*) FROM service_catalog')->fetchColumn();
    $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

    echo json_encode([
        'status'        => 'ok',
        'db'            => $_ENV['DB_NAME'],
        'table_count'   => count($tables),
        'tables'        => $tables,
        'services_seed' => $services,
        'admin_users'   => $admins,
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ], JSON_PRETTY_PRINT);
}