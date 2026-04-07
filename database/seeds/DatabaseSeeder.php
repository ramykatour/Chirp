<?php

define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db = \App\Helpers\Database::getInstance();

echo "Seeding database...\n";

// Users
$users = [
    ['alice',   'alice@example.com',   'Alice Chen',      'Building things at the intersection of design and code. ✨'],
    ['bob',     'bob@example.com',     'Bob Martinez',    'Open source enthusiast. PHP developer. Coffee addict ☕'],
    ['carol',   'carol@example.com',   'Carol Williams',  'Product designer. Making pixels behave.'],
    ['dave',    'dave@example.com',    'Dave Thompson',   'Fullstack engineer. MySQL wizard 🧙‍♂️'],
    ['eve',     'eve@example.com',     'Eve Johnson',     'Security researcher. Always lurking 🔐'],
    ['admin',   'admin@example.com',   'Admin',           'Platform administrator.'],
];

$userIds = [];
foreach ($users as [$un, $em, $dn, $bio]) {
    $hash = password_hash('password123', PASSWORD_BCRYPT, ['cost' => 10]);
    $stmt = $db->prepare("
        INSERT IGNORE INTO users (username, email, password_hash, display_name, bio, is_verified, is_admin, email_verified)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
    ");
    $stmt->execute([$un, $em, $hash, $dn, $bio, $un !== 'admin' ? 1 : 0, $un === 'admin' ? 1 : 0]);
    $id = $db->lastInsertId() ?: $db->query("SELECT id FROM users WHERE username='$un'")->fetchColumn();
    $userIds[$un] = (int)$id;
    echo "  ✓ user: $un (id={$userIds[$un]})\n";
}

// Follows
$followPairs = [
    ['alice','bob'], ['alice','carol'], ['alice','dave'],
    ['bob','alice'], ['bob','carol'],
    ['carol','alice'], ['carol','bob'], ['carol','dave'],
    ['dave','alice'], ['dave','eve'],
    ['eve','alice'], ['eve','carol'],
];
foreach ($followPairs as [$f, $t]) {
    if (!isset($userIds[$f], $userIds[$t])) continue;
    $db->prepare("INSERT IGNORE INTO follows (follower_id, following_id) VALUES (?,?)")
       ->execute([$userIds[$f], $userIds[$t]]);
}
// Update counts
foreach ($userIds as $un => $uid) {
    $fc = $db->query("SELECT COUNT(*) FROM follows WHERE follower_id=$uid")->fetchColumn();
    $fg = $db->query("SELECT COUNT(*) FROM follows WHERE following_id=$uid")->fetchColumn();
    $db->prepare("UPDATE users SET following_count=?, followers_count=? WHERE id=?")
       ->execute([$fc, $fg, $uid]);
}
echo "  ✓ follows seeded\n";

// Posts
$postContents = [
    [$userIds['alice'], "Just shipped a new feature for the feed algorithm! The time decay formula is working beautifully now. #php #webdev #opensource"],
    [$userIds['bob'],   "MySQL tip of the day: always use EXPLAIN on your slow queries before adding an index. You'd be surprised what you find. #mysql #database #performance"],
    [$userIds['carol'], "Redesigned the notification panel today. Small details make the biggest difference in UX. #design #ux #product"],
    [$userIds['dave'],  "Hot take: PHP 8.2+ is genuinely a pleasure to write. Readonly classes, fibers, union types — it's a different language now. #php"],
    [$userIds['eve'],   "PSA: always sanitize user input, always use prepared statements, always hash passwords with bcrypt. These aren't optional. #security #webdev"],
    [$userIds['alice'], "The hardest part of building a social network isn't the tech — it's the feed algorithm. How do you balance recency vs. engagement? #buildinpublic"],
    [$userIds['bob'],   "Working on a side project with #php and #mysql. No Redis, no Node.js, just clean PHP. Sometimes simple is best."],
    [$userIds['carol'], "Color theory reminder: 60-30-10 rule. 60% dominant color, 30% secondary, 10% accent. Works every time. #design #ui"],
    [$userIds['dave'],  "Indexed a 50M row table today. Query went from 4.2s to 11ms. Never underestimate a composite index. #mysql #performance #database"],
    [$userIds['eve'],   "Rate limiting is not optional on any public API. Protect your infrastructure before someone else does it for you. #security #api"],
    [$userIds['alice'], "Shipping code is a skill. Shipping code that other people can read is an art. Write for your future self. #programming #bestpractices"],
    [$userIds['bob'],   "Fun fact: the word 'bug' in programming comes from an actual moth found in a relay of the Harvard Mark II computer in 1947. #techhistory"],
];

$postIds = [];
foreach ($postContents as [$uid, $content]) {
    $tags = [];
    preg_match_all('/#(\w+)/u', $content, $m);
    $tagNames = array_unique(array_map('strtolower', $m[1]));

    $stmt = $db->prepare("INSERT INTO posts (user_id, content, spam_score, created_at) VALUES (?,?,0, NOW() - INTERVAL ? MINUTE)");
    $delay = rand(1, 800);
    $stmt->execute([$uid, $content, $delay]);
    $pid = (int)$db->lastInsertId();
    $postIds[] = $pid;

    foreach ($tagNames as $tag) {
        $db->prepare("INSERT INTO hashtags (tag, posts_count, last_active) VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE posts_count=posts_count+1, last_active=NOW()")
           ->execute([$tag]);
        $hid = $db->query("SELECT id FROM hashtags WHERE tag='$tag'")->fetchColumn();
        $db->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?,?)")->execute([$pid, $hid]);
    }

    $db->prepare("UPDATE users SET posts_count=posts_count+1 WHERE id=?")->execute([$uid]);
}
echo "  ✓ " . count($postIds) . " posts seeded\n";

// Likes
$likeCount = 0;
foreach ($postIds as $i => $pid) {
    $likers = array_values(array_diff(array_values($userIds), []));
    shuffle($likers);
    $numLikes = rand(1, 4);
    foreach (array_slice($likers, 0, $numLikes) as $lid) {
        $db->prepare("INSERT IGNORE INTO likes (post_id, user_id, created_at) VALUES (?,?,NOW())")->execute([$pid, $lid]);
        $likeCount++;
    }
    $cnt = $db->query("SELECT COUNT(*) FROM likes WHERE post_id=$pid")->fetchColumn();
    $db->prepare("UPDATE posts SET likes_count=? WHERE id=?")->execute([$cnt, $pid]);
}
echo "  ✓ $likeCount likes seeded\n";

// Trending scores
$db->exec("UPDATE hashtags SET trend_score = posts_count * 1.5 WHERE last_active > NOW() - INTERVAL 7 DAY");
echo "  ✓ hashtag trends calculated\n";

echo "\nSeed complete! Login with any user: password is 'password123'\n";
echo "Admin: admin@example.com / password123\n";
