<?php
declare(strict_types=1);

function buildAuditFilterQuery(): array
{
    $q = trim((string)($_GET['q'] ?? ''));
    $module = strtolower(trim((string)($_GET['module'] ?? 'all')));
    $role = strtolower(trim((string)($_GET['role'] ?? 'all')));
    $from = trim((string)($_GET['from'] ?? ''));
    $to = trim((string)($_GET['to'] ?? ''));

    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(actor_name LIKE ? OR actor_email LIKE ? OR action LIKE ? OR entity_id LIKE ? OR description LIKE ? OR ip_address LIKE ?)';
        $like = "%{$q}%";
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    if ($module !== '' && $module !== 'all' && in_array($module, ['auth', 'inventory', 'borrowings', 'purchase_orders', 'users', 'reports', 'settings'], true)) {
        $where[] = 'module = ?';
        $params[] = $module;
    }
    if ($role !== '' && $role !== 'all' && in_array($role, ['admin', 'staff', 'faculty', 'student', 'system'], true)) {
        $where[] = 'actor_role = ?';
        $params[] = $role;
    }
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'DATE(created_at) >= ?';
        $params[] = $from;
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'DATE(created_at) <= ?';
        $params[] = $to;
    }

    return [$where, $params];
}

function handleAuditAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'audit-logs' && $method === 'GET') {
        requireAuth($pdo, ['admin']);
        [$where, $params] = buildAuditFilterQuery();
        $limit = max(20, min(500, (int)($_GET['limit'] ?? 200)));

        $sql = 'SELECT id, user_id, actor_name, actor_role, actor_email, module, action, entity_type, entity_id, description, ip_address, created_at
                FROM audit_logs';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        $statsRow = $pdo->query(
            'SELECT
                COUNT(*) AS total_events,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_events,
                SUM(CASE WHEN module = "inventory" THEN 1 ELSE 0 END) AS inventory_events,
                SUM(CASE WHEN module = "borrowings" THEN 1 ELSE 0 END) AS borrowing_events,
                SUM(CASE WHEN module = "users" THEN 1 ELSE 0 END) AS user_events,
                SUM(CASE WHEN module = "auth" THEN 1 ELSE 0 END) AS auth_events
             FROM audit_logs'
        )->fetch();

        respond([
            'ok' => true,
            'logs' => $logs,
            'stats' => [
                'total' => (int)($statsRow['total_events'] ?? 0),
                'today' => (int)($statsRow['today_events'] ?? 0),
                'inventory' => (int)($statsRow['inventory_events'] ?? 0),
                'borrowings' => (int)($statsRow['borrowing_events'] ?? 0),
                'users' => (int)($statsRow['user_events'] ?? 0),
                'auth' => (int)($statsRow['auth_events'] ?? 0),
            ],
        ]);
    }

    if ($action === 'audit-logs-csv' && $method === 'GET') {
        $admin = requireAuth($pdo, ['admin']);
        [$where, $params] = buildAuditFilterQuery();

        logAudit(
            $pdo,
            $admin,
            'reports',
            'AUDIT_EXPORT_CSV',
            'Exported Audit Trail logs to CSV.',
            'audit_logs',
            null
        );

        $sql = 'SELECT id, created_at, actor_name, actor_role, actor_email, module, action, entity_type, entity_id, description, ip_address
                FROM audit_logs';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC LIMIT 2000';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $filename = 'gso_audit_trail_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Log ID', 'Timestamp', 'Actor Name', 'Role', 'Email', 'Module', 'Action', 'Entity Type', 'Target / Ref', 'Description', 'IP Address']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $r['created_at'],
                $r['actor_name'],
                $r['actor_role'],
                $r['actor_email'] ?: '',
                $r['module'],
                $r['action'],
                $r['entity_type'] ?: '',
                $r['entity_id'] ?: '',
                $r['description'],
                $r['ip_address'] ?: '',
            ]);
        }
        fclose($out);
        exit;
    }

    return false;
}
