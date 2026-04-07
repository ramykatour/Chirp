<?php

namespace App\Models;

use PDO;

class Hashtag
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function findByTag(string $tag): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM hashtags WHERE tag = ? LIMIT 1");
        $stmt->execute([strtolower($tag)]);
        return $stmt->fetch() ?: null;
    }

    public function trending(int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT tag, posts_count, trend_score
            FROM hashtags
            WHERE last_active > NOW() - INTERVAL 48 HOUR
              AND trend_score > 0
            ORDER BY trend_score DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function search(string $q, int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT tag, posts_count, trend_score
            FROM hashtags
            WHERE tag LIKE ?
            ORDER BY posts_count DESC
            LIMIT ?
        ");
        $stmt->execute(['%' . strtolower($q) . '%', $limit]);
        return $stmt->fetchAll();
    }

    public function related(string $tag, int $limit = 5): array
    {
        // Tags that often appear alongside this tag
        $stmt = $this->db->prepare("
            SELECT h2.tag, COUNT(*) AS co_count
            FROM post_hashtags ph1
            JOIN post_hashtags ph2 ON ph2.post_id = ph1.post_id AND ph2.hashtag_id != ph1.hashtag_id
            JOIN hashtags h1 ON h1.id = ph1.hashtag_id AND h1.tag = ?
            JOIN hashtags h2 ON h2.id = ph2.hashtag_id
            WHERE ph1.post_id IN (
                SELECT ph.post_id FROM post_hashtags ph
                JOIN hashtags h ON h.id = ph.hashtag_id AND h.tag = ?
                ORDER BY ph.post_id DESC LIMIT 200
            )
            GROUP BY h2.tag
            ORDER BY co_count DESC
            LIMIT ?
        ");
        $stmt->execute([$tag, $tag, $limit]);
        return $stmt->fetchAll();
    }
}
