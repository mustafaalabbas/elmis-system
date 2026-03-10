<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../Models/Audit.php';

class AuditController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $action = trim($_GET['action'] ?? '');
        $search = trim($_GET['search'] ?? '');

        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;

        $result = Audit::getLogs(
            $action,
            $search,
            $dateFrom,
            $dateTo,
            $page,
            $perPage
        );

        $this->view('audit/index', [
            'logs' => $result['data'],
            'action' => $action,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $result['total']
        ]);
    }
}