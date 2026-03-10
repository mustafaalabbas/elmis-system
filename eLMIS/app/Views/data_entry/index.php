<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<?php
$items = $items ?? [];
$programs = $programs ?? [];
$facility = $facility ?? [];
$existingMap = $existingMap ?? [];
$previousClosingMap = $previousClosingMap ?? [];
$reportMonth = $reportMonth ?? date('Y-m-01');
$program = $program ?? '';
$search = $search ?? '';
$page = (int)($page ?? 1);
$totalPages = max(1, (int)($totalPages ?? 1));
$totalItems = (int)($totalItems ?? 0);

$displayedItemsCount = count($items);
$pageIndicator = Lang::current() === 'ar'
    ? 'الصفحة ' . $page . ' من ' . $totalPages
    : 'Page ' . $page . ' of ' . $totalPages;

$draftCount = 0;
$approvedCount = 0;
foreach ($existingMap as $row) {
    $status = strtolower(trim((string)($row['entry_status'] ?? '')));
    if ($status === 'pending') {
        $draftCount++;
    }
    if ($status === 'approved') {
        $approvedCount++;
    }
}

function entryKey(string $itemCode, ?string $variantCode): string
{
    return $itemCode . '|' . ($variantCode ?? '');
}

function entryValue(array $existingMap, string $itemCode, ?string $variantCode, string $field, $default = '')
{
    $key = entryKey($itemCode, $variantCode);
    return $existingMap[$key][$field] ?? $default;
}

function previousClosingValue(array $previousClosingMap, string $itemCode, ?string $variantCode, $default = '')
{
    $key = entryKey($itemCode, $variantCode);
    return $previousClosingMap[$key] ?? $default;
}

function entryRowStatus(array $existingMap, string $itemCode, ?string $variantCode): string
{
    $key = entryKey($itemCode, $variantCode);
    return strtolower(trim((string)($existingMap[$key]['entry_status'] ?? '')));
}

function statusLabelI18n(string $status, bool $isExisting): string
{
    if (!$isExisting) {
        return Lang::get('data_entry.new');
    }

    return match ($status) {
        'pending' => Lang::get('data_entry.draft_label'),
        'submitted' => Lang::get('data_entry.submitted_label'),
        'approved' => Lang::get('data_entry.approved_label'),
        'rejected' => Lang::get('data_entry.rejected_label'),
        default => ucfirst($status)
    };
}

