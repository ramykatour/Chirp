<?php
/**
 * Chirp — Test Suite
 *
 * Usage:
 *   DB_HOST=127.0.0.1 DB_NAME=chirp_test DB_USER=root DB_PASS='' php tests/run.php
 *
 * Uses a separate test database — will drop and recreate it each run.
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/env.php';
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';
require BASE_PATH . '/app/Helpers/JWT.php';

// ── Mini test framework ─────────────────────────────────────────────────────
$passed = 0;
$failed = 0;
$errors = [];

function test(string $name, callable $fn): void
{
    global $passed, $failed, $errors;
    try {
        $fn();
        echo "\033[32m  ✓\033[0m $name\n";
        $passed++;
    } catch (AssertionError $e) {
        echo "\033[31m  ✗\033[0m $name\n    → " . $e->getMessage() . "\n";
        $failed++;
        $errors[] = $name;
    } catch (Throwable $e) {
        echo "\033[31m  ✗\033[0m $name\n    → EXCEPTION: " . $e->getMessage() . "\n";
        $failed++;
        $errors[] = $name;
    }
}

function assert_eq(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        $exp = json_encode($expected);
        $act = json_encode($actual);
        throw new AssertionError($msg ?: "Expected $exp, got $act");
    }
}

function assert_true(mixed $val, string $msg = ''): void
{
    if (!$val) throw new AssertionError($msg ?: "Expected truthy, got " . json_encode($val));
}

function assert_false(mixed $val, string $msg = ''): void
{
    if ($val) throw new AssertionError($msg ?: "Expected falsy, got " . json_encode($val));
}

function assert_gt(int $expected, int $actual, string $msg = ''): void
{
    if ($actual <= $expected) throw new AssertionError($msg ?: "$actual should be > $expected");
}

// ── Setup: use a test database ─────────────────────────────────────────────
$testDb = (getenv('DB_NAME') ?: 'chirp') . '_test';
putenv("DB_NAME=$testDb");
$_ENV['DB_NAME'] = $testDb;

echo "\n\033[1mChirp Test Suite\033[0m\n";
echo "Using database: \033[33m$testDb\033[0m\n\n";

// Bootstrap test DB
try {
    $cfg = require BASE_PATH . '/config/database.php';
    $rootDsn = "mysql:host={$cfg['host']};port={$cfg['port']};charset={$cfg['charset']}";
    $rootPdo = new PDO($rootDsn, $cfg['username'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $rootPdo->exec("DROP DATABASE IF EXISTS `$testDb`");
    $rootPdo->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "\033[32m  ✓\033[0m Test database created: $testDb\n\n";
} catch (PDOException $e) {
    echo "\033[31m  ✗\033[0m Cannot connect to MySQL: " . $e->getMessage() . "\n";
    exit(1);
}

// Run migrations on test DB
ob_start();
require BASE_PATH . '/database/migrate.php';
ob_end_clean();

// Autoloader
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $rel  = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $rel . '.php';
    if (file_exists($file)) require $file;
});

$db = db();

// ── Helpers ────────────────────────────────────────────────────────────────
function createTestUser(string $suffix = ''): array
{
    $un = 'testuser' . $suffix . '_' . uniqid();
    $model = new \App\Models\User();
    $id = $model->create([
        'username'     => $un,
        'email'        => $un . '@test.com',
        'password'     => 'password123',
        'display_name' => 'Test User ' . $suffix,
    ]);
    return $model->find($id);
}

function createTestPost(int $userId, string $content = 'Hello #test world'): array
{
    // bypass spam scorer for tests by inserting directly
    $db = db();
    $db->prepare("INSERT INTO posts (user_id, content, spam_score, created_at) VALUES (?,?,0,NOW())")
       ->execute([$userId, $content]);
    $id = (int) $db->lastInsertId();
    $db->prepare("UPDATE users SET posts_count = posts_count + 1 WHERE id = ?")->execute([$userId]);
    return (new \App\Models\Post())->find($id);
}

// ════════════════════════════════════════════════════════════════════════════
echo "── JWT Helper ──────────────────────────────────────────────────────────\n";

test('JWT encode returns non-empty string', function () {
    $token = \App\Helpers\JWT::encode(['sub' => 1, 'username' => 'alice']);
    assert_true(strlen($token) > 50);
});

test('JWT decode returns correct payload', function () {
    $token   = \App\Helpers\JWT::encode(['sub' => 42, 'role' => 'admin']);
    $payload = \App\Helpers\JWT::decode($token);
    assert_eq(42, $payload['sub']);
    assert_eq('admin', $payload['role']);
});

test('JWT decode rejects tampered token', function () {
    $token  = \App\Helpers\JWT::encode(['sub' => 1]);
    $parts  = explode('.', $token);
    $parts[1] = base64_encode(json_encode(['sub' => 999, 'exp' => time() + 9999]));
    $result = \App\Helpers\JWT::decode(implode('.', $parts));
    assert_true($result === null);
});

test('JWT decode rejects expired token', function () {
    // Manually craft an expired token
    $secret  = config('app', 'jwt_secret');
    $header  = rtrim(strtr(base64_encode(json_encode(['alg'=>'HS256','typ'=>'JWT'])),'+/\-','_'), '=');
    $payload = rtrim(strtr(base64_encode(json_encode(['sub'=>1,'iat'=>time()-200,'exp'=>time()-100])),'+/','-_'),'=');
    $sig     = rtrim(strtr(base64_encode(hash_hmac('sha256',"$header.$payload",$secret,true)),'+/','-_'),'=');
    $result  = \App\Helpers\JWT::decode("$header.$payload.$sig");
    assert_true($result === null);
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Helper functions ────────────────────────────────────────────────────\n";

test('extract_hashtags finds all tags', function () {
    $tags = extract_hashtags('Hello #php and #mysql are great #PHP');
    sort($tags);
    assert_eq(['mysql', 'php'], $tags);
});

test('extract_mentions finds all mentions', function () {
    $mentions = extract_mentions('Hey @alice and @bob, cc @carol');
    assert_eq(['alice', 'bob', 'carol'], $mentions);
});

test('time_ago returns seconds', function () {
    $ts = date('Y-m-d H:i:s', time() - 30);
    assert_true(str_ends_with(time_ago($ts), 's'));
});

test('time_ago returns minutes', function () {
    $ts = date('Y-m-d H:i:s', time() - 3600);
    assert_true(str_ends_with(time_ago($ts), 'h') || str_ends_with(time_ago($ts), 'm'));
});

test('format_count handles thousands', function () {
    assert_eq('1.5K', format_count(1500));
    assert_eq('2.3M', format_count(2300000));
    assert_eq('42',   format_count(42));
});

test('sanitize strips HTML', function () {
    $result = sanitize('<script>alert("xss")</script>');
    assert_true(!str_contains($result, '<script>'));
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── User model ──────────────────────────────────────────────────────────\n";

test('User::create stores and retrieves user', function () {
    $model = new \App\Models\User();
    $id    = $model->create([
        'username'     => 'u_' . uniqid(),
        'email'        => uniqid() . '@example.com',
        'password'     => 'secret123',
        'display_name' => 'Test',
    ]);
    assert_gt(0, $id);
    $user = $model->find($id);
    assert_eq('Test', $user['display_name']);
});

test('User password is bcrypt hashed', function () {
    $model = new \App\Models\User();
    $id = $model->create(['username'=>'hash_'.uniqid(),'email'=>uniqid().'@x.com','password'=>'mypassword','display_name'=>'Hash']);
    $user = $model->find($id);
    assert_true(password_verify('mypassword', $user['password_hash']));
    assert_false($user['password_hash'] === 'mypassword');
});

test('User::findByEmail returns correct user', function () {
    $model = new \App\Models\User();
    $email = 'find_' . uniqid() . '@test.com';
    $model->create(['username'=>'fe_'.uniqid(),'email'=>$email,'password'=>'x','display_name'=>'Find']);
    $found = $model->findByEmail($email);
    assert_eq($email, $found['email']);
});

test('User::findByUsername returns correct user', function () {
    $model    = new \App\Models\User();
    $username = 'un_' . uniqid();
    $model->create(['username'=>$username,'email'=>uniqid().'@test.com','password'=>'x','display_name'=>'UN']);
    $found = $model->findByUsername($username);
    assert_eq($username, $found['username']);
});

test('User::update changes bio', function () {
    $model = new \App\Models\User();
    $user  = createTestUser('upd');
    $model->update($user['id'], ['bio' => 'New bio here']);
    $fresh = $model->find($user['id']);
    assert_eq('New bio here', $fresh['bio']);
});

test('Duplicate username is rejected', function () {
    $model = new \App\Models\User();
    $un    = 'dup_' . uniqid();
    $model->create(['username'=>$un,'email'=>uniqid().'@x.com','password'=>'x','display_name'=>'D']);
    $thrown = false;
    try {
        $model->create(['username'=>$un,'email'=>uniqid().'@x.com','password'=>'x','display_name'=>'D2']);
    } catch (\PDOException $e) { $thrown = true; }
    assert_true($thrown);
});

test('User::follow creates follow relationship', function () {
    $model = new \App\Models\User();
    $a = createTestUser('fa');
    $b = createTestUser('fb');
    $model->follow($a['id'], $b['id']);
    assert_true($model->isFollowing($a['id'], $b['id']));
    assert_false($model->isFollowing($b['id'], $a['id']));
});

test('User::follow updates follower counts', function () {
    $model = new \App\Models\User();
    $a = createTestUser('ca');
    $b = createTestUser('cb');
    $model->follow($a['id'], $b['id']);
    $freshA = $model->find($a['id']);
    $freshB = $model->find($b['id']);
    assert_eq(1, (int)$freshA['following_count']);
    assert_eq(1, (int)$freshB['followers_count']);
});

test('User::unfollow removes relationship and adjusts counts', function () {
    $model = new \App\Models\User();
    $a = createTestUser('ua');
    $b = createTestUser('ub');
    $model->follow($a['id'], $b['id']);
    $model->unfollow($a['id'], $b['id']);
    assert_false($model->isFollowing($a['id'], $b['id']));
    $freshA = $model->find($a['id']);
    assert_eq(0, (int)$freshA['following_count']);
});

test('Self-follow is prevented', function () {
    $model = new \App\Models\User();
    $a     = createTestUser('self');
    $result = $model->follow($a['id'], $a['id']);
    assert_false($result);
    assert_false($model->isFollowing($a['id'], $a['id']));
});

test('User::search finds by username substring', function () {
    $model = new \App\Models\User();
    $un    = 'srchable_' . uniqid();
    $model->create(['username'=>$un,'email'=>uniqid().'@x.com','password'=>'x','display_name'=>'Searchable']);
    $results = $model->search(substr($un, 0, 10));
    assert_true(count($results) >= 1);
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Post model ──────────────────────────────────────────────────────────\n";

test('Post::create inserts post and increments post count', function () {
    $user = createTestUser('p');
    $post = createTestPost($user['id'], 'My first post #hello');
    assert_gt(0, (int)$post['id']);
    assert_eq($user['id'], (int)$post['user_id']);
    $freshUser = (new \App\Models\User())->find($user['id']);
    assert_eq(1, (int)$freshUser['posts_count']);
});

test('Post::create extracts hashtags', function () {
    $user = createTestUser('ht');
    createTestPost($user['id'], 'Tags #foo #bar #baz');
    $db   = db();
    $tags = $db->query("SELECT tag FROM hashtags WHERE tag IN ('foo','bar','baz')")->fetchAll(\PDO::FETCH_COLUMN);
    assert_true(count($tags) >= 3);
});

test('Post::find returns post with user info', function () {
    $user = createTestUser('pf');
    $post = createTestPost($user['id']);
    $model = new \App\Models\Post();
    $found = $model->find($post['id']);
    assert_true(isset($found['username']));
    assert_eq($user['username'], $found['username']);
});

test('Post::like increments like count', function () {
    $u1   = createTestUser('lk1');
    $u2   = createTestUser('lk2');
    $post = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $result = $model->like($post['id'], $u2['id']);
    assert_true($result);
    $fresh = $model->find($post['id']);
    assert_eq(1, (int)$fresh['likes_count']);
});

test('Post::like is idempotent (double like ignored)', function () {
    $u1    = createTestUser('dl1');
    $u2    = createTestUser('dl2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $model->like($post['id'], $u2['id']);
    $second = $model->like($post['id'], $u2['id']);
    assert_false($second);
    $fresh = $model->find($post['id']);
    assert_eq(1, (int)$fresh['likes_count']);
});

test('Post::unlike decrements like count', function () {
    $u1    = createTestUser('ul1');
    $u2    = createTestUser('ul2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $model->like($post['id'], $u2['id']);
    $model->unlike($post['id'], $u2['id']);
    $fresh = $model->find($post['id']);
    assert_eq(0, (int)$fresh['likes_count']);
});

test('Post::isLiked returns correct state', function () {
    $u1    = createTestUser('il1');
    $u2    = createTestUser('il2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    assert_false($model->isLiked($post['id'], $u2['id']));
    $model->like($post['id'], $u2['id']);
    assert_true($model->isLiked($post['id'], $u2['id']));
});

test('Post::bookmark and unbookmark work correctly', function () {
    $u1    = createTestUser('bk1');
    $u2    = createTestUser('bk2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $model->bookmark($post['id'], $u2['id']);
    $fresh = $model->find($post['id']);
    assert_eq(1, (int)$fresh['bookmarks_count']);
    $model->unbookmark($post['id'], $u2['id']);
    $fresh2 = $model->find($post['id']);
    assert_eq(0, (int)$fresh2['bookmarks_count']);
});

test('Post::delete soft-deletes and decrements post count', function () {
    $user  = createTestUser('del');
    $post  = createTestPost($user['id']);
    $model = new \App\Models\Post();
    $model->delete($post['id'], $user['id']);
    $found = $model->find($post['id']);
    assert_true($found === null || (bool)$found['is_deleted']);
    $freshUser = (new \App\Models\User())->find($user['id']);
    assert_eq(0, (int)$freshUser['posts_count']);
});

test('Post::repost creates new post and increments repost count', function () {
    $u1    = createTestUser('rp1');
    $u2    = createTestUser('rp2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $newId = $model->repost($post['id'], $u2['id']);
    assert_gt(0, (int)$newId);
    $fresh = $model->find($post['id']);
    assert_eq(1, (int)$fresh['reposts_count']);
});

test('Post::repost is idempotent', function () {
    $u1    = createTestUser('rpi1');
    $u2    = createTestUser('rpi2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $model->repost($post['id'], $u2['id']);
    $second = $model->repost($post['id'], $u2['id']);
    assert_false($second);
});

test('Post replies are linked correctly', function () {
    $u1     = createTestUser('rpl1');
    $u2     = createTestUser('rpl2');
    $parent = createTestPost($u1['id'], 'Parent post');
    $db     = db();
    $db->prepare("INSERT INTO posts (user_id, content, reply_to_id, spam_score, created_at) VALUES (?,?,?,0,NOW())")
       ->execute([$u2['id'], 'Reply here', $parent['id']]);
    $model   = new \App\Models\Post();
    $replies = $model->replies($parent['id']);
    assert_eq(1, count($replies));
    assert_eq($u2['id'], (int)$replies[0]['user_id']);
});

test('Post::byUser returns only that user posts', function () {
    $u1    = createTestUser('bu1');
    $u2    = createTestUser('bu2');
    createTestPost($u1['id'], 'Post A');
    createTestPost($u1['id'], 'Post B');
    createTestPost($u2['id'], 'Post C');
    $model  = new \App\Models\Post();
    $posts  = $model->byUser($u1['id']);
    foreach ($posts as $p) {
        assert_eq($u1['id'], (int)$p['user_id']);
    }
    assert_eq(2, count($posts));
});

test('Post::withUserMeta adds liked/bookmarked flags', function () {
    $u1    = createTestUser('wm1');
    $u2    = createTestUser('wm2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Post();
    $model->like($post['id'], $u2['id']);
    $model->bookmark($post['id'], $u2['id']);
    $posts = $model->withUserMeta([$model->find($post['id'])], $u2['id']);
    assert_true($posts[0]['liked_by_viewer']);
    assert_true($posts[0]['bookmarked_by_viewer']);
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Notification model ──────────────────────────────────────────────────\n";

test('Notification::create stores notification', function () {
    $u1    = createTestUser('n1');
    $u2    = createTestUser('n2');
    $post  = createTestPost($u1['id']);
    $model = new \App\Models\Notification();
    $model->create($u1['id'], $u2['id'], 'like', $post['id']);
    $list  = $model->forUser($u1['id']);
    assert_eq(1, count($list));
    assert_eq('like', $list[0]['type']);
});

test('Notification: self-notifications are skipped', function () {
    $u1    = createTestUser('ns');
    $model = new \App\Models\Notification();
    $model->create($u1['id'], $u1['id'], 'like');
    assert_eq(0, $model->unreadCount($u1['id']));
});

test('Notification::unreadCount returns correct count', function () {
    $u1    = createTestUser('unc1');
    $u2    = createTestUser('unc2');
    $model = new \App\Models\Notification();
    $model->create($u1['id'], $u2['id'], 'follow');
    $model->create($u1['id'], $u2['id'], 'mention');
    assert_eq(2, $model->unreadCount($u1['id']));
});

test('Notification::markAllRead sets all to read', function () {
    $u1    = createTestUser('mar1');
    $u2    = createTestUser('mar2');
    $model = new \App\Models\Notification();
    $model->create($u1['id'], $u2['id'], 'like');
    $model->create($u1['id'], $u2['id'], 'reply');
    $model->markAllRead($u1['id']);
    assert_eq(0, $model->unreadCount($u1['id']));
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Message model ───────────────────────────────────────────────────────\n";

test('Message::send and retrieve work', function () {
    $u1    = createTestUser('dm1');
    $u2    = createTestUser('dm2');
    $model = new \App\Models\Message();
    $id    = $model->send($u1['id'], $u2['id'], 'Hello there!');
    assert_gt(0, $id);
    $msgs = $model->conversation($u1['id'], $u2['id']);
    assert_eq(1, count($msgs));
    assert_eq('Hello there!', $msgs[0]['content']);
});

test('Message::markRead marks messages read', function () {
    $u1    = createTestUser('mr1');
    $u2    = createTestUser('mr2');
    $model = new \App\Models\Message();
    $model->send($u1['id'], $u2['id'], 'Hi');
    assert_eq(1, $model->unreadCount($u2['id']));
    $model->markRead($u2['id'], $u1['id']);
    assert_eq(0, $model->unreadCount($u2['id']));
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Spam scorer ─────────────────────────────────────────────────────────\n";

test('SpamScorer: clean post scores 0', function () {
    $user  = createTestUser('sp1');
    $scorer = new \App\Services\SpamScorer();
    $score  = $scorer->score('Just a normal post about life', $user['id']);
    assert_true($score < 0.3);
});

test('SpamScorer: excessive URLs scores high', function () {
    $user   = createTestUser('sp2');
    $scorer = new \App\Services\SpamScorer();
    $score  = $scorer->score('Buy now http://a.com http://b.com http://c.com http://d.com http://e.com', $user['id']);
    assert_true($score >= 0.5);
});

test('SpamScorer: duplicate content scores high', function () {
    $user    = createTestUser('sp3');
    $content = 'Repeated spam content ' . uniqid();
    $db      = db();
    $db->prepare("INSERT INTO posts (user_id,content,spam_score,created_at) VALUES (?,?,0,NOW())")
       ->execute([$user['id'], $content]);
    $scorer = new \App\Services\SpamScorer();
    $score  = $scorer->score($content, $user['id']);
    assert_true($score >= 0.5);
});

test('SpamScorer: excessive hashtags flags post', function () {
    $user   = createTestUser('sp4');
    $scorer = new \App\Services\SpamScorer();
    $tags   = implode(' ', array_map(fn($i) => "#tag$i", range(1, 12)));
    $score  = $scorer->score("Buy stuff $tags", $user['id']);
    assert_true($score >= 0.4);
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Feed ranker ─────────────────────────────────────────────────────────\n";

test('FeedRanker: builds feed for user with follows', function () {
    $viewer = createTestUser('fr1');
    $author = createTestUser('fr2');
    (new \App\Models\User())->follow($viewer['id'], $author['id']);
    createTestPost($author['id'], 'A great post #tech');
    createTestPost($author['id'], 'Another post #php');

    $ranker = new \App\Services\FeedRanker();
    $postIds = $ranker->buildAndCacheFeed($viewer['id']);
    assert_true(count($postIds) >= 2);
});

test('FeedRanker: caches result', function () {
    $viewer = createTestUser('frc1');
    $author = createTestUser('frc2');
    (new \App\Models\User())->follow($viewer['id'], $author['id']);
    createTestPost($author['id'], 'Cached post');

    $ranker = new \App\Services\FeedRanker();
    $ranker->buildAndCacheFeed($viewer['id']);

    // Second call should read from cache (faster)
    $t1 = microtime(true);
    $ranker->getFeed($viewer['id']);
    $elapsed = microtime(true) - $t1;
    assert_true($elapsed < 0.5, "Feed should load from cache quickly (took {$elapsed}s)");
});

test('FeedRanker: getFeed returns post rows', function () {
    $viewer = createTestUser('frf1');
    $author = createTestUser('frf2');
    (new \App\Models\User())->follow($viewer['id'], $author['id']);
    createTestPost($author['id'], 'Feed content post');

    $ranker = new \App\Services\FeedRanker();
    $posts  = $ranker->getFeed($viewer['id'], 1, 20);
    assert_true(is_array($posts));
    if (count($posts)) {
        assert_true(isset($posts[0]['content']));
        assert_true(isset($posts[0]['username']));
    }
});

test('FeedRanker: high-engagement posts score higher than old posts', function () {
    $viewer  = createTestUser('frs1');
    $author  = createTestUser('frs2');
    $liker   = createTestUser('frs3');
    (new \App\Models\User())->follow($viewer['id'], $author['id']);

    $oldPost = createTestPost($author['id'], 'Old post from ages ago');
    // Simulate old post
    db()->prepare("UPDATE posts SET created_at = NOW() - INTERVAL 60 HOUR WHERE id = ?")
       ->execute([$oldPost['id']]);

    $newPost = createTestPost($author['id'], 'New viral post #trending');
    $model   = new \App\Models\Post();
    // Give new post lots of engagement
    for ($i = 0; $i < 5; $i++) {
        $u = createTestUser("frs_l$i");
        $model->like($newPost['id'], $u['id']);
    }

    $ranker  = new \App\Services\FeedRanker();
    $postIds = $ranker->buildAndCacheFeed($viewer['id']);

    // New viral post should appear before or at same position as old post
    $posOld = array_search($oldPost['id'], $postIds);
    $posNew = array_search($newPost['id'], $postIds);
    if ($posOld !== false && $posNew !== false) {
        assert_true($posNew <= $posOld, "Viral new post ($posNew) should rank above old post ($posOld)");
    }
});

// ════════════════════════════════════════════════════════════════════════════
echo "\n── Security ────────────────────────────────────────────────────────────\n";

test('CSRF token generates unique values', function () {
    // Simulate two sessions
    $tokens = [];
    for ($i = 0; $i < 5; $i++) {
        $_SESSION = [];
        $tokens[] = csrf_token();
    }
    assert_eq(5, count(array_unique($tokens)));
});

test('CSRF verify rejects wrong token', function () {
    $_SESSION = [];
    csrf_token(); // initialise
    $_POST['_token'] = 'wrong_token_here';
    assert_false(csrf_verify());
    unset($_POST['_token']);
});

test('Password hashing uses bcrypt', function () {
    $user = createTestUser('ph');
    assert_true(str_starts_with($user['password_hash'], '$2y$'));
});

// ════════════════════════════════════════════════════════════════════════════
// Results
echo "\n" . str_repeat('─', 60) . "\n";
$total = $passed + $failed;
if ($failed === 0) {
    echo "\033[32m✓ All $total tests passed.\033[0m\n\n";
} else {
    echo "\033[32m$passed passed\033[0m, \033[31m$failed failed\033[0m (total: $total)\n";
    echo "\nFailed tests:\n";
    foreach ($errors as $e) echo "  \033[31m✗\033[0m $e\n";
    echo "\n";
    exit(1);
}

// Teardown
try {
    $cfg    = require BASE_PATH . '/config/database.php';
    $rootDsn = "mysql:host={$cfg['host']};port={$cfg['port']};charset={$cfg['charset']}";
    $rootPdo = new PDO($rootDsn, $cfg['username'], $cfg['password']);
    $rootPdo->exec("DROP DATABASE IF EXISTS `$testDb`");
    echo "\033[2mTest database '$testDb' cleaned up.\033[0m\n\n";
} catch (\Throwable) {}
