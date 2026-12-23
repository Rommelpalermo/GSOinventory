<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';

$config = require __DIR__ . '/config.php';
$pdo = getDatabase($config);

$csvPath = dirname(__DIR__) . '/data/gso_supplies_2025_stock.csv';
if (!is_file($csvPath)) {
    fwrite(STDERR, "CSV file not found: {$csvPath}\n");
    exit(1);
}

function detectCategory(string $name): string
{
    $u = strtoupper($name);
    if (str_contains($u, 'BATTERY')) return 'Batteries & Electrical';
    if (str_contains($u, 'CARTRIDGE') || str_contains($u, 'INK, EPSON')) return 'Printer Ink & Cartridges';
    if (str_contains($u, 'I.D.')) return 'ID Supplies';
    if (str_contains($u, 'MEDAL')) return 'Awards & Medals';
    if (str_contains($u, 'BROTHER') || str_contains($u, 'BLANK DVD')) return 'IT & Labeling Supplies';
    if (
        str_contains($u, 'COPY PAPER') ||
        str_contains($u, 'CONTINOUS PAPER') ||
        str_contains($u, 'VELLUM') ||
        str_contains($u, 'LETTER HEAD') ||
        str_contains($u, 'CARBON PAPER') ||
        str_contains($u, 'MANILA PAPER') ||
        str_contains($u, 'PAPER,') ||
        str_contains($u, 'ILLUSTRATION BOARD') ||
        str_contains($u, 'INDEX CARD')
    ) {
        return 'Paper & Boards';
    }
    if (
        str_contains($u, 'FORMS,') ||
        str_contains($u, 'DIPLOMA') ||
        str_contains($u, 'OFFICIAL RECEIPT') ||
        str_contains($u, 'PETTY CASH') ||
        str_contains($u, 'VOUCHER') ||
        str_contains($u, 'TIME CARDS') ||
        str_contains($u, 'FLYERS') ||
        str_contains($u, 'HANDBOOK')
    ) {
        return 'Official Forms & Diplomas';
    }
    if (
        str_contains($u, 'ENVELOP') ||
        str_contains($u, 'FOLDER') ||
        str_contains($u, 'ARCHFILE') ||
        str_contains($u, 'CLEAR BOOK') ||
        str_contains($u, 'MEGA FILE') ||
        str_contains($u, 'PLASTIC COVER') ||
        str_contains($u, 'PLASTIC HOLDER')
    ) {
        return 'Filing & Envelopes';
    }
    if (
        str_contains($u, 'PEN,') ||
        str_contains($u, 'PENCIL') ||
        str_contains($u, 'WHITEBOARD') ||
        str_contains($u, 'HIGHLIGHTER') ||
        str_contains($u, 'CHALK') ||
        str_contains($u, 'ERASER') ||
        str_contains($u, 'SHARPENER') ||
        str_contains($u, 'STAMP PAD')
    ) {
        return 'Writing & Markers';
    }
    return 'Office Supplies';
}

$handle = fopen($csvPath, 'r');
$headers = fgetcsv($handle);

$rows = [];
$sumBeg = 0;
$sumR1 = 0;
$sumR2 = 0;
$sumOut = 0;
$sumEnd = 0;
$mismatchRows = [];

while (($r = fgetcsv($handle)) !== false) {
    if (count($r) < 9) continue;
    [$code, $name, $unit, $beg, $r1, $r2, $out, $end, $janReorder] = $r;
    $beg = (int)$beg;
    $r1 = (int)$r1;
    $r2 = (int)$r2;
    $out = (int)$out;
    $end = (int)$end;
    $janReorder = (int)$janReorder;

    if (($beg + $r1 + $r2 - $out) !== $end) {
        $mismatchRows[] = "{$code}: {$beg}+{$r1}+{$r2}-{$out} != {$end}";
    }

    $sumBeg += $beg;
    $sumR1 += $r1;
    $sumR2 += $r2;
    $sumOut += $out;
    $sumEnd += $end;

    $rows[] = [
        'code' => strtoupper(trim($code)),
        'name' => trim($name),
        'unit' => trim($unit),
        'beg' => $beg,
        'r1' => $r1,
        'r2' => $r2,
        'out' => $out,
        'end' => $end,
        'janReorder' => $janReorder,
    ];
}
fclose($handle);

