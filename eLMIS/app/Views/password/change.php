<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<div class="content-card">
    <h3><?= Security::e(Lang::get('password.title')) ?></h3>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= Security::e((string)$error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/eLMIS/public/index.php?route=update-password">
        <?= Security::csrfField(); ?>

        <div class="mb-3">
            <label class="form-label"><?= Security::e(Lang::get('password.new')) ?></label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label"><?= Security::e(Lang::get('password.confirm')) ?></label>
            <input type="password" name="confirm" class="form-control" required>
        </div>

        <button class="btn btn-primary"><?= Security::e(Lang::get('password.update')) ?></button>
    </form>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>
