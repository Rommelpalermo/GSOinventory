<?php
declare(strict_types=1);

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requestData(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return is_array($_POST) ? $_POST : [];
}

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('GSO_INV_SESSION');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function currentUser(PDO $pdo): ?array
{
    startAppSession();
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, employee_id, email, role, department, contact_number, status, created_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([(int)$userId]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function requireAuth(PDO $pdo, array $allowedRoles = []): array
{
    $user = currentUser($pdo);
    if (!$user) {
        respond(['ok' => false, 'message' => 'Authentication required. Please sign in.'], 401);
    }
    if ($allowedRoles && !in_array($user['role'], $allowedRoles, true)) {
        respond(['ok' => false, 'message' => 'You do not have permission to perform this action.'], 403);
    }
    return $user;
}

function createNotification(
    PDO $pdo,
    ?int $userId,
    ?string $targetRole,
    string $title,
    string $message,
    string $type = 'info'
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, target_role, title, message, type) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $targetRole, $title, $message, $type]);
}

function getAppSettings(PDO $pdo): array
{
    $rows = $pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = (string)($row['setting_value'] ?? '');
    }
    return $settings;
}

function normalizeDateTime(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return null;
    }
    $normalized = str_replace('T', ' ', $trimmed);
    $dt = date_create($normalized);
    return $dt ? $dt->format('Y-m-d H:i:s') : null;
}

function formatReadableDate(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $dt = date_create($datetime);
    return $dt ? $dt->format('M j, Y g:i A') : $datetime;
}

function getClientIp(): string
{
    $forwarded = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
    if ($forwarded !== '') {
        $parts = explode(',', $forwarded);
        return substr(trim($parts[0]), 0, 64);
    }
    return substr(trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown')), 0, 64);
}

function logAudit(
    PDO $pdo,
    ?array $actor,
    string $module,
    string $action,
    string $description,
    ?string $entityType = null,
    ?string $entityId = null
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs
             (user_id, actor_name, actor_role, actor_email, module, action, entity_type, entity_id, description, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            isset($actor['id']) ? (int)$actor['id'] : null,
            (string)($actor['name'] ?? 'Guest / System'),
            (string)($actor['role'] ?? 'system'),
            isset($actor['email']) ? (string)$actor['email'] : null,
            $module,
            strtoupper($action),
            $entityType,
            $entityId !== null ? (string)$entityId : null,
            $description,
            getClientIp(),
        ]);
    } catch (Throwable $e) {
        // Never block primary operations if audit logging encounters an unexpected error.
    }
}
