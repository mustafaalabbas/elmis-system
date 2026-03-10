<?php

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
    }

    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        self::start();
        return !empty($_SESSION['user']);
    }

    public static function id(): ?int
    {
        self::start();
        return isset($_SESSION['user']['user_id']) ? (int)$_SESSION['user']['user_id'] : null;
    }

    public static function role(): ?string
    {
        self::start();
        return $_SESSION['user']['role_name'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isReviewer(): bool
    {
        return self::role() === 'reviewer';
    }

    public static function isUser(): bool
    {
        return self::role() === 'user';
    }

    public static function canReview(): bool
    {
        return self::isAdmin() || self::isReviewer();
    }

    public static function logout(): void
    {
        self::start();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }

        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: /eLMIS/public/index.php?route=login');
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();

        if (!self::isAdmin()) {
            Flash::set('danger', Lang::get('flash.access_denied'));
            header('Location: /eLMIS/public/index.php?route=dashboard');
            exit;
        }
    }

    public static function requireReviewerOrAdmin(): void
    {
        self::requireLogin();

        if (!self::canReview()) {
            Flash::set('danger', Lang::get('flash.access_denied'));
            header('Location: /eLMIS/public/index.php?route=dashboard');
            exit;
        }
    }
}
