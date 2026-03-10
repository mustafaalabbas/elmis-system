<?php require __DIR__ . '/../layouts/guest_header.php'; ?>
<?php
$error = $error ?? null;
$success = $success ?? null;
?>

<div class="guest-page">
    <div class="guest-wrap">
        <div class="guest-brand-panel">
            <div class="guest-brand">
                <h2><?= Security::e(Lang::get('app.fund_name')) ?></h2>
                <h2><?= Security::e(Lang::get('app.name')) ?></h2>
                <p><?= Security::e(Lang::get('app.full_name')) ?></p>
            </div>

            <div class="guest-brand-meta">
                <div class="guest-meta-card">
                    <div class="guest-meta-title"><?= Security::e(Lang::get('login.portal')) ?></div>
                    <div class="guest-meta-text"><?= Security::e(Lang::get('login.portal_text')) ?></div>
                </div>

                <div class="guest-meta-card">
                    <div class="guest-meta-title"><?= Security::e(Lang::get('login.access')) ?></div>
                    <div class="guest-meta-text"><?= Security::e(Lang::get('login.access_text')) ?></div>
                </div>
            </div>
        </div>

        <div class="guest-form-panel">
            <div class="auth-card">
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px; flex-wrap:wrap;">
                    <a class="logout-btn" href="/eLMIS/public/index.php?route=login&lang=en"><?= Security::e(Lang::get('lang.english')) ?></a>
                    <a class="logout-btn" href="/eLMIS/public/index.php?route=login&lang=ar"><?= Security::e(Lang::get('lang.arabic')) ?></a>
                </div>

                <div class="auth-header">
                    <h2 class="auth-title"><?= Security::e(Lang::get('login.sign_in')) ?></h2>
                    <p class="auth-subtitle"><?= Security::e(Lang::get('login.subtitle')) ?></p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= Security::e((string)$error) ?></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?= Security::e((string)$success) ?></div>
                <?php endif; ?>

                <form method="POST" action="/eLMIS/public/index.php?route=do-login" class="auth-form">
                    <?= Security::csrfField(); ?>
                    <input type="hidden" name="lang" value="<?= Security::e(Lang::current()) ?>">

                    <div class="form-group">
                        <label class="form-label" for="username"><?= Security::e(Lang::get('login.username')) ?></label>
                        <input type="text" id="username" name="username" class="form-control" required autocomplete="username" value="<?= Security::e((string)($_POST['username'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password"><?= Security::e(Lang::get('login.password')) ?></label>
                        <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><?= Security::e(Lang::get('login.button')) ?></button>

                    <p class="text-muted small mb-0">
                        © 2026 <?= Security::e(Lang::get('login.department_footer')) ?><br>
                        <?= Security::e(Lang::get('login.footer')) ?>
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/guest_footer.php'; ?>
