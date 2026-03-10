<?php
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../core/Lang.php';
require_once __DIR__ . '/../../../core/Security.php';
require_once __DIR__ . '/../../../core/Flash.php';

Auth::start();

$user = Auth::user() ?? [];
$currentRoute = $_GET['route'] ?? 'dashboard';
$currentLang = $_SESSION['lang'] ?? 'en';

$isArabic = $currentLang === 'ar';
$dir = $isArabic ? 'rtl' : 'ltr';
$langCode = $isArabic ? 'ar' : 'en';

$roleName = strtolower((string)($user['role_name'] ?? ''));

if (!function_exists('navActive')) {
    function navActive(array $routes, string $currentRoute): string
    {
        return in_array($currentRoute, $routes, true) ? 'active' : '';
    }
}

$flashTypes = ['success', 'danger', 'warning', 'info'];
$flashMessages = [];

foreach ($flashTypes as $type) {
    if (method_exists('Flash', 'has')) {
        if (Flash::has($type)) {
            $flashMessages[$type] = Flash::get($type);
        }
    } else {
        $message = Flash::get($type);
        if (!empty($message)) {
            $flashMessages[$type] = $message;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= Security::e($langCode) ?>" dir="<?= Security::e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e(Lang::get('app.full_name')) ?></title>
    <link rel="stylesheet" href="/eLMIS/public/assets/css/style.css">
</head>
<body class="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<div class="app-shell">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark">eL</div>
            <div class="brand-text">
                <div class="brand-title"><?= Security::e(Lang::get('app.name')) ?></div>
                <div class="brand-subtitle"><?= Security::e(Lang::get('app.fund_name')) ?></div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="/eLMIS/public/index.php?route=dashboard" class="nav-link <?= navActive(['dashboard'], $currentRoute) ?>">
                <?= Security::e(Lang::get('nav.dashboard')) ?>
            </a>

            <?php if (in_array($roleName, ['admin', 'user'], true)): ?>
                <a href="/eLMIS/public/index.php?route=data-entry" class="nav-link <?= navActive(['data-entry'], $currentRoute) ?>">
                    <?= Security::e(Lang::get('nav.data_entry')) ?>
                </a>

                <a href="/eLMIS/public/index.php?route=submissions" class="nav-link <?= navActive(['submissions'], $currentRoute) ?>">
                    <?= Security::e(Lang::get('nav.submissions')) ?>
                </a>
            <?php endif; ?>

            <?php if (in_array($roleName, ['admin', 'reviewer'], true)): ?>
                <a href="/eLMIS/public/index.php?route=approvals" class="nav-link <?= navActive(['approvals', 'approvals-approve', 'approvals-reject'], $currentRoute) ?>">
                    <?= Security::e(Lang::get('nav.approvals')) ?>
                </a>

                <a href="/eLMIS/public/index.php?route=reports" class="nav-link <?= navActive(['reports'], $currentRoute) ?>">
                    <?= Security::e(Lang::get('nav.reports')) ?>
                </a>
            <?php endif; ?>

            <?php if ($roleName === 'admin'): ?>
                <a href="/eLMIS/public/index.php?route=audit" class="nav-link <?= navActive(['audit'], $currentRoute) ?>">
                    <?= Security::e(Lang::get('nav.audit')) ?>
                </a>

                <a href="/eLMIS/public/index.php?route=users" class="nav-link <?= navActive(['users', 'create-user', 'edit-user', 'users-create', 'users-store', 'users-edit', 'users-save'], $currentRoute) ?>">
                    <?= Security::e(Lang::get('nav.users')) ?>
                </a>
            <?php endif; ?>

            <a href="/eLMIS/public/index.php?route=change-password" class="nav-link <?= navActive(['change-password'], $currentRoute) ?>">
                <?= Security::e(Lang::get('nav.change_password')) ?>
            </a>

            <a href="/eLMIS/public/index.php?route=logout" class="nav-link">
                <?= Security::e(Lang::get('nav.logout')) ?>
            </a>
        </nav>
    </aside>

    <div class="main-panel">
        <header class="topbar">
            <div class="topbar-left">
                <div class="topbar-title"><?= Security::e(Lang::get('app.full_name')) ?></div>
            </div>

            <div class="topbar-right">
                <div class="user-tools">
                    <form method="POST" action="/eLMIS/public/index.php?route=set-lang" class="lang-switcher">
                        <?= Security::csrfField(); ?>
                        <select name="lang" class="lang-select" onchange="this.form.submit()">
                            <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>
                                <?= Security::e(Lang::get('lang.english')) ?>
                            </option>
                            <option value="ar" <?= $currentLang === 'ar' ? 'selected' : '' ?>>
                                <?= Security::e(Lang::get('lang.arabic')) ?>
                            </option>
                        </select>
                    </form>

                    <div class="user-chip">
                        <div class="user-chip-name">
                            <?= Security::e((string)($user['full_name'] ?? $user['username'] ?? 'User')) ?>
                        </div>
                        <div class="user-chip-role">
                            <?php
                            if ($roleName === 'admin') {
                                echo Security::e(Lang::get('role.admin'));
                            } elseif ($roleName === 'reviewer') {
                                echo Security::e(Lang::get('role.reviewer'));
                            } else {
                                echo Security::e(Lang::get('role.user'));
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="main-content">
            <?php if (!empty($flashMessages)): ?>
                <div class="flash-stack">
                    <?php foreach ($flashMessages as $type => $message): ?>
                        <div class="flash-message flash-<?= Security::e($type) ?>">
                            <?= Security::e((string)$message) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>