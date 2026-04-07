#!/usr/bin/env php
<?php
/**
 * Trending hashtags cron — runs every 5 minutes
 * Recalculates trend_score based on recent post velocity
 *
 * Crontab: * /5 * * * * php /var/www/cron/trending_hashtags.php >> /var/www/storage/logs/cron.log 2>&1
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db    = \App\Helpers\Database::getInstance();
$start = microtime(true);

// Score = posts in last 1h * 3 + posts in last 6h * 1.5 + posts in last 24h * 0.5
// Time-weighted to reward velocity over absolute count
$db->exec("
    UPDATE hashtags h
    SET trend_score = (
        SELECT
            COUNT(CASE WHEN p.created_at > NOW() - INTERVAL 1 HOUR  THEN 1 END) * 3.0 +
            COUNT(CASE WHEN p.created_at > NOW() - INTERVAL 6 HOUR  THEN 1 END) * 1.5 +
            COUNT(CASE WHEN p.created_at > NOW() - INTERVAL 24 HOUR THEN 1 END) * 0.5
        FROM post_hashtags ph
        JOIN posts p ON p.id = ph.post_id
        WHERE ph.hashtag_id = h.id
          AND p.is_deleted = 0
          AND p.spam_score < 0.5
    )
    WHERE h.last_active > NOW() - INTERVAL 72 HOUR
");

// Clean up very old, low-activity hashtags from trending (keep DB lean)
$db->exec("
    UPDATE hashtags SET trend_score = 0
    WHERE last_active < NOW() - INTERVAL 7 DAY
");

$elapsed = round(microtime(true) - $start, 2);
$top = $db->query("SELECT tag, trend_score FROM hashtags WHERE trend_score > 0 ORDER BY trend_score DESC LIMIT 5")->fetchAll();
$topStr = implode(', ', array_map(fn($r) => "#{$r['tag']}({$r['trend_score']})", $top));
echo "[" . date('Y-m-d H:i:s') . "] Trending updated in {$elapsed}s. Top: {$topStr}\n";
