#!/usr/bin/env php
<?php
/**
 * Feed refresh cron — runs every 15 minutes
 * Rebuilds expired feed caches for active users
 *
 * Crontab: * /15 * * * * php /var/www/cron/refresh_feeds.php >> /var/www/storage/logs/cron.log 2>&1
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db    = \App\Helpers\Database::getInstance();
$start = microtime(true);
$count = 0;

// Get users whose cache is expired or missing (active in last 7 days)
$users = $db->query("
    SELECT DISTINCT u.id
    FROM users u
    LEFT JOIN feed_cache fc ON fc.user_id = u.id
    WHERE u.is_suspended = 0
      AND u.created_at > NOW() - INTERVAL 7 DAY
      AND (fc.user_id IS NULL OR fc.expires_at < NOW() + INTERVAL 5 MINUTE)
    LIMIT 200
")->fetchAll(\PDO::FETCH_COLUMN);

if (empty($users)) {
    echo "[" . date('Y-m-d H:i:s') . "] No feeds to refresh.\n";
    exit(0);
}

$ranker = new \App\Services\FeedRanker();

foreach ($users as $userId) {
    try {
        $ranker->buildAndCacheFeed((int)$userId);
        $count++;
    } catch (\Throwable $e) {
        error_log("Feed refresh failed for user {$userId}: " . $e->getMessage());
    }
}

$elapsed = round(microtime(true) - $start, 2);
echo "[" . date('Y-m-d H:i:s') . "] Refreshed {$count} feeds in {$elapsed}s\n";
