<?php

namespace App\Services;

use PDO;

class SpamScorer
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function score(string $content, int $userId): float
    {
        $score = 0.0;

        // URL density
        $urlCount = preg_match_all('/https?:\/\//i', $content);
        if ($urlCount > 3) $score += 0.3;
        if ($urlCount > 5) $score += 0.3;

        // Repeated characters
        if (preg_match('/(.)\1{4,}/', $content)) $score += 0.2;

        // All caps (if long enough to matter)
        $letters = preg_replace('/[^a-zA-Z]/', '', $content);
        if (strlen($letters) > 10) {
            $upper = strlen(preg_replace('/[^A-Z]/', '', $content));
            if ($upper / strlen($letters) > 0.7) $score += 0.2;
        }

        // New account posting heavily
        $accountAge = $this->getAccountAgeDays($userId);
        $recentPosts = $this->getRecentPostCount($userId);
        if ($accountAge < 3 && $recentPosts > 10) $score += 0.4;
        if ($accountAge < 1 && $recentPosts > 3)  $score += 0.4;

        // Duplicate detection (same content in last hour)
        if ($this->isDuplicate($content, $userId)) $score += 0.6;

        // Excessive hashtags
        $hashtagCount = preg_match_all('/#\w+/', $content);
        if ($hashtagCount > 5) $score += 0.2;
        if ($hashtagCount > 10) $score += 0.3;

        // Very short content with a link (likely spam)
        if ($urlCount > 0 && strlen($content) < 20) $score += 0.3;

        return min($score, 1.0);
    }

    private function getAccountAgeDays(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT DATEDIFF(NOW(), created_at) FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    private function getRecentPostCount(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM posts
            WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 HOUR
        ");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    private function isDuplicate(string $content, int $userId): bool
    {
        if (strlen($content) < 10) return false;
        $stmt = $this->db->prepare("
            SELECT 1 FROM posts
            WHERE user_id = ? AND content = ? AND created_at > NOW() - INTERVAL 1 HOUR
            LIMIT 1
        ");
        $stmt->execute([$userId, $content]);
        return (bool) $stmt->fetchColumn();
    }
}
