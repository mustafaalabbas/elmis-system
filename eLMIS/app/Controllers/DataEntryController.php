<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../../core/Flash.php';
require_once __DIR__ . '/../Models/DataEntry.php';

class DataEntryController extends Controller
{
    private function normalizeReportMonth(string $reportMonth): string
    {
        $reportMonth = trim($reportMonth);

        if (preg_match('/^\d{4}-\d{2}$/', $reportMonth)) {
            return $reportMonth . '-01';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportMonth)) {
            return $reportMonth;
        }

        return date('Y-m-01');
    }

    public function index(): void
    {
        Auth::requireLogin();

        $user = Auth::user();

        if (($user['role_name'] ?? '') !== 'user') {
            Flash::set('warning', Lang::get('flash.facility_users_only'));
            $this->redirect('/eLMIS/public/index.php?route=dashboard');
        }

        if (empty($user['ou_id']) || empty($user['hfcode'])) {
            Flash::set('danger', Lang::get('flash.account_not_assigned'));
            $this->redirect('/eLMIS/public/index.php?route=dashboard');
        }

        $facility = DataEntry::getFacilityByCode($user['hfcode']);

        if (!$facility) {
            Flash::set('danger', Lang::get('flash.assigned_facility_not_found'));
            $this->redirect('/eLMIS/public/index.php?route=dashboard');
        }

        $reportMonth = $this->normalizeReportMonth($_GET['report_month'] ?? date('Y-m-01'));
        $program = trim($_GET['program'] ?? '');
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;

        $programs = DataEntry::getProgramsForOu((int)$user['ou_id']);

        if ($program === '' && !empty($programs)) {
            $program = $programs[0]['program'];
        }

        $items = [];
        $existingMap = [];
        $previousClosingMap = [];
        $totalItems = 0;
        $totalPages = 1;

        if ($program !== '') {
            $totalItems = DataEntry::countItemsForProgram((int)$user['ou_id'], $program, $search);
            $totalPages = max(1, (int)ceil($totalItems / $perPage));

            if ($page > $totalPages) {
                $page = $totalPages;
            }

            $items = DataEntry::getItemsForProgramPaginated((int)$user['ou_id'], $program, $search, $page, $perPage);
            $existingMap = DataEntry::getExistingPendingMap($user['hfcode'], $program, $reportMonth);
            $previousClosingMap = DataEntry::getPreviousMonthClosingMap($user['hfcode'], $program, $reportMonth);
        }

        $this->view('data_entry/index', [
            'user' => $user,
            'facility' => $facility,
            'programs' => $programs,
            'items' => $items,
            'existingMap' => $existingMap,
            'previousClosingMap' => $previousClosingMap,
            'reportMonth' => $reportMonth,
            'program' => $program,
            'search' => $search,
            'page' => $page,
            'perPage' => $perPage,
            'totalItems' => $totalItems,
            'totalPages' => $totalPages
        ]);
    }

    public function saveBatch(): void
    {
        Auth::requireLogin();
        Security::verifyCsrf();

        $user = Auth::user();

        if (($user['role_name'] ?? '') !== 'user') {
            Flash::set('danger', Lang::get('flash.admin_cannot_submit_facility_entries'));
            $this->redirect('/eLMIS/public/index.php?route=dashboard');
        }

        $reportMonth = $this->normalizeReportMonth($_POST['report_month'] ?? '');
        $program = trim($_POST['program'] ?? '');
        $search = trim($_POST['search'] ?? '');
        $page = max(1, (int)($_POST['page'] ?? 1));
        $rows = $_POST['rows'] ?? [];

        if ($reportMonth === '' || $program === '') {
            Flash::set('danger', Lang::get('flash.missing_required_data'));
            $this->redirect('/eLMIS/public/index.php?route=data-entry');
        }

        $facility = DataEntry::getFacilityByCode($user['hfcode']);

        if (!$facility) {
            Flash::set('danger', Lang::get('flash.facility_not_found'));
            $this->redirect('/eLMIS/public/index.php?route=data-entry');
        }

        if (!is_array($rows) || empty($rows)) {
            Flash::set('warning', Lang::get('flash.no_rows_to_save'));
            $this->redirect('/eLMIS/public/index.php?route=data-entry&program=' . urlencode($program) . '&report_month=' . urlencode($reportMonth) . '&search=' . urlencode($search) . '&page=' . $page);
        }

        $savedCount = 0;
        $skippedCount = 0;
        $messages = [];

        foreach ($rows as $row) {
            $itemCode = trim((string)($row['item_code'] ?? ''));
            $variantCode = trim((string)($row['variant_code'] ?? ''));

            if ($itemCode === '') {
                $skippedCount++;
                continue;
            }

            $item = DataEntry::findItem((int)$user['ou_id'], $program, $itemCode, $variantCode);

            if (!$item) {
                $messages[] = Lang::line('flash.item_not_found', ['item' => $itemCode]);
                $skippedCount++;
                continue;
            }

            $existing = DataEntry::findExistingEntry($facility['hfcode'], $program, $itemCode, $variantCode, $reportMonth);
            $previousClosing = DataEntry::getPreviousClosingForItem($facility['hfcode'], $program, $itemCode, $variantCode, $reportMonth);

            $opening = trim((string)($row['opening_balance'] ?? ''));
            if ($existing) {
                $openingValue = (float)$existing['opening_balance'];
            } elseif ($previousClosing !== null) {
                $openingValue = $previousClosing;
            } else {
                $openingValue = ($opening === '') ? 0 : (float)$opening;
            }

            $receivedValue = trim((string)($row['received_qty'] ?? '')) === '' ? 0 : max(0, (float)$row['received_qty']);
            $dispensedValue = trim((string)($row['dispensed_qty'] ?? '')) === '' ? 0 : max(0, (float)$row['dispensed_qty']);
            $lossesValue = trim((string)($row['losses_qty'] ?? '')) === '' ? 0 : (float)$row['losses_qty'];
            $requestedValue = trim((string)($row['requested_qty'] ?? '')) === '' ? 0 : max(0, (float)$row['requested_qty']);
            $remarksValue = trim((string)($row['remarks'] ?? ''));

            $hasAnyValue = $existing !== null || $receivedValue != 0 || $dispensedValue != 0 || $lossesValue != 0 || $requestedValue != 0 || $remarksValue !== '' || $openingValue != 0;

            if (!$hasAnyValue) {
                $skippedCount++;
                continue;
            }

            try {
                DataEntry::saveOrUpdatePending($user, $facility, $item, [
                    'report_month' => $reportMonth,
                    'opening_balance' => $openingValue,
                    'received_qty' => $receivedValue,
                    'dispensed_qty' => $dispensedValue,
                    'losses_qty' => $lossesValue,
                    'closing_balance' => 0,
                    'requested_qty' => $requestedValue,
                    'remarks' => $remarksValue
                ]);

                DataEntry::writeAudit(
                    $user['username'],
                    'SAVE_PROGRAM_ENTRY',
                    'temp_program_entry',
                    null,
                    'Bulk saved monthly entry for facility ' . $user['hfcode'] . ', program ' . $program . ', item ' . $itemCode
                );

                $savedCount++;
            } catch (Throwable $e) {
                $messages[] = $itemCode . ': ' . $e->getMessage();
                $skippedCount++;
            }
        }

        if ($savedCount > 0 && $skippedCount === 0) {
            Flash::set('success', Lang::line('flash.saved_rows_success', ['saved' => $savedCount]));
        } elseif ($savedCount > 0 && $skippedCount > 0) {
            $msg = Lang::line('flash.saved_rows_partial', ['saved' => $savedCount, 'skipped' => $skippedCount]);
            if (!empty($messages)) {
                $msg .= ' ' . implode(' | ', array_slice($messages, 0, 3));
            }
            Flash::set('warning', $msg);
        } else {
            $msg = Lang::get('flash.no_rows_saved');
            if (!empty($messages)) {
                $msg .= ' ' . implode(' | ', array_slice($messages, 0, 3));
            }
            Flash::set('warning', $msg);
        }

        $this->redirect('/eLMIS/public/index.php?route=data-entry&program=' . urlencode($program) . '&report_month=' . urlencode($reportMonth) . '&search=' . urlencode($search) . '&page=' . $page);
    }
}
