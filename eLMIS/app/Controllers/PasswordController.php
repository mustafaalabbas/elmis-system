<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../../core/Flash.php';
require_once __DIR__ . '/../Models/User.php';

class PasswordController extends Controller
{
    public function form()
    {
        Auth::requireLogin();
        $this->view('password/change');
    }

    public function update()
    {
        Auth::requireLogin();
        Security::verifyCsrf();

        $user = Auth::user();
        $pass1 = trim($_POST['password'] ?? '');
        $pass2 = trim($_POST['confirm'] ?? '');

        if ($pass1 !== $pass2) {
            $this->view('password/change', ['error' => Lang::get('flash.passwords_do_not_match')]);
            return;
        }

        if (mb_strlen($pass1) < 6) {
            $this->view('password/change', ['error' => Lang::get('flash.password_min_length')]);
            return;
        }

        $hash = password_hash($pass1, PASSWORD_BCRYPT);
        User::updatePassword((int)$user['user_id'], $hash);

        Flash::set('success', Lang::get('flash.password_updated'));
        $this->redirect('/eLMIS/public/index.php?route=dashboard');
    }
}
