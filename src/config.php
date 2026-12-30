<?php
declare(strict_types=1);

// All values come from the .env file in the project root. See src/Env.php.
require_once __DIR__ . '/Env.php';
env_load(dirname(__DIR__) . '/.env');

return [
    'app_name' => env('APP_NAME', 'BirrTrack'),
    'app_env' => env('APP_ENV', 'local'),
    'db' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env_int('DB_PORT', 3306),
        'name' => env('DB_NAME', 'expense_tracker'),
        'user' => env('DB_USER', 'root'),
        'pass' => env('DB_PASS', ''),
        'charset' => env('DB_CHARSET', 'utf8mb4'),
    ],
    'mail' => [
        'host' => env('MAIL_HOST', ''),
        'port' => env_int('MAIL_PORT', 587),
        'user' => env('MAIL_USER', ''),
        'pass' => env('MAIL_PASS', ''),
        'secure' => env('MAIL_SECURE', 'tls'),
        'from' => env('MAIL_FROM', 'no-reply@birrtrack.local'),
        'from_name' => env('MAIL_FROM_NAME', 'BirrTrack'),
    ],
];
