<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Post;
use App\Models\Notification;
use App\Services\MediaUploader;

class UserController
{
    private User         $users;
    private Post         $posts;
    private Notification $notifications;

    public function __construct()
    {
        $this->users         = new User();
        $this->posts         = new Post();
        $this->notifications = new Notification();
    }

    // ── Web Pages ──────────────────────────────────────────────────

    public function profile(array $params): void
    {
        require_auth();
        $user = $this->users->findByUsername($params['username']);
        if (!$user) { http_response_code(404); view('errors.404'); return; }

        $viewer      = auth_user();
        $isFollowing = $this->users->isFollowing($viewer['id'], $user['id']);
        $posts       = $this->posts->byUser($user['id'], 20, 0);
        $posts       = $this->posts->withUserMeta($posts, $viewer['id']);

        view('profile.show', [
            'title'       => "{$user['display_name']} (@{$user['username']})",
            'profile'     => $user,
            'viewer'      => $viewer,
            'isFollowing' => $isFollowing,
            'posts'       => $posts,
            'isOwn'       => $viewer['id'] === (int)$user['id'],
        ]);
    }

    public function editProfile(array $params): void
    {
        require_auth();
        $viewer = auth_user();
        $user   = $this->users->find($viewer['id']);
        view('profile.edit', ['title' => 'Edit profile', 'user' => $user, 'viewer' => $viewer]);
    }

    public function updateProfile(array $params): void
    {
        require_auth();
        if (!csrf_verify()) json_response(['error' => 'Invalid CSRF'], 403);

        $viewer = auth_user();
        $data   = [
            'display_name' => trim(substr($_POST['display_name'] ?? '', 0, 100)),
            'bio'          => trim(substr($_POST['bio'] ?? '', 0, 160)),
            'website'      => trim(substr($_POST['website'] ?? '', 0, 255)),
            'location'     => trim(substr($_POST['location'] ?? '', 0, 100)),
        ];

        // Avatar upload
        if (!empty($_FILES['avatar']['name'])) {
            try {
                $uploader = new MediaUploader('avatars');
                $filename = $uploader->upload($_FILES['avatar']);
                $data['avatar_url'] = $filename;
                // Update session
                $_SESSION['user']['avatar_url'] = $filename;
            } catch (\RuntimeException $e) {
                $_SESSION['flash_error'] = $e->getMessage();
                redirect('/settings/profile');
            }
        }

        // Cover upload
        if (!empty($_FILES['cover']['name'])) {
            try {
                $uploader = new MediaUploader('avatars');
                $data['cover_url'] = $uploader->upload($_FILES['cover']);
            } catch (\RuntimeException $e) {}
        }

        $this->users->update($viewer['id'], $data);
        $_SESSION['user']['display_name'] = $data['display_name'];
        $_SESSION['flash_success'] = 'Profile updated.';
        redirect('/' . $viewer['username']);
    }

    // ── API ────────────────────────────────────────────────────────

    public function apiProfile(array $params): void
    {
        $viewer = auth_user();
        $user   = $this->users->findByUsername($params['username']);
        if (!$user) json_response(['error' => 'User not found'], 404);

        json_response(['user' => $this->users->publicProfile($user, $viewer['id'])]);
    }

    public function apiMe(array $params): void
    {
        $viewer = auth_user();
        $user   = $this->users->find($viewer['id']);
        json_response(['user' => $this->users->publicProfile($user)]);
    }

    public function apiUpdateMe(array $params): void
    {
        $viewer = auth_user();
        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $allowed = ['display_name','bio','website','location'];
        $data    = array_intersect_key($body, array_flip($allowed));
        $this->users->update($viewer['id'], $data);
        $user = $this->users->find($viewer['id']);
        json_response(['user' => $this->users->publicProfile($user)]);
    }

    public function follow(array $params): void
    {
        $viewer = auth_user();
        $target = $this->users->find((int)$params['id']);
        if (!$target) json_response(['error' => 'User not found'], 404);

        $followed = $this->users->follow($viewer['id'], (int)$params['id']);
        if ($followed) $this->notifications->create((int)$params['id'], $viewer['id'], 'follow');

        json_response(['following' => true]);
    }

    public function unfollow(array $params): void
    {
        $viewer = auth_user();
        $this->users->unfollow($viewer['id'], (int)$params['id']);
        json_response(['following' => false]);
    }

    public function followers(array $params): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $list = $this->users->followers((int)$params['id'], 20, ($page-1)*20);
        json_response(['users' => $list, 'page' => $page]);
    }

    public function following(array $params): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $list = $this->users->following((int)$params['id'], 20, ($page-1)*20);
        json_response(['users' => $list, 'page' => $page]);
    }

    public function userPosts(array $params): void
    {
        $viewer = auth_user();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $posts  = $this->posts->byUser((int)$params['id'], 20, ($page-1)*20);
        $posts  = $this->posts->withUserMeta($posts, $viewer['id']);
        json_response(['posts' => $posts, 'page' => $page]);
    }

    public function userLikes(array $params): void
    {
        $viewer = auth_user();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $posts  = $this->posts->likedBy((int)$params['id'] ?? $viewer['id'], 20, ($page-1)*20);
        $posts  = $this->posts->withUserMeta($posts, $viewer['id']);
        json_response(['posts' => $posts, 'page' => $page]);
    }

    public function search(array $params): void
    {
        $q      = trim($_GET['q'] ?? '');
        $type   = $_GET['type'] ?? 'users';
        $viewer = auth_user();

        if (!$q) json_response(['results' => [], 'query' => '', 'type' => $type]);

        if ($type === 'posts') {
            $results = $this->posts->search($q, 20);
            $results = $this->posts->withUserMeta($results, $viewer['id']);
        } elseif ($type === 'hashtags') {
            $results = (new \App\Models\Hashtag())->search($q, 20);
        } else {
            $results = $this->users->search($q, 20);
        }

        json_response(['results' => $results, 'query' => $q, 'type' => $type]);
    }

    public function suggested(array $params): void
    {
        $viewer = auth_user();
        $users  = $this->users->suggestedUsers($viewer['id'], 5);
        json_response(['users' => $users]);
    }
}
