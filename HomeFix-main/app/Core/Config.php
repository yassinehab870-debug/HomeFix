<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Read-only access to config/*.php arrays using dot notation ("app.name").
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    /**
     * @param string[] $files Config file names (without .php) to load from $directory.
     */
    public static function load(string $directory, array $files): void
    {
        foreach ($files as $name) {
            $path = $directory . '/' . $name . '.php';
            if (is_file($path)) {
                $data = require $path;
                if (is_array($data)) {
                    self::$items[$name] = $data;
                }
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $target = &self::$items;
        foreach ($segments as $segment) {
            if (!isset($target[$segment]) || !is_array($target[$segment])) {
                $target[$segment] = [];
            }
            $target = &$target[$segment];
        }
        $target = $value;
    }
}
