<?php

declare(strict_types=1);

/**
 * Application bootstrap: autoloading, environment, configuration and error handling.
 *
 * Shared by the front controller (index.php), CLI scripts and the PHPUnit bootstrap.
 * It never starts a session or sends output, so it is safe to include anywhere.
 */

use App\Core\Config;
use App\Core\Env;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
} else {
    // Fallback PSR-4 autoloader so the app runs without Composer (decision D10).
    spl_autoload_register(static function (string $class): void {
        $prefix = 'App\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
    require_once BASE_PATH . '/app/helpers.php';
}

Env::load(BASE_PATH . '/.env');
Config::load(BASE_PATH . '/config', ['app']);

date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Cairo'));
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', Config::get('app.debug', false) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

// Promote warnings/notices to exceptions so nothing fails silently.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
