<?php
declare(strict_types=1);

function handleUsersAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'users' && $method === 'GET') {
        requireAuth($pdo, ['admin']);
        $q = trim((string)($_GET['q'] ?? ''));
        $role = trim((string)($_GET['role'] ?? 'all'));
        $status = trim((string)($_GET['status'] ?? 'all'));

        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(name LIKE ? OR email LIKE ? OR employee_id LIKE ? OR department LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like);
        }
        if ($role !== '' && $role !== 'all' && in_array($role, ['admin', 'staff', 'faculty', 'student'], true)) {
            $where[] = 'role = ?';
            $params[] = $role;
        }
        if ($status !== '' && $status !== 'all' && in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT id, name, employee_id, email, role, department, contact_number, status, created_at
                FROM users';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY FIELD(role, "admin", "staff", "faculty", "student"), name ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        respond(['ok' => true, 'users' => $users]);
    }

    if ($action === 'users-create' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $name = trim((string)($data['name'] ?? ''));
        $employeeId = strtoupper(trim((string)($data['employeeId'] ?? '')));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $role = strtolower(trim((string)($data['role'] ?? 'staff')));
        $department = trim((string)($data['department'] ?? ''));
        $contact = trim((string)($data['contactNumber'] ?? ''));
        $password = (string)($data['password'] ?? '');

        if (
            $name === '' ||
            $employeeId === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !in_array($role, ['admin', 'staff', 'faculty', 'student'], true) ||
            strlen($password) < 8
        ) {
            respond(['ok' => false, 'message' => 'Provide valid name, ID number, email, role, and a password of at least 8 characters.'], 422);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, employee_id, email, password_hash, role, department, contact_number, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "active")'
            );
            $stmt->execute([
                $name,
                $employeeId,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $department !== '' ? $department : null,
                $contact !== '' ? $contact : null,
            ]);
            $newId = (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['ok' => false, 'message' => 'An account already uses that email address or ID number.'], 409);
            }
            throw $e;
        }

        $safeRole = htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8');
        $safeId = htmlspecialchars($employeeId, ENT_QUOTES, 'UTF-8');
        sendSystemEmail(
            $pdo,
            $email,
            $name,
            'Your GSO Equipment Inventory Account Has Been Created',
            "<p>An administrator has created a <strong>{$safeRole}</strong> account for you on the Trimex GSO Equipment Inventory System.</p>
             <p><strong>Login Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "<br />
             <strong>ID Number:</strong> {$safeId}</p>
             <p>Please sign in and update your password from Account Settings.</p>"
        );

        logAudit(
            $pdo,
            $admin,
            'users',
            'USER_CREATE',
            "Created {$role} account for {$name} ({$employeeId}, {$email}).",
            'user',
            (string)$newId
        );

        respond(['ok' => true, 'id' => $newId, 'message' => "Account for {$name} created successfully."], 201);
    }

    if ($action === 'users-update' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $employeeId = strtoupper(trim((string)($data['employeeId'] ?? '')));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $role = strtolower(trim((string)($data['role'] ?? '')));
        $department = trim((string)($data['department'] ?? ''));
        $contact = trim((string)($data['contactNumber'] ?? ''));
        $status = strtolower(trim((string)($data['status'] ?? 'active')));
        $newPassword = (string)($data['password'] ?? '');

        if (
            $id < 1 ||
            $name === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !in_array($role, ['admin', 'staff', 'faculty', 'student'], true) ||
            !in_array($status, ['active', 'inactive'], true)
        ) {
            respond(['ok' => false, 'message' => 'Invalid user details provided.'], 422);
        }

        if ($id === (int)$admin['id'] && ($role !== 'admin' || $status !== 'active')) {
            respond(['ok' => false, 'message' => 'You cannot demote or deactivate your own administrator account.'], 422);
        }

        if ($newPassword !== '' && strlen($newPassword) < 8) {
            respond(['ok' => false, 'message' => 'New password must be at least 8 characters.'], 422);
        }

        try {
            if ($newPassword !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET name = ?, employee_id = ?, email = ?, role = ?, department = ?, contact_number = ?, status = ?, password_hash = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $name,
                    $employeeId !== '' ? $employeeId : null,
                    $email,
                    $role,
                    $department !== '' ? $department : null,
                    $contact !== '' ? $contact : null,
                    $status,
                    password_hash($newPassword, PASSWORD_DEFAULT),
                    $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET name = ?, employee_id = ?, email = ?, role = ?, department = ?, contact_number = ?, status = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $name,
                    $employeeId !== '' ? $employeeId : null,
                    $email,
                    $role,
                    $department !== '' ? $department : null,
                    $contact !== '' ? $contact : null,
                    $status,
                    $id,
                ]);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['ok' => false, 'message' => 'Email or ID number is already in use by another account.'], 409);
            }
            throw $e;
        }

        logAudit(
            $pdo,
            $admin,
            'users',
            'USER_UPDATE',
            "Updated user #{$id} ({$name}, role: {$role}, status: {$status})" . ($newPassword !== '' ? ' including password reset.' : '.'),
            'user',
            (string)$id
        );

        respond(['ok' => true, 'message' => 'User account updated successfully.']);
    }

    if ($action === 'users-delete' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        if ($id < 1) {
            respond(['ok' => false, 'message' => 'Invalid user ID.'], 422);
        }
        if ($id === (int)$admin['id']) {
            respond(['ok' => false, 'message' => 'You cannot delete your own administrator account.'], 422);
        }

        $activeBorrowings = $pdo->prepare(
            'SELECT COUNT(*) FROM borrowing_requests WHERE user_id = ? AND status IN ("approved", "borrowed")'
        );
        $activeBorrowings->execute([$id]);
        if ((int)$activeBorrowings->fetchColumn() > 0) {
            respond(['ok' => false, 'message' => 'Cannot delete a user with active or unreturned borrowed items.'], 409);
        }

        $targetStmt = $pdo->prepare('SELECT name, email, role FROM users WHERE id = ? LIMIT 1');
        $targetStmt->execute([$id]);
        $targetUser = $targetStmt->fetch();

        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            respond(['ok' => false, 'message' => 'User account not found.'], 404);
        }

        logAudit(
            $pdo,
            $admin,
            'users',
            'USER_DELETE',
            "Deleted {$targetUser['role']} account {$targetUser['name']} ({$targetUser['email']}).",
            'user',
            (string)$id
        );

        respond(['ok' => true, 'message' => 'User account deleted successfully.']);
    }

    return false;
}
