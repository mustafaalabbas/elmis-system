<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<?php
$user = $user ?? [];
$stats = $stats ?? [];
$reportMonth = $reportMonth ?? date('Y-m-01');

$roleName = (string)($user['role_name'] ?? 'user');
$isAdmin = ($roleName === 'admin');
$isReviewer = ($roleName === 'reviewer');
$isFacilityUser = ($roleName === 'user');

$draftCount     = (int)($stats['draft_count'] ?? 0);
$submittedCount = (int)($stats['submitted_count'] ?? 0);
$approvedCount  = (int)($stats['approved_count'] ?? 0);
$rejectedCount  = (int)($stats['rejected_count'] ?? 0);
$totalCount     = (int)($stats['total_count'] ?? 0);

$reportMonthUi = substr((string)$reportMonth, 0, 7);
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('dashboard.title')) ?></h1>
        <p class="page-subtitle">
            <?= Security::e(Lang::get('dashboard.welcome')) ?>
            <?= !empty($user['full_name']) ? ', ' . Security::e($user['full_name']) : '' ?>.
            <?= Security::e(Lang::get('dashboard.subtitle')) ?>
        </p>
    </div>
</div>

<div class="content-card mb-4">
    <form method="GET" action="/eLMIS/public/index.php" class="filter-bar">
        <input type="hidden" name="route" value="dashboard">

        <input
            type="month"
            name="report_month"
            class="form-control"
            value="<?= Security::e($reportMonthUi) ?>"
        >

        <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('common.filter')) ?></button>
        <a href="/eLMIS/public/index.php?route=dashboard" class="btn btn-outline-secondary"><?= Security::e(Lang::get('common.current_month')) ?></a>
    </form>
</div>

<div class="dashboard-stats-grid">
    <div class="stat-card stat-card-primary">
        <div class="stat-card-top">
            <div class="stat-card-label"><?= Security::e(Lang::get('dashboard.total_records')) ?></div>
            <div class="stat-card-icon">📦</div>
        </div>
        <div class="stat-card-value"><?= $totalCount ?></div>
        <div class="stat-card-foot">
            <div class="stat-card-muted"><?= Security::e($reportMonthUi) ?></div>
        </div>
    </div>

    <div class="stat-card stat-card-warning">
        <div class="stat-card-top">
            <div class="stat-card-label"><?= Security::e(Lang::get('dashboard.draft')) ?></div>
            <div class="stat-card-icon">📝</div>
        </div>
        <div class="stat-card-value"><?= $draftCount ?></div>
        <div class="stat-card-foot">
            <div class="stat-card-muted"><?= Security::e(Lang::get('status.draft')) ?></div>
        </div>
    </div>

    <div class="stat-card stat-card-primary">
        <div class="stat-card-top">
            <div class="stat-card-label"><?= Security::e(Lang::get('dashboard.submitted')) ?></div>
            <div class="stat-card-icon">📤</div>
        </div>
        <div class="stat-card-value"><?= $submittedCount ?></div>
        <div class="stat-card-foot">
            <?php if ($isAdmin || $isReviewer): ?>
                <a class="stat-card-link" href="/eLMIS/public/index.php?route=approvals"><?= Security::e(Lang::get('dashboard.open_approvals')) ?></a>
            <?php else: ?>
                <a class="stat-card-link" href="/eLMIS/public/index.php?route=submissions"><?= Security::e(Lang::get('dashboard.view_submissions')) ?></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="stat-card stat-card-success">
        <div class="stat-card-top">
            <div class="stat-card-label"><?= Security::e(Lang::get('dashboard.approved')) ?></div>
            <div class="stat-card-icon">✅</div>
        </div>
        <div class="stat-card-value"><?= $approvedCount ?></div>
        <div class="stat-card-foot">
            <div class="stat-card-muted"><?= Security::e(Lang::get('status.approved')) ?></div>
        </div>
    </div>

    <div class="stat-card stat-card-danger">
        <div class="stat-card-top">
            <div class="stat-card-label"><?= Security::e(Lang::get('dashboard.rejected')) ?></div>
            <div class="stat-card-icon">❌</div>
        </div>
        <div class="stat-card-value"><?= $rejectedCount ?></div>
        <div class="stat-card-foot">
            <div class="stat-card-muted"><?= Security::e(Lang::get('status.rejected')) ?></div>
        </div>
    </div>
