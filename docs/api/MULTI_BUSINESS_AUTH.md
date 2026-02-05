# Multi-Business Authentication API Documentation

## Overview

This documentation covers the multi-business (multi-tenant) authentication and user management features. These APIs enable:

- One user account to belong to multiple businesses
- Switching between businesses seamlessly
- Tenant-scoped permissions (different permissions per business)
- User management within each business context

## Entity Hierarchy

```
User (Global Identity)
 └── Can belong to multiple Businesses (Tenants)
      └── Each Business has:
           ├── Branches (Stores/Outlets)
           ├── Products
           ├── Inventory
           ├── Staff (Users with Memberships)
           └── Settings & Subscription
```

## Authentication Flow

### 1. Register a New Business

Creates a new user account and business (tenant).

**Endpoint:** `POST /api/auth/register-business`

**Request:**
```json
{
  "business_name": "Shengena Ltd",
  "name": "John Doe",
  "email": "john@shengena.com",
  "password": "securePassword123",
  "password_confirmation": "securePassword123",
  "phone_number": "+255700000000"
}
```

**Response (201):**
```json
{
  "message": "Business registered successfully.",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@shengena.com",
    "role": "owner",
    "effective_role": "owner",
    "is_owner": true,
    "business_count": 1
  },
  "tenant": {
    "id": "uuid-xxx",
    "business_name": "Shengena Ltd",
    "subscription_tier": "free"
  },
  "access_token": "eyJ...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

### 2. Login

Login supports users with multiple businesses.

**Endpoint:** `POST /api/auth/login`

**Request:**
```json
{
  "email": "john@shengena.com",
  "password": "securePassword123"
}
```

**Response (200) - Single Business:**
```json
{
  "access_token": "eyJ...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@shengena.com",
    "tenant_id": "uuid-xxx",
    "role": "owner",
    "effective_role": "owner",
    "is_owner": true,
    "business_count": 1,
    "has_multiple_businesses": false
  },
  "tenant": {
    "id": "uuid-xxx",
    "business_name": "Shengena Ltd"
  }
}
```

**Response (200) - Multiple Businesses:**
```json
{
  "access_token": "eyJ...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@shengena.com",
    "tenant_id": "uuid-xxx",
    "role": "owner",
    "effective_role": "owner",
    "is_owner": true,
    "business_count": 3,
    "has_multiple_businesses": true
  },
  "tenant": {
    "id": "uuid-xxx",
    "business_name": "Shengena Ltd"
  },
  "available_businesses": [
    {
      "id": "uuid-xxx",
      "business_name": "Shengena Ltd",
      "role": "owner",
      "is_owner": true,
      "is_primary": true,
      "is_current": true
    },
    {
      "id": "uuid-yyy",
      "business_name": "ABC Supplies",
      "role": "admin",
      "is_owner": false,
      "is_primary": false,
      "is_current": false
    },
    {
      "id": "uuid-zzz",
      "business_name": "XYZ Retail",
      "role": "manager",
      "is_owner": false,
      "is_primary": false,
      "is_current": false
    }
  ]
}
```

### 3. Login to Specific Business

Login directly to a specific business.

**Request:**
```json
{
  "email": "john@shengena.com",
  "password": "securePassword123",
  "tenant_id": "uuid-yyy"
}
```

### 4. Get Current User

**Endpoint:** `GET /api/auth/me`

**Headers:**
```
Authorization: Bearer {token}
```

**Response:**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@shengena.com",
  "tenant_id": "uuid-xxx",
  "role": "owner",
  "effective_role": "owner",
  "is_owner": true,
  "current_tenant": {
    "id": "uuid-xxx",
    "business_name": "Shengena Ltd"
  },
  "business_count": 3,
  "has_multiple_businesses": true,
  "current_role": "owner",
  "job_title": null
}
```

## Multi-Business Management

### 5. List My Businesses

Get all businesses the current user belongs to.

**Endpoint:** `GET /api/auth/my-businesses`

