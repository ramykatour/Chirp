#!/usr/bin/env php
<?php
/**
 * Interest updater cron — runs every 6 hours
 * Builds per-user interest profiles from likes/reposts for feed ranking
 *
 * Crontab: 0 */6 * * * php /var/www/chirp/cron/update_interests.php >> /var/www/chirp/storage/logs/cron.log 2>&1
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/env.php';
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db    = \App\Helpers\Database::getInstance();
$start = microtime(true);
$users = 0;

// Get active users (liked or posted in last 7 days)
$activeUsers = $db->query("
    SELECT DISTINCT user_id FROM likes
    WHERE created_at > NOW() - INTERVAL 7 DAY
    LIMIT 1000
")->fetchAll(\PDO::FETCH_COLUMN);

foreach ($activeUsers as $userId) {
    // Build weighted interest scores from:
    // - liked posts (weight 1.0)
    // - reposted posts (weight 1.5)
    // - authored posts (weight 0.5, shows what they write about)
    $interests = $db->prepare("
        SELECT h.id AS hashtag_id, h.tag,
               SUM(
                   CASE
                       WHEN src = 'like'   THEN 1.0
                       WHEN src = 'repost' THEN 1.5
                       WHEN src = 'author' THEN 0.5
                   END
               ) * EXP(-0.1 * DATEDIFF(NOW(), MAX(ts))) AS weight
        FROM (
            -- Liked posts' hashtags
            SELECT ph.hashtag_id, 'like' AS src, l.created_at AS ts
            FROM likes l
            JOIN post_hashtags ph ON ph.post_id = l.post_id
            WHERE l.user_id = ? AND l.created_at > NOW() - INTERVAL 30 DAY

            UNION ALL

            -- Reposted posts' hashtags
            SELECT ph.hashtag_id, 'repost' AS src, p.created_at AS ts
            FROM posts p
            JOIN post_hashtags ph ON ph.post_id = p.repost_of_id
            WHERE p.user_id = ? AND p.repost_of_id IS NOT NULL
              AND p.created_at > NOW() - INTERVAL 30 DAY

            UNION ALL

            -- Own posts' hashtags
            SELECT ph.hashtag_id, 'author' AS src, p.created_at AS ts
            FROM posts p
            JOIN post_hashtags ph ON ph.post_id = p.id
            WHERE p.user_id = ? AND p.created_at > NOW() - INTERVAL 30 DAY
        ) combined
        JOIN hashtags h ON h.id = combined.hashtag_id
        GROUP BY h.id, h.tag
        ORDER BY weight DESC
        LIMIT 50
    ");
    $interests->execute([$userId, $userId, $userId]);
    $rows = $interests->fetchAll();

    if (empty($rows)) continue;

    // Upsert into user_interests
    $upsert = $db->prepare("
        INSERT INTO user_interests (user_id, hashtag_id, weight, updated_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE weight = VALUES(weight), updated_at = NOW()
    ");
    foreach ($rows as $row) {
        $upsert->execute([$userId, $row['hashtag_id'], round((float)$row['weight'], 4)]);
    }

    // Remove stale interests not seen in 30 days
    $db->prepare("
        DELETE FROM user_interests
        WHERE user_id = ? AND updated_at < NOW() - INTERVAL 30 DAY
    ")->execute([$userId]);

    $users++;
}

$elapsed = round(microtime(true) - $start, 2);
echo "[" . date('Y-m-d H:i:s') . "] Interests updated for {$users} users. {$elapsed}s\n";
