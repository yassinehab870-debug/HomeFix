<?php

declare(strict_types=1);

use App\Core\Env;

/*
 * Application settings. Override any value in a local, git-ignored .env file
 * (see .env.example). XAMPP defaults work out of the box.
 */
return [
    'name'       => 'HomeFix',
    'debug'      => Env::bool('APP_DEBUG', false),
    'timezone'   => 'Africa/Cairo',
    // Clean URLs need mod_rewrite (.htaccess). Set APP_CLEAN_URLS=false to use index.php?route=...
    'clean_urls' => Env::bool('APP_CLEAN_URLS', true),
    // Detected from SCRIPT_NAME at runtime when empty (e.g. "/HomeFix").
    'base_path'  => Env::get('APP_BASE_PATH', ''),

    'database' => [
        'host'     => Env::get('DB_HOST', '127.0.0.1'),
        'port'     => (int) Env::get('DB_PORT', '3306'),
        'name'     => Env::get('DB_NAME', 'homefix_db'),
        'user'     => Env::get('DB_USER', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
        'charset'  => 'utf8mb4',
    ],

    'session' => [
        'name'     => 'HOMEFIXSESSID',
        'lifetime' => 0,
        'samesite' => 'Lax',
    ],
];
