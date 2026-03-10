<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('users.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('users.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <form method="GET" action="/eLMIS/public/index.php" class="filter-bar">
        <input type="hidden" name="route" value="users">

        <input type="text" name="search" class="form-control" placeholder="<?= Security::e(Lang::get('users.search_placeholder')) ?>" value="<?= Security::e($search ?? '') ?>">
        <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('common.search')) ?></button>
        <a href="/eLMIS/public/index.php?route=users" class="btn btn-outline-secondary"><?= Security::e(Lang::get('common.reset')) ?></a>
    </form>
</div>

<div class="content-card mb-4">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
        <div>
            <div class="text-muted" style="font-size:14px;"><?= Security::e(Lang::get('users.total_users')) ?></div>
            <div style="font-size:28px; font-weight:800; color:#111827;"><?= (int)($totalRows ?? 0) ?></div>
        </div>

        <div>
            <div class="text-muted" style="font-size:14px;"><?= Security::e(Lang::get('data_entry.page')) ?></div>
            <div style="font-size:20px; font-weight:700; color:#111827;"><?= (int)($page ?? 1) ?> / <?= (int)($totalPages ?? 1) ?></div>
        </div>

        <a href="/eLMIS/public/index.php?route=users-create" class="btn btn-primary"><?= Security::e(Lang::get('users.add_new')) ?></a>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table enterprise-table">
            <thead>
                <tr>
                    <th><?= Security::e(Lang::get('users.user')) ?></th>
                    <th><?= Security::e(Lang::get('users.facility')) ?></th>
                    <th><?= Security::e(Lang::get('users.state')) ?></th>
                    <th><?= Security::e(Lang::get('users.role')) ?></th>
                    <th><?= Security::e(Lang::get('users.status')) ?></th>
                    <th><?= Security::e(Lang::get('users.password_flag')) ?></th>
                    <th><?= Security::e(Lang::get('common.action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <strong><?= Security::e($u['full_name']) ?></strong><br>
                                <span class="text-muted"><?= Security::e($u['username']) ?></span>
                                <?php if (!empty($u['email'])): ?>
                                    <br><span class="text-muted"><?= Security::e($u['email']) ?></span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($u['hfcode']) || !empty($u['hfname'])): ?>
                                    <strong><?= Security::e($u['hfcode']) ?></strong><br>
                                    <span class="text-muted"><?= Security::e($u['hfname']) ?></span>
                                    <?php if (!empty($u['localityname'])): ?>
                                        <br><span class="text-muted"><?= Security::e($u['localityname']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted"><?= Security::e(Lang::get('users.not_assigned')) ?></span>
                                <?php endif; ?>
                            </td>

                            <td><?= !empty($u['state_code']) ? Security::e($u['state_code']) : '<span class="text-muted">—</span>' ?></td>

                            <td>
                                <?php $roleName = (string)($u['role_name'] ?? 'user'); ?>
                                <?php if ($roleName === 'admin'): ?>
                                    <span class="badge text-bg-danger"><?= Security::e(Lang::get('role.admin')) ?></span>
                                <?php elseif ($roleName === 'reviewer'): ?>
                                    <span class="badge text-bg-warning"><?= Security::e(Lang::get('role.reviewer')) ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-primary"><?= Security::e(Lang::get('role.user')) ?></span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <span class="badge text-bg-success"><?= Security::e(Lang::get('users.active')) ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger"><?= Security::e(Lang::get('users.inactive')) ?></span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ((int)$u['must_change_password'] === 1): ?>
                                    <span class="badge text-bg-warning"><?= Security::e(Lang::get('users.must_change')) ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary"><?= Security::e(Lang::get('users.normal')) ?></span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a href="/eLMIS/public/index.php?route=users-edit&id=<?= (int)$u['user_id'] ?>" class="btn btn-primary btn-sm"><?= Security::e(Lang::get('users.edit')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted"><?= Security::e(Lang::get('users.no_rows')) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (($totalPages ?? 1) > 1): ?>
        <div class="pagination-wrap">
            <ul class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === (int)$page ? 'active' : '' ?>">
                        <a class="page-link" href="/eLMIS/public/index.php?route=users&search=<?= urlencode((string)$search) ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>