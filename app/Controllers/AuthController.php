<?php

namespace App\Controllers;

use App\Models\User;
use App\Helpers\JWT;

class AuthController
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function apiDocs(array $params): void
    {
        view('api.docs', ['title' => 'API Reference — Chirp']);
    }

    public function showLogin(array $params): void
    {
        if (is_logged_in()) redirect('/');
        view('auth.login', ['title' => 'Sign in — Chirp']);
    }

    public function showRegister(array $params): void
    {
        if (is_logged_in()) redirect('/');
        view('auth.register', ['title' => 'Join Chirp']);
    }

    public function login(array $params): void
    {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!csrf_verify()) {
            $this->flashError('login', 'Invalid request. Please try again.');
            redirect('/login');
        }

        if (!$email || !$password) {
            $this->flashError('login', 'Email and password are required.');
            redirect('/login');
        }

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->flashError('login', 'Invalid email or password.');
            redirect('/login');
        }

        if ($user['is_suspended']) {
            $this->flashError('login', 'Your account has been suspended: ' . ($user['suspend_reason'] ?? 'Policy violation.'));
            redirect('/login');
        }

        $this->startSession($user);
        redirect('/');
    }

    public function register(array $params): void
    {
        if (!csrf_verify()) {
            $this->flashError('register', 'Invalid request.');
            redirect('/register');
        }

        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $name     = trim($_POST['display_name'] ?? $username);

        $errors = $this->validateRegistration($username, $email, $password);
        if ($errors) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            $_SESSION['flash_page']  = 'register';
            redirect('/register');
        }

        $id   = $this->users->create(compact('username', 'email', 'password') + ['display_name' => $name]);
        $user = $this->users->find($id);
        $this->startSession($user);
        redirect('/');
    }

    public function logout(array $params): void
    {
        session_destroy();
        redirect('/login');
    }

    // ── API Endpoints ──────────────────────────────────────────────

    public function apiLogin(array $params): void
    {
        $body     = json_decode(file_get_contents('php://input'), true) ?? [];
        $email    = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if (!$email || !$password) {
            json_response(['error' => 'Email and password required'], 400);
        }

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            json_response(['error' => 'Invalid credentials'], 401);
        }
        if ($user['is_suspended']) {
            json_response(['error' => 'Account suspended'], 403);
        }

        $token = JWT::encode(['sub' => $user['id'], 'username' => $user['username']]);
        json_response([
            'token' => $token,
            'user'  => $this->users->publicProfile($user),
        ]);
    }

    public function apiRegister(array $params): void
    {
        $body     = json_decode(file_get_contents('php://input'), true) ?? [];
        $username = trim($body['username'] ?? '');
        $email    = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';
        $name     = trim($body['display_name'] ?? $username);

        $errors = $this->validateRegistration($username, $email, $password);
        if ($errors) {
            json_response(['errors' => $errors], 422);
        }

        $id    = $this->users->create(compact('username', 'email', 'password') + ['display_name' => $name]);
        $user  = $this->users->find($id);
        $token = JWT::encode(['sub' => $user['id'], 'username' => $user['username']]);
        json_response(['token' => $token, 'user' => $this->users->publicProfile($user)], 201);
    }

    // ── Private Helpers ────────────────────────────────────────────

    private function validateRegistration(string $username, string $email, string $password): array
    {
        $errors = [];
        if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username))
            $errors[] = 'Username must be 3–50 characters (letters, numbers, underscores only).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors[] = 'Enter a valid email address.';
        if (strlen($password) < 8)
            $errors[] = 'Password must be at least 8 characters.';
        if ($this->users->findByUsername($username))
            $errors[] = 'Username is already taken.';
        if ($this->users->findByEmail($email))
            $errors[] = 'An account with that email already exists.';
        return $errors;
    }

    private function startSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'         => (int) $user['id'],
            'username'   => $user['username'],
            'email'      => $user['email'],
            'display_name' => $user['display_name'],
            'avatar_url' => $user['avatar_url'],
            'is_admin'   => (bool) $user['is_admin'],
            'is_verified'=> (bool) $user['is_verified'],
        ];
    }

    private function flashError(string $page, string $msg): void
    {
        $_SESSION['flash_error'] = $msg;
        $_SESSION['flash_page']  = $page;
    }
}
