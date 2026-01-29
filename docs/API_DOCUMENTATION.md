# SheApp API Documentation

Single reference for all SheApp REST API endpoints. The API is **JSON-only** and uses **JWT Bearer** authentication for protected routes. New endpoints will be added to this same document as they are implemented.

---

## Base URL

```
/api
```

Example: `https://your-domain.com/api/auth/login`

**Structure:** Auth endpoints live under `/api/auth/`. Tenant-scoped APIs (users, and future resources like stores, products) live under `/api/tenant/`. All tenant routes require JWT and are scoped to the authenticated user’s tenant.

**JSON only:** All API responses (including errors like 404, 401, 422, 429, 500) are JSON. Use the correct HTTP method (e.g. **POST** for `register-business` and `login`); opening a URL in the browser sends GET and will return `{"message":"Not found."}` or `{"message":"Method not allowed. ..."}`.

---

## Authentication

Protected endpoints require a JWT in the `Authorization` header:

```
Authorization: Bearer <access_token>
```

- **Token**: Returned by `POST /api/auth/login` or `POST /api/auth/register-business`.
- **Expiry**: Use `expires_in` (seconds) from the login/register response; refresh with `POST /api/auth/refresh`.

---

## Rate Limits & Security

| Context              | Limit                         | Response when exceeded |
|----------------------|-------------------------------|--------------------------|
| Login                | 5 requests per minute per IP  | `429 Too Many Requests`  |
| Register business    | 3 requests per 15 min per IP | `429 Too Many Requests`  |
| General API (auth)   | 60 requests per minute       | `429 Too Many Requests`  |

- **Login**: Brute-force protection; same IP is limited to 5 attempts per minute.
- **Register business**: Abuse prevention; same IP is limited to 3 signups per 15 minutes.
- **Authenticated API**: 60 requests per minute per user (or per IP when unauthenticated).

Responses include a JSON body, e.g.:

```json
{
  "message": "Too many login attempts. Please try again later."
}
```

---

## Errors

- **401 Unauthorized**: Missing or invalid JWT.
- **403 Forbidden**: Valid JWT but not allowed (e.g. admin-only endpoint).
- **404 Not Found**: Resource not found or not in your tenant.
- **422 Unprocessable Entity**: Validation errors; body includes `message` and `errors` (field → messages).
- **429 Too Many Requests**: Rate limit exceeded.

Validation error example:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "admin_password": ["The admin password confirmation does not match."]
  }
}
```

---

## Endpoints Overview

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/register-business` | No | Create business (tenant) + first admin user |
| POST | `/auth/login` | No | Login, get JWT |
| POST | `/auth/logout` | JWT | Invalidate current token |
| POST | `/auth/refresh` | JWT | Get new JWT |
| GET | `/auth/me` | JWT | Current user + tenant |
| GET | `/tenant/users` | JWT + Admin | List users (tenant) |
| POST | `/tenant/users` | JWT + Admin | Add user (tenant) |
| GET | `/tenant/users/{id}` | JWT + Admin | Get user (same tenant) |
| PUT/PATCH | `/tenant/users/{id}` | JWT + Admin | Update user (same tenant) |

---

## 1. Authentication

### 1.1 Register business (signup)

Create a new business (tenant) and its first admin user. The admin can then log in and add other users.

**Endpoint:** `POST /api/auth/register-business`  
**Rate limit:** 3 per 15 minutes per IP  
**Auth:** None

**Request body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| business_name | string | Yes | Business name (max 255) |
| business_type | string | No | e.g. retail, restaurant (max 100) |
| phone_number | string | Yes | Unique business phone (max 20) |
| email | string | No | Business email |
| admin_name | string | Yes | Full name of admin (max 255) |
| admin_email | string | Yes | Admin login email (unique) |
| admin_password | string | Yes | Min 8 characters |
| admin_password_confirmation | string | Yes | Must match admin_password |

**Example:**

```json
{
  "business_name": "My Shop Ltd",
  "business_type": "retail",
  "phone_number": "+255712345678",
  "email": "business@example.com",
  "admin_name": "John Admin",
  "admin_email": "admin@example.com",
  "admin_password": "SecurePass123",
  "admin_password_confirmation": "SecurePass123"
}
```

**Success (201):**

