<?php
declare(strict_types=1);

return [
    'app_name' => 'GSO Equipment Inventory System',
    'institution' => 'Trimex Colleges Inc.',
    'db' => [
        'host' => getenv('GSO_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('GSO_DB_PORT') ?: '3306',
        'name' => getenv('GSO_DB_NAME') ?: 'gsoinventory',
        'user' => getenv('GSO_DB_USER') ?: 'root',
        'pass' => getenv('GSO_DB_PASS') !== false ? (string)getenv('GSO_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from_email' => getenv('GSO_MAIL_FROM') ?: 'no-reply@trimex.edu.ph',
        'from_name' => 'Trimex GSO Equipment Inventory',
        'smtp_enabled' => getenv('GSO_SMTP_ENABLED') === '1',
        'smtp_host' => getenv('GSO_SMTP_HOST') ?: '',
        'smtp_port' => (int)(getenv('GSO_SMTP_PORT') ?: 587),
        'smtp_encryption' => getenv('GSO_SMTP_ENCRYPTION') ?: 'tls',
        'smtp_username' => getenv('GSO_SMTP_USER') ?: '',
        'smtp_password' => getenv('GSO_SMTP_PASS') ?: '',
    ],
];
