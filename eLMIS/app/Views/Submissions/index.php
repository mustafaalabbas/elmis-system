<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<?php
$totalPages = max(1, (int)ceil(($total ?? 0) / max(1, (int)($perPage ?? 10))));

function statusBadgeSub(string $status): string
{
    $status = strtolower(trim($status));

    return match ($status) {
        'approved'  => 'success',
        'rejected'  => 'danger',
        'submitted' => 'primary',
        'pending'   => 'warning',
        default     => 'secondary'
    };
}

function statusLabelSub(string $status): string
{
    $status = strtolower(trim($status));

    return match ($status) {
        'approved'  => Lang::get('data_entry.approved_label'),
        'rejected'  => Lang::get('data_entry.rejected_label'),
        'submitted' => Lang::get('data_entry.submitted_label'),
        'pending'   => Lang::get('data_entry.draft_label'),
        default     => ucfirst($status)
    };
}

$pendingCount = 0;
foreach (($entries ?? []) as $entry) {
    if (strtolower(trim((string)($entry['entry_status'] ?? ''))) === 'pending') {
        $pendingCount++;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('submissions.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('submissions.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
        <div>
            <div style="font-size:14px; color:#6b7280; margin-bottom:6px;"><?= Security::e(Lang::get('submissions.draft_ready')) ?></div>
            <div style="font-size:28px; font-weight:800; color:#111827;"><?= (int)$pendingCount ?></div>
        </div>

        <form method="POST" action="/eLMIS/public/index.php?route=submit-entries" style="margin:0;">
            <?= Security::csrfField(); ?>
            <button type="submit" class="btn btn-primary" <?= $pendingCount < 1 ? 'disabled style="opacity:.6;cursor:not-allowed;"' : '' ?>>
                <?= Security::e(Lang::get('submissions.submit_button')) ?>
            </button>
        </form>
    </div>

    <div style="margin-top:12px; color:#6b7280; font-size:14px;">
        <?= Security::e(Lang::get('submissions.help')) ?>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table enterprise-table">
            <thead>
                <tr>
                    <th><?= Security::e(Lang::get('submissions.id')) ?></th>
                    <th><?= Security::e(Lang::get('submissions.month')) ?></th>
                    <th><?= Security::e(Lang::get('data_entry.program')) ?></th>
                    <th><?= Security::e(Lang::get('submissions.item')) ?></th>
                    <th><?= Security::e(Lang::get('data_entry.requested')) ?></th>
                    <th><?= Security::e(Lang::get('data_entry.status')) ?></th>
                    <th><?= Security::e(Lang::get('submissions.reviewed_by')) ?></th>
                    <th><?= Security::e(Lang::get('submissions.reviewed_at')) ?></th>
                    <th><?= Security::e(Lang::get('submissions.notes')) ?></th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($entries)): ?>
                    <?php foreach ($entries as $row): ?>
                        <tr>
                            <td>#<?= (int)$row['temp_id'] ?></td>
                            <td><?= Security::e((string)$row['report_month']) ?></td>
                            <td>
                                <strong><?= Security::e((string)$row['program']) ?></strong>
                                <?php if (!empty($row['project'])): ?>
                                    <br><span class="text-muted"><?= Security::e((string)$row['project']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= Security::e((string)$row['item_desc']) ?></strong><br>
                                <span class="text-muted">
                                    <?= Security::e((string)$row['item_code']) ?>
                                    <?php if (!empty($row['variant_code'])): ?>
                                        / <?= Security::e((string)$row['variant_code']) ?>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <?= Security::e((string)$row['requested_qty']) ?>
                                <?php if (!empty($row['item_uom'])): ?>
                                    <?= Security::e((string)$row['item_uom']) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge text-bg-<?= statusBadgeSub((string)$row['entry_status']) ?>">
                                    <?= Security::e(statusLabelSub((string)$row['entry_status'])) ?>
                                </span>
                            </td>
                            <td><?= !empty($row['reviewed_by']) ? Security::e((string)$row['reviewed_by']) : '<span class="text-muted">—</span>' ?></td>
                            <td><?= !empty($row['reviewed_at']) ? Security::e((string)$row['reviewed_at']) : '<span class="text-muted">—</span>' ?></td>
                            <td style="max-width:260px;"><?= !empty($row['review_notes']) ? nl2br(Security::e((string)$row['review_notes'])) : '<span class="text-muted">—</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted"><?= Security::e(Lang::get('submissions.no_rows')) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav style="margin-top:18px;">
            <ul class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === (int)$page ? 'active' : '' ?>">
                        <a class="page-link" href="/eLMIS/public/index.php?route=submissions&page=<?= $i ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>