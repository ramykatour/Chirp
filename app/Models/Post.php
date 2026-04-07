<?php

namespace App\Models;

use PDO;

class Post
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*,
                   u.username, u.display_name, u.avatar_url, u.is_verified,
                   rp.content AS repost_content,
                   ru.username AS repost_username, ru.display_name AS repost_display_name
            FROM posts p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN posts rp ON rp.id = p.repost_of_id
            LEFT JOIN users ru ON ru.id = rp.user_id
            WHERE p.id = ? AND p.is_deleted = 0
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        if (isset($row['media_urls']) && is_string($row['media_urls'])) {
            $row['media_urls'] = json_decode($row['media_urls'], true) ?? [];
        }
        return $row;
    }

    public function create(array $data): int
    {
        $spamScorer = new \App\Services\SpamScorer();
        $spamScore  = $spamScorer->score($data['content'], $data['user_id']);

        $stmt = $this->db->prepare("
            INSERT INTO posts (user_id, content, media_urls, reply_to_id, repost_of_id, spam_score, created_at)
            VALUES (:user_id, :content, :media_urls, :reply_to_id, :repost_of_id, :spam_score, NOW())
        ");
        $stmt->execute([
            ':user_id'      => $data['user_id'],
            ':content'      => $data['content'],
            ':media_urls'   => isset($data['media_urls']) ? json_encode($data['media_urls']) : null,
            ':reply_to_id'  => $data['reply_to_id'] ?? null,
            ':repost_of_id' => $data['repost_of_id'] ?? null,
            ':spam_score'   => $spamScore,
        ]);
        $postId = (int) $this->db->lastInsertId();

        // Update user post count
        $this->db->prepare("UPDATE users SET posts_count = posts_count + 1 WHERE id = ?")
                 ->execute([$data['user_id']]);

        // Update reply count on parent
        if (!empty($data['reply_to_id'])) {
            $this->db->prepare("UPDATE posts SET replies_count = replies_count + 1 WHERE id = ?")
                     ->execute([$data['reply_to_id']]);
        }

        // Handle hashtags
        $tags = extract_hashtags($data['content']);
        if ($tags) {
            $this->syncHashtags($postId, $tags);
        }

        // Invalidate feed cache for followers
        $this->invalidateFollowerCaches($data['user_id']);

        return $postId;
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE posts SET is_deleted = 1 WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$id, $userId]);
        if ($stmt->rowCount()) {
            $this->db->prepare("UPDATE users SET posts_count = GREATEST(0, posts_count - 1) WHERE id = ?")
                     ->execute([$userId]);
            return true;
        }
        return false;
    }

    public function like(int $postId, int $userId): bool
    {
        $stmt = $this->db->prepare("INSERT IGNORE INTO likes (post_id, user_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$postId, $userId]);
        if ($stmt->rowCount()) {
            $this->db->prepare("UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?")->execute([$postId]);
            return true;
        }
        return false;
    }

    public function unlike(int $postId, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $userId]);
        if ($stmt->rowCount()) {
            $this->db->prepare("UPDATE posts SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?")->execute([$postId]);
            return true;
        }
        return false;
    }

    public function isLiked(int $postId, int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $userId]);
        return (bool) $stmt->fetchColumn();
    }

    public function bookmark(int $postId, int $userId): bool
    {
        $stmt = $this->db->prepare("INSERT IGNORE INTO bookmarks (post_id, user_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$postId, $userId]);
        if ($stmt->rowCount()) {
            $this->db->prepare("UPDATE posts SET bookmarks_count = bookmarks_count + 1 WHERE id = ?")->execute([$postId]);
            return true;
        }
        return false;
    }

    public function unbookmark(int $postId, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM bookmarks WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $userId]);
        if ($stmt->rowCount()) {
            $this->db->prepare("UPDATE posts SET bookmarks_count = GREATEST(0, bookmarks_count - 1) WHERE id = ?")->execute([$postId]);
            return true;
        }
        return false;
    }

    public function repost(int $postId, int $userId): int|false
    {
        // Check not already reposted
        $exists = $this->db->prepare("SELECT id FROM posts WHERE repost_of_id = ? AND user_id = ? AND is_deleted = 0");
        $exists->execute([$postId, $userId]);
        if ($exists->fetch()) return false;

        $newId = $this->create([
            'user_id'       => $userId,
            'content'       => '',
            'repost_of_id'  => $postId,
        ]);
        $this->db->prepare("UPDATE posts SET reposts_count = reposts_count + 1 WHERE id = ?")->execute([$postId]);
        return $newId;
    }

    public function replies(int $postId, int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE p.reply_to_id = ? AND p.is_deleted = 0
            ORDER BY p.likes_count DESC, p.created_at ASC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$postId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function byUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE p.user_id = ? AND p.is_deleted = 0 AND p.reply_to_id IS NULL
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function bookmarkedBy(int $userId, int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM bookmarks b
            JOIN posts p ON p.id = b.post_id
            JOIN users u ON u.id = p.user_id
            WHERE b.user_id = ? AND p.is_deleted = 0
            ORDER BY b.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function likedBy(int $userId, int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM likes l
            JOIN posts p ON p.id = l.post_id
            JOIN users u ON u.id = p.user_id
            WHERE l.user_id = ? AND p.is_deleted = 0
            ORDER BY l.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function search(string $q, int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE MATCH(p.content) AGAINST(? IN BOOLEAN MODE)
              AND p.is_deleted = 0 AND p.spam_score < 0.7
            ORDER BY p.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$q . '*', $limit]);
        return $stmt->fetchAll();
    }

    public function incrementViews(int $postId): void
    {
        $this->db->prepare("UPDATE posts SET views_count = views_count + 1 WHERE id = ?")
                 ->execute([$postId]);
    }

    public function withUserMeta(array $posts, ?int $viewerId): array
    {
        if (empty($posts)) return $posts;

        // Decode media_urls for all posts first
        foreach ($posts as &$post) {
            if (isset($post['media_urls']) && is_string($post['media_urls'])) {
                $post['media_urls'] = json_decode($post['media_urls'], true) ?? [];
            } elseif (!isset($post['media_urls'])) {
                $post['media_urls'] = [];
            }
            $post['avatar_url'] = avatar_url($post['avatar_url'] ?? null);
            $post['time_ago']   = time_ago($post['created_at'] ?? 'now');
            $post['likes_fmt']      = format_count((int)($post['likes_count'] ?? 0));
            $post['replies_fmt']    = format_count((int)($post['replies_count'] ?? 0));
            $post['reposts_fmt']    = format_count((int)($post['reposts_count'] ?? 0));
            // Default viewer flags
            $post['liked_by_viewer']      = $post['liked_by_viewer'] ?? false;
            $post['bookmarked_by_viewer'] = $post['bookmarked_by_viewer'] ?? false;
        }
        unset($post);

        if (!$viewerId) return $posts;

        $ids          = array_column($posts, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $likedStmt = $this->db->prepare("SELECT post_id FROM likes WHERE user_id = ? AND post_id IN ($placeholders)");
        $likedStmt->execute([$viewerId, ...$ids]);
        $liked = array_flip(array_column($likedStmt->fetchAll(), 'post_id'));

        $bmStmt = $this->db->prepare("SELECT post_id FROM bookmarks WHERE user_id = ? AND post_id IN ($placeholders)");
        $bmStmt->execute([$viewerId, ...$ids]);
        $bookmarked = array_flip(array_column($bmStmt->fetchAll(), 'post_id'));

        foreach ($posts as &$post) {
            $post['liked_by_viewer']      = isset($liked[$post['id']]);
            $post['bookmarked_by_viewer'] = isset($bookmarked[$post['id']]);
        }
        return $posts;
    }

    private function syncHashtags(int $postId, array $tags): void
    {
        foreach ($tags as $tag) {
            $this->db->prepare("
                INSERT INTO hashtags (tag, posts_count, last_active)
                VALUES (?, 1, NOW())
                ON DUPLICATE KEY UPDATE posts_count = posts_count + 1, last_active = NOW()
            ")->execute([$tag]);

            $hid = $this->db->prepare("SELECT id FROM hashtags WHERE tag = ?");
            $hid->execute([$tag]);
            $hashtagId = $hid->fetchColumn();

            $this->db->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)")
                     ->execute([$postId, $hashtagId]);
        }
    }

    private function invalidateFollowerCaches(int $userId): void
    {
        $this->db->prepare("
            DELETE fc FROM feed_cache fc
            JOIN follows f ON f.follower_id = fc.user_id
            WHERE f.following_id = ?
        ")->execute([$userId]);
    }
}
