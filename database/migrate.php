<?php

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';

$db = \App\Helpers\Database::getInstance();

$migrations = [

'users' => "
CREATE TABLE IF NOT EXISTS users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL,
    email           VARCHAR(255) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    display_name    VARCHAR(100) NOT NULL DEFAULT '',
    bio             TEXT,
    avatar_url      VARCHAR(500),
    cover_url       VARCHAR(500),
    website         VARCHAR(255),
    location        VARCHAR(100),
    followers_count INT UNSIGNED NOT NULL DEFAULT 0,
    following_count INT UNSIGNED NOT NULL DEFAULT 0,
    posts_count     INT UNSIGNED NOT NULL DEFAULT 0,
    is_verified     TINYINT(1)   NOT NULL DEFAULT 0,
    is_admin        TINYINT(1)   NOT NULL DEFAULT 0,
    is_suspended    TINYINT(1)   NOT NULL DEFAULT 0,
    suspend_reason  TEXT,
    email_verified  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_username (username),
    UNIQUE KEY uq_email (email),
    INDEX idx_followers (followers_count),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'posts' => "
CREATE TABLE IF NOT EXISTS posts (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    reply_to_id     BIGINT UNSIGNED NULL,
    repost_of_id    BIGINT UNSIGNED NULL,
    content         TEXT,
    media_urls      JSON,
    likes_count     INT UNSIGNED NOT NULL DEFAULT 0,
    replies_count   INT UNSIGNED NOT NULL DEFAULT 0,
    reposts_count   INT UNSIGNED NOT NULL DEFAULT 0,
    bookmarks_count INT UNSIGNED NOT NULL DEFAULT 0,
    views_count     INT UNSIGNED NOT NULL DEFAULT 0,
    spam_score      FLOAT        NOT NULL DEFAULT 0,
    is_deleted      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_created  (user_id, created_at),
    INDEX idx_created       (created_at),
    INDEX idx_reply_to      (reply_to_id),
    INDEX idx_repost_of     (repost_of_id),
    INDEX idx_spam          (spam_score),
    INDEX idx_trending      (likes_count, reposts_count),
    FULLTEXT INDEX ft_content (content),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'follows' => "
CREATE TABLE IF NOT EXISTS follows (
    follower_id  BIGINT UNSIGNED NOT NULL,
    following_id BIGINT UNSIGNED NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (follower_id, following_id),
    INDEX idx_following (following_id),
    INDEX idx_created   (created_at),
    FOREIGN KEY (follower_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'likes' => "
CREATE TABLE IF NOT EXISTS likes (
    user_id    BIGINT UNSIGNED NOT NULL,
    post_id    BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, post_id),
    INDEX idx_post    (post_id),
    INDEX idx_created (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'bookmarks' => "
CREATE TABLE IF NOT EXISTS bookmarks (
    user_id    BIGINT UNSIGNED NOT NULL,
    post_id    BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, post_id),
    INDEX idx_post (post_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'hashtags' => "
CREATE TABLE IF NOT EXISTS hashtags (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tag         VARCHAR(100) NOT NULL,
    posts_count INT UNSIGNED NOT NULL DEFAULT 0,
    trend_score FLOAT        NOT NULL DEFAULT 0,
    last_active TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tag   (tag),
    INDEX idx_trend     (trend_score DESC),
    INDEX idx_last_active (last_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'post_hashtags' => "
CREATE TABLE IF NOT EXISTS post_hashtags (
    post_id    BIGINT UNSIGNED NOT NULL,
    hashtag_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (post_id, hashtag_id),
    INDEX idx_hashtag (hashtag_id),
    FOREIGN KEY (post_id)    REFERENCES posts(id)    ON DELETE CASCADE,
    FOREIGN KEY (hashtag_id) REFERENCES hashtags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'notifications' => "
CREATE TABLE IF NOT EXISTS notifications (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    BIGINT UNSIGNED NOT NULL,
    actor_id   BIGINT UNSIGNED NOT NULL,
    post_id    BIGINT UNSIGNED NULL,
    type       ENUM('like','reply','repost','follow','mention','dm') NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_read    (user_id, is_read),
    INDEX idx_user_created (user_id, created_at),
    FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'messages' => "
CREATE TABLE IF NOT EXISTS messages (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id   BIGINT UNSIGNED NOT NULL,
    receiver_id BIGINT UNSIGNED NOT NULL,
    content     TEXT        NOT NULL,
    is_read     TINYINT(1)  NOT NULL DEFAULT 0,
    created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_conversation (sender_id, receiver_id, created_at),
    INDEX idx_receiver     (receiver_id, is_read),
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'feed_cache' => "
CREATE TABLE IF NOT EXISTS feed_cache (
    user_id         BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    ranked_post_ids JSON        NOT NULL,
    generated_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at      TIMESTAMP   NOT NULL,
    INDEX idx_expires (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'rate_limits' => "
CREATE TABLE IF NOT EXISTS rate_limits (
    user_key     VARCHAR(64)  NOT NULL,
    action       VARCHAR(100) NOT NULL,
    count        INT UNSIGNED NOT NULL DEFAULT 1,
    window_start TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_key, action),
    INDEX idx_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'reports' => "
CREATE TABLE IF NOT EXISTS reports (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id BIGINT UNSIGNED NOT NULL,
    target_id   BIGINT UNSIGNED NOT NULL,
    target_type ENUM('post','user','message') NOT NULL,
    reason      VARCHAR(100) NOT NULL,
    detail      TEXT,
    status      ENUM('pending','reviewed','dismissed','actioned') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status     (status),
    INDEX idx_reporter   (reporter_id),
    INDEX idx_target     (target_id, target_type),
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

'user_interests' => "
CREATE TABLE IF NOT EXISTS user_interests (
    user_id    BIGINT UNSIGNED NOT NULL,
    hashtag_id BIGINT UNSIGNED NOT NULL,
    weight     FLOAT NOT NULL DEFAULT 1.0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, hashtag_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (hashtag_id) REFERENCES hashtags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
",

];

echo "Running migrations...\n";
foreach ($migrations as $name => $sql) {
    try {
        $db->exec($sql);
        echo "  ✓ {$name}\n";
    } catch (\PDOException $e) {
        echo "  ✗ {$name}: " . $e->getMessage() . "\n";
    }
}
echo "\nDone.\n";