function statusBadgeClass(string $status, bool $isExisting): string
{
    if (!$isExisting) {
        return 'text-bg-primary';
    }

    return match ($status) {
        'pending' => 'text-bg-warning',
        'submitted' => 'text-bg-primary',
        'approved' => 'text-bg-success',
        'rejected' => 'text-bg-danger',
        default => 'text-bg-secondary'
    };
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('data_entry.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('data_entry.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <div class="facility-summary-grid">
        <div class="summary-tile">
            <div class="summary-tile-label"><?= Security::e(Lang::get('data_entry.facility')) ?></div>
            <div class="summary-tile-value"><?= Security::e((string)($facility['hfname'] ?? '—')) ?></div>
        </div>

        <div class="summary-tile">
            <div class="summary-tile-label"><?= Security::e(Lang::get('data_entry.hf_code')) ?></div>
            <div class="summary-tile-value"><?= Security::e((string)($facility['hfcode'] ?? '—')) ?></div>
        </div>

        <div class="summary-tile">
            <div class="summary-tile-label"><?= Security::e(Lang::get('data_entry.locality')) ?></div>
            <div class="summary-tile-value"><?= Security::e((string)($facility['localityname'] ?? '—')) ?></div>
        </div>

        <div class="summary-tile">
            <div class="summary-tile-label"><?= Security::e(Lang::get('data_entry.state')) ?></div>
            <div class="summary-tile-value"><?= Security::e((string)($facility['state_code'] ?? '—')) ?></div>
        </div>
    </div>
</div>

<div class="content-card mb-4">
    <div class="data-entry-section-stack">
        <div class="data-entry-stats-grid">
            <div class="data-entry-count-card">
                <div class="data-entry-count-label"><?= Security::e(Lang::get('data_entry.displayed_items')) ?></div>
                <div class="data-entry-count-value"><?= (int)$displayedItemsCount ?></div>
            </div>

            <div class="data-entry-count-card">
                <div class="data-entry-count-label"><?= Security::e(Lang::get('data_entry.total_items')) ?></div>
                <div class="data-entry-count-value"><?= (int)$totalItems ?></div>
            </div>

            <div class="data-entry-count-card">
                <div class="data-entry-count-label"><?= Security::e(Lang::get('data_entry.draft_items')) ?></div>
                <div class="data-entry-count-value"><?= (int)$draftCount ?></div>
            </div>

            <div class="data-entry-count-card">
                <div class="data-entry-count-label"><?= Security::e(Lang::get('data_entry.approved_items')) ?></div>
                <div class="data-entry-count-value"><?= (int)$approvedCount ?></div>
            </div>

            <div class="data-entry-count-card">
                <div class="data-entry-count-label"><?= Security::e(Lang::get('data_entry.page')) ?></div>
                <div class="data-entry-count-value page-indicator"><?= Security::e($pageIndicator) ?></div>
            </div>
        </div>

        <form method="GET" action="/eLMIS/public/index.php" class="data-entry-filter-grid">
            <input type="hidden" name="route" value="data-entry">

            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.report_month')) ?></label>
                <input
                    type="month"
                    name="report_month"
                    class="form-control"
                    value="<?= Security::e(substr((string)$reportMonth, 0, 7)) ?>"
                >
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.program')) ?></label>
                <select name="program" class="form-control">
                    <option value=""><?= Security::e(Lang::get('data_entry.select_program_option')) ?></option>
                    <?php foreach ($programs as $p): ?>
                        <option
                            value="<?= Security::e((string)$p['program']) ?>"
                            <?= ((string)$program === (string)$p['program']) ? 'selected' : '' ?>
                        >
                            <?= Security::e((string)$p['program']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.search_item')) ?></label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="<?= Security::e(Lang::get('data_entry.search_placeholder')) ?>"
                    value="<?= Security::e((string)$search) ?>"
                >
            </div>

            <div class="data-entry-filter-actions">
                <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('data_entry.load_items')) ?></button>
                <a href="/eLMIS/public/index.php?route=data-entry" class="btn btn-outline-secondary"><?= Security::e(Lang::get('data_entry.reset')) ?></a>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($program) && !empty($items)): ?>
    <div class="content-card">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px;">
            <div class="text-muted" style="font-size:14px;">
                <?= Security::e(Lang::get('data_entry.previous_closing_note')) ?>
            </div>
        </div>

        <form method="POST" action="/eLMIS/public/index.php?route=data-entry-save-batch">
            <?= Security::csrfField(); ?>
            <input type="hidden" name="report_month" value="<?= Security::e((string)$reportMonth) ?>">
            <input type="hidden" name="program" value="<?= Security::e((string)$program) ?>">
            <input type="hidden" name="search" value="<?= Security::e((string)$search) ?>">
            <input type="hidden" name="page" value="<?= (int)$page ?>">

            <div style="display:flex; justify-content:flex-end; margin-bottom:14px;">
                <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('data_entry.save_all')) ?></button>
            </div>

            <div class="table-responsive">
                <table class="table enterprise-table">
                    <thead>
                        <tr>
                            <th style="min-width:240px;"><?= Security::e(Lang::get('data_entry.item')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.opening')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.received')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.dispensed')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.adjustment')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.closing')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.requested')) ?></th>
                            <th style="min-width:170px;"><?= Security::e(Lang::get('data_entry.remarks')) ?></th>
                            <th><?= Security::e(Lang::get('data_entry.status')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item): ?>
                            <?php
                            $itemCode = (string)$item['item_code'];
                            $variantCode = $item['variant_code'] ?? '';
                            $rowStatus = entryRowStatus($existingMap, $itemCode, $variantCode);
                            $isExisting = $rowStatus !== '';
                            $isLocked = $isExisting && $rowStatus !== 'pending';

                            $previousClosing = previousClosingValue($previousClosingMap, $itemCode, $variantCode, '');
                            $openingValue = $isExisting
                                ? entryValue($existingMap, $itemCode, $variantCode, 'opening_balance', '')
                                : ($previousClosing !== '' ? $previousClosing : '');

                            $receivedValue = entryValue($existingMap, $itemCode, $variantCode, 'received_qty', '');
                            $dispensedValue = entryValue($existingMap, $itemCode, $variantCode, 'dispensed_qty', '');
                            $lossesValue = entryValue($existingMap, $itemCode, $variantCode, 'losses_qty', '');
                            $closingValue = entryValue($existingMap, $itemCode, $variantCode, 'closing_balance', '');
                            $requestedValue = entryValue($existingMap, $itemCode, $variantCode, 'requested_qty', '');
                            $remarksValue = entryValue($existingMap, $itemCode, $variantCode, 'remarks', '');

                            $openingReadonly = $isExisting || $previousClosing !== '';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= Security::e((string)$item['item_desc']) ?></strong><br>
                                    <span class="text-muted">
                                        <?= Security::e($itemCode) ?>
                                        <?php if (!empty($variantCode)): ?>
                                            / <?= Security::e((string)$variantCode) ?>
                                        <?php endif; ?>
                                    </span>
                                    <?php if (!empty($item['item_uom'])): ?>
                                        <br><span class="text-muted"><?= Security::e((string)$item['item_uom']) ?></span>
                                    <?php endif; ?>

                                    <input type="hidden" name="rows[<?= $index ?>][item_code]" value="<?= Security::e($itemCode) ?>">
                                    <input type="hidden" name="rows[<?= $index ?>][variant_code]" value="<?= Security::e((string)$variantCode) ?>">
                                </td>

                                <td>
                                    <input type="number" step="0.01" name="rows[<?= $index ?>][opening_balance]" class="form-control entry-number js-opening" value="<?= Security::e((string)$openingValue) ?>" <?= $openingReadonly ? 'readonly' : '' ?>>
                                </td>

                                <td>
                                    <input type="number" step="0.01" min="0" name="rows[<?= $index ?>][received_qty]" class="form-control entry-number js-received" value="<?= Security::e((string)$receivedValue) ?>" <?= $isLocked ? 'readonly' : '' ?>>
                                </td>

                                <td>
                                    <input type="number" step="0.01" min="0" name="rows[<?= $index ?>][dispensed_qty]" class="form-control entry-number js-dispensed" value="<?= Security::e((string)$dispensedValue) ?>" <?= $isLocked ? 'readonly' : '' ?>>
                                </td>

                                <td>
                                    <input type="number" step="0.01" name="rows[<?= $index ?>][losses_qty]" class="form-control entry-number js-losses" value="<?= Security::e((string)$lossesValue) ?>" <?= $isLocked ? 'readonly' : '' ?>>
                                </td>

                                <td>
                                    <input type="number" step="0.01" name="rows[<?= $index ?>][closing_balance]" class="form-control entry-number js-closing" value="<?= Security::e((string)$closingValue) ?>" readonly>
                                </td>

                                <td>
                                    <input type="number" step="0.01" min="0" name="rows[<?= $index ?>][requested_qty]" class="form-control entry-number" value="<?= Security::e((string)$requestedValue) ?>" <?= $isLocked ? 'readonly' : '' ?>>
                                </td>

                                <td>
                                    <input type="text" name="rows[<?= $index ?>][remarks]" class="form-control" value="<?= Security::e((string)$remarksValue) ?>" placeholder="<?= Security::e(Lang::get('data_entry.optional_remarks')) ?>" <?= $isLocked ? 'readonly' : '' ?>>
                                </td>

                                <td>
                                    <span class="badge <?= statusBadgeClass($rowStatus, $isExisting) ?>">
                                        <?= Security::e(statusLabelI18n($rowStatus, $isExisting)) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="display:flex; justify-content:flex-end; margin-top:16px;">
                <button type="submit" class="btn btn-primary"><?= Security::e(Lang::get('data_entry.save_all')) ?></button>
            </div>
        </form>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-wrap">
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="/eLMIS/public/index.php?route=data-entry&program=<?= urlencode((string)$program) ?>&report_month=<?= urlencode((string)$reportMonth) ?>&search=<?= urlencode((string)$search) ?>&page=<?= $i ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        function toNumber(value) {
            const n = parseFloat(value);
            return isNaN(n) ? 0 : n;
        }

        function calculateRow(row) {
            const opening = toNumber(row.querySelector('.js-opening')?.value);
            const received = toNumber(row.querySelector('.js-received')?.value);
            const dispensed = toNumber(row.querySelector('.js-dispensed')?.value);
            const losses = toNumber(row.querySelector('.js-losses')?.value);
            const closing = opening + received - dispensed + losses;
            const closingInput = row.querySelector('.js-closing');
            if (closingInput) {
                closingInput.value = closing.toFixed(2).replace(/\.00$/, '');
            }
        }

        document.querySelectorAll('.enterprise-table tbody tr').forEach(function (row) {
            ['.js-opening', '.js-received', '.js-dispensed', '.js-losses'].forEach(function (selector) {
                const input = row.querySelector(selector);
                if (input) {
                    input.addEventListener('input', function () {
                        calculateRow(row);
                    });
                }
            });

            calculateRow(row);
        });
    });
    </script>

<?php elseif (!empty($program) && empty($items)): ?>
    <div class="content-card text-center text-muted"><?= Security::e(Lang::get('data_entry.no_items')) ?></div>
<?php else: ?>
    <div class="content-card text-center text-muted"><?= Security::e(Lang::get('data_entry.select_program')) ?></div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>