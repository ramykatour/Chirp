<?php

namespace App\Controllers;

use App\Models\Notification;

class NotificationController
{
    private Notification $notifications;

    public function __construct()
    {
        $this->notifications = new Notification();
    }

    public function index(array $params): void
    {
        require_auth();
        $viewer = auth_user();
        view('feed.notifications', [
            'title'  => 'Notifications — Chirp',
            'viewer' => $viewer,
        ]);
    }

    public function apiIndex(array $params): void
    {
        $viewer = auth_user();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $list   = $this->notifications->forUser($viewer['id'], 30, ($page-1)*30);
        json_response(['notifications' => $list, 'page' => $page]);
    }

    public function apiCount(array $params): void
    {
        $viewer = auth_user();
        json_response(['count' => $this->notifications->unreadCount($viewer['id'])]);
    }

    public function apiMarkAllRead(array $params): void
    {
        $viewer = auth_user();
        $this->notifications->markAllRead($viewer['id']);
        json_response(['message' => 'Marked all as read']);
    }

    public function apiMarkRead(array $params): void
    {
        $viewer = auth_user();
        $this->notifications->markRead((int)$params['id'], $viewer['id']);
        json_response(['message' => 'Marked as read']);
    }
}
