<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/database.php';
require_once __DIR__ . '/backend/mailer.php';
require_once __DIR__ . '/backend/handlers/auth.php';
require_once __DIR__ . '/backend/handlers/users.php';
require_once __DIR__ . '/backend/handlers/items.php';
require_once __DIR__ . '/backend/handlers/borrowings.php';
require_once __DIR__ . '/backend/handlers/reports.php';
require_once __DIR__ . '/backend/handlers/notifications.php';
require_once __DIR__ . '/backend/handlers/audit.php';
require_once __DIR__ . '/backend/handlers/purchase_orders.php';

$config = require __DIR__ . '/backend/config.php';

try {
    $pdo = getDatabase($config);
    $action = trim((string)($_GET['action'] ?? 'health'));
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($action === 'health' && $method === 'GET') {
        respond([
            'ok' => true,
            'app' => $config['app_name'],
            'institution' => $config['institution'],
            'database' => $config['db']['name'],
        ]);
    }

    if (handleAuthAction($pdo, $action, $method)) {
        exit;
    }
    if (handleUsersAction($pdo, $action, $method)) {
        exit;
    }
    if (handleItemsAction($pdo, $action, $method)) {
        exit;
    }
    if (handleBorrowingsAction($pdo, $action, $method)) {
        exit;
    }
    if (handleReportsAction($pdo, $action, $method)) {
        exit;
    }
    if (handleNotificationsAction($pdo, $action, $method)) {
        exit;
    }
    if (handleAuditAction($pdo, $action, $method)) {
        exit;
    }
    if (handlePurchaseOrdersAction($pdo, $action, $method)) {
        exit;
    }

    respond(['ok' => false, 'message' => "Unsupported endpoint: {$method} {$action}"], 404);
} catch (PDOException $e) {
    respond(['ok' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    respond(['ok' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
