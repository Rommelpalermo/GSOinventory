<?php
declare(strict_types=1);

function enrichBorrowingRow(array $row): array
{
    $now = time();
    $dueTs = strtotime((string)$row['return_at']);
    $row['is_overdue'] = ($row['status'] === 'borrowed' && $dueTs !== false && $dueTs < $now);
    $row['quantity'] = (int)$row['quantity'];
    $row['id'] = (int)$row['id'];
    return $row;
}

function handleBorrowingsAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'dashboard' && $method === 'GET') {
        $user = requireAuth($pdo);
        $isManager = in_array($user['role'], ['admin', 'staff'], true);

        $invStats = $pdo->query(
            'SELECT
                COUNT(*) AS total_items,
                COALESCE(SUM(CASE WHEN is_obsolete = 0 THEN quantity_available ELSE 0 END), 0) AS available_units,
                COALESCE(SUM(CASE WHEN is_obsolete = 0 THEN quantity_total ELSE 0 END), 0) AS total_units,
                COALESCE(SUM(quantity_out), 0) AS borrowed_units,
                SUM(CASE WHEN is_obsolete = 0 AND reorder_level > 0 AND quantity_available <= reorder_level THEN 1 ELSE 0 END) AS low_stock_count,
                SUM(CASE WHEN is_obsolete = 1 THEN 1 ELSE 0 END) AS obsolete_count
             FROM inventory_items'
        )->fetch();

        if ($isManager) {
            $bStats = $pdo->query(
                'SELECT
                    SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN status IN ("approved", "borrowed") THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN status = "borrowed" AND return_at < NOW() THEN 1 ELSE 0 END) AS overdue_count,
                    SUM(CASE WHEN status = "returned" THEN 1 ELSE 0 END) AS returned_count
                 FROM borrowing_requests'
            )->fetch();

            $recentBorrowings = $pdo->query(
                'SELECT * FROM borrowing_requests ORDER BY created_at DESC LIMIT 6'
            )->fetchAll();

            $lowStockItems = $pdo->query(
                'SELECT id, item_name, item_code, location_name, quantity_available, reorder_level, quantity_total
                 FROM inventory_items
                 WHERE is_obsolete = 0 AND reorder_level > 0 AND quantity_available <= reorder_level
                 ORDER BY quantity_available ASC LIMIT 6'
            )->fetchAll();

            $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        } else {
            $stmt = $pdo->prepare(
                'SELECT
                    SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN status IN ("approved", "borrowed") THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN status = "borrowed" AND return_at < NOW() THEN 1 ELSE 0 END) AS overdue_count,
                    SUM(CASE WHEN status = "returned" THEN 1 ELSE 0 END) AS returned_count
                 FROM borrowing_requests
                 WHERE user_id = ? OR LOWER(borrower_email) = LOWER(?)'
            );
            $stmt->execute([(int)$user['id'], $user['email']]);
            $bStats = $stmt->fetch();

            $recStmt = $pdo->prepare(
                'SELECT * FROM borrowing_requests
                 WHERE user_id = ? OR LOWER(borrower_email) = LOWER(?)
                 ORDER BY created_at DESC LIMIT 6'
            );
            $recStmt->execute([(int)$user['id'], $user['email']]);
            $recentBorrowings = $recStmt->fetchAll();
            $lowStockItems = [];
            $userCount = 0;
        }

        $recentBorrowings = array_map('enrichBorrowingRow', $recentBorrowings);

        respond([
            'ok' => true,
            'stats' => [
                'totalItems' => (int)($invStats['total_items'] ?? 0),
                'availableUnits' => (int)($invStats['available_units'] ?? 0),
                'totalUnits' => (int)($invStats['total_units'] ?? 0),
                'borrowedUnits' => (int)($invStats['borrowed_units'] ?? 0),
                'lowStockCount' => (int)($invStats['low_stock_count'] ?? 0),
                'obsoleteCount' => (int)($invStats['obsolete_count'] ?? 0),
                'pendingCount' => (int)($bStats['pending_count'] ?? 0),
                'activeCount' => (int)($bStats['active_count'] ?? 0),
                'overdueCount' => (int)($bStats['overdue_count'] ?? 0),
                'returnedCount' => (int)($bStats['returned_count'] ?? 0),
                'userCount' => $userCount,
            ],
            'recentBorrowings' => $recentBorrowings,
            'lowStockItems' => $lowStockItems,
        ]);
    }

    if ($action === 'borrowings' && $method === 'GET') {
        $user = requireAuth($pdo);
        $isManager = in_array($user['role'], ['admin', 'staff'], true);
        $scope = trim((string)($_GET['scope'] ?? ($isManager ? 'all' : 'mine')));
        $status = trim((string)($_GET['status'] ?? 'all'));
        $q = trim((string)($_GET['q'] ?? ''));

        $where = [];
        $params = [];

        if (!$isManager || $scope === 'mine') {
            $where[] = '(user_id = ? OR LOWER(borrower_email) = LOWER(?))';
            $params[] = (int)$user['id'];
            $params[] = $user['email'];
        }

        if ($status === 'overdue') {
            $where[] = '(status = "borrowed" AND return_at < NOW())';
        } elseif ($status === 'active') {
            $where[] = 'status IN ("approved", "borrowed")';
        } elseif ($status !== '' && $status !== 'all' && in_array($status, ['pending', 'approved', 'borrowed', 'returned', 'rejected', 'cancelled'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        if ($q !== '') {
            $where[] = '(reference_code LIKE ? OR item_name LIKE ? OR item_code LIKE ? OR borrower_name LIKE ? OR borrower_email LIKE ? OR purpose LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT * FROM borrowing_requests';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY FIELD(status, "borrowed", "approved", "pending", "returned", "rejected", "cancelled"), created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = array_map('enrichBorrowingRow', $stmt->fetchAll());

        respond(['ok' => true, 'borrowings' => $rows]);
    }

    if ($action === 'borrowings-create' && $method === 'POST') {
        $user = requireAuth($pdo);
        $data = requestData();

        $itemId = (int)($data['itemId'] ?? 0);
        $quantity = (int)($data['quantity'] ?? 1);
        $purpose = trim((string)($data['purpose'] ?? ''));
        $borrowAt = normalizeDateTime((string)($data['borrowAt'] ?? ''));
        $returnAt = normalizeDateTime((string)($data['returnAt'] ?? ''));
        $borrowerEmail = strtolower(trim((string)($data['borrowerEmail'] ?? $user['email'])));
        $borrowerName = trim((string)($data['borrowerName'] ?? $user['name']));

        if ($itemId < 1 || $quantity < 1 || $purpose === '' || !$borrowAt || !$returnAt || !filter_var($borrowerEmail, FILTER_VALIDATE_EMAIL)) {
            respond(['ok' => false, 'message' => 'Please complete all borrowing request fields with valid dates and email.'], 422);
        }
        if (strtotime($returnAt) <= strtotime($borrowAt)) {
            respond(['ok' => false, 'message' => 'Expected return date must be after the borrow date.'], 422);
        }

        $itemStmt = $pdo->prepare('SELECT * FROM inventory_items WHERE id = ? LIMIT 1');
        $itemStmt->execute([$itemId]);
        $item = $itemStmt->fetch();

        if (!$item) {
            respond(['ok' => false, 'message' => 'Selected equipment item was not found.'], 404);
        }
        if ((int)$item['is_obsolete'] === 1) {
            respond(['ok' => false, 'message' => 'Obsolete equipment cannot be borrowed.'], 422);
        }
        if ($quantity > (int)$item['quantity_available']) {
            respond(['ok' => false, 'message' => "Only {$item['quantity_available']} unit(s) of {$item['item_name']} are currently available."], 422);
        }

        $refCode = 'BRW-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $insert = $pdo->prepare(
            'INSERT INTO borrowing_requests
             (reference_code, user_id, borrower_name, borrower_role, borrower_email, item_id, item_name, item_code, quantity, purpose, borrow_at, return_at, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $insert->execute([
            $refCode,
            (int)$user['id'],
            $borrowerName ?: $user['name'],
            $user['role'],
            $borrowerEmail,
            (int)$item['id'],
            $item['item_name'],
            $item['item_code'],
            $quantity,
            $purpose,
            $borrowAt,
            $returnAt,
        ]);
        $newId = (int)$pdo->lastInsertId();

        $safeItem = htmlspecialchars($item['item_name'], ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($item['item_code'], ENT_QUOTES, 'UTF-8');
        $safeRef = htmlspecialchars($refCode, ENT_QUOTES, 'UTF-8');
        $emailResult = sendSystemEmail(
            $pdo,
            $borrowerEmail,
            $borrowerName ?: $user['name'],
            "Borrowing Request Submitted ({$refCode})",
            "<p>Your borrowing request has been received and is currently <strong>pending GSO approval</strong>.</p>
             <p><strong>Reference:</strong> {$safeRef}<br />
             <strong>Equipment:</strong> {$safeItem} ({$safeCode})<br />
             <strong>Quantity:</strong> {$quantity}<br />
             <strong>Borrow Schedule:</strong> " . formatReadableDate($borrowAt) . "<br />
             <strong>Expected Return:</strong> " . formatReadableDate($returnAt) . "</p>
             <p>You will receive another email notification once your request is approved or updated.</p>"
        );

        createNotification(
            $pdo,
            (int)$user['id'],
            null,
            'Borrowing Request Submitted',
            "Request {$refCode} for {$quantity}x {$item['item_name']} is pending approval.",
            'info'
        );
        createNotification(
            $pdo,
            null,
            'admin',
            'New Borrowing Request',
            "{$user['name']} requested {$quantity}x {$item['item_name']} ({$refCode}).",
            'info'
        );
        createNotification(
            $pdo,
            null,
            'staff',
            'New Borrowing Request',
            "{$user['name']} requested {$quantity}x {$item['item_name']} ({$refCode}).",
            'info'
        );

        logAudit(
            $pdo,
            $user,
            'borrowings',
            'BORROW_REQUEST',
            "Submitted borrowing request {$refCode} for {$quantity}x {$item['item_name']} ({$item['item_code']}).",
            'borrowing',
            $refCode
        );

        respond([
            'ok' => true,
            'id' => $newId,
            'referenceCode' => $refCode,
            'emailStatus' => $emailResult['status'],
            'message' => "Borrowing request {$refCode} submitted and email notification recorded.",
        ], 201);
    }

    if ($action === 'borrowings-approve' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);
        $releaseNow = (bool)($data['releaseNow'] ?? true);
        $remarks = trim((string)($data['remarks'] ?? ''));

        $pdo->beginTransaction();
        try {
            $reqStmt = $pdo->prepare('SELECT * FROM borrowing_requests WHERE id = ? FOR UPDATE');
            $reqStmt->execute([$id]);
            $req = $reqStmt->fetch();
            if (!$req) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Borrowing request not found.'], 404);
            }
            if ($req['status'] !== 'pending') {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Only pending requests can be approved.'], 409);
            }

            if ($req['item_id']) {
                $itemStmt = $pdo->prepare('SELECT * FROM inventory_items WHERE id = ? FOR UPDATE');
                $itemStmt->execute([(int)$req['item_id']]);
                $item = $itemStmt->fetch();
                if (!$item || (int)$item['is_obsolete'] === 1) {
                    $pdo->rollBack();
                    respond(['ok' => false, 'message' => 'Item is unavailable or marked obsolete.'], 409);
                }
                if ((int)$item['quantity_available'] < (int)$req['quantity']) {
                    $pdo->rollBack();
                    respond(['ok' => false, 'message' => "Insufficient available stock ({$item['quantity_available']} left)."], 409);
                }

                $updItem = $pdo->prepare(
                    'UPDATE inventory_items
                     SET quantity_available = quantity_available - ?, quantity_out = quantity_out + ?
                     WHERE id = ?'
                );
                $updItem->execute([(int)$req['quantity'], (int)$req['quantity'], (int)$item['id']]);
            }

            $newStatus = $releaseNow ? 'borrowed' : 'approved';
            $updReq = $pdo->prepare(
                'UPDATE borrowing_requests SET status = ?, admin_remarks = ?, approved_by = ? WHERE id = ?'
            );
            $updReq->execute([$newStatus, $remarks !== '' ? $remarks : null, (int)$actor['id'], $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $ref = $req['reference_code'] ?: ('#' . $req['id']);
        $safeItem = htmlspecialchars($req['item_name'], ENT_QUOTES, 'UTF-8');
        $statusLabel = $releaseNow ? 'Approved & Released (Borrowed)' : 'Approved for Pickup';
        $remarksHtml = $remarks !== '' ? '<p><strong>GSO Remarks:</strong> ' . htmlspecialchars($remarks, ENT_QUOTES, 'UTF-8') . '</p>' : '';

        sendSystemEmail(
            $pdo,
            $req['borrower_email'],
            $req['borrower_name'],
            "Borrowing Request {$statusLabel} ({$ref})",
            "<p>Your borrowing request <strong>{$ref}</strong> has been <strong>{$statusLabel}</strong>.</p>
             <p><strong>Equipment:</strong> {$safeItem} ({$req['item_code']})<br />
             <strong>Quantity:</strong> {$req['quantity']}<br />
             <strong>Expected Return:</strong> " . formatReadableDate($req['return_at']) . "</p>
             {$remarksHtml}
             <p>Please return the equipment on or before the due date in good condition.</p>"
        );

        if ($req['user_id']) {
            createNotification(
                $pdo,
                (int)$req['user_id'],
                null,
                "Request {$statusLabel}",
                "Your request {$ref} for {$req['item_name']} is now {$statusLabel}. Due: " . formatReadableDate($req['return_at']),
                'success'
            );
        }

        logAudit(
            $pdo,
            $actor,
            'borrowings',
            $releaseNow ? 'BORROW_RELEASE' : 'BORROW_APPROVE',
            "{$statusLabel} request {$ref} ({$req['quantity']}x {$req['item_name']}) for {$req['borrower_name']}.",
            'borrowing',
            (string)$ref
        );

        respond(['ok' => true, 'message' => "Request {$ref} marked as {$statusLabel}."]);
    }

    if ($action === 'borrowings-release' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM borrowing_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $req = $stmt->fetch();
        if (!$req) {
            respond(['ok' => false, 'message' => 'Borrowing request not found.'], 404);
        }
        if ($req['status'] !== 'approved') {
            respond(['ok' => false, 'message' => 'Only approved requests can be marked as released/borrowed.'], 409);
        }

        $upd = $pdo->prepare('UPDATE borrowing_requests SET status = "borrowed", approved_by = ? WHERE id = ?');
        $upd->execute([(int)$actor['id'], $id]);

        $ref = $req['reference_code'] ?: ('#' . $req['id']);
        sendSystemEmail(
            $pdo,
            $req['borrower_email'],
            $req['borrower_name'],
            "Equipment Released ({$ref})",
            "<p>The equipment for request <strong>{$ref}</strong> (<strong>" . htmlspecialchars($req['item_name'], ENT_QUOTES, 'UTF-8') . "</strong>, Qty: {$req['quantity']}) has been released to you.</p>
             <p><strong>Due Date:</strong> " . formatReadableDate($req['return_at']) . "</p>"
        );

        if ($req['user_id']) {
            createNotification($pdo, (int)$req['user_id'], null, 'Equipment Released', "Equipment for {$ref} ({$req['item_name']}) is now marked as borrowed.", 'info');
        }

        logAudit(
            $pdo,
            $actor,
            'borrowings',
            'BORROW_RELEASE',
            "Released equipment for request {$ref} ({$req['quantity']}x {$req['item_name']}) to {$req['borrower_name']}.",
            'borrowing',
            (string)$ref
        );

        respond(['ok' => true, 'message' => "Request {$ref} released and marked as borrowed."]);
    }

    if ($action === 'borrowings-return' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);
        $returnCondition = trim((string)($data['returnCondition'] ?? 'good'));
        $remarks = trim((string)($data['remarks'] ?? ''));

        $pdo->beginTransaction();
        try {
            $reqStmt = $pdo->prepare('SELECT * FROM borrowing_requests WHERE id = ? FOR UPDATE');
            $reqStmt->execute([$id]);
            $req = $reqStmt->fetch();
            if (!$req) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Borrowing record not found.'], 404);
            }
            if (!in_array($req['status'], ['approved', 'borrowed'], true)) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Only active approved or borrowed items can be marked returned.'], 409);
            }

            if ($req['item_id']) {
                $updItem = $pdo->prepare(
                    'UPDATE inventory_items
                     SET quantity_available = LEAST(quantity_total, quantity_available + ?),
                         quantity_out = GREATEST(0, quantity_out - ?)
                     WHERE id = ?'
                );
                $updItem->execute([(int)$req['quantity'], (int)$req['quantity'], (int)$req['item_id']]);
            }

            $updReq = $pdo->prepare(
                'UPDATE borrowing_requests
                 SET status = "returned", actual_return_at = NOW(), return_condition = ?, admin_remarks = COALESCE(?, admin_remarks)
                 WHERE id = ?'
            );
            $updReq->execute([$returnCondition ?: 'good', $remarks !== '' ? $remarks : null, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $ref = $req['reference_code'] ?: ('#' . $req['id']);
        $safeItem = htmlspecialchars($req['item_name'], ENT_QUOTES, 'UTF-8');
        $safeCond = htmlspecialchars(ucfirst($returnCondition), ENT_QUOTES, 'UTF-8');
        sendSystemEmail(
            $pdo,
            $req['borrower_email'],
            $req['borrower_name'],
            "Equipment Return Confirmed ({$ref})",
            "<p>Thank you! Your borrowed item under request <strong>{$ref}</strong> has been marked as <strong>Returned</strong>.</p>
             <p><strong>Equipment:</strong> {$safeItem} ({$req['item_code']})<br />
             <strong>Quantity Returned:</strong> {$req['quantity']}<br />
             <strong>Return Condition:</strong> {$safeCond}<br />
             <strong>Returned At:</strong> " . date('M j, Y g:i A') . "</p>"
        );

        if ($req['user_id']) {
            createNotification($pdo, (int)$req['user_id'], null, 'Item Returned', "Your return of {$req['item_name']} ({$ref}) has been recorded.", 'success');
        }

        logAudit(
            $pdo,
            $actor,
            'borrowings',
            'BORROW_RETURN',
            "Recorded return for {$ref} ({$req['quantity']}x {$req['item_name']}) from {$req['borrower_name']} — condition: {$returnCondition}.",
            'borrowing',
            (string)$ref
        );

        respond(['ok' => true, 'message' => "Item for {$ref} marked as returned and stock restored."]);
    }

    if ($action === 'borrowings-reject' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);
        $remarks = trim((string)($data['remarks'] ?? 'Request could not be accommodated at this time.'));

        $stmt = $pdo->prepare('SELECT * FROM borrowing_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $req = $stmt->fetch();
        if (!$req) {
            respond(['ok' => false, 'message' => 'Borrowing request not found.'], 404);
        }
        if ($req['status'] !== 'pending') {
            respond(['ok' => false, 'message' => 'Only pending requests can be rejected.'], 409);
        }

        $upd = $pdo->prepare('UPDATE borrowing_requests SET status = "rejected", admin_remarks = ?, approved_by = ? WHERE id = ?');
        $upd->execute([$remarks, (int)$actor['id'], $id]);

        $ref = $req['reference_code'] ?: ('#' . $req['id']);
        sendSystemEmail(
            $pdo,
            $req['borrower_email'],
            $req['borrower_name'],
            "Borrowing Request Declined ({$ref})",
            "<p>Your borrowing request <strong>{$ref}</strong> for <strong>" . htmlspecialchars($req['item_name'], ENT_QUOTES, 'UTF-8') . "</strong> was declined.</p>
             <p><strong>Reason / Remarks:</strong> " . htmlspecialchars($remarks, ENT_QUOTES, 'UTF-8') . "</p>"
        );

        if ($req['user_id']) {
            createNotification($pdo, (int)$req['user_id'], null, 'Request Declined', "Request {$ref} for {$req['item_name']} was declined: {$remarks}", 'danger');
        }

        logAudit(
            $pdo,
            $actor,
            'borrowings',
            'BORROW_REJECT',
            "Declined borrowing request {$ref} ({$req['item_name']}) for {$req['borrower_name']}: {$remarks}",
            'borrowing',
            (string)$ref
        );

        respond(['ok' => true, 'message' => "Request {$ref} rejected and borrower notified."]);
    }

    if ($action === 'borrowings-cancel' && $method === 'POST') {
        $user = requireAuth($pdo);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM borrowing_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $req = $stmt->fetch();
        if (!$req) {
            respond(['ok' => false, 'message' => 'Borrowing request not found.'], 404);
        }

        $isOwner = (int)$req['user_id'] === (int)$user['id'] || strtolower($req['borrower_email']) === strtolower($user['email']);
        if (!$isOwner && !in_array($user['role'], ['admin', 'staff'], true)) {
            respond(['ok' => false, 'message' => 'You can only cancel your own borrowing requests.'], 403);
        }
        if ($req['status'] !== 'pending') {
            respond(['ok' => false, 'message' => 'Only pending requests can be cancelled.'], 409);
        }

        $pdo->prepare('UPDATE borrowing_requests SET status = "cancelled" WHERE id = ?')->execute([$id]);
        $ref = $req['reference_code'] ?: ('#' . $req['id']);
        logAudit(
            $pdo,
            $user,
            'borrowings',
            'BORROW_CANCEL',
            "Cancelled pending borrowing request {$ref} ({$req['item_name']}).",
            'borrowing',
            (string)$ref
        );
        respond(['ok' => true, 'message' => 'Borrowing request cancelled.']);
    }

    if ($action === 'borrowings-remind' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM borrowing_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'borrowed') {
            respond(['ok' => false, 'message' => 'Reminder can only be sent for actively borrowed items.'], 422);
        }

        $ref = $req['reference_code'] ?: ('#' . $req['id']);
        $isOverdue = strtotime((string)$req['return_at']) < time();
        $subject = $isOverdue ? "OVERDUE Return Notice ({$ref})" : "Return Reminder ({$ref})";
        $safeItem = htmlspecialchars($req['item_name'], ENT_QUOTES, 'UTF-8');

        sendSystemEmail(
            $pdo,
            $req['borrower_email'],
            $req['borrower_name'],
            $subject,
            "<p>This is a friendly " . ($isOverdue ? '<strong style="color:#b91c1c;">OVERDUE notice</strong>' : '<strong>return reminder</strong>') . " regarding your borrowed equipment under reference <strong>{$ref}</strong>.</p>
             <p><strong>Equipment:</strong> {$safeItem} ({$req['item_code']})<br />
             <strong>Quantity:</strong> {$req['quantity']}<br />
             <strong>Due Date:</strong> " . formatReadableDate($req['return_at']) . "</p>
             <p>Please return the item to the General Services Office as soon as possible.</p>"
        );

        if ($req['user_id']) {
            createNotification(
                $pdo,
                (int)$req['user_id'],
                null,
                $isOverdue ? 'Overdue Return Notice' : 'Return Reminder',
                "Please return {$req['item_name']} ({$ref}). Due date: " . formatReadableDate($req['return_at']),
                $isOverdue ? 'danger' : 'warning'
            );
        }

        logAudit(
            $pdo,
            $actor,
            'borrowings',
            'BORROW_REMIND',
            "Sent " . ($isOverdue ? 'overdue notice' : 'return reminder') . " email for {$ref} to {$req['borrower_email']}.",
            'borrowing',
            (string)$ref
        );

        respond(['ok' => true, 'message' => "Email reminder sent to {$req['borrower_email']}."]);
    }

    return false;
}
