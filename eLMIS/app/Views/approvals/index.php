<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<?php
$totalPages = max(1, (int)ceil(($total ?? 0) / max(1, (int)($perPage ?? 10))));
$entries = $entries ?? [];
$search = $search ?? '';
$dateFrom = $dateFrom ?? '';
$dateTo = $dateTo ?? '';
$page = (int)($page ?? 1);
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('approvals.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('approvals.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <form method="GET" action="/eLMIS/public/index.php" class="filter-bar filter-bar-extended">
        <input type="hidden" name="route" value="approvals">

        <input type="text" name="search" class="form-control" placeholder="<?= Security::e(Lang::get('approvals.search_placeholder')) ?>" value="<?= Security::e((string)$search) ?>">
        <input type="date" name="date_from" class="form-control" value="<?= Security::e((string)$dateFrom) ?>">
        <input type="date" name="date_to" class="form-control" value="<?= Security::e((string)$dateTo) ?>">

        <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('common.filter')) ?></button>
        <a href="/eLMIS/public/index.php?route=approvals" class="btn btn-outline-secondary"><?= Security::e(Lang::get('common.reset')) ?></a>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table enterprise-table">
            <thead>
                <tr>
                    <th><?= Security::e(Lang::get('submissions.id')) ?></th>
                    <th><?= Security::e(Lang::get('submissions.month')) ?></th>
                    <th><?= Security::e(Lang::get('approvals.facility_user')) ?></th>
                    <th><?= Security::e(Lang::get('approvals.program_item')) ?></th>
                    <th><?= Security::e(Lang::get('approvals.stock_data')) ?></th>
                    <th><?= Security::e(Lang::get('approvals.request')) ?></th>
                    <th><?= Security::e(Lang::get('data_entry.remarks')) ?></th>
                    <th style="min-width:280px;"><?= Security::e(Lang::get('approvals.review_action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($entries)): ?>
                    <?php foreach ($entries as $row): ?>
                        <tr>
                            <td>#<?= (int)$row['temp_id'] ?></td>

                            <td>
                                <strong><?= Security::e((string)$row['report_month']) ?></strong><br>
                                <span class="text-muted"><?= Security::e((string)$row['entered_at']) ?></span>
                            </td>

                            <td>
                                <strong><?= Security::e((string)$row['hfname']) ?></strong><br>
                                <span class="text-muted">
                                    <?= Security::e((string)$row['hfcode']) ?>
                                    <?php if (!empty($row['localityname'])): ?>
                                        / <?= Security::e((string)$row['localityname']) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($row['state_code'])): ?>
                                        / <?= Security::e((string)$row['state_code']) ?>
                                    <?php endif; ?>
                                </span>
                                <br>
                                <span class="text-muted"><?= Security::e(Lang::get('approvals.entered_by')) ?>: <?= Security::e((string)$row['entered_by_name']) ?></span>
                            </td>

                            <td>
                                <strong><?= Security::e((string)$row['program']) ?></strong><br>
                                <span class="text-muted"><?= Security::e((string)$row['item_desc']) ?></span><br>
                                <span class="text-muted">
                                    <?= Security::e((string)$row['item_code']) ?>
                                    <?php if (!empty($row['variant_code'])): ?>
                                        / <?= Security::e((string)$row['variant_code']) ?>
                                    <?php endif; ?>
                                </span>
                            </td>

                            <td>
                                <div><strong><?= Security::e(Lang::get('approvals.ob')) ?>:</strong> <?= Security::e((string)$row['opening_balance']) ?></div>
                                <div><strong><?= Security::e(Lang::get('approvals.received')) ?>:</strong> <?= Security::e((string)$row['received_qty']) ?></div>
                                <div><strong><?= Security::e(Lang::get('approvals.dispensed')) ?>:</strong> <?= Security::e((string)$row['dispensed_qty']) ?></div>
                                <div><strong><?= Security::e(Lang::get('approvals.losses')) ?>:</strong> <?= Security::e((string)$row['losses_qty']) ?></div>
                                <div><strong><?= Security::e(Lang::get('approvals.cb')) ?>:</strong> <?= Security::e((string)$row['closing_balance']) ?></div>
                            </td>

                            <td>
                                <strong><?= Security::e((string)$row['requested_qty']) ?></strong>
                                <?php if (!empty($row['item_uom'])): ?>
                                    <?= Security::e((string)$row['item_uom']) ?>
                                <?php endif; ?>
                            </td>

                            <td style="max-width:220px;">
                                <?= !empty($row['remarks']) ? nl2br(Security::e((string)$row['remarks'])) : '<span class="text-muted">—</span>' ?>
                            </td>

                            <td>
                                <div style="display:flex; flex-direction:column; gap:10px;">
                                    <form method="POST" action="/eLMIS/public/index.php?route=approvals-approve" style="display:flex; flex-direction:column; gap:8px;">
                                        <?= Security::csrfField(); ?>
                                        <input type="hidden" name="temp_id" value="<?= (int)$row['temp_id'] ?>">
                                        <textarea name="review_notes" class="form-control" rows="2" placeholder="<?= Security::e(Lang::get('approvals.approval_notes')) ?>"></textarea>
                                        <button type="submit" class="btn btn-success btn-sm"><?= Security::e(Lang::get('approvals.approve')) ?></button>
                                    </form>

                                    <form method="POST" action="/eLMIS/public/index.php?route=approvals-reject" style="display:flex; flex-direction:column; gap:8px;">
                                        <?= Security::csrfField(); ?>
                                        <input type="hidden" name="temp_id" value="<?= (int)$row['temp_id'] ?>">
                                        <textarea name="review_notes" class="form-control" rows="2" placeholder="<?= Security::e(Lang::get('approvals.rejection_notes')) ?>" required></textarea>
                                        <button type="submit" class="btn btn-danger btn-sm"><?= Security::e(Lang::get('approvals.reject')) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted"><?= Security::e(Lang::get('approvals.no_rows')) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav style="margin-top:18px;">
            <ul class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="/eLMIS/public/index.php?route=approvals&page=<?= $i ?>&search=<?= urlencode((string)$search) ?>&date_from=<?= urlencode((string)$dateFrom) ?>&date_to=<?= urlencode((string)$dateTo) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>