<?php
declare(strict_types=1);

function getDatabase(array $config): PDO
{
    $db = $config['db'];
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', $db['host'], $db['port'], $db['charset']);
    $server = new PDO($serverDsn, $db['user'], $db['pass'], $options);
    $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $db['name']);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $dbName, $db['charset']);
    $pdo = new PDO($dsn, $db['user'], $db['pass'], $options);

    initializeSchema($pdo, $config);
    return $pdo;
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
         LIMIT 1'
    );
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetch();
}

function ensureColumn(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!columnExists($pdo, $table, $column)) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }
}

function initializeSchema(PDO $pdo, array $config): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            employee_id VARCHAR(50) NULL UNIQUE,
            email VARCHAR(150) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM("admin", "staff", "faculty", "student") NOT NULL DEFAULT "student",
            department VARCHAR(120) NULL,
            contact_number VARCHAR(40) NULL,
            status ENUM("active", "inactive") NOT NULL DEFAULT "active",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    // Safe upgrades if migrating from an older schema
    $pdo->exec('ALTER TABLE users MODIFY COLUMN role ENUM("admin", "staff", "faculty", "student") NOT NULL DEFAULT "student"');
    ensureColumn($pdo, 'users', 'department', 'VARCHAR(120) NULL');
    ensureColumn($pdo, 'users', 'contact_number', 'VARCHAR(40) NULL');
    ensureColumn($pdo, 'users', 'status', 'ENUM("active", "inactive") NOT NULL DEFAULT "active"');
    ensureColumn($pdo, 'users', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS inventory_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            item_name VARCHAR(150) NOT NULL,
            item_code VARCHAR(50) NOT NULL UNIQUE,
            category VARCHAR(80) NOT NULL DEFAULT "General Equipment",
            unit_name VARCHAR(50) NOT NULL DEFAULT "piece",
            location_name VARCHAR(150) NOT NULL,
            item_condition ENUM("excellent", "good", "fair", "damaged", "obsolete") NOT NULL DEFAULT "good",
            beginning_inventory INT UNSIGNED NOT NULL DEFAULT 0,
            reorder_level INT UNSIGNED NOT NULL DEFAULT 0,
            reorder_quantity INT UNSIGNED NOT NULL DEFAULT 0,
            reorder_date DATE NULL,
            quantity_total INT UNSIGNED NOT NULL DEFAULT 0,
            quantity_available INT UNSIGNED NOT NULL DEFAULT 0,
            quantity_out INT UNSIGNED NOT NULL DEFAULT 0,
            is_obsolete TINYINT(1) NOT NULL DEFAULT 0,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec('ALTER TABLE inventory_items MODIFY COLUMN item_condition ENUM("excellent", "good", "fair", "damaged", "obsolete") NOT NULL DEFAULT "good"');
    ensureColumn($pdo, 'inventory_items', 'category', 'VARCHAR(80) NOT NULL DEFAULT "General Equipment"');
    ensureColumn($pdo, 'inventory_items', 'unit_name', 'VARCHAR(50) NOT NULL DEFAULT "piece"');
    ensureColumn($pdo, 'inventory_items', 'beginning_inventory', 'INT UNSIGNED NOT NULL DEFAULT 0');
    ensureColumn($pdo, 'inventory_items', 'reorder_level', 'INT UNSIGNED NOT NULL DEFAULT 0');
    ensureColumn($pdo, 'inventory_items', 'reorder_quantity', 'INT UNSIGNED NOT NULL DEFAULT 0');
    ensureColumn($pdo, 'inventory_items', 'reorder_date', 'DATE NULL');
    ensureColumn($pdo, 'inventory_items', 'quantity_out', 'INT UNSIGNED NOT NULL DEFAULT 0');
    ensureColumn($pdo, 'inventory_items', 'is_obsolete', 'TINYINT(1) NOT NULL DEFAULT 0');
    ensureColumn($pdo, 'inventory_items', 'notes', 'TEXT NULL');
    ensureColumn($pdo, 'inventory_items', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS borrowing_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            reference_code VARCHAR(30) NULL UNIQUE,
            user_id INT UNSIGNED NULL,
            borrower_name VARCHAR(120) NOT NULL DEFAULT "",
            borrower_role VARCHAR(30) NOT NULL DEFAULT "student",
            borrower_email VARCHAR(150) NOT NULL,
            item_id INT UNSIGNED NULL,
            item_name VARCHAR(150) NOT NULL,
            item_code VARCHAR(50) NOT NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            purpose TEXT NOT NULL,
            borrow_at DATETIME NOT NULL,
            return_at DATETIME NOT NULL,
            actual_return_at DATETIME NULL,
            status ENUM("pending", "approved", "borrowed", "returned", "rejected", "cancelled") NOT NULL DEFAULT "pending",
            admin_remarks TEXT NULL,
            return_condition VARCHAR(50) NULL,
            approved_by INT UNSIGNED NULL,
            verification_hash CHAR(64) NULL UNIQUE,
            verification_expires_at DATETIME NULL,
            verified_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_borrowing_user (user_id),
            INDEX idx_borrowing_item (item_id),
            INDEX idx_borrowing_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    ensureColumn($pdo, 'borrowing_requests', 'reference_code', 'VARCHAR(30) NULL UNIQUE');
    ensureColumn($pdo, 'borrowing_requests', 'user_id', 'INT UNSIGNED NULL');
    ensureColumn($pdo, 'borrowing_requests', 'borrower_name', 'VARCHAR(120) NOT NULL DEFAULT ""');
    ensureColumn($pdo, 'borrowing_requests', 'borrower_role', 'VARCHAR(30) NOT NULL DEFAULT "student"');
    ensureColumn($pdo, 'borrowing_requests', 'item_id', 'INT UNSIGNED NULL');
    ensureColumn($pdo, 'borrowing_requests', 'actual_return_at', 'DATETIME NULL');
    ensureColumn($pdo, 'borrowing_requests', 'status', 'ENUM("pending", "approved", "borrowed", "returned", "rejected", "cancelled") NOT NULL DEFAULT "pending"');
    ensureColumn($pdo, 'borrowing_requests', 'admin_remarks', 'TEXT NULL');
    ensureColumn($pdo, 'borrowing_requests', 'return_condition', 'VARCHAR(50) NULL');
    ensureColumn($pdo, 'borrowing_requests', 'approved_by', 'INT UNSIGNED NULL');
    ensureColumn($pdo, 'borrowing_requests', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
    $pdo->exec('ALTER TABLE borrowing_requests MODIFY COLUMN verification_hash CHAR(64) NULL');
    $pdo->exec('ALTER TABLE borrowing_requests MODIFY COLUMN verification_expires_at DATETIME NULL');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS notifications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL,
            target_role VARCHAR(20) NULL,
            title VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            type ENUM("info", "success", "warning", "danger") NOT NULL DEFAULT "info",
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_notifications_user (user_id),
            INDEX idx_notifications_role (target_role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS email_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            recipient_email VARCHAR(150) NOT NULL,
            recipient_name VARCHAR(120) NULL,
            subject VARCHAR(200) NOT NULL,
            body_html MEDIUMTEXT NOT NULL,
            delivery_method ENUM("smtp", "php_mail", "logged_only") NOT NULL DEFAULT "logged_only",
            status ENUM("sent", "logged", "failed") NOT NULL DEFAULT "logged",
            error_message TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email_logs_recipient (recipient_email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(80) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS audit_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL,
            actor_name VARCHAR(120) NOT NULL,
            actor_role VARCHAR(30) NOT NULL DEFAULT "system",
            actor_email VARCHAR(150) NULL,
            module VARCHAR(40) NOT NULL,
            action VARCHAR(80) NOT NULL,
            entity_type VARCHAR(40) NULL,
            entity_id VARCHAR(60) NULL,
            description TEXT NOT NULL,
            ip_address VARCHAR(64) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_created (created_at),
            INDEX idx_audit_module (module),
            INDEX idx_audit_action (action),
            INDEX idx_audit_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS purchase_orders (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            po_number VARCHAR(30) NOT NULL UNIQUE,
            item_id INT UNSIGNED NULL,
            item_code VARCHAR(50) NULL,
            item_name VARCHAR(150) NOT NULL,
            supplier_name VARCHAR(150) NOT NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            unit_name VARCHAR(50) NOT NULL DEFAULT "PC",
            unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            status ENUM("draft", "pending", "approved", "received", "cancelled") NOT NULL DEFAULT "pending",
            expected_date DATE NULL,
            received_at DATETIME NULL,
            remarks TEXT NULL,
            created_by INT UNSIGNED NULL,
            created_by_name VARCHAR(120) NULL,
            approved_by INT UNSIGNED NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_po_status (status),
            INDEX idx_po_item (item_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    seedDefaultSettings($pdo, $config);
    seedDefaultUsers($pdo);
    seedDefaultItems($pdo);
}

function seedDefaultSettings(PDO $pdo, array $config): void
{
    $mail = $config['mail'];
    $defaults = [
        'smtp_enabled' => $mail['smtp_enabled'] ? '1' : '0',
        'smtp_host' => (string)$mail['smtp_host'],
        'smtp_port' => (string)$mail['smtp_port'],
        'smtp_encryption' => (string)$mail['smtp_encryption'],
        'smtp_username' => (string)$mail['smtp_username'],
        'smtp_password' => (string)$mail['smtp_password'],
        'smtp_from_email' => (string)$mail['from_email'],
        'smtp_from_name' => (string)$mail['from_name'],
    ];

    $stmt = $pdo->prepare('INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($defaults as $key => $value) {
        $stmt->execute([$key, $value]);
    }
}

function seedDefaultUsers(PDO $pdo): void
{
    $defaults = [
        ['Mhel Palermo', 'GSO-ADMIN-001', 'mhelpalermo90@gmail.com', 'dikoalam', 'admin', 'General Services Office', '0917-100-0001'],
        ['Maria Santos', 'GSO-2026-001', 'maria.santos@trimex.edu.ph', 'dikoalam', 'staff', 'General Services Office', '0917-100-0002'],
        ['Prof. Carlos Reyes', 'FAC-2026-001', 'carlos.reyes@trimex.edu.ph', 'dikoalam', 'faculty', 'College of Computer Studies', '0917-200-0010'],
        ['Juan Dela Cruz', 'STU-2026-001', 'juan.delacruz@trimex.edu.ph', 'dikoalam', 'student', 'BS Information Technology', '0917-300-0025'],
    ];

    $find = $pdo->prepare('SELECT id, employee_id FROM users WHERE email = ? LIMIT 1');
    $insert = $pdo->prepare(
        'INSERT INTO users (name, employee_id, email, password_hash, role, department, contact_number, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, "active")'
    );

    foreach ($defaults as [$name, $empId, $email, $password, $role, $dept, $contact]) {
        $find->execute([$email]);
        if (!$find->fetch()) {
            $insert->execute([$name, $empId, $email, password_hash($password, PASSWORD_DEFAULT), $role, $dept, $contact]);
        }
    }
}

function seedDefaultItems(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM inventory_items')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $items = [
        ['LCD Projector (Epson EB-X06)', 'PRJ-0045', 'Audio-Visual', 'unit', 'GSO Room 102', 'excellent', 4, 2, 0, null, 4, 4, 0, 0, 'Includes power cord, HDMI cable, and remote control.'],
        ['Wireless Microphone Set', 'AUD-0012', 'Audio-Visual', 'set', 'GSO Room 201', 'good', 6, 2, 0, null, 6, 6, 0, 0, 'Dual handheld UHF wireless microphones with receiver.'],
        ['Heavy-Duty Tripod Stand', 'TLS-0034', 'Accessories', 'piece', 'GSO Room 102', 'good', 8, 3, 0, null, 8, 8, 0, 0, 'Adjustable aluminum tripod for cameras and projectors.'],
        ['Extension Cord (20m Heavy Duty)', 'ELC-0056', 'Electrical', 'piece', 'GSO Storage A', 'fair', 10, 4, 0, null, 10, 10, 0, 0, 'Surge-protected multi-outlet 20-meter wheel cord.'],
        ['Folding Monobloc Table (6ft)', 'FRN-0102', 'Furniture', 'piece', 'GSO Annex', 'good', 15, 5, 0, null, 15, 15, 0, 0, 'Standard event folding table for school functions.'],
        ['Portable PA Speaker System', 'AUD-0029', 'Audio-Visual', 'unit', 'GSO Room 201', 'excellent', 3, 2, 0, null, 3, 3, 0, 0, 'Rechargeable Bluetooth PA speaker with stand.'],
        ['HDMI Cable (10m)', 'CAB-0019', 'Accessories', 'piece', 'GSO Storage A', 'good', 2, 3, 5, date('Y-m-d'), 2, 2, 0, 0, 'Low-stock item flagged for restocking.'],
        ['Overhead Projector (Legacy OHP)', 'PRJ-0008', 'Audio-Visual', 'unit', 'GSO Disposal Area', 'obsolete', 2, 0, 0, null, 2, 0, 0, 1, 'Obsolete unit scheduled for removal from active inventory.'],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO inventory_items
         (item_name, item_code, category, unit_name, location_name, item_condition, beginning_inventory, reorder_level, reorder_quantity, reorder_date, quantity_total, quantity_available, quantity_out, is_obsolete, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($items as $item) {
        $stmt->execute($item);
    }
}
