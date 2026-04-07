<?php

namespace App\Models;

use PDO;

class Message
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function send(int $senderId, int $receiverId, string $content): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO messages (sender_id, receiver_id, content, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$senderId, $receiverId, $content]);
        return (int) $this->db->lastInsertId();
    }

    public function conversation(int $userId, int $otherId, int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT m.*, u.username AS sender_username, u.avatar_url AS sender_avatar
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $otherId, $otherId, $userId, $limit, $offset]);
        $rows = array_reverse($stmt->fetchAll());
        foreach ($rows as &$r) {
            $r['sender_avatar'] = avatar_url($r['sender_avatar']);
            $r['time_ago']      = time_ago($r['created_at']);
        }
        return $rows;
    }

    public function conversations(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT u.id, u.username, u.display_name, u.avatar_url, u.is_verified,
                   m.content AS last_message, m.created_at AS last_time,
                   SUM(CASE WHEN m2.is_read = 0 AND m2.receiver_id = :uid THEN 1 ELSE 0 END) AS unread_count
            FROM (
                SELECT IF(sender_id = :uid2, receiver_id, sender_id) AS other_id,
                       MAX(id) AS max_id
                FROM messages
                WHERE sender_id = :uid3 OR receiver_id = :uid4
                GROUP BY other_id
            ) t
            JOIN users u ON u.id = t.other_id
            JOIN messages m ON m.id = t.max_id
            LEFT JOIN messages m2 ON m2.sender_id = u.id AND m2.receiver_id = :uid5
            GROUP BY u.id, m.id
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([
            ':uid' => $userId, ':uid2' => $userId,
            ':uid3' => $userId, ':uid4' => $userId, ':uid5' => $userId,
        ]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['avatar_url'] = avatar_url($r['avatar_url']);
            $r['time_ago']   = time_ago($r['last_time']);
        }
        return $rows;
    }

    public function markRead(int $userId, int $otherId): void
    {
        $this->db->prepare("
            UPDATE messages SET is_read = 1
            WHERE sender_id = ? AND receiver_id = ? AND is_read = 0
        ")->execute([$otherId, $userId]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }
}
