<?php

namespace App\Models;

use PDO;

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password_hash, display_name, created_at)
            VALUES (:username, :email, :password_hash, :display_name, NOW())
        ");
        $stmt->execute([
            ':username'      => $data['username'],
            ':email'         => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':display_name'  => $data['display_name'] ?? $data['username'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $allowed = ['display_name', 'bio', 'avatar_url', 'cover_url', 'website', 'location'];
        $sets = [];
        $params = [];
        foreach ($data as $k => $v) {
            if (in_array($k, $allowed)) {
                $sets[] = "$k = :$k";
                $params[":$k"] = $v;
            }
        }
        if (empty($sets)) return false;
        $params[':id'] = $id;
        $stmt = $this->db->prepare("UPDATE users SET " . implode(', ', $sets) . " WHERE id = :id");
        return $stmt->execute($params);
    }

    public function publicProfile(array $user, ?int $viewerId = null): array
    {
        $out = [
            'id'              => $user['id'],
            'username'        => $user['username'],
            'display_name'    => $user['display_name'],
            'bio'             => $user['bio'],
            'avatar_url'      => avatar_url($user['avatar_url']),
            'cover_url'       => $user['cover_url'],
            'followers_count' => (int) $user['followers_count'],
            'following_count' => (int) $user['following_count'],
            'posts_count'     => (int) $user['posts_count'],
            'is_verified'     => (bool) $user['is_verified'],
            'joined'          => $user['created_at'],
        ];
        if ($viewerId && $viewerId !== (int)$user['id']) {
            $out['is_following'] = $this->isFollowing($viewerId, $user['id']);
        }
        return $out;
    }

    public function isFollowing(int $followerId, int $followingId): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?
        ");
        $stmt->execute([$followerId, $followingId]);
        return (bool) $stmt->fetchColumn();
    }

    public function follow(int $followerId, int $followingId): bool
    {
        if ($followerId === $followingId) return false;
        if ($this->isFollowing($followerId, $followingId)) return false;

        $this->db->prepare("
            INSERT IGNORE INTO follows (follower_id, following_id, created_at) VALUES (?, ?, NOW())
        ")->execute([$followerId, $followingId]);

        $this->db->prepare("UPDATE users SET following_count = following_count + 1 WHERE id = ?")
                 ->execute([$followerId]);
        $this->db->prepare("UPDATE users SET followers_count = followers_count + 1 WHERE id = ?")
                 ->execute([$followingId]);
        return true;
    }

    public function unfollow(int $followerId, int $followingId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$followerId, $followingId]);
        if (!$stmt->rowCount()) return false;

        $this->db->prepare("UPDATE users SET following_count = GREATEST(0, following_count - 1) WHERE id = ?")
                 ->execute([$followerId]);
        $this->db->prepare("UPDATE users SET followers_count = GREATEST(0, followers_count - 1) WHERE id = ?")
                 ->execute([$followingId]);
        return true;
    }

    public function followers(int $userId, int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT u.id, u.username, u.display_name, u.avatar_url, u.bio, u.is_verified
            FROM follows f
            JOIN users u ON u.id = f.follower_id
            WHERE f.following_id = ?
            ORDER BY f.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function following(int $userId, int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT u.id, u.username, u.display_name, u.avatar_url, u.bio, u.is_verified
            FROM follows f
            JOIN users u ON u.id = f.following_id
            WHERE f.follower_id = ?
            ORDER BY f.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function suggestedUsers(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT u.id, u.username, u.display_name, u.avatar_url, u.is_verified, u.followers_count
            FROM users u
            WHERE u.id != ?
              AND u.is_suspended = 0
              AND u.id NOT IN (
                  SELECT following_id FROM follows WHERE follower_id = ?
              )
            ORDER BY u.followers_count DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $userId, $limit]);
        return $stmt->fetchAll();
    }

    public function search(string $q, int $limit = 20): array
    {
        $like = '%' . $q . '%';
        $stmt = $this->db->prepare("
            SELECT id, username, display_name, avatar_url, bio, is_verified, followers_count
            FROM users
            WHERE is_suspended = 0
              AND (username LIKE ? OR display_name LIKE ?)
            ORDER BY followers_count DESC
            LIMIT ?
        ");
        $stmt->execute([$like, $like, $limit]);
        return $stmt->fetchAll();
    }

    public function getAffinityScores(int $userId): array
    {
        // How often has this user interacted with others?
        $stmt = $this->db->prepare("
            SELECT p.user_id, COUNT(*) AS score
            FROM likes l
            JOIN posts p ON p.id = l.post_id
            WHERE l.user_id = ?
              AND l.created_at > NOW() - INTERVAL 30 DAY
            GROUP BY p.user_id
            ORDER BY score DESC
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        return array_column($rows, 'score', 'user_id');
    }
}
