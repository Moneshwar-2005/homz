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
            $this->redirect('/dashboard');
        }
        $this->render('auth.login', [], null); // No layout for login page
    }

    public function login()
    {
        $email = $this->request('email', '');
        $pass = $this->request('password', '');

        if ($this->service->login($email, $pass)) {
            $this->redirect('/dashboard');
        }

        setFlash('error', 'Invalid email or password. Please try again.');
        $this->redirect('/');
    }

    public function logout()
    {
        $this->service->logout();
        $this->redirect('/');
    }

    public function forgotForm()
    {
        $this->render('auth.forgot_password', [], 'none');
    }

    public function sendResetLink()
    {
        $email = $this->request('email', '');
        $this->service->sendPasswordReset($email);

        // redirectWithFlash is a separate helper, we can keep using it or wrap it
        redirectWithFlash(
            'success',
            'If the email exists, a reset link has been sent.',
            BASE_PATH . '/forgot-password'
        );
    }

    public function resetForm()
    {
        $this->render('auth.reset_password', [], 'none');
    }

    public function resetPassword()
    {
        $token = $this->request('token', '');
        $password = $this->request('password', '');

        if (!$this->service->resetPassword($token, $password)) {
            $this->render('auth.reset_password', ['error' => "Invalid or expired link"], 'none');
            return;
        }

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
