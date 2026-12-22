<?php
declare(strict_types=1);

function handleItemsAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'items' && $method === 'GET') {
        $user = requireAuth($pdo);
        $q = trim((string)($_GET['q'] ?? ''));
        $category = trim((string)($_GET['category'] ?? 'all'));
        $condition = trim((string)($_GET['condition'] ?? 'all'));
        $includeObsolete = ($_GET['includeObsolete'] ?? '1') === '1';

        // Students and faculty only browse non-obsolete active inventory
        if (!in_array($user['role'], ['admin', 'staff'], true)) {
            $includeObsolete = false;
        }

        $where = [];
        $params = [];

        if (!$includeObsolete) {
            $where[] = 'is_obsolete = 0';
        }
        if ($q !== '') {
            $where[] = '(item_name LIKE ? OR item_code LIKE ? OR category LIKE ? OR location_name LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like);
        }
        if ($category !== '' && $category !== 'all') {
            $where[] = 'category = ?';
            $params[] = $category;
        }
        if ($condition !== '' && $condition !== 'all' && in_array($condition, ['excellent', 'good', 'fair', 'damaged', 'obsolete'], true)) {
            $where[] = 'item_condition = ?';
            $params[] = $condition;
        }

        $sql = 'SELECT id, item_name, item_code, category, unit_name, location_name, item_condition,
                       beginning_inventory, reorder_level, reorder_quantity, reorder_date,
                       quantity_total, quantity_available, quantity_out, is_obsolete, notes, created_at, updated_at
                FROM inventory_items';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY is_obsolete ASC, id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        $catRows = $pdo->query('SELECT DISTINCT category FROM inventory_items ORDER BY category ASC')->fetchAll();
        $categories = array_map(static fn(array $r): string => (string)$r['category'], $catRows);

        respond(['ok' => true, 'items' => $items, 'categories' => $categories]);
    }

    if ($action === 'items-create' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();

        $name = trim((string)($data['name'] ?? ''));
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $category = trim((string)($data['category'] ?? 'General Equipment'));
        $unit = trim((string)($data['unit'] ?? 'piece'));
        $location = trim((string)($data['location'] ?? ''));
        $condition = strtolower(trim((string)($data['condition'] ?? 'good')));
        $beginning = max(0, (int)($data['beginningInventory'] ?? 0));
        $reorderLevel = max(0, (int)($data['reorderLevel'] ?? 0));
        $reorderQty = max(0, (int)($data['reorderQuantity'] ?? 0));
        $reorderDate = trim((string)($data['reorderDate'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));

        if (
            $name === '' ||
            $code === '' ||
            $location === '' ||
            !in_array($condition, ['excellent', 'good', 'fair', 'damaged', 'obsolete'], true) ||
            ($reorderDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reorderDate))
        ) {
            respond(['ok' => false, 'message' => 'Complete all required item fields with valid values.'], 422);
        }

        $isObsolete = $condition === 'obsolete' ? 1 : 0;
        $totalStock = $beginning + $reorderQty;
        $availableStock = $isObsolete ? 0 : $totalStock;

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO inventory_items
                 (item_name, item_code, category, unit_name, location_name, item_condition, beginning_inventory, reorder_level, reorder_quantity, reorder_date, quantity_total, quantity_available, quantity_out, is_obsolete, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
            );
            $stmt->execute([
                $name,
                $code,
                $category ?: 'General Equipment',
                $unit ?: 'piece',
                $location,
                $condition,
                $beginning,
                $reorderLevel,
                $reorderQty,
                $reorderDate !== '' ? $reorderDate : null,
                $totalStock,
                $availableStock,
                $isObsolete,
                $notes !== '' ? $notes : null,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['ok' => false, 'message' => "An inventory item with code {$code} already exists."], 409);
            }
            throw $e;
        }

        $newItemId = (int)$pdo->lastInsertId();
        logAudit(
            $pdo,
            $actor,
            'inventory',
            'ITEM_CREATE',
            "Added item {$name} ({$code}) in {$location} — stock: {$totalStock}, condition: {$condition}.",
            'item',
            $code
        );

        respond(['ok' => true, 'id' => $newItemId, 'message' => "{$name} added to inventory."], 201);
    }

    if ($action === 'items-update' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $existingStmt = $pdo->prepare('SELECT * FROM inventory_items WHERE id = ? LIMIT 1');
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch();
        if (!$existing) {
            respond(['ok' => false, 'message' => 'Inventory item not found.'], 404);
        }

        $name = trim((string)($data['name'] ?? $existing['item_name']));
        $code = strtoupper(trim((string)($data['code'] ?? $existing['item_code'])));
        $category = trim((string)($data['category'] ?? $existing['category']));
        $unit = trim((string)($data['unit'] ?? $existing['unit_name']));
        $location = trim((string)($data['location'] ?? $existing['location_name']));
        $condition = strtolower(trim((string)($data['condition'] ?? $existing['item_condition'])));
        $beginning = max(0, (int)($data['beginningInventory'] ?? $existing['beginning_inventory']));
        $reorderLevel = max(0, (int)($data['reorderLevel'] ?? $existing['reorder_level']));
        $reorderQty = max(0, (int)($data['reorderQuantity'] ?? $existing['reorder_quantity']));
        $reorderDate = trim((string)($data['reorderDate'] ?? ($existing['reorder_date'] ?? '')));
        $notes = trim((string)($data['notes'] ?? ($existing['notes'] ?? '')));
        $isObsolete = isset($data['isObsolete']) ? ((int)(bool)$data['isObsolete']) : ($condition === 'obsolete' ? 1 : 0);

        if ($isObsolete === 1) {
            $condition = 'obsolete';
        } elseif ($condition === 'obsolete') {
            $condition = 'good';
        }

        if (
            $name === '' ||
            $code === '' ||
            $location === '' ||
            !in_array($condition, ['excellent', 'good', 'fair', 'damaged', 'obsolete'], true) ||
            ($reorderDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reorderDate))
        ) {
            respond(['ok' => false, 'message' => 'Invalid inventory item details.'], 422);
        }

        $quantityOut = (int)$existing['quantity_out'];
        $totalStock = $beginning + $reorderQty;
        if ($totalStock < $quantityOut) {
            respond(['ok' => false, 'message' => "Total stock ({$totalStock}) cannot be less than currently borrowed units ({$quantityOut})."], 422);
        }
        if ($isObsolete === 1 && $quantityOut > 0) {
            respond(['ok' => false, 'message' => 'Cannot mark an item as obsolete while units are currently borrowed out.'], 409);
        }

        $availableStock = $isObsolete ? 0 : ($totalStock - $quantityOut);

        try {
            $stmt = $pdo->prepare(
                'UPDATE inventory_items
                 SET item_name = ?, item_code = ?, category = ?, unit_name = ?, location_name = ?,
                     item_condition = ?, beginning_inventory = ?, reorder_level = ?, reorder_quantity = ?,
                     reorder_date = ?, quantity_total = ?, quantity_available = ?, is_obsolete = ?, notes = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $name,
                $code,
                $category ?: 'General Equipment',
                $unit ?: 'piece',
                $location,
                $condition,
                $beginning,
                $reorderLevel,
                $reorderQty,
                $reorderDate !== '' ? $reorderDate : null,
                $totalStock,
                $availableStock,
                $isObsolete,
                $notes !== '' ? $notes : null,
                $id,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['ok' => false, 'message' => "Item code {$code} is already used by another item."], 409);
            }
            throw $e;
        }

        logAudit(
            $pdo,
            $actor,
            'inventory',
            'ITEM_UPDATE',
            "Updated item {$name} ({$code}) — total: {$totalStock}, available: {$availableStock}, condition: {$condition}, location: {$location}.",
            'item',
            $code
        );

        respond(['ok' => true, 'message' => "{$name} updated successfully."]);
    }

    if ($action === 'items-obsolete' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);
        $markObsolete = (bool)($data['isObsolete'] ?? true);

        $stmt = $pdo->prepare('SELECT * FROM inventory_items WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            respond(['ok' => false, 'message' => 'Inventory item not found.'], 404);
        }
        if ($markObsolete && (int)$item['quantity_out'] > 0) {
            respond(['ok' => false, 'message' => 'Return all borrowed units before marking this item obsolete.'], 409);
        }

        if ($markObsolete) {
            $upd = $pdo->prepare('UPDATE inventory_items SET is_obsolete = 1, item_condition = "obsolete", quantity_available = 0 WHERE id = ?');
            $upd->execute([$id]);
            logAudit(
                $pdo,
                $actor,
                'inventory',
                'ITEM_OBSOLETE',
                "Marked {$item['item_name']} ({$item['item_code']}) as obsolete.",
                'item',
                (string)$item['item_code']
            );
            respond(['ok' => true, 'message' => "{$item['item_name']} marked as obsolete."]);
        } else {
            $available = max(0, (int)$item['quantity_total'] - (int)$item['quantity_out']);
            $upd = $pdo->prepare('UPDATE inventory_items SET is_obsolete = 0, item_condition = "fair", quantity_available = ? WHERE id = ?');
            $upd->execute([$available, $id]);
            logAudit(
                $pdo,
                $actor,
                'inventory',
                'ITEM_RESTORE',
                "Restored {$item['item_name']} ({$item['item_code']}) to active inventory (available: {$available}).",
                'item',
                (string)$item['item_code']
            );
            respond(['ok' => true, 'message' => "{$item['item_name']} restored to active inventory."]);
        }
    }

    if ($action === 'items-delete' && $method === 'POST') {
        $admin = requireAuth($pdo, ['admin']);
        $data = requestData();
        $id = (int)($data['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT item_name, item_code, quantity_out FROM inventory_items WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            respond(['ok' => false, 'message' => 'Inventory item not found.'], 404);
        }
        if ((int)$item['quantity_out'] > 0) {
            respond(['ok' => false, 'message' => 'Cannot delete an item that currently has borrowed units out.'], 409);
        }

        $activeReq = $pdo->prepare('SELECT COUNT(*) FROM borrowing_requests WHERE item_id = ? AND status IN ("approved", "borrowed")');
        $activeReq->execute([$id]);
        if ((int)$activeReq->fetchColumn() > 0) {
            respond(['ok' => false, 'message' => 'Cannot delete an item with active approved or borrowed requests.'], 409);
        }

        $del = $pdo->prepare('DELETE FROM inventory_items WHERE id = ?');
        $del->execute([$id]);
        logAudit(
            $pdo,
            $admin,
            'inventory',
            'ITEM_DELETE',
            "Permanently deleted item {$item['item_name']} ({$item['item_code']}) from inventory.",
            'item',
            (string)$item['item_code']
        );
        respond(['ok' => true, 'message' => "{$item['item_name']} has been deleted from inventory."]);
    }

    if ($action === 'items-export-csv' && $method === 'GET') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        logAudit($pdo, $actor, 'inventory', 'ITEM_EXPORT_CSV', 'Downloaded inventory catalog CSV export.', 'inventory', null);
        $filename = 'gso_inventory_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'item_code',
            'item_name',
            'category',
            'unit_name',
            'location_name',
            'item_condition',
            'beginning_inventory',
            'reorder_level',
            'reorder_quantity',
            'reorder_date',
            'quantity_total',
            'quantity_out',
            'quantity_available',
            'is_obsolete',
            'notes',
        ]);

        $rows = $pdo->query(
            'SELECT item_code, item_name, category, unit_name, location_name, item_condition,
                    beginning_inventory, reorder_level, reorder_quantity, reorder_date,
                    quantity_total, quantity_out, quantity_available, is_obsolete, notes
             FROM inventory_items
             ORDER BY is_obsolete ASC, item_code ASC'
        )->fetchAll();

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['item_code'],
                $r['item_name'],
                $r['category'],
                $r['unit_name'],
                $r['location_name'],
                $r['item_condition'],
                $r['beginning_inventory'],
                $r['reorder_level'],
                $r['reorder_quantity'],
                $r['reorder_date'] ?: '',
                $r['quantity_total'],
                $r['quantity_out'],
                $r['quantity_available'],
                (int)$r['is_obsolete'] === 1 ? 'Yes' : 'No',
                $r['notes'] ?: '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($action === 'items-csv-template' && $method === 'GET') {
        requireAuth($pdo, ['admin', 'staff']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="gso_inventory_template.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'item_code',
            'item_name',
            'category',
            'unit_name',
            'location_name',
            'item_condition',
            'beginning_inventory',
            'reorder_level',
            'reorder_quantity',
            'reorder_date',
            'is_obsolete',
            'notes',
        ]);
        fputcsv($out, [
            'CAB-0101',
            'VGA to HDMI Adapter',
            'Accessories',
            'piece',
            'GSO Storage A',
            'excellent',
            '10',
            '3',
            '0',
            '',
            'No',
            'Sample row - replace or add your own items',
        ]);
        fputcsv($out, [
            'FRN-0205',
            'Stackable Monobloc Chair',
            'Furniture',
            'piece',
            'GSO Annex',
            'good',
            '50',
            '10',
            '0',
            '',
            'No',
            'White classroom/event chairs',
        ]);
        fclose($out);
        exit;
    }

    if ($action === 'items-import-csv' && $method === 'POST') {
        $actor = requireAuth($pdo, ['admin', 'staff']);

        if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            respond(['ok' => false, 'message' => 'Please select a CSV file to upload.'], 422);
        }
        if ((int)$_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            respond(['ok' => false, 'message' => 'File upload failed. Please try again.'], 422);
        }
        if ((int)$_FILES['file']['size'] > 5 * 1024 * 1024) {
            respond(['ok' => false, 'message' => 'CSV file exceeds the 5 MB size limit.'], 422);
        }

        $ext = strtolower(pathinfo((string)($_FILES['file']['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            respond(['ok' => false, 'message' => 'Only .csv files are supported.'], 422);
        }

        $updateExisting = ($_POST['updateExisting'] ?? '1') === '1';
        $handle = fopen($_FILES['file']['tmp_name'], 'r');
        if (!$handle) {
            respond(['ok' => false, 'message' => 'Unable to read the uploaded CSV file.'], 500);
        }

        $headerRow = fgetcsv($handle);
        if (!is_array($headerRow) || count($headerRow) === 0) {
            fclose($handle);
            respond(['ok' => false, 'message' => 'The uploaded CSV file is empty.'], 422);
        }

        // Strip UTF-8 BOM from first header cell if present
        $headerRow[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headerRow[0]);

        $aliases = [
            'item_code' => 'code',
            'code' => 'code',
            'item code' => 'code',
            'item_name' => 'name',
            'name' => 'name',
            'description' => 'name',
            'item name' => 'name',
            'category' => 'category',
            'unit_name' => 'unit',
            'unit' => 'unit',
            'location_name' => 'location',
            'location' => 'location',
            'storage location' => 'location',
            'item_condition' => 'condition',
            'condition' => 'condition',
            'beginning_inventory' => 'beginning',
            'beginning inventory' => 'beginning',
            'beginning' => 'beginning',
            'quantity' => 'beginning',
            'reorder_level' => 'reorderLevel',
            'reorder level' => 'reorderLevel',
            'reorder_quantity' => 'reorderQty',
            'reorder quantity' => 'reorderQty',
            'reorder qty' => 'reorderQty',
            'reorder_date' => 'reorderDate',
            'reorder date' => 'reorderDate',
            'is_obsolete' => 'obsolete',
            'obsolete' => 'obsolete',
            'notes' => 'notes',
            'remarks' => 'notes',
        ];

        $colMap = [];
        foreach ($headerRow as $idx => $rawHeader) {
            $key = strtolower(trim((string)$rawHeader));
            $key = preg_replace('/\s+/', ' ', $key);
            if (isset($aliases[$key])) {
                $colMap[$aliases[$key]] = $idx;
            }
        }

        if (!isset($colMap['code']) || !isset($colMap['name']) || !isset($colMap['location'])) {
            fclose($handle);
            respond([
                'ok' => false,
                'message' => 'CSV must include at least item_code, item_name (or Description), and location_name (or Location) columns.',
            ], 422);
        }

        $findStmt = $pdo->prepare('SELECT id, quantity_out FROM inventory_items WHERE item_code = ? LIMIT 1');
        $insertStmt = $pdo->prepare(
            'INSERT INTO inventory_items
             (item_name, item_code, category, unit_name, location_name, item_condition, beginning_inventory, reorder_level, reorder_quantity, reorder_date, quantity_total, quantity_available, quantity_out, is_obsolete, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
        );
        $updateStmt = $pdo->prepare(
            'UPDATE inventory_items
             SET item_name = ?, category = ?, unit_name = ?, location_name = ?, item_condition = ?,
                 beginning_inventory = ?, reorder_level = ?, reorder_quantity = ?, reorder_date = ?,
                 quantity_total = ?, quantity_available = ?, is_obsolete = ?, notes = ?
             WHERE id = ?'
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $lineNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNum++;
            // Skip completely blank lines
            if (count(array_filter($row, static fn($v) => trim((string)$v) !== '')) === 0) {
                continue;
            }

            $get = static function (string $field, string $default = '') use ($row, $colMap): string {
                if (!isset($colMap[$field])) {
                    return $default;
                }
                return trim((string)($row[$colMap[$field]] ?? $default));
            };

            $code = strtoupper($get('code'));
            $name = $get('name');
            $location = $get('location');
            $category = $get('category', 'General Equipment') ?: 'General Equipment';
            $unit = $get('unit', 'piece') ?: 'piece';
            $condition = strtolower($get('condition', 'good') ?: 'good');
            $beginning = max(0, (int)$get('beginning', '0'));
            $reorderLevel = max(0, (int)$get('reorderLevel', '0'));
            $reorderQty = max(0, (int)$get('reorderQty', '0'));
            $reorderDate = $get('reorderDate');
            $obsoleteRaw = strtolower($get('obsolete', 'no'));
            $notes = $get('notes');

            if ($code === '' || $name === '' || $location === '') {
                $errors[] = "Row {$lineNum}: Missing required item_code, item_name, or location_name.";
                $skipped++;
                continue;
            }

            $isObsolete = in_array($obsoleteRaw, ['1', 'yes', 'true', 'obsolete'], true) || $condition === 'obsolete' ? 1 : 0;
            if ($isObsolete === 1) {
                $condition = 'obsolete';
            } elseif (!in_array($condition, ['excellent', 'good', 'fair', 'damaged', 'obsolete'], true)) {
                $condition = 'good';
            }

            if ($reorderDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reorderDate)) {
                $dt = date_create($reorderDate);
                $reorderDate = $dt ? $dt->format('Y-m-d') : '';
            }

            $totalStock = $beginning + $reorderQty;
            $findStmt->execute([$code]);
            $existing = $findStmt->fetch();

            if ($existing) {
                if (!$updateExisting) {
                    $skipped++;
                    continue;
                }
                $qtyOut = (int)$existing['quantity_out'];
                if ($isObsolete === 1 && $qtyOut > 0) {
                    $errors[] = "Row {$lineNum} ({$code}): Cannot mark obsolete while {$qtyOut} unit(s) are borrowed out.";
                    $skipped++;
                    continue;
                }
                if ($totalStock < $qtyOut) {
                    $errors[] = "Row {$lineNum} ({$code}): Total stock ({$totalStock}) is less than borrowed units ({$qtyOut}).";
                    $skipped++;
                    continue;
                }
                $available = $isObsolete ? 0 : ($totalStock - $qtyOut);
                $updateStmt->execute([
                    $name,
                    $category,
                    $unit,
                    $location,
                    $condition,
                    $beginning,
                    $reorderLevel,
                    $reorderQty,
                    $reorderDate !== '' ? $reorderDate : null,
                    $totalStock,
                    $available,
                    $isObsolete,
                    $notes !== '' ? $notes : null,
                    (int)$existing['id'],
                ]);
                $updated++;
            } else {
                $available = $isObsolete ? 0 : $totalStock;
                $insertStmt->execute([
                    $name,
                    $code,
                    $category,
                    $unit,
                    $location,
                    $condition,
                    $beginning,
                    $reorderLevel,
                    $reorderQty,
                    $reorderDate !== '' ? $reorderDate : null,
                    $totalStock,
                    $available,
                    $isObsolete,
                    $notes !== '' ? $notes : null,
                ]);
                $created++;
            }
        }

        fclose($handle);

        $uploadedName = (string)($_FILES['file']['name'] ?? 'upload.csv');
        logAudit(
            $pdo,
            $actor,
            'inventory',
            'ITEM_IMPORT_CSV',
            "Imported CSV '{$uploadedName}': {$created} added, {$updated} updated, {$skipped} skipped.",
            'inventory',
            $uploadedName
        );

        respond([
            'ok' => true,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 20),
            'message' => "CSV import complete: {$created} added, {$updated} updated, {$skipped} skipped.",
        ]);
    }

    return false;
}
