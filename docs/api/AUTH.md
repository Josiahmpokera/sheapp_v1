# Authentication API

Authentication endpoints for user login, registration, and token management.

**Base path:** `/api/auth`

---

## Endpoints Overview

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/register-business` | No | Create business (tenant) + first admin user |
| POST | `/auth/login` | No | Login, get JWT |
| POST | `/auth/logout` | JWT | Invalidate current token |
| POST | `/auth/refresh` | JWT | Get new JWT |
| GET | `/auth/me` | JWT | Current user + tenant |

---

## 1. Register Business (Signup)

Create a new business (tenant) and its first admin user. The admin can then log in and add other users.

**Endpoint:** `POST /api/auth/register-business`  
**Rate limit:** 3 per 15 minutes per IP  
**Auth:** None

### Request Body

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

### Example Request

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

### Success Response (201)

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

### Error Responses

- **422 Unprocessable Entity**: Validation errors (duplicate email, missing fields, etc.)
- **429 Too Many Requests**: Rate limit exceeded

---

## 2. Login

Get a JWT for the given credentials. Only active users with an active tenant can log in.

**Endpoint:** `POST /api/auth/login`  
**Rate limit:** 5 per minute per IP  
**Auth:** None

### Request Body

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| email | string | Yes | User email |
| password | string | Yes | User password |

### Example Request

```json
{
  "email": "admin@example.com",
  "password": "SecurePass123"
}
```

### Success Response (200)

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

### Error Responses

- **422 Unprocessable Entity**: Invalid credentials, inactive account, or suspended tenant
- **429 Too Many Requests**: Rate limit exceeded (brute-force protection)

---

## 3. Logout

Invalidate the current JWT.

**Endpoint:** `POST /api/auth/logout`  
**Auth:** JWT required

### Success Response (200)

```json
{
  "message": "Successfully logged out"
}
```

### Error Responses

- **401 Unauthorized**: Invalid or missing token

---

## 4. Refresh Token

Get a new JWT using the current (still valid) token. Use this before the token expires to maintain the session.

**Endpoint:** `POST /api/auth/refresh`  
**Auth:** JWT required

### Success Response (200)

```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

### Error Responses

- **401 Unauthorized**: Token expired or invalid

---

## 5. Current User (Me)

Return the authenticated user and tenant summary.

**Endpoint:** `GET /api/auth/me`  
**Auth:** JWT required

### Success Response (200)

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

### Error Responses

- **401 Unauthorized**: Invalid or missing token

---

## Token Usage

After successful login or registration, include the token in subsequent requests:

```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

### Token Lifecycle

1. **Obtain**: Call `/auth/login` or `/auth/register-business`
2. **Use**: Include in `Authorization` header for protected endpoints
3. **Refresh**: Call `/auth/refresh` before expiry to get a new token
4. **Revoke**: Call `/auth/logout` to invalidate

### Token Expiry

The `expires_in` field indicates token lifetime in seconds (default: 3600 = 1 hour). Refresh the token before it expires to maintain user session.
