#!/usr/bin/env php
<?php
/**
 * Spam scan cron — runs every hour
 * Re-scores recent posts and purges expired rate limit records
 *
 * Crontab: 0 * * * * php /var/www/cron/spam_scan.php >> /var/www/storage/logs/cron.log 2>&1
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db      = \App\Helpers\Database::getInstance();
$scorer  = new \App\Services\SpamScorer();
$start   = microtime(true);
$flagged = 0;
$removed = 0;

// Re-score posts from last 2 hours that haven't been scored yet or look suspicious
$posts = $db->query("
    SELECT p.id, p.content, p.user_id, p.spam_score
    FROM posts p
    WHERE p.created_at > NOW() - INTERVAL 2 HOUR
      AND p.is_deleted = 0
    ORDER BY p.created_at DESC
    LIMIT 500
")->fetchAll();

$update = $db->prepare("UPDATE posts SET spam_score = ? WHERE id = ?");
foreach ($posts as $post) {
    $score = $scorer->score($post['content'] ?? '', $post['user_id']);
    if (abs($score - (float)$post['spam_score']) > 0.1) {
        $update->execute([$score, $post['id']]);
        if ($score >= 0.9) $flagged++;
    }
}

// Auto-remove extreme spam (score >= 0.95) from new accounts (< 1 day old)
$autoRemoved = $db->exec("
    UPDATE posts p
    JOIN users u ON u.id = p.user_id
    SET p.is_deleted = 1
    WHERE p.spam_score >= 0.95
      AND u.created_at > NOW() - INTERVAL 1 DAY
      AND p.is_deleted = 0
      AND p.created_at > NOW() - INTERVAL 2 HOUR
");
$removed = $autoRemoved;

// Clean up old rate limit windows (> 2 hours old)
$deleted = $db->exec("DELETE FROM rate_limits WHERE window_start < NOW() - INTERVAL 2 HOUR");

// Clean up old feed caches (> 2 hours expired)
$db->exec("DELETE FROM feed_cache WHERE expires_at < NOW() - INTERVAL 2 HOUR");

$elapsed = round(microtime(true) - $start, 2);
echo "[" . date('Y-m-d H:i:s') . "] Spam scan: {$flagged} flagged, {$removed} auto-removed, {$deleted} rate limit records purged. {$elapsed}s\n";
