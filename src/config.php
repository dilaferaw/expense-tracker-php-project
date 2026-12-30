<?php
declare(strict_types=1);

return [
    'app_name' => 'BirrTrack',
    'app_env' => 'local',
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'expense_tracker',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'host' => '',
        'port' => 587,
        'user' => '',
        'pass' => '',
        'secure' => 'tls',
        'from' => 'no-reply@birrtrack.local',
        'from_name' => 'BirrTrack',
    ],
];
