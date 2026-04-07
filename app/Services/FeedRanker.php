<?php

namespace App\Services;

use PDO;

class FeedRanker
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /**
     * Get ranked feed for a user.
     * Reads from cache if fresh, otherwise computes and caches.
     */
    public function getFeed(int $userId, int $page = 1, int $perPage = 20): array
    {
        $postIds = $this->getCachedFeed($userId);
        if (!$postIds) {
            $postIds = $this->buildAndCacheFeed($userId);
        }

        if (empty($postIds)) return [];

        $offset   = ($page - 1) * $perPage;
        $pageIds  = array_slice($postIds, $offset, $perPage);
        if (empty($pageIds)) return [];

        return $this->fetchPostRows($pageIds);
    }

    public function buildAndCacheFeed(int $userId): array
    {
        $candidates    = $this->getCandidates($userId);
        $affinityMap   = (new \App\Models\User())->getAffinityScores($userId);
        $userInterests = $this->getUserInterests($userId);

        foreach ($candidates as &$post) {
            $post['score'] = $this->computeScore($post, $affinityMap, $userInterests);
        }
        unset($post);

        usort($candidates, fn($a, $b) => $b['score'] <=> $a['score']);

        $diversified = $this->applyDiversity($candidates, 200);
        $postIds     = array_column($diversified, 'id');

        $this->cacheStore($userId, $postIds);

        return $postIds;
    }

    private function computeScore(array $post, array $affinity, array $interests): float
    {
        $ageHours = max(0.1, (time() - strtotime($post['created_at'])) / 3600);

        // 1. Recency with half-life decay
        $recency = 1 / pow($ageHours + 2, 1.5);

        // 2. Engagement (log-scaled to avoid runaway viral posts dominating)
        $eng = ($post['likes_count'] * 2)
             + ($post['replies_count'] * 3)
             + ($post['reposts_count'] * 2.5)
             + ($post['views_count'] * 0.05);
        $engagementScore = log1p($eng);

        // 3. Affinity: how much does viewer interact with this author?
        $affinityScore = isset($affinity[$post['user_id']])
            ? min(log1p($affinity[$post['user_id']]) / 5, 1.0)
            : 0.0;

        // 4. Interest: hashtag overlap with user history
        $postTags      = array_filter(explode(',', $post['hashtags'] ?? ''));
        $overlap       = count(array_intersect($postTags, $interests));
        $interestScore = min($overlap * 0.3, 1.5);

        // 5. Anti-spam penalty
        $spamPenalty = $post['spam_score'] > 0.5
            ? max(0.1, 1 - $post['spam_score'])
            : 1.0;

        // 6. Suggested (non-followed) post damper
        $followBoost = $post['is_followed'] ? 1.0 : 0.55;

        $raw = ($recency        * 0.35)
             + ($engagementScore * 0.30)
             + ($affinityScore   * 0.20)
             + ($interestScore   * 0.15);

        return $raw * $spamPenalty * $followBoost;
    }

    private function getCandidates(int $userId): array
    {
        // Posts from followed users (last 72h)
        $stmt = $this->db->prepare("
            SELECT p.id, p.user_id, p.created_at, p.likes_count, p.replies_count,
                   p.reposts_count, p.views_count, p.spam_score,
                   GROUP_CONCAT(h.tag SEPARATOR ',') AS hashtags,
                   1 AS is_followed
            FROM posts p
            JOIN follows f ON f.following_id = p.user_id AND f.follower_id = :uid
            LEFT JOIN post_hashtags ph ON ph.post_id = p.id
            LEFT JOIN hashtags h ON h.id = ph.hashtag_id
            WHERE p.created_at > NOW() - INTERVAL 72 HOUR
              AND p.is_deleted = 0
              AND p.spam_score < 0.7
              AND p.reply_to_id IS NULL
            GROUP BY p.id
            LIMIT 250
        ");
        $stmt->execute([':uid' => $userId]);
        $followed = $stmt->fetchAll();

        // Trending posts outside followed (last 24h)
        $stmt = $this->db->prepare("
            SELECT p.id, p.user_id, p.created_at, p.likes_count, p.replies_count,
                   p.reposts_count, p.views_count, p.spam_score,
                   GROUP_CONCAT(h.tag SEPARATOR ',') AS hashtags,
                   0 AS is_followed
            FROM posts p
            LEFT JOIN post_hashtags ph ON ph.post_id = p.id
            LEFT JOIN hashtags h ON h.id = ph.hashtag_id
            WHERE p.created_at > NOW() - INTERVAL 24 HOUR
              AND p.is_deleted = 0
              AND p.spam_score < 0.5
              AND p.reply_to_id IS NULL
              AND p.user_id != :uid
              AND p.user_id NOT IN (SELECT following_id FROM follows WHERE follower_id = :uid2)
              AND (p.likes_count > 10 OR p.reposts_count > 5)
            GROUP BY p.id
            ORDER BY (p.likes_count + p.reposts_count * 2) DESC
            LIMIT 50
        ");
        $stmt->execute([':uid' => $userId, ':uid2' => $userId]);
        $trending = $stmt->fetchAll();

        // Merge, deduplicate by id
        $seen = [];
        $all  = [];
        foreach (array_merge($followed, $trending) as $p) {
            if (!isset($seen[$p['id']])) {
                $seen[$p['id']] = true;
                $all[] = $p;
            }
        }
        return $all;
    }

    private function getUserInterests(int $userId): array
    {
        // Try pre-computed interest table first (faster, built by cron)
        $stmt = $this->db->prepare("
            SELECT h.tag
            FROM user_interests ui
            JOIN hashtags h ON h.id = ui.hashtag_id
            WHERE ui.user_id = ?
            ORDER BY ui.weight DESC
            LIMIT 30
        ");
        $stmt->execute([$userId]);
        $tags = array_column($stmt->fetchAll(), 'tag');

        // Fallback: compute on-the-fly from recent likes
        if (empty($tags)) {
            $stmt = $this->db->prepare("
                SELECT h.tag, COUNT(*) AS c
                FROM likes l
                JOIN post_hashtags ph ON ph.post_id = l.post_id
                JOIN hashtags h ON h.id = ph.hashtag_id
                WHERE l.user_id = ?
                  AND l.created_at > NOW() - INTERVAL 30 DAY
                GROUP BY h.tag
                ORDER BY c DESC
                LIMIT 30
            ");
            $stmt->execute([$userId]);
            $tags = array_column($stmt->fetchAll(), 'tag');
        }

        return $tags;
    }

    private function applyDiversity(array $posts, int $limit): array
    {
        $authorCount = [];
        $result      = [];
        foreach ($posts as $post) {
            $uid = $post['user_id'];
            if (($authorCount[$uid] ?? 0) >= 3) continue;
            $authorCount[$uid] = ($authorCount[$uid] ?? 0) + 1;
            $result[] = $post;
            if (count($result) >= $limit) break;
        }
        return $result;
    }

    private function getCachedFeed(int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT ranked_post_ids FROM feed_cache
            WHERE user_id = ? AND expires_at > NOW()
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? json_decode($row['ranked_post_ids'], true) : null;
    }

    private function cacheStore(int $userId, array $postIds): void
    {
        $this->db->prepare("
            INSERT INTO feed_cache (user_id, ranked_post_ids, generated_at, expires_at)
            VALUES (:uid, :ids, NOW(), NOW() + INTERVAL 30 MINUTE)
            ON DUPLICATE KEY UPDATE
              ranked_post_ids = VALUES(ranked_post_ids),
              generated_at    = NOW(),
              expires_at      = NOW() + INTERVAL 30 MINUTE
        ")->execute([':uid' => $userId, ':ids' => json_encode($postIds)]);
    }

    private function fetchPostRows(array $ids): array
    {
        if (empty($ids)) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified,
                   rp.content AS repost_content, ru.username AS repost_username,
                   ru.display_name AS repost_display_name, ru.avatar_url AS repost_avatar
            FROM posts p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN posts rp ON rp.id = p.repost_of_id
            LEFT JOIN users ru ON ru.id = rp.user_id
            WHERE p.id IN ($placeholders) AND p.is_deleted = 0
            ORDER BY FIELD(p.id, $placeholders)
        ");
        // Pass IDs twice: once for IN(), once for FIELD()
        $stmt->execute(array_merge($ids, $ids));
        return $stmt->fetchAll();
    }

    public function getExploreFeed(int $limit = 50): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE p.created_at > NOW() - INTERVAL 48 HOUR
              AND p.is_deleted = 0
              AND p.spam_score < 0.5
              AND p.reply_to_id IS NULL
            ORDER BY (p.likes_count * 2 + p.reposts_count * 3 + p.replies_count) DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
