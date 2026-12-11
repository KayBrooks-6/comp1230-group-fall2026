<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use App\View;

class AuthController
{
    public function __construct(
        private UserModel $users,
        private View $view
    ) {}

    // GET /register
    public function registerForm(): void
    {
        $this->view->show('register', [
            'title'  => 'Register - Study Group Finder',
            'fields' => [
                'username'     => '',
                'display_name' => '',
            ],
            'errors' => [],
        ]);
    }

    // POST /register
    public function register(): void
    {
        $fields = [
            'username'     => trim((string) ($_POST['username'] ?? '')),
            'display_name' => trim((string) ($_POST['display_name'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = $this->users->validateRegistration([
            'username'         => $fields['username'],
            'display_name'     => $fields['display_name'],
            'password'         => $password,
            'password_confirm' => $passwordConfirm,
        ]);

        if (!isset($errors['username']) && $this->users->findByUsername($fields['username']) !== null) {
            $errors['username'] = 'That username is already taken.';
        }

        if ($errors !== []) {
            $this->view->show('register', [
                'title'  => 'Register - Study Group Finder',
                'fields' => $fields,
                'errors' => $errors,
            ]);
            return;
        }

        $userId = $this->users->create($fields['username'], $fields['display_name'], $password);
        $user = $this->users->findById($userId);

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'           => (int) ($user['id'] ?? $userId),
            'username'     => (string) ($user['username'] ?? $fields['username']),
            'display_name' => (string) ($user['display_name'] ?? $fields['display_name']),
        ];

        redirect('/');
    }

    // GET /login
    public function loginForm(): void
    {
        $this->view->show('login', [
            'title'    => 'Log In - Study Group Finder',
            'username' => '',
            'error'    => null,
        ]);
    }

    // POST /login
    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $this->view->show('login', [
                'title'    => 'Log In - Study Group Finder',
                'username' => $username,
                'error'    => 'Please enter both username and password.',
            ]);
            return;
        }

        $user = $this->users->authenticate($username, $password);
        if (!$user) {
            $this->view->show('login', [
                'title'    => 'Log In - Study Group Finder',
                'username' => $username,
                'error'    => 'Invalid username or password.',
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'           => (int) $user['id'],
            'username'     => (string) $user['username'],
            'display_name' => (string) $user['display_name'],
        ];

        redirect('/');
    }

    // POST /logout
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?? '',
                    'secure'   => (bool) ($params['secure'] ?? false),
                    'httponly' => (bool) ($params['httponly'] ?? true),
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
        redirect('/');
    }
}