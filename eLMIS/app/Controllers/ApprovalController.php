<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../../core/Flash.php';
require_once __DIR__ . '/../Models/Approval.php';
require_once __DIR__ . '/../Models/DataEntry.php';

class ApprovalController extends Controller
{
    public function index(): void
    {
        Auth::requireReviewerOrAdmin();

        $user = Auth::user();
        $search = trim($_GET['search'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;

        $result = Approval::getPendingEntries($search, $dateFrom, $dateTo, $page, $perPage, $user);

        $this->view('approvals/index', [
            'entries' => $result['data'],
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $result['total']
        ]);
    }

    public function approve(): void
    {
        Auth::requireReviewerOrAdmin();
        Security::verifyCsrf();

        $user = Auth::user();
        $tempId = (int)($_POST['temp_id'] ?? 0);
        $notes = trim($_POST['review_notes'] ?? '');

        if ($tempId <= 0) {
            Flash::set('danger', Lang::get('flash.invalid_submission_id'));
            $this->redirect('/eLMIS/public/index.php?route=approvals');
        }

        if (!Approval::canReviewEntry($tempId, $user)) {
            Flash::set('danger', Lang::get('flash.review_not_allowed'));
            $this->redirect('/eLMIS/public/index.php?route=approvals');
        }

        try {
            Approval::approve($tempId, (string)$user['username'], $notes);
            Flash::set('success', Lang::get('flash.submission_approved'));
        } catch (Throwable $e) {
            Flash::set('danger', Lang::line('flash.approve_failed', ['error' => $e->getMessage()]));
        }

        $this->redirect('/eLMIS/public/index.php?route=approvals');
    }

    public function reject(): void
    {
        Auth::requireReviewerOrAdmin();
        Security::verifyCsrf();

        $user = Auth::user();
        $tempId = (int)($_POST['temp_id'] ?? 0);
        $notes = trim($_POST['review_notes'] ?? '');

        if ($tempId <= 0) {
            Flash::set('danger', Lang::get('flash.invalid_submission_id'));
            $this->redirect('/eLMIS/public/index.php?route=approvals');
        }

        if ($notes === '') {
            Flash::set('danger', Lang::get('flash.rejection_notes_required'));
            $this->redirect('/eLMIS/public/index.php?route=approvals');
        }

        if (!Approval::canReviewEntry($tempId, $user)) {
            Flash::set('danger', Lang::get('flash.review_not_allowed'));
            $this->redirect('/eLMIS/public/index.php?route=approvals');
        }

        try {
            Approval::reject($tempId, (string)$user['username'], $notes);
            Flash::set('warning', Lang::get('flash.submission_rejected'));
        } catch (Throwable $e) {
            Flash::set('danger', Lang::line('flash.reject_failed', ['error' => $e->getMessage()]));
        }

        $this->redirect('/eLMIS/public/index.php?route=approvals');
    }
}