```json
{
  "message": "Business and admin account created successfully.",
  "tenant": {
    "id": "uuid",
    "business_name": "My Shop Ltd",
    "business_type": "retail",
    "phone_number": "+255712345678",
    "email": "business@example.com",
    "subscription_tier": "FREE"
  },
  "user": {
    "id": 1,
    "tenant_id": "uuid",
    "store_id": null,
    "name": "John Admin",
    "email": "admin@example.com",
    "username": null,
    "phone_number": null,
    "full_name": null,
    "role": "admin",
    "is_active": true,
    "status": "active"
  },
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

---

### 1.2 Login

Get a JWT for the given credentials. Only active users with an active tenant can log in.

**Endpoint:** `POST /api/auth/login`  
**Rate limit:** 5 per minute per IP  
**Auth:** None

**Request body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| email | string | Yes | User email |
| password | string | Yes | User password |

**Example:**

```json
{
  "email": "admin@example.com",
  "password": "SecurePass123"
}
```

**Success (200):**

```json
{
  "message": "Login successful.",
  "user": {
    "id": 1,
    "tenant_id": "uuid",
    "store_id": null,
    "name": "John Admin",
    "email": "admin@example.com",
    "username": null,
    "phone_number": null,
    "full_name": null,
    "role": "admin",
    "is_active": true,
    "status": "active"
  },
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

**Validation error (422):** e.g. wrong password or inactive account; `errors.email` contains the message.

---

### 1.3 Logout

Invalidate the current JWT.

**Endpoint:** `POST /api/auth/logout`  
**Auth:** JWT required

**Success (200):**

```json
{
  "message": "Successfully logged out"
}
```

---

### 1.4 Refresh token

Get a new JWT using the current (still valid) token.

**Endpoint:** `POST /api/auth/refresh`  
**Auth:** JWT required

**Success (200):**

```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

---

### 1.5 Current user (me)

Return the authenticated user and optional tenant summary.

**Endpoint:** `GET /api/auth/me`  
**Auth:** JWT required

**Success (200):**

```json
{
  "id": 1,
  "tenant_id": "uuid",
  "store_id": null,
  "name": "John Admin",
  "email": "admin@example.com",
  "username": null,
  "phone_number": null,
  "full_name": null,
  "role": "admin",
  "is_active": true,
  "status": "active",
  "tenant": {
    "id": "uuid",
    "business_name": "My Shop Ltd",
    "subscription_tier": "FREE"
  }
}
```

---

## 2. Tenant – Users (Admin only)

All user endpoints live under **`/api/tenant/users`**. They require **JWT** and **role = admin** for the current tenant. Users are scoped to the authenticated user’s `tenant_id`.

### 2.1 List users

**Endpoint:** `GET /api/tenant/users`  
**Auth:** JWT + Admin  
**Query parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| role | string | Filter: `admin`, `staff`, `cashier`, `manager` |
| is_active | boolean | Filter by active flag |
| per_page | integer | Pagination size (1–100, default 15) |

**Success (200):** Paginated list (Laravel pagination: `data`, `current_page`, `last_page`, `per_page`, `total`, etc.)

```json
{
  "data": [
    {
      "id": 1,
      "tenant_id": "uuid",
      "store_id": null,
      "name": "John Admin",
      "email": "admin@example.com",
      "username": null,
      "phone_number": null,
      "full_name": null,
      "role": "admin",
      "is_active": true,
      "status": "active",
      "last_login_at": "2025-01-29T12:00:00.000000Z",
      "created_at": "2025-01-29T10:00:00.000000Z"
    }
  ],
  "current_page": 1,
  "last_page": 1,
  "per_page": 15,
  "total": 1
}
```

---

### 2.2 Add user

**Endpoint:** `POST /api/tenant/users`  
**Auth:** JWT + Admin

**Request body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| name | string | Yes | Full name (max 255) |
| email | string | Yes | Unique email (max 255) |
| password | string | Yes | Min 8 characters |
| password_confirmation | string | Yes | Must match password |
| role | string | Yes | `admin`, `staff`, `cashier`, `manager` |
| phone_number | string | No | Max 20 |
| username | string | No | Unique (max 255) |

**Example:**

```json
{
  "name": "Jane Cashier",
  "email": "jane@example.com",
  "password": "SecurePass123",
  "password_confirmation": "SecurePass123",
  "role": "cashier",
  "phone_number": "+255787654321"
}
```

**Success (201):**

```json
{
  "message": "User created successfully.",
  "user": {
    "id": 2,
    "tenant_id": "uuid",
    "store_id": null,
    "name": "Jane Cashier",
    "email": "jane@example.com",
    "username": null,
    "phone_number": "+255787654321",
    "full_name": null,
    "role": "cashier",
    "is_active": true,
    "status": "active",
    "created_at": "2025-01-29T14:00:00.000000Z",
    "tenant": {
      "id": "uuid",
      "business_name": "My Shop Ltd",
      "subscription_tier": "FREE"
    }
  }
}
```

---

### 2.3 Get user

**Endpoint:** `GET /api/tenant/users/{id}`  
**Auth:** JWT + Admin  
**Note:** Returns 404 if the user is not in the same tenant.

**Success (200):** Single user object (same shape as in list/add, with `updated_at` and full tenant if present).

---

### 2.4 Update user

**Endpoint:** `PUT /api/tenant/users/{id}` or `PATCH /api/tenant/users/{id}`  
**Auth:** JWT + Admin  
**Note:** Admins cannot change their own role. Returns 404 if user is not in the same tenant.

**Request body (all optional):**

| Field | Type | Description |
|-------|------|-------------|
| name | string | Max 255 |
| email | string | Unique, max 255 |
| password | string | Min 8; use with password_confirmation |
| password_confirmation | string | Required when password is sent |
| role | string | `admin`, `staff`, `cashier`, `manager` (not for self) |
| phone_number | string | Max 20 |
| username | string | Unique, max 255 |
| is_active | boolean | Active flag |

**Success (200):**

```json
{
  "message": "User updated successfully.",
  "user": {
    "id": 2,
    "tenant_id": "uuid",
    "store_id": null,
    "name": "Jane Cashier",
    "email": "jane@example.com",
    "username": null,
    "phone_number": "+255787654321",
    "full_name": null,
    "role": "cashier",
    "is_active": true,
    "status": "active",
    "last_login_at": null,
    "created_at": "2025-01-29T14:00:00.000000Z",
    "updated_at": "2025-01-29T15:00:00.000000Z"
  }
}
```

**Error (422):** e.g. "You cannot change your own role."

---

## Changelog

- **2025-01-29**: Initial API: auth (register-business, login, logout, refresh, me) and tenant user management under `/api/tenant/users` (list, create, show, update). API folder structure: Auth and Tenant modules. Rate limits and security documented.
