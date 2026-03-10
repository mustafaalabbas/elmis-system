<?php

class Lang
{
    private static array $translations = [];
    private static string $current = 'en';

    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $requested = $_GET['lang'] ?? $_POST['lang'] ?? ($_SESSION['lang'] ?? 'en');
        $requested = in_array($requested, ['en', 'ar'], true) ? $requested : 'en';

        $_SESSION['lang'] = $requested;
        self::$current = $requested;

        $file = __DIR__ . '/../lang/' . self::$current . '.php';
        self::$translations = file_exists($file) ? require $file : [];
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function isRtl(): bool
    {
        return self::$current === 'ar';
    }

    public static function dir(): string
    {
        return self::isRtl() ? 'rtl' : 'ltr';
    }

    public static function get(string $key, ?string $fallback = null): string
    {
        return self::$translations[$key] ?? $fallback ?? $key;
    }

    public static function line(string $key, array $replace = [], ?string $fallback = null): string
    {
        $text = self::get($key, $fallback);

        foreach ($replace as $name => $value) {
            $text = str_replace('{' . $name . '}', (string)$value, $text);
        }

        return $text;
    }
}
