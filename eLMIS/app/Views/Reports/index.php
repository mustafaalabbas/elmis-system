<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<?php
$reportType = $reportType ?? 'submission_status';
$filters = $filters ?? [];
$summary = $summary ?? [];
$rows = $rows ?? [];
$states = $states ?? [];
$programs = $programs ?? [];

$reportMonth = $filters['report_month'] ?? '';
$stateCode   = $filters['state_code'] ?? '';
$program     = $filters['program'] ?? '';
$status      = $filters['status'] ?? '';

function h($value): string
{
    return Security::e((string)$value);
}

function reportStatusLabel(string $status): string
{
    $status = strtolower(trim($status));

    return match ($status) {
        'draft' => Lang::get('status.draft'),
        'submitted' => Lang::get('status.submitted'),
        'approved' => Lang::get('status.approved'),
        'rejected' => Lang::get('status.rejected'),
        default => $status,
    };
}

function reportStatusBadgeClass(string $status): string
{
    $status = strtolower(trim($status));

    return match ($status) {
        'draft' => 'text-bg-secondary',
        'submitted' => 'text-bg-warning',
        'approved' => 'text-bg-success',
        'rejected' => 'text-bg-danger',
        default => 'text-bg-primary',
    };
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= h(Lang::get('reports.title')) ?></h1>
        <p class="page-subtitle"><?= h(Lang::get('reports.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <form method="GET" action="/eLMIS/public/index.php" class="filter-bar filter-bar-extended">
        <input type="hidden" name="route" value="reports">

        <div>
            <label class="text-muted" style="display:block; margin-bottom:6px; font-size:13px;">
                <?= h(Lang::get('reports.report_type')) ?>
            </label>
            <select name="report_type" class="form-control">
                <option value="submission_status" <?= $reportType === 'submission_status' ? 'selected' : '' ?>>
                    <?= h(Lang::get('reports.submission_status')) ?>
                </option>
                <option value="facility_performance" <?= $reportType === 'facility_performance' ? 'selected' : '' ?>>
                    <?= h(Lang::get('reports.facility_performance')) ?>
                </option>
            </select>
        </div>

        <div>
            <label class="text-muted" style="display:block; margin-bottom:6px; font-size:13px;">
                <?= h(Lang::get('data_entry.report_month')) ?>
            </label>
            <input type="month" name="report_month" class="form-control" value="<?= h($reportMonth) ?>">
        </div>

        <div>
            <label class="text-muted" style="display:block; margin-bottom:6px; font-size:13px;">
                <?= h(Lang::get('reports.state')) ?>
            </label>
            <select name="state_code" class="form-control">
                <option value=""><?= h(Lang::get('reports.all_states')) ?></option>
                <?php foreach ($states as $s): ?>
                    <option value="<?= h($s['state_code'] ?? '') ?>" <?= $stateCode === (string)($s['state_code'] ?? '') ? 'selected' : '' ?>>
                        <?= h($s['state_code'] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="text-muted" style="display:block; margin-bottom:6px; font-size:13px;">
                <?= h(Lang::get('reports.program')) ?>
            </label>
            <select name="program" class="form-control">
                <option value=""><?= h(Lang::get('reports.all_programs')) ?></option>
                <?php foreach ($programs as $p): ?>
                    <option value="<?= h($p['program'] ?? '') ?>" <?= $program === (string)($p['program'] ?? '') ? 'selected' : '' ?>>
                        <?= h($p['program'] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="text-muted" style="display:block; margin-bottom:6px; font-size:13px;">
                <?= h(Lang::get('common.status')) ?>
            </label>
            <select name="status" class="form-control">
                <option value=""><?= h(Lang::get('reports.all_statuses')) ?></option>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>><?= h(Lang::get('status.draft')) ?></option>
                <option value="submitted" <?= $status === 'submitted' ? 'selected' : '' ?>><?= h(Lang::get('status.submitted')) ?></option>
                <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>><?= h(Lang::get('status.approved')) ?></option>
                <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>><?= h(Lang::get('status.rejected')) ?></option>
            </select>
        </div>

        <div style="display:flex; align-items:end; gap:12px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary"><?= h(Lang::get('common.filter')) ?></button>
            <a href="/eLMIS/public/index.php?route=reports" class="btn btn-outline-secondary"><?= h(Lang::get('common.reset')) ?></a>
        </div>
    </form>
</div>

<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-label"><?= h(Lang::get('dashboard.total_records')) ?></div>
        <div class="stat-value"><?= (int)($summary['total_records'] ?? 0) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label"><?= h(Lang::get('status.draft')) ?></div>
        <div class="stat-value"><?= (int)($summary['total_draft'] ?? 0) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label"><?= h(Lang::get('status.submitted')) ?></div>
        <div class="stat-value"><?= (int)($summary['total_submitted'] ?? 0) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label"><?= h(Lang::get('status.approved')) ?></div>
        <div class="stat-value"><?= (int)($summary['total_approved'] ?? 0) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label"><?= h(Lang::get('status.rejected')) ?></div>
        <div class="stat-value"><?= (int)($summary['total_rejected'] ?? 0) ?></div>
    </div>
</div>

<div class="content-card">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0; font-size:18px; font-weight:800; color:#111827;">
                <?= $reportType === 'facility_performance'
                    ? h(Lang::get('reports.facility_performance'))
                    : h(Lang::get('reports.submission_status')) ?>
            </h2>
            <div class="text-muted" style="margin-top:4px; font-size:13px;">
                <?= h(Lang::get('reports.results_count')) ?>: <?= count($rows) ?>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <?php if ($reportType === 'facility_performance'): ?>
            <table class="table enterprise-table">
                <thead>
                    <tr>
                        <th><?= h(Lang::get('reports.state')) ?></th>
                        <th><?= h(Lang::get('reports.locality')) ?></th>
                        <th><?= h(Lang::get('reports.facility')) ?></th>
                        <th><?= h(Lang::get('reports.total_entries')) ?></th>
                        <th><?= h(Lang::get('status.draft')) ?></th>
                        <th><?= h(Lang::get('status.submitted')) ?></th>
                        <th><?= h(Lang::get('status.approved')) ?></th>
                        <th><?= h(Lang::get('status.rejected')) ?></th>
                        <th><?= h(Lang::get('reports.last_activity')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= h($row['state_code'] ?? '') ?></td>
                                <td><?= h($row['localityname'] ?? '') ?></td>
                                <td>
                                    <strong><?= h($row['hfcode'] ?? '') ?></strong><br>
                                    <span class="text-muted"><?= h($row['hfname'] ?? '') ?></span>
                                </td>
                                <td><?= (int)($row['total_entries'] ?? 0) ?></td>
                                <td><?= (int)($row['total_draft'] ?? 0) ?></td>
                                <td><?= (int)($row['total_submitted'] ?? 0) ?></td>
                                <td><?= (int)($row['total_approved'] ?? 0) ?></td>
                                <td><?= (int)($row['total_rejected'] ?? 0) ?></td>
                                <td><?= !empty($row['last_activity_at']) ? h($row['last_activity_at']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted"><?= h(Lang::get('reports.no_rows')) ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <table class="table enterprise-table">
                <thead>
                    <tr>
                        <th><?= h(Lang::get('submissions.month')) ?></th>
                        <th><?= h(Lang::get('reports.state')) ?></th>
                        <th><?= h(Lang::get('reports.locality')) ?></th>
                        <th><?= h(Lang::get('reports.facility')) ?></th>
                        <th><?= h(Lang::get('reports.program')) ?></th>
                        <th><?= h(Lang::get('common.status')) ?></th>
                        <th><?= h(Lang::get('reports.total_entries')) ?></th>
                        <th><?= h(Lang::get('reports.total_requested_qty')) ?></th>
                        <th><?= h(Lang::get('reports.last_activity')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                            <?php $entryStatus = (string)($row['entry_status'] ?? ''); ?>
                            <tr>
                                <td><?= h($row['report_month'] ?? '') ?></td>
                                <td><?= h($row['state_code'] ?? '') ?></td>
                                <td><?= h($row['localityname'] ?? '') ?></td>
                                <td>
                                    <strong><?= h($row['hfcode'] ?? '') ?></strong><br>
                                    <span class="text-muted"><?= h($row['hfname'] ?? '') ?></span>
                                </td>
                                <td><?= h($row['program'] ?? '') ?></td>
                                <td>
                                    <span class="badge <?= h(reportStatusBadgeClass($entryStatus)) ?>">
                                        <?= h(reportStatusLabel($entryStatus)) ?>
                                    </span>
                                </td>
                                <td><?= (int)($row['total_entries'] ?? 0) ?></td>
                                <td><?= h($row['total_requested_qty'] ?? 0) ?></td>
                                <td><?= !empty($row['last_entry_at']) ? h($row['last_entry_at']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted"><?= h(Lang::get('reports.no_rows')) ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>