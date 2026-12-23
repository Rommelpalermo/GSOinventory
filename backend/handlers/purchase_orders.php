<?php
declare(strict_types=1);

function handlePurchaseOrdersAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'purchase-orders' && $method === 'GET') {
        requireAuth($pdo, ['admin', 'staff']);
        $status = strtolower(trim((string)($_GET['status'] ?? 'all')));
        $q = trim((string)($_GET['q'] ?? ''));

        $where = [];
        $params = [];

        if ($status !== '' && $status !== 'all' && in_array($status, ['draft', 'pending', 'approved', 'received', 'cancelled'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(po_number LIKE ? OR supplier_name LIKE ? OR item_name LIKE ? OR item_code LIKE ? OR remarks LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT * FROM purchase_orders';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY FIELD(status, "pending", "approved", "draft", "received", "cancelled"), id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $statsRow = $pdo->query(
            'SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status IN ("draft", "pending") THEN 1 ELSE 0 END) AS pending_orders,
                SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) AS approved_orders,
                SUM(CASE WHEN status = "received" THEN 1 ELSE 0 END) AS received_orders,
                COALESCE(SUM(CASE WHEN status != "cancelled" THEN total_amount ELSE 0 END), 0) AS total_value
             FROM purchase_orders'
        )->fetch();

        respond([
            'ok' => true,
            'orders' => $orders,
            'stats' => [
                'total' => (int)($statsRow['total_orders'] ?? 0),
                'pending' => (int)($statsRow['pending_orders'] ?? 0),
                'approved' => (int)($statsRow['approved_orders'] ?? 0),
                'received' => (int)($statsRow['received_orders'] ?? 0),
                'totalValue' => (float)($statsRow['total_value'] ?? 0),
            ],
        ]);
    }

    if ($action === 'purchase-orders-create' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();

        $itemId = !empty($data['itemId']) ? (int)$data['itemId'] : null;
        $supplier = trim((string)($data['supplier'] ?? ''));
        $itemName = trim((string)($data['itemName'] ?? ''));
        $itemCode = strtoupper(trim((string)($data['itemCode'] ?? '')));
        $unit = trim((string)($data['unit'] ?? 'PC'));
        $quantity = (int)($data['quantity'] ?? 0);
        $unitPrice = (float)($data['unitPrice'] ?? 0);
        $expectedDate = trim((string)($data['expectedDate'] ?? ''));
        $remarks = trim((string)($data['remarks'] ?? ''));
        $initialStatus = strtolower(trim((string)($data['status'] ?? 'pending')));

        if (!in_array($initialStatus, ['draft', 'pending'], true)) {
            $initialStatus = 'pending';
        }

        if ($itemId) {
            $itemStmt = $pdo->prepare('SELECT id, item_code, item_name, unit_name FROM inventory_items WHERE id = ? LIMIT 1');
            $itemStmt->execute([$itemId]);
            $linked = $itemStmt->fetch();
            if (!$linked) {
                respond(['ok' => false, 'message' => 'Linked inventory item was not found.'], 404);
            }
            $itemCode = (string)$linked['item_code'];
            $itemName = (string)$linked['item_name'];
            $unit = (string)$linked['unit_name'];
        }

        if (
            $supplier === '' ||
            $itemName === '' ||
            $quantity < 1 ||
            $unitPrice < 0 ||
            ($expectedDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expectedDate))
        ) {
            respond(['ok' => false, 'message' => 'Complete supplier, item, valid quantity, and unit price.'], 422);
        }

        $totalAmount = round($quantity * $unitPrice, 2);
        $poNumber = 'PO-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $stmt = $pdo->prepare(
            'INSERT INTO purchase_orders
             (po_number, item_id, item_code, item_name, supplier_name, quantity, unit_name, unit_price, total_amount, status, expected_date, remarks, created_by, created_by_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $poNumber,
            $itemId,
            $itemCode !== '' ? $itemCode : null,
            $itemName,
            $supplier,
            $quantity,
            $unit ?: 'PC',
            $unitPrice,
            $totalAmount,
            $initialStatus,
            $expectedDate !== '' ? $expectedDate : null,
            $remarks !== '' ? $remarks : null,
            (int)$actor['id'],
            $actor['name'],
        ]);
        $newId = (int)$pdo->lastInsertId();

        createNotification(
            $pdo,
            null,
            'admin',
            'New Purchase Order Created',
            "{$actor['name']} created {$poNumber} for {$quantity} {$unit} of {$itemName} from {$supplier}.",
            'info'
        );

        logAudit(
            $pdo,
            $actor,
            'purchase_orders',
            'PO_CREATE',
            "Created {$poNumber} ({$initialStatus}): {$quantity} {$unit} of {$itemName} from {$supplier} (PHP " . number_format($totalAmount, 2) . ").",
            'purchase_order',
            $poNumber
        );

        respond([
            'ok' => true,
            'id' => $newId,
            'poNumber' => $poNumber,
            'message' => "Purchase Order {$poNumber} created successfully.",
        ], 201);
    }

    if ($action === 'purchase-orders-approve' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $po = $stmt->fetch();
        if (!$po) {
            respond(['ok' => false, 'message' => 'Purchase order not found.'], 404);
        }
        if (!in_array($po['status'], ['draft', 'pending'], true)) {
            respond(['ok' => false, 'message' => 'Only draft or pending purchase orders can be approved.'], 409);
        }

        $pdo->prepare('UPDATE purchase_orders SET status = "approved", approved_by = ? WHERE id = ?')
            ->execute([(int)$admin['id'], $id]);

        logAudit(
            $pdo,
            $admin,
            'purchase_orders',
            'PO_APPROVE',
            "Approved {$po['po_number']} ({$po['quantity']} {$po['unit_name']} of {$po['item_name']} from {$po['supplier_name']}).",
            'purchase_order',
            (string)$po['po_number']
        );

        respond(['ok' => true, 'message' => "{$po['po_number']} approved."]);
    }

    if ($action === 'purchase-orders-receive' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $po = $stmt->fetch();
            if (!$po) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Purchase order not found.'], 404);
            }
            if (!in_array($po['status'], ['pending', 'approved'], true)) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Only pending or approved purchase orders can be marked as received.'], 409);
            }

            $stockUpdated = false;
            if (!empty($po['item_id'])) {
                $updItem = $pdo->prepare(
                    'UPDATE inventory_items
                     SET reorder_quantity = reorder_quantity + ?,
                         quantity_total = quantity_total + ?,
                         quantity_available = CASE WHEN is_obsolete = 0 THEN quantity_available + ? ELSE quantity_available END,
                         reorder_date = CURDATE()
                     WHERE id = ?'
                );
                $qty = (int)$po['quantity'];
                $updItem->execute([$qty, $qty, $qty, (int)$po['item_id']]);
                $stockUpdated = $updItem->rowCount() > 0;
            }

            $pdo->prepare('UPDATE purchase_orders SET status = "received", received_at = NOW() WHERE id = ?')
                ->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $stockNote = $stockUpdated
            ? " Stock automatically increased by +{$po['quantity']} {$po['unit_name']}."
            : '';

        createNotification(
            $pdo,
            null,
            'admin',
            'Purchase Order Received',
            "{$po['po_number']} ({$po['quantity']} {$po['unit_name']} of {$po['item_name']}) was marked received by {$actor['name']}.{$stockNote}",
            'success'
        );

        logAudit(
            $pdo,
            $actor,
            'purchase_orders',
            'PO_RECEIVE',
            "Marked {$po['po_number']} received ({$po['quantity']} {$po['unit_name']} of {$po['item_name']}).{$stockNote}",
            'purchase_order',
            (string)$po['po_number']
        );

        respond([
            'ok' => true,
            'stockUpdated' => $stockUpdated,
            'message' => "{$po['po_number']} marked as received.{$stockNote}",
        ]);
    }

    if ($action === 'purchase-orders-cancel' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $po = $stmt->fetch();
        if (!$po) {
            respond(['ok' => false, 'message' => 'Purchase order not found.'], 404);
        }
        if ($po['status'] === 'received') {
            respond(['ok' => false, 'message' => 'Received purchase orders cannot be cancelled.'], 409);
        }

        $pdo->prepare('UPDATE purchase_orders SET status = "cancelled" WHERE id = ?')->execute([$id]);

        logAudit(
            $pdo,
            $actor,
            'purchase_orders',
            'PO_CANCEL',
            "Cancelled purchase order {$po['po_number']} ({$po['item_name']}).",
            'purchase_order',
            (string)$po['po_number']
        );

        respond(['ok' => true, 'message' => "{$po['po_number']} cancelled."]);
    }

    if ($action === 'purchase-orders-delete' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT po_number, item_name, status FROM purchase_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $po = $stmt->fetch();
        if (!$po) {
            respond(['ok' => false, 'message' => 'Purchase order not found.'], 404);
        }
        if (!in_array($po['status'], ['draft', 'cancelled'], true)) {
            respond(['ok' => false, 'message' => 'Cancel the purchase order first before deleting it.'], 409);
        }

        $pdo->prepare('DELETE FROM purchase_orders WHERE id = ?')->execute([$id]);

        logAudit(
            $pdo,
            $admin,
            'purchase_orders',
            'PO_DELETE',
            "Deleted purchase order {$po['po_number']} ({$po['item_name']}).",
            'purchase_order',
            (string)$po['po_number']
        );

        respond(['ok' => true, 'message' => "{$po['po_number']} deleted."]);
    }

    if ($action === 'purchase-orders-csv' && $method === 'GET') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        logAudit($pdo, $actor, 'purchase_orders', 'PO_EXPORT_CSV', 'Exported Purchase Orders to CSV.', 'purchase_order', null);

        $filename = 'gso_purchase_orders_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['PO Number', 'Supplier', 'Item Code', 'Item Name', 'Quantity', 'Unit', 'Unit Price (PHP)', 'Total Amount (PHP)', 'Status', 'Expected Date', 'Received At', 'Created By', 'Remarks']);

        $rows = $pdo->query('SELECT * FROM purchase_orders ORDER BY id DESC')->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['po_number'],
                $r['supplier_name'],
                $r['item_code'] ?: '',
                $r['item_name'],
                $r['quantity'],
                $r['unit_name'],
                $r['unit_price'],
                $r['total_amount'],
                $r['status'],
                $r['expected_date'] ?: '',
                $r['received_at'] ?: '',
                $r['created_by_name'] ?: '',
                $r['remarks'] ?: '',
            ]);
        }
        fclose($out);
        exit;
    }

    return false;
}
