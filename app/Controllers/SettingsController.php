<?php

namespace App\Controllers;

class SettingsController
{
    public function showAccount(array $params): void
    {
        require_auth();
        $viewer = auth_user();
        $user   = (new \App\Models\User())->find($viewer['id']);
        view('settings.account', [
            'title'  => 'Account Settings — Chirp',
            'viewer' => $viewer,
            'user'   => $user,
        ]);
    }

    public function changePassword(array $params): void
    {
        require_auth();
        if (!csrf_verify()) {
            $_SESSION['flash_error'] = 'Invalid request.';
            redirect('/settings/account');
        }

        $viewer      = auth_user();
        $current     = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirm     = $_POST['confirm_password'] ?? '';
        $userModel   = new \App\Models\User();
        $user        = $userModel->find($viewer['id']);

        if (!password_verify($current, $user['password_hash'])) {
            $_SESSION['flash_error'] = 'Current password is incorrect.';
            redirect('/settings/account');
        }
        if (strlen($newPass) < 8) {
            $_SESSION['flash_error'] = 'New password must be at least 8 characters.';
            redirect('/settings/account');
        }
        if ($newPass !== $confirm) {
            $_SESSION['flash_error'] = 'Passwords do not match.';
            redirect('/settings/account');
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
             ->execute([$hash, $viewer['id']]);

        $_SESSION['flash_success'] = 'Password updated successfully.';
        redirect('/settings/account');
    }

    public function apiChangePassword(array $params): void
    {
        $viewer    = auth_user();
        $body      = json_decode(file_get_contents('php://input'), true) ?? [];
        $current   = $body['current_password'] ?? '';
        $newPass   = $body['new_password'] ?? '';
        $userModel = new \App\Models\User();
        $user      = $userModel->find($viewer['id']);

        if (!password_verify($current, $user['password_hash'])) {
            json_response(['error' => 'Current password is incorrect'], 401);
        }
        if (strlen($newPass) < 8) {
            json_response(['error' => 'New password must be at least 8 characters'], 422);
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
             ->execute([$hash, $viewer['id']]);

        json_response(['message' => 'Password updated successfully']);
    }

    public function deleteAccount(array $params): void
    {
        require_auth();
        if (!csrf_verify()) json_response(['error' => 'Invalid CSRF'], 403);

        $viewer   = auth_user();
        $body     = json_decode(file_get_contents('php://input'), true) ?? [];
        $password = $body['password'] ?? $_POST['password'] ?? '';
        $user     = (new \App\Models\User())->find($viewer['id']);

        if (!password_verify($password, $user['password_hash'])) {
            json_response(['error' => 'Incorrect password'], 401);
        }

        // Soft-delete: anonymize the account
        db()->prepare("
            UPDATE users SET
                email        = CONCAT('deleted_', id, '@chirp.deleted'),
                password_hash = '',
                display_name  = 'Deleted Account',
                bio           = NULL,
                avatar_url    = NULL,
                cover_url     = NULL,
                is_suspended  = 1,
                suspend_reason = 'Account deleted by user'
            WHERE id = ?
        ")->execute([$viewer['id']]);

        session_destroy();
        json_response(['message' => 'Account deleted']);
    }
}