**Response:**
```json
{
  "businesses": [
    {
      "id": "uuid-xxx",
      "business_name": "Shengena Ltd",
      "subscription_tier": "professional",
      "role": "owner",
      "is_owner": true,
      "is_primary": true,
      "is_active": true,
      "job_title": "CEO",
      "joined_at": "2026-01-15T10:30:00Z",
      "last_accessed_at": "2026-01-29T08:45:00Z"
    },
    {
      "id": "uuid-yyy",
      "business_name": "ABC Supplies",
      "subscription_tier": "basic",
      "role": "admin",
      "is_owner": false,
      "is_primary": false,
      "is_active": true,
      "job_title": "Consultant",
      "joined_at": "2026-01-20T14:00:00Z",
      "last_accessed_at": "2026-01-28T16:20:00Z"
    }
  ],
  "total": 2,
  "current_tenant_id": "uuid-xxx"
}
```

### 6. Switch Business

Switch the current active business context.

**Endpoint:** `POST /api/auth/switch-tenant`

**Request:**
```json
{
  "tenant_id": "uuid-yyy"
}
```

**Response:**
```json
{
  "message": "Switched to ABC Supplies successfully.",
  "tenant": {
    "id": "uuid-yyy",
    "business_name": "ABC Supplies"
  },
  "role": "admin",
  "access_token": "eyJ...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

### 7. Add Another Business

Create a new business for the current user.

**Endpoint:** `POST /api/auth/add-business`

**Request:**
```json
{
  "business_name": "New Venture Ltd",
  "business_address": "123 Business St",
  "business_phone": "+255700111222"
}
```

**Response (201):**
```json
{
  "message": "Business created successfully.",
  "tenant": {
    "id": "uuid-new",
    "business_name": "New Venture Ltd"
  },
  "membership": {
    "role": "owner",
    "is_owner": true,
    "is_primary": false
  }
}
```

### 8. Set Primary Business

Set the default business to login to.

**Endpoint:** `POST /api/auth/set-primary-business`

**Request:**
```json
{
  "tenant_id": "uuid-yyy"
}
```

**Response:**
```json
{
  "message": "Primary business updated.",
  "tenant": {
    "id": "uuid-yyy",
    "business_name": "ABC Supplies"
  }
}
```

### 9. Get Available Roles

**Endpoint:** `GET /api/auth/roles`

**Response:**
```json
{
  "roles": {
    "owner": "Owner",
    "admin": "Administrator",
    "manager": "Manager",
    "cashier": "Cashier",
    "staff": "Staff"
  },
  "hierarchy": {
    "staff": 1,
    "cashier": 2,
    "manager": 3,
    "admin": 4,
    "owner": 5
  }
}
```

## Tenant Context Header

For all tenant-scoped API endpoints (under `/api/tenant/*`), you can optionally specify the tenant context via header:

```
X-Tenant-ID: uuid-xxx
```

If not provided, the user's current `tenant_id` is used.

**Error Responses:**

No tenant context:
```json
{
  "message": "No tenant context. Please select a business or include X-Tenant-ID header.",
  "code": "NO_TENANT_CONTEXT"
}
```

Access denied:
```json
{
  "message": "You do not have access to this business.",
  "code": "ACCESS_DENIED"
}
```

Membership suspended:
```json
{
  "message": "Your access to this business has been suspended.",
  "code": "MEMBERSHIP_SUSPENDED"
}
```

## User Management (Tenant-Scoped)

All user management is now tenant-scoped. Users can exist in multiple businesses with different roles and permissions.

### Add User to Business

**Endpoint:** `POST /api/tenant/users`

**Request (New User):**
```json
{
  "name": "Jane Smith",
  "email": "jane@example.com",
  "password": "securePass123",
  "password_confirmation": "securePass123",
  "role": "manager",
  "job_title": "Branch Manager",
  "store_id": 1,
  "permissions": ["sales.view", "sales.create", "inventory.view"]
}
```

**Request (Existing User - Invite to Business):**
```json
{
  "name": "Jane Smith",
  "email": "jane@example.com",
  "role": "cashier",
  "job_title": "Senior Cashier"
}
```

**Response (201):**
```json
{
  "message": "User created successfully.",
  "user": {
    "id": 2,
    "name": "Jane Smith",
    "email": "jane@example.com",
    "role": "manager",
    "effective_role": "manager",
    "job_title": "Branch Manager",
    "is_owner": false
  },
  "is_existing_user": false
}
```

### View User Details

**Endpoint:** `GET /api/tenant/users/{id}`

**Response:**
```json
{
  "id": 2,
  "name": "Jane Smith",
  "email": "jane@example.com",
  "role": "manager",
  "effective_role": "manager",
  "job_title": "Branch Manager",
  "is_active": true,
  "status": "active",
  "membership_status": "active",
  "is_owner": false,
  "joined_at": "2026-01-25T09:00:00Z",
  "last_accessed_at": "2026-01-29T10:15:00Z",
  "business_count": 2,
  "permissions": [
    {
      "key": "sales.view",
      "label": "View Sales",
      "module": "sales"
    }
  ]
}
```

### Update User

**Endpoint:** `PUT /api/tenant/users/{id}`

**Request:**
```json
{
  "name": "Jane Smith Updated",
  "role": "admin",
  "job_title": "Regional Manager"
}
```

### User Status Management

**Suspend User:**
```http
POST /api/tenant/users/{id}/suspend
```

**Block User:**
```http
POST /api/tenant/users/{id}/block
```

**Activate User:**
```http
POST /api/tenant/users/{id}/activate
```

### Remove User from Business

**Endpoint:** `DELETE /api/tenant/users/{id}`

This removes the user's membership from the current business. If the user belongs to other businesses, their account remains active. If this was their only business, the account is soft-deleted.

**Response:**
```json
{
  "message": "User removed from this business successfully."
}
```

## Tenant-Scoped Permissions

Permissions are now scoped to each business. A user can have different permissions in different businesses.

### Grant Permissions

**Endpoint:** `POST /api/tenant/users/{id}/permissions/grant`

**Request:**
```json
{
  "permissions": ["reports.view", "reports.export"]
}
```

### Revoke Permissions

**Endpoint:** `POST /api/tenant/users/{id}/permissions/revoke`

**Request:**
```json
{
  "permissions": ["reports.export"]
}
```

### Set Exact Permissions

**Endpoint:** `PUT /api/tenant/users/{id}/permissions`

**Request:**
```json
{
  "permissions": ["sales.view", "sales.create", "inventory.view"]
}
```

### Reset to Role Defaults

**Endpoint:** `POST /api/tenant/users/{id}/permissions/reset-to-default`

## Role Hierarchy

| Role | Level | Description |
|------|-------|-------------|
| `owner` | 5 | Full access, business owner |
| `admin` | 4 | Full access, can manage users |
| `manager` | 3 | Branch management, reporting |
| `cashier` | 2 | Sales, basic operations |
| `staff` | 1 | Limited access based on permissions |

## Best Practices

1. **Always check business context**: Use `X-Tenant-ID` header or ensure user has `tenant_id` set.

2. **Handle multiple businesses**: Always check `has_multiple_businesses` in login response and provide UI for switching.

3. **Permission granularity**: Use specific permissions instead of relying only on roles.

4. **Audit trail**: The system tracks `joined_at`, `last_accessed_at`, and `invited_by` for all memberships.

5. **Graceful degradation**: For users without memberships (legacy), the system falls back to `user.tenant_id` and `user.role`.

## Error Codes

| Code | HTTP Status | Description |
|------|-------------|-------------|
| `NO_TENANT_CONTEXT` | 400 | No business selected |
| `ACCESS_DENIED` | 403 | User doesn't belong to this business |
| `MEMBERSHIP_INACTIVE` | 403 | User's access has been deactivated |
| `MEMBERSHIP_SUSPENDED` | 403 | User's access has been suspended |
| `MEMBERSHIP_BLOCKED` | 403 | User's access has been blocked |
