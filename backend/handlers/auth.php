<?php
declare(strict_types=1);

function handleAuthAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'me' && $method === 'GET') {
        $user = currentUser($pdo);
        respond(['ok' => true, 'user' => $user]);
    }

    if ($action === 'login' && $method === 'POST') {
        $data = requestData();
        $identity = strtolower(trim((string)($data['identity'] ?? '')));
        $password = (string)($data['password'] ?? '');

        if ($identity === '' || $password === '') {
            respond(['ok' => false, 'message' => 'Enter your email or ID number and password.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT id, name, employee_id, email, password_hash, role, department, contact_number, status, created_at
             FROM users
             WHERE LOWER(email) = ? OR LOWER(employee_id) = ?
             LIMIT 1'
        );
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            logAudit(
                $pdo,
                ['name' => $identity, 'role' => 'system', 'email' => $identity],
                'auth',
                'LOGIN_FAILED',
                "Failed sign-in attempt for identity '{$identity}'.",
                'user',
                $identity
            );
            respond(['ok' => false, 'message' => 'Invalid email/ID number or password.'], 401);
        }
        if ($user['status'] !== 'active') {
            respond(['ok' => false, 'message' => 'This account is inactive. Please contact the GSO Administrator.'], 403);
        }

        startAppSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        unset($user['password_hash']);

        logAudit(
            $pdo,
            $user,
            'auth',
            'LOGIN',
            "{$user['name']} ({$user['role']}) signed in.",
            'user',
            (string)$user['id']
        );

        respond(['ok' => true, 'user' => $user]);
    }

    if ($action === 'register' && $method === 'POST') {
        $data = requestData();
        $name = trim((string)($data['name'] ?? ''));
        $idNumber = strtoupper(trim((string)($data['employeeId'] ?? '')));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $role = strtolower(trim((string)($data['role'] ?? 'student')));
        $department = trim((string)($data['department'] ?? ''));
        $contact = trim((string)($data['contactNumber'] ?? ''));
        $password = (string)($data['password'] ?? '');

        if (!in_array($role, ['student', 'faculty'], true)) {
            $role = 'student';
        }
        if ($name === '' || $idNumber === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $department === '' || strlen($password) < 8) {
            respond(['ok' => false, 'message' => 'Please complete all required fields. Password must be at least 8 characters.'], 422);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, employee_id, email, password_hash, role, department, contact_number, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "active")'
            );
            $stmt->execute([
                $name,
                $idNumber,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $department,
                $contact ?: null,
            ]);
            $newId = (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['ok' => false, 'message' => 'An account with that email or Student/Faculty ID already exists.'], 409);
            }
            throw $e;
        }

        startAppSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $newId;

        $roleLabel = ucfirst($role);
        $safeId = htmlspecialchars($idNumber, ENT_QUOTES, 'UTF-8');
        $safeDept = htmlspecialchars($department, ENT_QUOTES, 'UTF-8');
        sendSystemEmail(
            $pdo,
            $email,
            $name,
            'Welcome to Trimex GSO Equipment Inventory System',
            "<p>Your <strong>{$roleLabel}</strong> account has been successfully registered on the Trimex Colleges Inc. General Services Office Equipment Inventory System.</p>
             <p><strong>ID Number:</strong> {$safeId}<br /><strong>Department / Program:</strong> {$safeDept}</p>
             <p>You can now browse available equipment, submit borrowing requests, and track your return schedules online.</p>"
        );

        createNotification(
            $pdo,
            null,
            'admin',
            'New Borrower Registered',
            "{$name} ({$roleLabel}, {$idNumber}) registered an account.",
            'info'
        );
        createNotification(
            $pdo,
            $newId,
            null,
            'Welcome to GSO Equipment System',
            'Your account is active. You may now browse equipment and request items to borrow.',
            'success'
        );

        $user = currentUser($pdo);
        logAudit(
            $pdo,
            $user,
            'auth',
            'REGISTER',
            "Registered new {$role} account for {$name} ({$idNumber}, {$email}).",
            'user',
            (string)$newId
        );
        respond(['ok' => true, 'user' => $user, 'message' => 'Account registered successfully!'], 201);
    }

    if ($action === 'logout' && $method === 'POST') {
        $actor = currentUser($pdo);
        if ($actor) {
            logAudit(
                $pdo,
                $actor,
                'auth',
                'LOGOUT',
                "{$actor['name']} signed out.",
                'user',
                (string)$actor['id']
            );
        }
        startAppSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        respond(['ok' => true]);
    }

    if ($action === 'update-profile' && $method === 'POST') {
        $user = requireAuth($pdo);
        $data = requestData();
        $name = trim((string)($data['name'] ?? $user['name']));
        $idNumber = strtoupper(trim((string)($data['employeeId'] ?? ($user['employee_id'] ?? ''))));
        $department = trim((string)($data['department'] ?? ''));
        $contact = trim((string)($data['contactNumber'] ?? ''));

        if ($name === '') {
            respond(['ok' => false, 'message' => 'Full name is required.'], 422);
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE users SET name = ?, employee_id = ?, department = ?, contact_number = ? WHERE id = ?'
            );
            $stmt->execute([
                $name,
                $idNumber !== '' ? $idNumber : null,
                $department !== '' ? $department : null,
                $contact !== '' ? $contact : null,
                (int)$user['id'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['ok' => false, 'message' => 'That ID number is already assigned to another account.'], 409);
            }
            throw $e;
        }

        $updatedUser = currentUser($pdo);
        logAudit(
            $pdo,
            $updatedUser,
            'auth',
            'PROFILE_UPDATE',
            "Updated account profile details for {$name}.",
            'user',
            (string)$user['id']
        );
        respond(['ok' => true, 'user' => $updatedUser, 'message' => 'Profile updated successfully.']);
    }

    if ($action === 'change-password' && $method === 'POST') {
        $user = requireAuth($pdo);
        $data = requestData();
        $currentPassword = (string)($data['currentPassword'] ?? '');
        $newPassword = (string)($data['newPassword'] ?? '');

        if (strlen($newPassword) < 8) {
            respond(['ok' => false, 'message' => 'New password must be at least 8 characters.'], 422);
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            respond(['ok' => false, 'message' => 'Current password is incorrect.'], 422);
        }

        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$user['id']]);

        logAudit(
            $pdo,
            $user,
            'auth',
            'PASSWORD_CHANGE',
            "{$user['name']} changed their account password.",
            'user',
            (string)$user['id']
        );

        respond(['ok' => true, 'message' => 'Password changed successfully.']);
    }

    return false;
}
