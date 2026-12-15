# Chirp — Social Platform

A full-featured social media platform built with **PHP 8.1+** and **MySQL 8.0+**. No Node.js, no Redis required for v1.

![Screenshot](https://github.com/ramykatour/Chirp/blob/main/screen.png?raw=true)


---

## Features

| Feature | Status |
|---|---|
| Registration & Login (session + JWT) | ✅ |
| Profiles with avatar, bio, cover | ✅ |
| Posts with images (GD resize) | ✅ |
| Likes, replies, reposts, bookmarks | ✅ |
| Follow / unfollow | ✅ |
| Smart feed ranking algorithm | ✅ |
| Notifications system | ✅ |
| Hashtags & trending topics | ✅ |
| Full-text search (posts + users) | ✅ |
| Explore page | ✅ |
| Direct messages | ✅ |
| Admin dashboard | ✅ |
| Report & moderation tools | ✅ |
| Anti-spam scoring (8 signals) | ✅ |
| Rate limiting (per action, per user) | ✅ |
| REST API with JWT auth | ✅ |
| Mobile-responsive UI | ✅ |
| Cron jobs for feed & trending | ✅ |

---

## Requirements

- PHP 8.1+ with extensions: `pdo`, `pdo_mysql`, `json`, `mbstring`, `gd`
- MySQL 8.0+ (or MariaDB 10.6+)
- Web server: nginx (recommended) or Apache with `mod_rewrite`
- No Composer required (PSR-4 autoloading is handled manually)

---

## Quick Start

### Option 1 — Automated installer

```bash
git clone https://github.com/Ramykatour/chirp.git
cd chirp
mkdir -p storage/uploads/avatars storage/uploads/posts storage/logs storage/cache
bash install.sh
php -S localhost:8000 -t public/
```

The `storage/` tree is not in the repository, and `install.sh` runs with `set -e` and stops at its `chmod -R 755 storage/` step if the directory is missing, so create it first as shown above.

### Option 2 — Manual setup

```bash
# 1. Copy environment config
cp .env.example .env
# Edit .env with your DB credentials and a strong JWT_SECRET

# 2. Create the database
mysql -u root -p -e "CREATE DATABASE chirp CHARACTER SET utf8mb4;"

# 3. Run migrations
php database/migrate.php

# 4. Seed demo data (optional)
php database/seeds/DatabaseSeeder.php

# 5. Create the storage directories (they are not in the repo)
mkdir -p storage/uploads/avatars storage/uploads/posts storage/logs storage/cache

# 6. Set permissions
chmod -R 755 storage/

# 7. Create storage symlink
ln -s "$(pwd)/storage" public/storage

# 8. Start dev server
php -S localhost:8000 -t public/
```

### Option 3 — nginx + PHP-FPM (production)

```bash
# Copy nginx config
sudo cp nginx.conf /etc/nginx/sites-available/chirp
sudo ln -s /etc/nginx/sites-available/chirp /etc/nginx/sites-enabled/
# Edit server_name and root path in the config, then:
sudo nginx -t && sudo systemctl reload nginx

# Recommended PHP settings
sudo cp php.ini.recommended /etc/php/8.2/fpm/conf.d/99-chirp.ini
sudo systemctl restart php8.2-fpm
```

---

## Default accounts (after seeding)

| Username | Email | Password | Role |
|---|---|---|---|
| alice | alice@example.com | password123 | User (verified) |
| bob | bob@example.com | password123 | User (verified) |
| carol | carol@example.com | password123 | User (verified) |
| dave | dave@example.com | password123 | User (verified) |
| eve | eve@example.com | password123 | User (verified) |
| admin | admin@example.com | password123 | Administrator |

---

## Project Structure

```
chirp/
├── public/              # Web root (point nginx/Apache here)
│   ├── index.php        # Single entry point — bootstraps everything
│   ├── .htaccess        # Apache rewrite rules
│   ├── css/app.css      # Full design system (dark theme)
│   ├── js/app.js        # Frontend: feed loader, compose, actions
│   └── img/             # Static images (default avatar SVG)
│
├── app/
│   ├── Controllers/     # Request handlers (one per resource)
│   │   ├── AuthController.php
│   │   ├── PostController.php
│   │   ├── UserController.php
│   │   ├── FeedController.php
│   │   ├── NotificationController.php
│   │   ├── MessageController.php
│   │   ├── ReportController.php
│   │   └── AdminController.php
│   │
│   ├── Models/          # Data access layer (PDO, no ORM)
│   │   ├── User.php
│   │   ├── Post.php
│   │   ├── Notification.php
│   │   └── Message.php
│   │
│   ├── Services/        # Business logic
│   │   ├── FeedRanker.php      # The ranking algorithm
│   │   ├── SpamScorer.php      # 8-signal spam detection
│   │   └── MediaUploader.php   # Image processing with GD
│   │
│   ├── Middleware/
│   │   ├── Auth.php            # Session auth check
│   │   └── RateLimit.php       # Per-action sliding window
│   │
│   └── Helpers/
│       ├── Database.php        # PDO singleton
│       ├── Router.php          # Pattern-matching URL router
│       ├── JWT.php             # HS256 JWT encode/decode
│       ├── env.php             # .env file loader
│       └── functions.php       # 30+ global helpers
│
├── resources/
│   └── views/           # PHP templates (no framework)
│       ├── auth/        # login.php, register.php
│       ├── feed/        # home.php, explore.php, post.php, bookmarks.php, notifications.php
│       ├── profile/     # show.php, edit.php
│       ├── messages/    # index.php, conversation.php
│       ├── admin/       # dashboard.php, users.php, reports.php
│       ├── errors/      # 404.php, 500.php
│       └── partials/    # header.php, footer.php
│
├── routes/web.php       # All route definitions (web + API)
│
├── config/
│   ├── app.php          # App settings (reads from .env)
│   └── database.php     # DB connection settings
│
├── database/
│   ├── migrate.php      # Creates all 13 tables with indexes
│   └── seeds/
│       └── DatabaseSeeder.php
│
├── storage/
│   ├── uploads/
│   │   ├── avatars/     # Profile pictures
│   │   └── posts/       # Post media
│   └── logs/            # Cron logs
│
├── cron/
│   ├── refresh_feeds.php      # Rebuilds expired feed caches
│   ├── trending_hashtags.php  # Recalculates trend scores
│   └── spam_scan.php          # Re-scores posts, purges old rate limits
│
├── tests/
│   └── run.php          # 50+ tests: models, services, helpers, security
│
├── nginx.conf
├── php.ini.recommended
├── install.sh
├── .env.example
└── composer.json
```

---

## Feed Ranking Algorithm

The algorithm runs in 6 steps:

1. **Candidate pool** — Posts from followed users (last 72h) + trending posts (last 24h, min 10 likes)
2. **Spam filter** — Exclude posts with `spam_score >= 0.7` or from blocked users
3. **Composite score** for each post:
   ```
   recency        = 1 / (age_hours + 2)^1.5
   engagement     = log(likes×2 + replies×3 + reposts×2.5 + views×0.05)
   affinity       = normalised interaction history with this author
   interest       = hashtag overlap with viewer's 30-day liked tags

   final_score = (recency × 0.35) + (engagement × 0.30)
               + (affinity × 0.20) + (interest × 0.15)
               × spam_penalty × follow_boost
   ```
4. **Diversity pass** — Max 3 posts per author; inject suggested posts at 55% weight
5. **Cache write** — JSON array of post IDs stored in `feed_cache`, expires in 30 minutes
6. **Serve** — Read cached IDs → `SELECT … WHERE id IN (…) ORDER BY FIELD(…)` → paginate

---

## REST API

All API endpoints are under `/api/v1/`. Authenticate via:
- **Session** (browser) — automatic after login
- **Bearer token** — `Authorization: Bearer <JWT>` header

### Quick reference

```
POST   /api/v1/auth/login
POST   /api/v1/auth/register

GET    /api/v1/feed                    # Ranked home feed
GET    /api/v1/feed/explore            # Trending posts
GET    /api/v1/feed/trending           # Trending hashtags
GET    /api/v1/hashtags/:tag           # Posts by hashtag

POST   /api/v1/posts                   # Create post (multipart/form-data)
DELETE /api/v1/posts/:id
POST   /api/v1/posts/:id/like
DELETE /api/v1/posts/:id/like
POST   /api/v1/posts/:id/bookmark
DELETE /api/v1/posts/:id/bookmark
POST   /api/v1/posts/:id/repost
GET    /api/v1/posts/:id/replies

GET    /api/v1/users/me
PUT    /api/v1/users/me
GET    /api/v1/users/:username
POST   /api/v1/users/:id/follow
DELETE /api/v1/users/:id/follow
GET    /api/v1/users/search?q=&type=

GET    /api/v1/notifications
GET    /api/v1/notifications/count
POST   /api/v1/notifications/read-all

GET    /api/v1/conversations
GET    /api/v1/messages/:user_id
POST   /api/v1/messages

POST   /api/v1/reports
```

---

## Crontab Setup

```cron
# Chirp platform cron jobs
*/15 * * * *  php /var/www/chirp/cron/refresh_feeds.php      >> /var/www/chirp/storage/logs/cron.log 2>&1
*/5  * * * *  php /var/www/chirp/cron/trending_hashtags.php  >> /var/www/chirp/storage/logs/cron.log 2>&1
0    * * * *  php /var/www/chirp/cron/spam_scan.php          >> /var/www/chirp/storage/logs/cron.log 2>&1
```

---

## Running Tests

```bash
# Uses a separate _test database — safe to run repeatedly
php tests/run.php

# With explicit DB credentials:
DB_HOST=127.0.0.1 DB_NAME=chirp DB_USER=root DB_PASS='' php tests/run.php
```

The test suite covers 50+ cases across:
- JWT encode/decode/expiry/tampering
- All helper functions
- User model (CRUD, follow, unfollow, self-follow prevention, counts)
- Post model (CRUD, likes, reposts, bookmarks, replies, soft delete)
- Notification model (create, mark read, self-notification skip)
- Message model (send, conversation, unread count, mark read)
- Spam scorer (clean posts, URL density, duplicate content, hashtag spam)
- Feed ranker (builds feed, caches result, sorts by engagement)
- Security (CSRF, bcrypt password storage)

---

## Scaling to 100k+ users

| Milestone | Action |
|---|---|
| 0–10k users | Single server. Enable MySQL query cache & OPcache. |
| 10k–30k | Add MySQL read replica. Route all SELECTs there. |
| 30k–60k | Partition `posts` table by month. Audit slow queries with `EXPLAIN`. |
| 60k–100k | Horizontal PHP-FPM behind nginx load balancer. ProxySQL for connection pooling. Serve media via CDN. |
| 100k+ | Introduce Redis as optional feed cache layer (drop-in over `feed_cache` table). Consider Elasticsearch for full-text search. |

**Key indexes already in place:**
- `posts(user_id, created_at)` — user timeline
- `posts(created_at)` — trending queries
- `posts(spam_score)` — moderation
- `posts FULLTEXT(content)` — search
- `follows(following_id)` — follower lookups
- `likes(post_id)` — like counts
- `notifications(user_id, is_read)` — unread badge
- `feed_cache(expires_at)` — cache cleanup
- `hashtags(trend_score DESC)` — trending sidebar

---

## Security

- Passwords hashed with `bcrypt` (cost 12)
- All DB queries use PDO prepared statements (SQL injection impossible)
- CSRF tokens on all state-changing forms
- JWT signed with HS256, verified server-side on every API request
- Input sanitized with `htmlspecialchars()` on all output
- Session hardening: `httponly`, `samesite=Lax`, strict mode
- Upload validation: MIME type check + GD re-encode (strips EXIF/malicious payloads)
- Rate limiting: per-user, per-action sliding window (stored in MySQL)
- Security headers: `X-Frame-Options`, `X-Content-Type-Options`, `CSP`, `Referrer-Policy`
- Admin routes additionally protected by `require_admin()` check
- Sensitive directories blocked at nginx and Apache level

---

## License

MIT — free to use, modify, and distribute.
