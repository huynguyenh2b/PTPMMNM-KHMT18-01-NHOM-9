<?php
declare(strict_types=1);

class Config
{
    private static array $env = [];

    public static function load(string $envPath): void
    {
        if (!file_exists($envPath)) {
            return;
        }
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $val] = explode('=', $line, 2);
            self::$env[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::$env[$key] ?? (getenv($key) !== false ? (string)getenv($key) : $default);
    }
}