echo "ROWS=" . count($rows) . "\n";
echo "CHECKSUM beg={$sumBeg} (exp 113532), r1={$sumR1} (exp 45860), r2={$sumR2} (exp 546), out={$sumOut} (exp 48627), end={$sumEnd} (exp 111311)\n";

if (
    count($rows) !== 169 ||
    $sumBeg !== 113532 ||
    $sumR1 !== 45860 ||
    $sumR2 !== 546 ||
    $sumOut !== 48627 ||
    $sumEnd !== 111311 ||
    count($mismatchRows) > 0
) {
    fwrite(STDERR, "CHECKSUM MISMATCH!\n" . implode("\n", $mismatchRows) . "\n");
    exit(1);
}

$upsert = $pdo->prepare(
    'INSERT INTO inventory_items
     (item_name, item_code, category, unit_name, location_name, item_condition, beginning_inventory, reorder_level, reorder_quantity, reorder_date, quantity_total, quantity_available, quantity_out, is_obsolete, notes)
     VALUES (?, ?, ?, ?, ?, "good", ?, ?, 0, ?, ?, ?, 0, 0, ?)
     ON DUPLICATE KEY UPDATE
       item_name = VALUES(item_name),
       category = VALUES(category),
       unit_name = VALUES(unit_name),
       location_name = VALUES(location_name),
       beginning_inventory = VALUES(beginning_inventory),
       reorder_level = VALUES(reorder_level),
       reorder_quantity = VALUES(reorder_quantity),
       reorder_date = VALUES(reorder_date),
       quantity_total = VALUES(quantity_total),
       quantity_available = GREATEST(0, VALUES(quantity_total) - quantity_out),
       notes = VALUES(notes)'
);

$pdo->beginTransaction();
try {
    foreach ($rows as $row) {
        $stock = max(0, $row['end']);
        $category = detectCategory($row['name']);
        $reorderTotal = $row['r1'] + $row['r2'];
        $reorderDate = $row['janReorder'] > 0 ? '2026-01-14' : null;
        $reorderLevel = ($row['janReorder'] > 0 && $stock <= 30) ? max(5, $stock) : 0;

        $noteParts = [
            "Jul-Dec 2025: Beg {$row['beg']}, Reorder {$reorderTotal}, Out {$row['out']}, End {$row['end']}",
        ];
        if ($row['janReorder'] > 0) {
            $noteParts[] = "Planned Reorder (Jan 14, 2026): {$row['janReorder']}";
        }
        if ($row['end'] < 0) {
            $noteParts[] = "Sheet showed {$row['end']} (clamped to 0 for stock count)";
        }

        $upsert->execute([
            $row['name'],
            $row['code'],
            $category,
            $row['unit'],
            'GSO Supply Room',
            $stock,
            $reorderLevel,
            $reorderDate,
            $stock,
            $stock,
            implode(' | ', $noteParts),
        ]);
    }

    logAudit(
        $pdo,
        ['id' => 1, 'name' => 'Mhel Palermo', 'role' => 'admin', 'email' => 'mhelpalermo90@gmail.com'],
        'inventory',
        'ITEM_IMPORT_CSV',
        'Imported 169 GSO supply items from 2025 Semester Inventory sheet (total stock count: 111,314 units).',
        'inventory',
        'gso_supplies_2025_stock.csv'
    );

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "DB ERROR: " . $e->getMessage() . "\n");
    exit(1);
}

$stats = $pdo->query(
    'SELECT COUNT(*) AS total_rows,
            SUM(CASE WHEN item_code LIKE "SUP%" THEN 1 ELSE 0 END) AS sup_rows,
            SUM(CASE WHEN item_code LIKE "SUP%" THEN quantity_available ELSE 0 END) AS sup_stock,
            SUM(CASE WHEN is_obsolete = 0 THEN quantity_available ELSE 0 END) AS all_available
     FROM inventory_items'
)->fetch();

echo "IMPORT_OK total_rows={$stats['total_rows']} sup_rows={$stats['sup_rows']} sup_stock={$stats['sup_stock']} all_available={$stats['all_available']}\n";
