#!/usr/bin/env bash
##
## Chirp — installer script
## Usage: bash install.sh
##
## Requirements: PHP 8.1+, MySQL 8.0+, Composer (optional)
##

set -e

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

ok()   { echo -e "${GREEN}  ✓${NC} $1"; }
warn() { echo -e "${YELLOW}  ⚠${NC} $1"; }
fail() { echo -e "${RED}  ✗${NC} $1"; exit 1; }

echo ""
echo -e "${GREEN}╔══════════════════════════════════════╗${NC}"
echo -e "${GREEN}║     Chirp — Platform Installer       ║${NC}"
echo -e "${GREEN}╚══════════════════════════════════════╝${NC}"
echo ""

# ── 1. Check PHP version ────────────────────────────────────────────────────
PHP_VER=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
if php -r "exit(version_compare(PHP_VERSION,'8.1','<')?1:0);"; then
  ok "PHP $PHP_VER"
else
  fail "PHP 8.1+ required. You have $PHP_VER."
fi

# ── 2. Check PHP extensions ─────────────────────────────────────────────────
for ext in pdo pdo_mysql json mbstring gd; do
  if php -m | grep -q "^$ext$"; then
    ok "PHP ext: $ext"
  else
    fail "Missing PHP extension: $ext. Install with: sudo apt install php-$ext"
  fi
done

# ── 3. Check MySQL ──────────────────────────────────────────────────────────
if command -v mysql &>/dev/null; then
  ok "MySQL found: $(mysql --version | awk '{print $3}')"
else
  warn "mysql CLI not found — you'll need to run the DB setup manually"
fi

# ── 4. Set up .env ──────────────────────────────────────────────────────────
if [ ! -f .env ]; then
  cp .env.example .env
  ok "Created .env from .env.example"

  # Generate JWT secret
  JWT_SECRET=$(php -r "echo bin2hex(random_bytes(32));")
  if [[ "$OSTYPE" == "darwin"* ]]; then
    sed -i '' "s/CHANGE_THIS_TO_A_RANDOM_64_CHAR_SECRET/$JWT_SECRET/" .env
  else
    sed -i "s/CHANGE_THIS_TO_A_RANDOM_64_CHAR_SECRET/$JWT_SECRET/" .env
  fi
  ok "Generated JWT secret"
else
  ok ".env already exists"
fi

# ── 5. Prompt for DB credentials ────────────────────────────────────────────
echo ""
echo "Database setup:"
read -p "  MySQL host [127.0.0.1]: " DB_HOST
DB_HOST=${DB_HOST:-127.0.0.1}
read -p "  MySQL port [3306]: " DB_PORT
DB_PORT=${DB_PORT:-3306}
read -p "  MySQL user [root]: " DB_USER
DB_USER=${DB_USER:-root}
read -sp "  MySQL password: " DB_PASS
echo ""
read -p "  Database name [chirp]: " DB_NAME
DB_NAME=${DB_NAME:-chirp}

# Update .env
ENV_FILE=".env"
update_env() {
  local key=$1 val=$2
  if grep -q "^$key=" "$ENV_FILE"; then
    if [[ "$OSTYPE" == "darwin"* ]]; then
      sed -i '' "s|^$key=.*|$key=$val|" "$ENV_FILE"
    else
      sed -i "s|^$key=.*|$key=$val|" "$ENV_FILE"
    fi
  fi
}
update_env DB_HOST "$DB_HOST"
update_env DB_PORT "$DB_PORT"
update_env DB_USER "$DB_USER"
update_env DB_PASS "$DB_PASS"
update_env DB_NAME "$DB_NAME"
ok "Updated .env with database settings"

