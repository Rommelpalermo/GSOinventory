<?php
declare(strict_types=1);

function handleNotificationsAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'notifications' && $method === 'GET') {
        $user = requireAuth($pdo);
        $stmt = $pdo->prepare(
            'SELECT id, title, message, type, is_read, created_at
             FROM notifications
             WHERE user_id = ? OR (user_id IS NULL AND target_role = ?)
             ORDER BY created_at DESC
             LIMIT 60'
        );
        $stmt->execute([(int)$user['id'], $user['role']]);
        $rows = $stmt->fetchAll();

        $unreadCount = 0;
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['is_read'] = (int)$row['is_read'] === 1;
            if (!$row['is_read']) {
                $unreadCount++;
            }
        }
        unset($row);

        respond(['ok' => true, 'notifications' => $rows, 'unreadCount' => $unreadCount]);
    }

    if ($action === 'notifications-read' && $method === 'POST') {
        $user = requireAuth($pdo);
        $data = requestData();
        $id = isset($data['id']) ? (int)$data['id'] : 0;

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE notifications SET is_read = 1
                 WHERE id = ? AND (user_id = ? OR (user_id IS NULL AND target_role = ?))'
            );
            $stmt->execute([$id, (int)$user['id'], $user['role']]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE notifications SET is_read = 1
                 WHERE user_id = ? OR (user_id IS NULL AND target_role = ?)'
            );
            $stmt->execute([(int)$user['id'], $user['role']]);
        }

        respond(['ok' => true]);
    }

    if ($action === 'email-logs' && $method === 'GET') {
        requireAuth($pdo, ['admin']);
        $rows = $pdo->query(
            'SELECT id, recipient_email, recipient_name, subject, body_html, delivery_method, status, error_message, created_at
             FROM email_logs
             ORDER BY id DESC
             LIMIT 100'
        )->fetchAll();
        respond(['ok' => true, 'logs' => $rows]);
    }

    if ($action === 'smtp-settings' && $method === 'GET') {
        requireAuth($pdo, ['admin']);
        $settings = getAppSettings($pdo);
        respond([
            'ok' => true,
            'settings' => [
                'smtp_enabled' => ($settings['smtp_enabled'] ?? '0') === '1',
                'smtp_host' => $settings['smtp_host'] ?? '',
                'smtp_port' => (int)($settings['smtp_port'] ?? 587),
                'smtp_encryption' => $settings['smtp_encryption'] ?? 'tls',
                'smtp_username' => $settings['smtp_username'] ?? '',
                'has_password' => ($settings['smtp_password'] ?? '') !== '',
                'smtp_from_email' => $settings['smtp_from_email'] ?? 'no-reply@trimex.edu.ph',
                'smtp_from_name' => $settings['smtp_from_name'] ?? 'Trimex GSO Equipment Inventory',
            ],
        ]);
    }

    if ($action === 'smtp-settings' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();

        $pairs = [
            'smtp_enabled' => !empty($data['smtp_enabled']) ? '1' : '0',
            'smtp_host' => trim((string)($data['smtp_host'] ?? '')),
            'smtp_port' => (string)max(1, (int)($data['smtp_port'] ?? 587)),
            'smtp_encryption' => in_array(($data['smtp_encryption'] ?? 'tls'), ['tls', 'ssl', 'none'], true) ? $data['smtp_encryption'] : 'tls',
            'smtp_username' => trim((string)($data['smtp_username'] ?? '')),
            'smtp_from_email' => trim((string)($data['smtp_from_email'] ?? 'no-reply@trimex.edu.ph')),
            'smtp_from_name' => trim((string)($data['smtp_from_name'] ?? 'Trimex GSO Equipment Inventory')),
        ];
        if (isset($data['smtp_password']) && (string)$data['smtp_password'] !== '') {
            $pairs['smtp_password'] = (string)$data['smtp_password'];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($pairs as $k => $v) {
            $stmt->execute([$k, $v]);
        }

        logAudit(
            $pdo,
            $admin,
            'settings',
            'SMTP_UPDATE',
            'Updated SMTP mail configuration (enabled: ' . ($pairs['smtp_enabled'] === '1' ? 'yes' : 'no') . ', host: ' . ($pairs['smtp_host'] ?: 'none') . ').',
            'smtp',
            null
        );

        respond(['ok' => true, 'message' => 'SMTP settings saved successfully.']);
    }

    if ($action === 'smtp-test' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $recipient = strtolower(trim((string)($data['email'] ?? $admin['email'])));
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            respond(['ok' => false, 'message' => 'Enter a valid recipient email address.'], 422);
        }

        $result = sendSystemEmail(
            $pdo,
            $recipient,
            $admin['name'],
            'Test Email — Trimex GSO Equipment Inventory System',
            '<p>This is a test notification confirming that the Trimex Colleges Inc. GSO Equipment Inventory System email notification service is working properly.</p>
             <p><strong>Timestamp:</strong> ' . date('M j, Y g:i:s A') . '</p>'
        );

        $msg = match ($result['status']) {
            'sent' => "Test email sent via SMTP to {$recipient}.",
            'logged' => "SMTP is currently disabled; test email recorded in Email Logs for {$recipient}.",
            default => "SMTP send failed ({$result['error']}); recorded in Email Logs.",
        };

        logAudit(
            $pdo,
            $admin,
            'settings',
            'SMTP_TEST',
            "Sent test email to {$recipient} (status: {$result['status']}).",
            'smtp',
            $recipient
        );

        respond([
            'ok' => $result['status'] !== 'failed',
            'result' => $result,
            'message' => $msg,
        ], $result['status'] === 'failed' ? 502 : 200);
    }

    return false;
}
