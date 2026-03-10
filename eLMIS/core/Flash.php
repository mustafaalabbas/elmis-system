<?php

class Flash
{
    private static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function set(string $type, string $message): void
    {
        self::start();
        $_SESSION['flash'][$type] = $message;
    }

    public static function get(string $type): ?string
    {
        self::start();

        if (!isset($_SESSION['flash'][$type])) {
            return null;
        }

        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);

        return $msg;
    }

    public static function has(string $type): bool
    {
        self::start();
        return isset($_SESSION['flash'][$type]);
    }

    public static function clear(): void
    {
        self::start();
        unset($_SESSION['flash']);
    }
}