#!/usr/bin/env php
<?php
/**
 * Health check & analytics — runs daily at 3am
 * Logs platform stats and checks for DB issues
 *
 * Crontab: 0 3 * * * php /var/www/chirp/cron/health_check.php >> /var/www/chirp/storage/logs/cron.log 2>&1
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/env.php';
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db    = \App\Helpers\Database::getInstance();
$start = microtime(true);

// ── Platform stats ──────────────────────────────────────────────────────────
$stats = [
    'total_users'         => $db->query("SELECT COUNT(*) FROM users WHERE is_suspended=0")->fetchColumn(),
    'new_users_24h'       => $db->query("SELECT COUNT(*) FROM users WHERE created_at > NOW()-INTERVAL 24 HOUR")->fetchColumn(),
    'total_posts'         => $db->query("SELECT COUNT(*) FROM posts WHERE is_deleted=0")->fetchColumn(),
    'posts_24h'           => $db->query("SELECT COUNT(*) FROM posts WHERE created_at > NOW()-INTERVAL 24 HOUR AND is_deleted=0")->fetchColumn(),
    'total_likes'         => $db->query("SELECT COUNT(*) FROM likes")->fetchColumn(),
    'total_follows'       => $db->query("SELECT COUNT(*) FROM follows")->fetchColumn(),
    'active_users_7d'     => $db->query("SELECT COUNT(DISTINCT user_id) FROM posts WHERE created_at > NOW()-INTERVAL 7 DAY AND is_deleted=0")->fetchColumn(),
    'spam_flagged'        => $db->query("SELECT COUNT(*) FROM posts WHERE spam_score >= 0.7 AND is_deleted=0")->fetchColumn(),
    'pending_reports'     => $db->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn(),
    'feed_caches_active'  => $db->query("SELECT COUNT(*) FROM feed_cache WHERE expires_at > NOW()")->fetchColumn(),
    'messages_24h'        => $db->query("SELECT COUNT(*) FROM messages WHERE created_at > NOW()-INTERVAL 24 HOUR")->fetchColumn(),
];

// ── Fix any negative counts caused by edge cases ──────────────────────────
$db->exec("UPDATE users SET followers_count = (SELECT COUNT(*) FROM follows WHERE following_id = users.id)");
$db->exec("UPDATE users SET following_count = (SELECT COUNT(*) FROM follows WHERE follower_id  = users.id)");
$db->exec("UPDATE posts SET likes_count     = (SELECT COUNT(*) FROM likes     WHERE post_id    = posts.id) WHERE is_deleted=0");
$db->exec("UPDATE posts SET replies_count   = (SELECT COUNT(*) FROM posts r   WHERE r.reply_to_id = posts.id AND r.is_deleted=0)");
$db->exec("UPDATE posts SET reposts_count   = (SELECT COUNT(*) FROM posts r   WHERE r.repost_of_id = posts.id AND r.is_deleted=0)");
$db->exec("UPDATE posts SET bookmarks_count = (SELECT COUNT(*) FROM bookmarks WHERE post_id = posts.id)");
$db->exec("UPDATE hashtags SET posts_count  = (SELECT COUNT(*) FROM post_hashtags WHERE hashtag_id = hashtags.id)");

// ── Log stats ──────────────────────────────────────────────────────────────
$elapsed = round(microtime(true) - $start, 2);
$date    = date('Y-m-d H:i:s');

echo "[{$date}] === Daily Health Report ===\n";
foreach ($stats as $key => $val) {
    echo "[{$date}]   " . str_pad($key, 24) . " : {$val}\n";
}
echo "[{$date}] Counts recalibrated and written. {$elapsed}s\n";

// ── Alert if spam or reports are high ────────────────────────────────────
if ((int)$stats['pending_reports'] > 50) {
    error_log("[ALERT] High pending reports: {$stats['pending_reports']}");
}
if ((int)$stats['spam_flagged'] > 200) {
    error_log("[ALERT] High spam count: {$stats['spam_flagged']}");
}
