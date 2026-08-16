<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'Buchungskalender',
        'base_url' => getenv('APP_BASE_URL') ?: 'http://localhost:8000',
        'mail_from' => getenv('APP_MAIL_FROM') ?: 'no-reply@example.com',
        'mail_enabled' => filter_var(getenv('APP_MAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'mail_log' => getenv('APP_MAIL_LOG') ?: __DIR__ . '/var/mail.log',
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_NAME') ?: '',
        'user' => getenv('DB_USER') ?: '',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],
];
