<?php

namespace App\Models;

use PDO;

class Notification
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function create(int $userId, int $actorId, string $type, ?int $postId = null): void
    {
        if ($userId === $actorId) return;
        $this->db->prepare("
            INSERT INTO notifications (user_id, actor_id, post_id, type, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ")->execute([$userId, $actorId, $postId, $type]);
    }

    public function forUser(int $userId, int $limit = 30, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT n.*, u.username AS actor_username, u.display_name AS actor_name,
                   u.avatar_url AS actor_avatar, p.content AS post_content
            FROM notifications n
            JOIN users u ON u.id = n.actor_id
            LEFT JOIN posts p ON p.id = n.post_id
            WHERE n.user_id = ?
            ORDER BY n.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['actor_avatar'] = avatar_url($r['actor_avatar']);
            $r['time_ago']     = time_ago($r['created_at']);
        }
        return $rows;
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markAllRead(int $userId): void
    {
        $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
    }
}