</div>

<div class="dashboard-panels-grid">
    <div class="dashboard-panel">
        <div class="dashboard-panel-header">
            <h3><?= Security::e(Lang::get('dashboard.quick_actions')) ?></h3>
            <p><?= Security::e(Lang::get('dashboard.quick_actions_text')) ?></p>
        </div>

        <div class="quick-actions-grid">
            <?php if ($isAdmin): ?>
                <a class="quick-action-card" href="/eLMIS/public/index.php?route=approvals">
                    <div class="quick-action-icon">📝</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.review_submissions')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.review_submissions_text')) ?></div>
                </a>

                <a class="quick-action-card" href="/eLMIS/public/index.php?route=users">
                    <div class="quick-action-icon">👥</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.manage_users')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.manage_users_text')) ?></div>
                </a>

                <a class="quick-action-card" href="/eLMIS/public/index.php?route=audit">
                    <div class="quick-action-icon">📜</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.audit_log')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.audit_log_text')) ?></div>
                </a>
            <?php elseif ($isReviewer): ?>
                <a class="quick-action-card" href="/eLMIS/public/index.php?route=approvals">
                    <div class="quick-action-icon">📝</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.review_queue')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.review_queue_text')) ?></div>
                </a>

                <a class="quick-action-card" href="/eLMIS/public/index.php?route=change-password">
                    <div class="quick-action-icon">🔐</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.change_password')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.change_password_text')) ?></div>
                </a>
            <?php else: ?>
                <a class="quick-action-card" href="/eLMIS/public/index.php?route=data-entry">
                    <div class="quick-action-icon">✍️</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.data_entry')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.data_entry_text')) ?></div>
                </a>

                <a class="quick-action-card" href="/eLMIS/public/index.php?route=submissions">
                    <div class="quick-action-icon">📤</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.my_submissions')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.my_submissions_text')) ?></div>
                </a>

                <a class="quick-action-card" href="/eLMIS/public/index.php?route=change-password">
                    <div class="quick-action-icon">🔐</div>
                    <div class="quick-action-title"><?= Security::e(Lang::get('dashboard.change_password')) ?></div>
                    <div class="quick-action-text"><?= Security::e(Lang::get('dashboard.change_password_text')) ?></div>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="dashboard-panel">
        <div class="dashboard-panel-header">
            <h3><?= Security::e(Lang::get('dashboard.workflow_summary')) ?> - <?= Security::e($reportMonthUi) ?></h3>
            <p><?= Security::e(Lang::get('dashboard.monthly_breakdown')) ?></p>
        </div>

        <div class="summary-list">
            <div class="summary-row">
                <div class="summary-label"><?= Security::e(Lang::get('status.draft')) ?></div>
                <div class="summary-badge summary-badge-warning"><?= $draftCount ?></div>
            </div>

            <div class="summary-row">
                <div class="summary-label"><?= Security::e(Lang::get('status.submitted')) ?></div>
                <div class="summary-badge summary-badge-primary"><?= $submittedCount ?></div>
            </div>

            <div class="summary-row">
                <div class="summary-label"><?= Security::e(Lang::get('status.approved')) ?></div>
                <div class="summary-badge summary-badge-success"><?= $approvedCount ?></div>
            </div>

            <div class="summary-row">
                <div class="summary-label"><?= Security::e(Lang::get('status.rejected')) ?></div>
                <div class="summary-badge summary-badge-danger"><?= $rejectedCount ?></div>
            </div>

            <div class="summary-row">
                <div class="summary-label"><?= Security::e(Lang::get('dashboard.total_records')) ?></div>
                <div class="summary-badge summary-badge-primary"><?= $totalCount ?></div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>