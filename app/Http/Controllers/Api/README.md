# API Controllers – Module Structure

All API controllers live under `app/Http/Controllers/Api/` and are grouped by **module**. Routes are organized so that **tenant-scoped** APIs sit under `/api/tenant/`.

## Folder structure

```
app/Http/Controllers/Api/
├── README.md                 # This file
├── Auth/                     # Auth module (no tenant in URL)
│   └── AuthController.php    # register-business, login, logout, refresh, me
└── Tenant/                  # Tenant module (routes under /api/tenant/)
    └── UserController.php    # users CRUD (admin only)
```

## Modules

### Auth (`Api\Auth`)

- **Purpose:** Authentication and business signup. No tenant context in the path.
- **Routes:** `/api/auth/*`
- **Controllers:** `Auth\AuthController`
- **Endpoints:** Register business + admin, login, logout, refresh, me.

### Tenant (`Api\Tenant`)

- **Purpose:** APIs that operate in the context of the authenticated user’s **tenant**. All data is scoped by `tenant_id` from the JWT.
- **Routes:** `/api/tenant/*`
- **Controllers:** `Tenant\UserController` (more can be added, e.g. `StoreController`, `ProductController`).
- **Endpoints:** User management (list, create, show, update) — admin only.

## Adding a new module

1. **Create a folder** under `Api/`, e.g. `Api/Tenant/StoreController.php`.
2. **Use namespace** `App\Http\Controllers\Api\Tenant` (or `Api\Auth` if it’s auth-only).
3. **Extend** `App\Http\Controllers\Controller`.
4. **Register routes** in `routes/api.php` inside the appropriate group:
   - Auth-only: under `Route::prefix('auth')`.
   - Tenant-scoped: under `Route::prefix('tenant')->middleware(['auth:api', 'throttle:api'])`, with optional `admin` middleware.
5. **Document** the new endpoints in `docs/API_DOCUMENTATION.md`.

## Conventions

- **Auth module:** Public or JWT-protected; no `/tenant` in the path.
- **Tenant module:** JWT required; all routes under `/api/tenant/`; scope queries by `$request->user()->tenant_id`.
- **Admin-only:** Add middleware `admin` so only users with `role === 'admin'` can access the route.
- **Controller names:** One controller per resource (e.g. `UserController`, `StoreController`); namespace matches folder (e.g. `Api\Tenant`).
