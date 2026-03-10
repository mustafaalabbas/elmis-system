<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../../core/Flash.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/DataEntry.php';

class UserController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;

        $result = User::getPaged($search, $page, $perPage);

        $totalRows = (int)$result['totalRows'];
        $totalPages = max(1, (int)ceil($totalRows / $perPage));

        $this->view('users/index', [
            'users' => $result['rows'],
            'search' => $search,
            'page' => $page,
            'perPage' => $perPage,
            'totalRows' => $totalRows,
            'totalPages' => $totalPages
        ]);
    }

    public function create(): void
    {
        Auth::requireAdmin();

        $states = User::getStates();
        $selectedStateOuid = isset($_GET['state_ouid']) && $_GET['state_ouid'] !== '' ? (int)$_GET['state_ouid'] : 0;
        $selectedLocalitycode = isset($_GET['localitycode']) && $_GET['localitycode'] !== '' ? trim($_GET['localitycode']) : '';

        $localities = $selectedStateOuid > 0 ? User::getLocalitiesByState($selectedStateOuid) : [];
        $facilities = ($selectedStateOuid > 0 && $selectedLocalitycode !== '') ? User::getFacilitiesByLocality($selectedStateOuid, $selectedLocalitycode) : [];

        $this->view('users/create', [
            'states' => $states,
            'localities' => $localities,
            'facilities' => $facilities,
            'selectedStateOuid' => $selectedStateOuid,
            'selectedLocalitycode' => $selectedLocalitycode
        ]);
    }

    public function store(): void
    {
        Auth::requireAdmin();
        Security::verifyCsrf();

        $admin = Auth::user();
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $roleName = trim($_POST['role_name'] ?? 'user');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $ouId = ($_POST['ou_id'] ?? '') !== '' ? (int)$_POST['ou_id'] : null;
        $stateOuid = ($_POST['state_ouid'] ?? '') !== '' ? (int)$_POST['state_ouid'] : null;
        $stateCode = trim($_POST['state_code'] ?? '');
        $localitycode = trim($_POST['localitycode'] ?? '');
        $localityname = trim($_POST['localityname'] ?? '');
        $hfcode = trim($_POST['hfcode'] ?? '');
        $hfname = trim($_POST['hfname'] ?? '');

        if ($username === '' || $fullName === '' || $password === '') {
            Flash::set('danger', Lang::get('flash.user_required_fields'));
            $this->redirect('/eLMIS/public/index.php?route=users-create');
        }

        if (mb_strlen($password) < 6) {
            Flash::set('danger', Lang::get('flash.password_min_length'));
            $this->redirect('/eLMIS/public/index.php?route=users-create');
        }

        if (!in_array($roleName, ['admin', 'reviewer', 'user'], true)) {
            $roleName = 'user';
        }

        if (User::existsByUsername($username)) {
            Flash::set('danger', Lang::get('flash.username_exists'));
            $this->redirect('/eLMIS/public/index.php?route=users-create');
        }

        $newUserId = User::createUserAdmin([
            'username' => $username,
            'full_name' => $fullName,
            'email' => $email !== '' ? $email : null,
            'password' => $password,
            'role_name' => $roleName,
            'is_active' => $isActive,
            'must_change_password' => 1,
            'ou_id' => $ouId,
            'state_ouid' => $stateOuid,
            'state_code' => $stateCode !== '' ? $stateCode : null,
            'localitycode' => $localitycode !== '' ? $localitycode : null,
            'localityname' => $localityname !== '' ? $localityname : null,
            'hfcode' => $hfcode !== '' ? $hfcode : null,
            'hfname' => $hfname !== '' ? $hfname : null
        ]);

        DataEntry::writeAudit($admin['username'], 'CREATE_USER', 'elmis_users', $newUserId, 'Admin created a new user account');

        Flash::set('success', Lang::get('flash.user_created'));
        $this->redirect('/eLMIS/public/index.php?route=users');
    }

    public function edit(): void
    {
        Auth::requireAdmin();

        $userId = (int)($_GET['id'] ?? 0);
        if ($userId <= 0) {
            Flash::set('danger', Lang::get('flash.invalid_user_selected'));
            $this->redirect('/eLMIS/public/index.php?route=users');
        }

        $userRow = User::findById($userId);
        if (!$userRow) {
            Flash::set('danger', Lang::get('flash.user_not_found'));
            $this->redirect('/eLMIS/public/index.php?route=users');
        }

        $states = User::getStates();
        $selectedStateOuid = isset($_GET['state_ouid']) && $_GET['state_ouid'] !== '' ? (int)$_GET['state_ouid'] : (!empty($userRow['state_ouid']) ? (int)$userRow['state_ouid'] : 0);
        $selectedLocalitycode = isset($_GET['localitycode']) && $_GET['localitycode'] !== '' ? trim($_GET['localitycode']) : (string)($userRow['localitycode'] ?? '');

        $localities = $selectedStateOuid > 0 ? User::getLocalitiesByState($selectedStateOuid) : [];
        $facilities = ($selectedStateOuid > 0 && $selectedLocalitycode !== '') ? User::getFacilitiesByLocality($selectedStateOuid, $selectedLocalitycode) : [];

        $userRow['state_ouid'] = $selectedStateOuid ?: $userRow['state_ouid'];
        $userRow['localitycode'] = $selectedLocalitycode ?: $userRow['localitycode'];

        $this->view('users/edit', [
            'editUser' => $userRow,
            'states' => $states,
            'localities' => $localities,
            'facilities' => $facilities
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        Security::verifyCsrf();

        $admin = Auth::user();
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId <= 0) {
            Flash::set('danger', Lang::get('flash.invalid_user_selected'));
            $this->redirect('/eLMIS/public/index.php?route=users');
        }

        $ouId = ($_POST['ou_id'] ?? '') !== '' ? (int)$_POST['ou_id'] : null;
        $stateOuid = ($_POST['state_ouid'] ?? '') !== '' ? (int)$_POST['state_ouid'] : null;
        $stateCode = trim($_POST['state_code'] ?? '');
        $localitycode = trim($_POST['localitycode'] ?? '');
        $localityname = trim($_POST['localityname'] ?? '');
        $hfcode = trim($_POST['hfcode'] ?? '');
        $hfname = trim($_POST['hfname'] ?? '');
        $roleName = trim($_POST['role_name'] ?? 'user');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $resetPassword = trim($_POST['reset_password'] ?? '');

        if (!in_array($roleName, ['admin', 'reviewer', 'user'], true)) {
            $roleName = 'user';
        }

        User::updateUserAdmin([
            'user_id' => $userId,
            'ou_id' => $ouId,
            'state_ouid' => $stateOuid,
            'state_code' => $stateCode !== '' ? $stateCode : null,
            'localitycode' => $localitycode !== '' ? $localitycode : null,
            'localityname' => $localityname !== '' ? $localityname : null,
            'hfcode' => $hfcode !== '' ? $hfcode : null,
            'hfname' => $hfname !== '' ? $hfname : null,
            'role_name' => $roleName,
            'is_active' => $isActive
        ]);

        if ($resetPassword !== '') {
            if (mb_strlen($resetPassword) < 6) {
                Flash::set('danger', Lang::get('flash.reset_password_min_length'));
                $this->redirect('/eLMIS/public/index.php?route=users-edit&id=' . $userId);
            }

            User::resetPasswordByAdmin($userId, $resetPassword);
        }

        DataEntry::writeAudit($admin['username'], 'UPDATE_USER', 'elmis_users', $userId, 'Admin updated user account');

        Flash::set('success', Lang::get('flash.user_updated'));
        $this->redirect('/eLMIS/public/index.php?route=users');
    }
}
