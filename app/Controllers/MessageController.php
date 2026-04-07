<?php

namespace App\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Models\Notification;

class MessageController
{
    private Message      $messages;
    private User         $users;
    private Notification $notifications;

    public function __construct()
    {
        $this->messages      = new Message();
        $this->users         = new User();
        $this->notifications = new Notification();
    }

    public function index(array $params): void
    {
        require_auth();
        $viewer = auth_user();
        view('messages.index', ['title' => 'Messages — Chirp', 'viewer' => $viewer]);
    }

    public function conversation(array $params): void
    {
        require_auth();
        $viewer = auth_user();
        $other  = $this->users->findByUsername($params['username']);
        if (!$other) { http_response_code(404); view('errors.404'); return; }
        view('messages.conversation', [
            'title'  => 'DM with ' . $other['display_name'],
            'viewer' => $viewer,
            'other'  => $other,
        ]);
    }

    // ── API ────────────────────────────────────────────────────────

    public function apiConversations(array $params): void
    {
        $viewer = auth_user();
        json_response(['conversations' => $this->messages->conversations($viewer['id'])]);
    }

    public function apiMessages(array $params): void
    {
        $viewer  = auth_user();
        $otherId = (int)$params['user_id'];
        $page    = max(1, (int)($_GET['page'] ?? 1));

        $this->messages->markRead($viewer['id'], $otherId);
        $msgs = $this->messages->conversation($viewer['id'], $otherId, 50, ($page-1)*50);
        json_response(['messages' => $msgs, 'page' => $page]);
    }

    public function apiSend(array $params): void
    {
        $viewer  = auth_user();
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];
        $to      = (int)($body['receiver_id'] ?? 0);
        $content = trim($body['content'] ?? '');

        if (!$to || !$content)        json_response(['error' => 'receiver_id and content required'], 422);
        if (mb_strlen($content) > 1000) json_response(['error' => 'Message too long'], 422);
        if ($to === $viewer['id'])     json_response(['error' => 'Cannot message yourself'], 422);

        $target = $this->users->find($to);
        if (!$target) json_response(['error' => 'User not found'], 404);

        $id = $this->messages->send($viewer['id'], $to, $content);
        $this->notifications->create($to, $viewer['id'], 'dm');

        json_response(['id' => $id, 'content' => $content, 'time_ago' => 'just now'], 201);
    }

    public function apiUnreadCount(array $params): void
    {
        $viewer = auth_user();
        json_response(['count' => $this->messages->unreadCount($viewer['id'])]);
    }
}
