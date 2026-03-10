<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<?php
$totalPages = max(1, (int)ceil(($total ?? 0) / max(1, (int)($perPage ?? 10))));
$page = (int)($page ?? 1);
$action = $action ?? '';
$search = $search ?? '';
$dateFrom = $dateFrom ?? '';
$dateTo = $dateTo ?? '';
$logs = $logs ?? [];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('audit.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('audit.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <form method="GET" action="/eLMIS/public/index.php" class="filter-bar filter-bar-extended">
        <input type="hidden" name="route" value="audit">

        <select name="action" class="form-control">
            <option value=""><?= Security::e(Lang::get('audit.all_actions')) ?></option>
            <option value="SAVE_PROGRAM_ENTRY" <?= $action === 'SAVE_PROGRAM_ENTRY' ? 'selected' : '' ?>>SAVE_PROGRAM_ENTRY</option>
            <option value="SUBMIT" <?= $action === 'SUBMIT' ? 'selected' : '' ?>>SUBMIT</option>
            <option value="APPROVE" <?= $action === 'APPROVE' ? 'selected' : '' ?>>APPROVE</option>
            <option value="REJECT" <?= $action === 'REJECT' ? 'selected' : '' ?>>REJECT</option>
            <option value="UPDATE_USER" <?= $action === 'UPDATE_USER' ? 'selected' : '' ?>>UPDATE_USER</option>
        </select>

        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="<?= Security::e(Lang::get('audit.search_placeholder')) ?>"
            value="<?= Security::e((string)$search) ?>"
        >

        <input type="date" name="date_from" class="form-control" value="<?= Security::e((string)$dateFrom) ?>">
        <input type="date" name="date_to" class="form-control" value="<?= Security::e((string)$dateTo) ?>">

        <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('common.filter')) ?></button>
        <a href="/eLMIS/public/index.php?route=audit" class="btn btn-outline-secondary"><?= Security::e(Lang::get('common.reset')) ?></a>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table enterprise-table">
            <thead>
                <tr>
                    <th><?= Security::e(Lang::get('submissions.id')) ?></th>
                    <th><?= Security::e(Lang::get('audit.user')) ?></th>
                    <th><?= Security::e(Lang::get('audit.action')) ?></th>
                    <th><?= Security::e(Lang::get('audit.entity')) ?></th>
                    <th><?= Security::e(Lang::get('audit.record_id')) ?></th>
                    <th><?= Security::e(Lang::get('audit.details')) ?></th>
                    <th><?= Security::e(Lang::get('audit.created_at')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $row): ?>
                        <?php
                        $badgeClass = match ((string)$row['action_type']) {
                            'APPROVE' => 'text-bg-success',
                            'REJECT' => 'text-bg-danger',
                            'SUBMIT' => 'text-bg-warning',
                            'UPDATE_USER' => 'text-bg-primary',
                            default => 'text-bg-secondary'
                        };
                        ?>
                        <tr>
                            <td>#<?= (int)$row['audit_id'] ?></td>
                            <td><?= Security::e((string)$row['full_name']) ?></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= Security::e((string)$row['action_type']) ?>
                                </span>
                            </td>
                            <td><?= Security::e((string)$row['entity_name']) ?></td>
                            <td><?= !empty($row['entity_id']) ? (int)$row['entity_id'] : '<span class="text-muted">—</span>' ?></td>
                            <td style="max-width:320px;">
                                <?= !empty($row['action_details'])
                                    ? nl2br(Security::e((string)$row['action_details']))
                                    : '<span class="text-muted">—</span>' ?>
                            </td>
                            <td>
                                <?= !empty($row['created_at'])
                                    ? date('Y-m-d H:i', strtotime((string)$row['created_at']))
                                    : '—' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted"><?= Security::e(Lang::get('audit.no_rows')) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-wrap">
            <ul class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="/eLMIS/public/index.php?route=audit&action=<?= urlencode((string)$action) ?>&search=<?= urlencode((string)$search) ?>&date_from=<?= urlencode((string)$dateFrom) ?>&date_to=<?= urlencode((string)$dateTo) ?>&page=<?= $i ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>