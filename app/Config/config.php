<?php
declare(strict_types=1);

return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'dcrm_db',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'      => 'AkademiPlus Dersane CRM',
        'timezone'  => 'Europe/Istanbul',
        'debug'     => true,
        'upload_dir'=> dirname(__DIR__, 2) . '/assets/uploads/avatars',
        'upload_url'=> 'assets/uploads/avatars',
        'max_upload_bytes' => 3 * 1024 * 1024, // 3MB
    ],
];
