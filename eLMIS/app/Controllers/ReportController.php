<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Lang.php';
require_once __DIR__ . '/../Models/Report.php';

class ReportController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $user = Auth::user();

        $reportType = trim((string)($_GET['report_type'] ?? 'submission_status'));
        $reportMonth = trim((string)($_GET['report_month'] ?? ''));
        $stateCode   = trim((string)($_GET['state_code'] ?? ''));
        $program     = trim((string)($_GET['program'] ?? ''));
        $status      = trim((string)($_GET['status'] ?? ''));

        $filters = [
            'report_month' => $reportMonth,
            'state_code'   => $stateCode,
            'program'      => $program,
            'status'       => $status,
        ];

        $allowedTypes = ['submission_status', 'facility_performance'];
        if (!in_array($reportType, $allowedTypes, true)) {
            $reportType = 'submission_status';
        }

        $summary = Report::getSummaryCards($filters, $user);

        $rows = [];
        if ($reportType === 'facility_performance') {
            $rows = Report::getFacilityPerformanceReport($filters, $user);
        } else {
            $rows = Report::getSubmissionStatusReport($filters, $user);
        }

        $states = Report::getStates($user);
        $programs = Report::getPrograms($user);

        $this->view('Reports/index', [
            'reportType' => $reportType,
            'filters'    => $filters,
            'summary'    => $summary,
            'rows'       => $rows,
            'states'     => $states,
            'programs'   => $programs,
            'user'       => $user,
        ]);
    }
}