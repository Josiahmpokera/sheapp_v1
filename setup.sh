#!/usr/bin/env bash
# SheApp - Laravel Octane + JWT Auth setup script
# Run this in your terminal (with network): ./setup.sh

set -e

echo "==> SheApp: Laravel Octane + JWT setup"
echo ""

# 1. Create Laravel project if not present
if [ ! -f "artisan" ]; then
  if [ -n "$(ls -A 2>/dev/null)" ]; then
    echo "==> Directory not empty; creating Laravel in temp dir then merging..."
    TMPDIR=$(mktemp -d)
    BACKUP_DIR=$(mktemp -d)
    [ -d "setup-config" ] && cp -r setup-config "$BACKUP_DIR/"
    [ -f "setup.sh" ] && cp setup.sh "$BACKUP_DIR/"
    [ -f "README.md" ] && cp README.md "$BACKUP_DIR/"
    composer create-project laravel/laravel "$TMPDIR" --prefer-dist
    rsync -a --exclude='.git' "$TMPDIR/" .
    [ -d "$BACKUP_DIR/setup-config" ] && rm -rf setup-config && mv "$BACKUP_DIR/setup-config" .
    [ -f "$BACKUP_DIR/setup.sh" ] && mv "$BACKUP_DIR/setup.sh" .
    [ -f "$BACKUP_DIR/README.md" ] && mv "$BACKUP_DIR/README.md" .
    rm -rf "$TMPDIR" "$BACKUP_DIR"
    echo "==> Syncing dependencies with Laravel..."
    composer install --no-interaction
  else
    echo "==> Creating Laravel project..."
    composer create-project laravel/laravel . --prefer-dist
  fi
else
  echo "==> Laravel project already exists."
fi

# 1b. Enable API routes (Laravel 11: api.php not included by default)
if [ ! -f "routes/api.php" ]; then
  echo "==> Installing API routes..."
  php artisan install:api
fi

# 2. Install Laravel Octane
echo "==> Installing Laravel Octane..."
composer require laravel/octane --no-interaction

echo "==> Installing Octane (Swoole server)..."
php artisan octane:install --server=swoole --no-interaction 2>/dev/null || php artisan octane:install --server=swoole

# 3. Install JWT Auth
echo "==> Installing tymon/jwt-auth..."
composer require tymon/jwt-auth --no-interaction

echo "==> Publishing JWT config..."
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"

echo "==> Generating JWT secret..."
php artisan jwt:secret --force

# 4. Apply SheApp config (do this before jwt:secret so JWT_SECRET is written to final .env)
echo "==> Applying SheApp configuration..."
if [ -d "setup-config" ]; then
  [ -f "setup-config/env.sheapp" ] && cp setup-config/env.sheapp .env && php artisan key:generate --force
  [ -f "setup-config/User.php" ] && cp setup-config/User.php app/Models/User.php
  [ -f "setup-config/auth.php" ] && cp setup-config/auth.php config/auth.php
  [ -f "setup-config/api.php" ] && cp setup-config/api.php routes/api.php
  mkdir -p app/Http/Controllers/Api
  [ -f "setup-config/AuthController.php" ] && cp setup-config/AuthController.php app/Http/Controllers/Api/AuthController.php
fi

# Regenerate JWT secret so it's in the final .env
php artisan jwt:secret --force

# 5. Migrations (session + cache tables for database driver, Octane-friendly)
echo "==> Creating session and cache table migrations..."
php artisan session:table 2>/dev/null || true
php artisan cache:table 2>/dev/null || true
echo "==> Running migrations..."
php artisan migrate --force

echo ""
echo "==> Done! Start the app with: php artisan octane:start"
echo "    API base: http://localhost:8000/api"
echo "    Login: POST /api/auth/login"
echo "    Register: POST /api/auth/register"
echo "    Me: GET /api/auth/me (Authorization: Bearer <token>)"
