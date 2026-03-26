<?php

class AuthController extends BaseController
{
    private AuthService $service;

    public function __construct(AuthService $service)
    {
        $this->service = $service;
    }

    public function loginForm()
    {
        if (isset($_SESSION['user_id'])) {
            if (($_SESSION['user_role'] ?? '') === 'client') {
                $this->redirect('/client/dashboard');
            }
            $this->redirect('/dashboard');
        }
        $this->render('auth.login', [], null);
    }

    public function clientLoginForm()
    {
        if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'client') {
            $this->redirect('/client/dashboard');
        }
        $this->render('auth.client_login', [], null);
    }

    public function login()
    {
        $email = $this->request('email', '');
        $pass = $this->request('password', '');

        if ($this->service->login($email, $pass)) {
            if ($_SESSION['user_role'] === 'client') {
                $this->redirect('/client/dashboard');
            }
            $this->redirect('/dashboard');
        }

        setFlash('error', 'Invalid email or password. Please try again.');
        $this->redirect('/login');
    }

    public function clientLogin()
    {
        $email = $this->request('email', '');
        $pass = $this->request('password', '');

        if ($this->service->login($email, $pass)) {
            if ($_SESSION['user_role'] === 'client') {
                $this->redirect('/client/dashboard');
            }
            $this->redirect('/dashboard');
        }

        $_SESSION['error'] = 'Invalid email or password. Please try again.';
        $this->redirect('/client/login');
    }

    public function logout()
    {
        $role = $_SESSION['user_role'] ?? 'user';
        $this->service->logout();
        if ($role === 'client') {
            $this->redirect('/client/login');
        }
        $this->redirect('/login');
    }

    public function forgotForm()
    {
        $this->render('auth.forgot_password', [], 'none');
    }

    public function sendResetLink()
    {
        $email = $this->request('email', '');

        // Generate full URL
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $fullBase = $protocol . "://" . $host . BASE_PATH;

        $this->service->sendPasswordReset($email, $fullBase);

        setFlash('success', 'If the email exists, a reset link has been sent to your inbox.');
        $this->redirect('/forgot-password');
    }

    public function resetForm()
    {
        $this->render('auth.reset_password', [], 'none');
    }

    public function resetPassword()
    {
        $token = $this->request('token', '');
        $password = $this->request('password', '');
        $confirm = $this->request('confirm_password', '');

        if ($password !== $confirm) {
            $this->render('auth.reset_password', ['error' => "Passwords do not match", 'token' => $token], 'none');
            return;
        }

        if (!$this->service->resetPassword($token, $password)) {
            $this->render('auth.reset_password', ['error' => "Invalid or expired link", 'token' => $token], 'none');
            return;
        }

        setFlash('success', 'Password updated successfully. Please login.');
        $this->redirect('/');
    }

    public function changePasswordForm()
    {
        AuthMiddleware::check();
        $this->render('auth.change_password', ['title' => 'Change Password']);
    }

    public function updatePassword()
    {
        AuthMiddleware::check();
        $newPass = $this->request('new_password', '');
        $confirmPass = $this->request('confirm_password', '');

        if ($newPass !== $confirmPass) {
            $_SESSION['error'] = "New passwords do not match";
            $this->redirect('/change-password');
        }

        $res = $this->service->changePassword($_SESSION['user_id'], $newPass);

        if ($res['success']) {
            $_SESSION['success'] = $res['message'];
            $this->redirect('/dashboard');
        } else {
            $_SESSION['error'] = $res['message'];
            $this->redirect('/change-password');
        }
    }
}