# ── 6. Create database ──────────────────────────────────────────────────────
if command -v mysql &>/dev/null; then
  if [ -n "$DB_PASS" ]; then
    MYSQL_CMD="mysql -h $DB_HOST -P $DB_PORT -u $DB_USER -p$DB_PASS"
  else
    MYSQL_CMD="mysql -h $DB_HOST -P $DB_PORT -u $DB_USER"
  fi

  $MYSQL_CMD -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>/dev/null \
    && ok "Database '$DB_NAME' ready" \
    || warn "Could not create database automatically — create it manually: CREATE DATABASE $DB_NAME CHARACTER SET utf8mb4;"
fi

# ── 7. Run migrations ───────────────────────────────────────────────────────
echo ""
echo "Running migrations…"
DB_HOST=$DB_HOST DB_PORT=$DB_PORT DB_NAME=$DB_NAME DB_USER=$DB_USER DB_PASS=$DB_PASS \
  php database/migrate.php && ok "Migrations complete"

# ── 8. Seed demo data ───────────────────────────────────────────────────────
read -p "Seed demo users and posts? [y/N]: " SEED
if [[ "$SEED" =~ ^[Yy]$ ]]; then
  DB_HOST=$DB_HOST DB_PORT=$DB_PORT DB_NAME=$DB_NAME DB_USER=$DB_USER DB_PASS=$DB_PASS \
    php database/seeds/DatabaseSeeder.php && ok "Demo data seeded"
fi

# ── 9. Set permissions ──────────────────────────────────────────────────────
chmod -R 755 storage/
chmod -R 755 public/uploads/ 2>/dev/null || true
ok "Storage permissions set"

# ── 10. Create storage symlink for public access ────────────────────────────
if [ ! -L public/storage ]; then
  ln -s "$(pwd)/storage" public/storage
  ok "Created public/storage symlink"
else
  ok "public/storage symlink already exists"
fi

# ── 11. Crontab setup ───────────────────────────────────────────────────────
CRON_DIR="$(pwd)"
CRON_ENTRY="# Chirp platform cron jobs
*/15 * * * * php $CRON_DIR/cron/refresh_feeds.php >> $CRON_DIR/storage/logs/cron.log 2>&1
*/5  * * * * php $CRON_DIR/cron/trending_hashtags.php >> $CRON_DIR/storage/logs/cron.log 2>&1
0    * * * * php $CRON_DIR/cron/spam_scan.php >> $CRON_DIR/storage/logs/cron.log 2>&1
0    */6 * * * php $CRON_DIR/cron/update_interests.php >> $CRON_DIR/storage/logs/cron.log 2>&1
0    8 * * * php $CRON_DIR/cron/email_digest.php >> $CRON_DIR/storage/logs/cron.log 2>&1
0    3 * * * php $CRON_DIR/cron/health_check.php >> $CRON_DIR/storage/logs/cron.log 2>&1"

echo ""
echo "Add these cron jobs? (run: crontab -e)"
echo -e "${YELLOW}$CRON_ENTRY${NC}"
read -p "Add to crontab automatically? [y/N]: " ADD_CRON
if [[ "$ADD_CRON" =~ ^[Yy]$ ]]; then
  (crontab -l 2>/dev/null; echo "$CRON_ENTRY") | crontab -
  ok "Crontab updated"
fi

# ── Done ────────────────────────────────────────────────────────────────────
echo ""
echo -e "${GREEN}╔══════════════════════════════════════════════════╗${NC}"
echo -e "${GREEN}║   Installation complete!                          ║${NC}"
echo -e "${GREEN}╚══════════════════════════════════════════════════╝${NC}"
echo ""
echo "Next steps:"
echo "  1. Start PHP dev server:  php -S localhost:8000 -t public/"
echo "     Or configure nginx:    sudo cp nginx.conf /etc/nginx/sites-available/chirp"
echo "  2. Open in browser:       http://localhost:8000"
echo "  3. Login with:            alice@example.com / password123"
echo "  4. Admin panel:           http://localhost:8000/admin"
echo "     Admin login:           admin@example.com / password123"
echo ""
