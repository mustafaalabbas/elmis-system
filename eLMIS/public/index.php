<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Security.php';
require_once __DIR__ . '/../core/Flash.php';
require_once __DIR__ . '/../core/Lang.php';
require_once __DIR__ . '/../app/Controllers/ReportController.php';

Auth::start();
Lang::boot();

require_once __DIR__ . '/../app/Models/User.php';
require_once __DIR__ . '/../app/Models/DataEntry.php';
require_once __DIR__ . '/../app/Models/Submission.php';
require_once __DIR__ . '/../app/Models/Approval.php';
require_once __DIR__ . '/../app/Models/Audit.php';
require_once __DIR__ . '/../app/Models/Dashboard.php';

require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Controllers/DashboardController.php';
require_once __DIR__ . '/../app/Controllers/DataEntryController.php';
require_once __DIR__ . '/../app/Controllers/SubmissionController.php';
require_once __DIR__ . '/../app/Controllers/ApprovalController.php';
require_once __DIR__ . '/../app/Controllers/AuditController.php';
require_once __DIR__ . '/../app/Controllers/PasswordController.php';
require_once __DIR__ . '/../app/Controllers/UserController.php';

$route = $_GET['route'] ?? 'login';

switch ($route) {
    case 'login':
        (new AuthController())->loginPage();
        break;

    case 'do-login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new AuthController())->login();
        } else {
            header('Location: /eLMIS/public/index.php?route=login');
            exit;
        }
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    case 'dashboard':
        Auth::requireLogin();
        (new DashboardController())->index();
        break;

    case 'data-entry':
        Auth::requireLogin();
        (new DataEntryController())->index();
        break;

    case 'data-entry-save-batch':
        Auth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new DataEntryController())->saveBatch();
        } else {
            header('Location: /eLMIS/public/index.php?route=data-entry');
            exit;
        }
        break;

    case 'submissions':
        Auth::requireLogin();
        (new SubmissionController())->index();
        break;

    case 'submit-entries':
        Auth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new SubmissionController())->submit();
        } else {
            header('Location: /eLMIS/public/index.php?route=submissions');
            exit;
        }
        break;

    case 'approvals':
        Auth::requireReviewerOrAdmin();
        (new ApprovalController())->index();
        break;

    case 'approvals-approve':
        Auth::requireReviewerOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new ApprovalController())->approve();
        } else {
            header('Location: /eLMIS/public/index.php?route=approvals');
            exit;
        }
        break;

    case 'approvals-reject':
        Auth::requireReviewerOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new ApprovalController())->reject();
        } else {
            header('Location: /eLMIS/public/index.php?route=approvals');
            exit;
        }
        break;

    case 'audit':
        Auth::requireAdmin();
        (new AuditController())->index();
        break;

    case 'change-password':
        Auth::requireLogin();
        (new PasswordController())->form();
        break;

    case 'update-password':
        Auth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new PasswordController())->update();
        } else {
            header('Location: /eLMIS/public/index.php?route=change-password');
            exit;
        }
        break;

    case 'users':
        Auth::requireAdmin();
        (new UserController())->index();
        break;

    case 'create-user':
    case 'users-create':
        Auth::requireAdmin();
        (new UserController())->create();
        break;

    case 'store-user':
    case 'users-store':
        Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new UserController())->store();
        } else {
            header('Location: /eLMIS/public/index.php?route=users');
            exit;
        }
        break;

    case 'edit-user':
    case 'users-edit':
        Auth::requireAdmin();
        (new UserController())->edit();
        break;

    case 'save-user':
    case 'users-save':
        Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new UserController())->save();
        } else {
            header('Location: /eLMIS/public/index.php?route=users');
            exit;
        }
        break;

    default:
        http_response_code(404);
        echo '<h2>' . Security::e(Lang::get('flash.route_not_found')) . '</h2>';
        break;
	case 'reports':
		(new ReportController())->index();
		break;
}
