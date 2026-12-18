<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Holds the application container so view helpers (url(), csrf_field(), old()) can reach
 * shared services without passing them into every template.
 */
final class App
{
    private static ?Container $container = null;

    public static function setContainer(?Container $container): void
    {
        self::$container = $container;
    }

    public static function container(): Container
    {
        if (self::$container === null) {
            throw new RuntimeException('Application container has not been initialised.');
        }
        return self::$container;
    }

    public static function hasContainer(): bool
    {
        return self::$container !== null;
    }
}
