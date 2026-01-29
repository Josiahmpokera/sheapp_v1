# SheApp – Setup Verified ✓ What’s Next

## ✓ Verified Setup

| Component | Status |
|-----------|--------|
| **Laravel** | ✓ `artisan`, `app/`, `config/`, `routes/` |
| **Laravel Octane** | ✓ `laravel/octane` in composer, `config/octane.php` |
| **JWT Auth** | ✓ `tymon/jwt-auth`, `config/jwt.php`, User implements JWTSubject |
| **API guard** | ✓ `config/auth.php` → `api` guard uses `jwt` |
| **Auth routes** | ✓ `routes/api.php` → register, login, logout, refresh, me |
| **AuthController** | ✓ `app/Http/Controllers/Api/AuthController.php` |
| **Database** | ✓ `.env` → `sheapp_db`, `sheapp_user`, MySQL localhost |
| **API routing** | ✓ `bootstrap/app.php` loads `routes/api.php` |

---

## 1. Create database and user (if not done)

In MySQL:

```sql
CREATE DATABASE IF NOT EXISTS sheapp_db;
CREATE USER IF NOT EXISTS 'sheapp_user'@'localhost' IDENTIFIED BY 'SS**YP$$11B';
GRANT ALL PRIVILEGES ON sheapp_db.* TO 'sheapp_user'@'localhost';
FLUSH PRIVILEGES;
```

---

## 2. Start the app

```bash
php artisan octane:start
```

- App URL: **http://127.0.0.1:8000**
- API base: **http://127.0.0.1:8000/api**

Stop with `Ctrl+C`.

---

## 3. Test the API

**Register:**

```bash
curl -X POST http://127.0.0.1:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Test User","email":"test@example.com","password":"password123","password_confirmation":"password123"}'
```

**Login:**

```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

Copy the `access_token` from the response, then:

**Me (protected):**

```bash
curl -X GET http://127.0.0.1:8000/api/auth/me \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

---

## 4. Optional next steps

- **More API routes** – Add routes in `routes/api.php` and protect with `middleware('auth:api')`.
- **Frontend** – Use the JWT in `Authorization: Bearer <token>` for SPA/mobile.
- **Production** – Use `php artisan octane:start --server=swoole --host=0.0.0.0 --port=80` behind a reverse proxy (e.g. Nginx), set `APP_ENV=production`, `APP_DEBUG=false`, and use HTTPS.
