<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../Models/Dashboard.php';

class DashboardController extends Controller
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
        $reportMonth = $this->normalizeReportMonth($_GET['report_month'] ?? date('Y-m-01'));
        $stats = Dashboard::getWorkflowStats($reportMonth, $user);

        $this->view('dashboard/index', [
            'user' => $user,
            'stats' => $stats,
            'reportMonth' => $reportMonth
        ]);
    }
}
