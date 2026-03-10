<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../../core/Flash.php';
require_once __DIR__ . '/../../core/Lang.php';
require_once __DIR__ . '/../Models/Submission.php';

class SubmissionController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $user = Auth::user();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;

        $result = Submission::getByUser((string)$user['username'], $page, $perPage);

        $this->view('Submissions/index', [
            'entries' => $result['data'],
            'page' => $page,
            'perPage' => $perPage,
            'total' => $result['total']
        ]);
    }

    public function submit(): void
    {
        Auth::requireLogin();
        Security::verifyCsrf();

        $user = Auth::user();

        if (($user['role_name'] ?? '') !== 'user') {
            Flash::set('danger', Lang::get('flash.admin_cannot_submit_entries'));
            $this->redirect('/eLMIS/public/index.php?route=dashboard');
            return;
        }

        try {
            Submission::submitPending((string)$user['username']);
            Flash::set('success', Lang::get('flash.entries_submitted'));
        } catch (Throwable $e) {
            Flash::set('danger', Lang::line('flash.submission_failed', [
                'error' => $e->getMessage()
            ]));
        }

        $this->redirect('/eLMIS/public/index.php?route=submissions');
    }
}