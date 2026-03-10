<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../Models/User.php';

class AuthController extends Controller
{
    public function loginPage()
    {
        if (Auth::check()) {
            $this->redirect('/eLMIS/public/index.php?route=dashboard');
        }

        $this->view('auth/login', [
            'title' => Lang::get('login.title')
        ]);
    }

    public function login()
    {
        Security::verifyCsrf();

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $this->view('auth/login', [
                'title' => Lang::get('login.title'),
                'error' => Lang::get('flash.login_required')
            ]);
            return;
        }

        $user = User::verifyLogin($username, $password);

        if (!$user) {
            $this->view('auth/login', [
                'title' => Lang::get('login.title'),
                'error' => Lang::get('flash.invalid_login')
            ]);
            return;
        }

        Auth::login($user);

        if (!empty($user['must_change_password'])) {
            Flash::set('warning', Lang::get('users_edit.must_change_password'));
            $this->redirect('/eLMIS/public/index.php?route=change-password');
        }

        $this->redirect('/eLMIS/public/index.php?route=dashboard');
    }

    public function logout()
    {
        Auth::logout();
        $this->redirect('/eLMIS/public/index.php?route=login');
    }
}
