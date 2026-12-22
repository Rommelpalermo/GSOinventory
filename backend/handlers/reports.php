<?php
declare(strict_types=1);

function handleReportsAction(PDO $pdo, string $action, string $method): bool
{
    if ($action === 'reports' && $method === 'GET') {
        requireAuth($pdo, ['admin', 'staff']);

        $category = trim((string)($_GET['category'] ?? 'all'));
        $status = trim((string)($_GET['status'] ?? 'all'));
        $from = trim((string)($_GET['from'] ?? ''));
        $to = trim((string)($_GET['to'] ?? ''));

        $itemWhere = [];
        $itemParams = [];
        if ($category !== '' && $category !== 'all') {
            $itemWhere[] = 'category = ?';
            $itemParams[] = $category;
        }
        $itemSql = 'SELECT id, item_name, item_code, category, unit_name, location_name, item_condition,
                           beginning_inventory, reorder_level, reorder_quantity, reorder_date,
                           quantity_total, quantity_available, quantity_out, is_obsolete, updated_at
                    FROM inventory_items';
        if ($itemWhere) {
            $itemSql .= ' WHERE ' . implode(' AND ', $itemWhere);
        }
        $itemSql .= ' ORDER BY is_obsolete ASC, category ASC, item_name ASC';

        $itemStmt = $pdo->prepare($itemSql);
        $itemStmt->execute($itemParams);
        $items = $itemStmt->fetchAll();

        $summary = [
            'totalItems' => count($items),
            'activeItems' => 0,
            'totalUnits' => 0,
            'availableUnits' => 0,
            'borrowedUnits' => 0,
            'lowStockCount' => 0,
            'obsoleteCount' => 0,
        ];
        $conditions = [
            'excellent' => 0,
            'good' => 0,
            'fair' => 0,
            'damaged' => 0,
            'obsolete' => 0,
        ];
        $lowStockItems = [];
        $obsoleteItems = [];

        foreach ($items as $item) {
            $cond = (string)$item['item_condition'];
            if (isset($conditions[$cond])) {
                $conditions[$cond]++;
            }
            if ((int)$item['is_obsolete'] === 1) {
                $summary['obsoleteCount']++;
                $obsoleteItems[] = $item;
            } else {
                $summary['activeItems']++;
                $summary['totalUnits'] += (int)$item['quantity_total'];
                $summary['availableUnits'] += (int)$item['quantity_available'];
                $summary['borrowedUnits'] += (int)$item['quantity_out'];
                if ((int)$item['reorder_level'] > 0 && (int)$item['quantity_available'] <= (int)$item['reorder_level']) {
                    $summary['lowStockCount']++;
                    $lowStockItems[] = $item;
                }
            }
        }

        $bWhere = [];
        $bParams = [];
        if ($status === 'overdue') {
            $bWhere[] = '(status = "borrowed" AND return_at < NOW())';
        } elseif ($status !== '' && $status !== 'all' && in_array($status, ['pending', 'approved', 'borrowed', 'returned', 'rejected', 'cancelled'], true)) {
            $bWhere[] = 'status = ?';
            $bParams[] = $status;
        }
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $bWhere[] = 'DATE(created_at) >= ?';
            $bParams[] = $from;
        }
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $bWhere[] = 'DATE(created_at) <= ?';
            $bParams[] = $to;
        }

        $bSql = 'SELECT * FROM borrowing_requests';
        if ($bWhere) {
            $bSql .= ' WHERE ' . implode(' AND ', $bWhere);
        }
        $bSql .= ' ORDER BY created_at DESC';

        $bStmt = $pdo->prepare($bSql);
        $bStmt->execute($bParams);
        $borrowings = array_map('enrichBorrowingRow', $bStmt->fetchAll());

        $borrowingSummary = [
            'total' => count($borrowings),
            'pending' => 0,
            'approved' => 0,
            'borrowed' => 0,
            'overdue' => 0,
            'returned' => 0,
            'rejected' => 0,
        ];
        foreach ($borrowings as $b) {
            $st = (string)$b['status'];
            if (isset($borrowingSummary[$st])) {
                $borrowingSummary[$st]++;
            }
            if (!empty($b['is_overdue'])) {
                $borrowingSummary['overdue']++;
            }
        }

        respond([
            'ok' => true,
            'generatedAt' => date('Y-m-d H:i:s'),
            'inventorySummary' => $summary,
            'conditionBreakdown' => $conditions,
            'items' => $items,
            'lowStockItems' => $lowStockItems,
            'obsoleteItems' => $obsoleteItems,
            'borrowingSummary' => $borrowingSummary,
            'borrowings' => $borrowings,
        ]);
    }

    if ($action === 'reports-csv' && $method === 'GET') {
        $actor = requireAuth($pdo, ['admin', 'staff']);
        $type = strtolower(trim((string)($_GET['type'] ?? 'inventory')));

        logAudit(
            $pdo,
            $actor,
            'reports',
            'REPORT_EXPORT_CSV',
            "Exported {$type} report as CSV.",
            'report',
            $type
        );

        header('Content-Type: text/csv; charset=utf-8');
        $filename = $type === 'borrowings'
            ? 'gso_borrowing_report_' . date('Ymd_His') . '.csv'
            : 'gso_inventory_report_' . date('Ymd_His') . '.csv';
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $out = fopen('php://output', 'w');
        if ($type === 'borrowings') {
            fputcsv($out, ['Reference', 'Borrower Name', 'Role', 'Email', 'Item Code', 'Item Name', 'Qty', 'Borrow Date', 'Due Date', 'Actual Return', 'Status', 'Return Condition', 'Purpose']);
            $rows = $pdo->query('SELECT * FROM borrowing_requests ORDER BY created_at DESC')->fetchAll();
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['reference_code'] ?: ('#' . $r['id']),
                    $r['borrower_name'],
                    $r['borrower_role'],
                    $r['borrower_email'],
                    $r['item_code'],
                    $r['item_name'],
                    $r['quantity'],
                    $r['borrow_at'],
                    $r['return_at'],
                    $r['actual_return_at'] ?: '',
                    $r['status'],
                    $r['return_condition'] ?: '',
                    $r['purpose'],
                ]);
            }
        } else {
            fputcsv($out, ['Item Code', 'Description', 'Category', 'Unit', 'Location', 'Condition', 'Beginning Inventory', 'Reorder Level', 'Reorder Qty', 'Total Stock', 'Borrowed/Out', 'Available', 'Obsolete']);
            $rows = $pdo->query('SELECT * FROM inventory_items ORDER BY is_obsolete ASC, item_code ASC')->fetchAll();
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
                    $r['quantity_total'],
                    $r['quantity_out'],
                    $r['quantity_available'],
                    (int)$r['is_obsolete'] === 1 ? 'Yes' : 'No',
                ]);
            }
        }
        fclose($out);
        exit;
    }

    return false;
}
