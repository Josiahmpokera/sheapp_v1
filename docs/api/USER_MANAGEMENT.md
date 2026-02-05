# User Management API

Comprehensive user management endpoints for CRUD operations, status management, permissions, and user profiles.

**Base path:** `/api/tenant`

---

## Table of Contents

1. [User Profile (Own Account)](#1-user-profile-own-account)
2. [User CRUD (Admin Only)](#2-user-crud-admin-only)
3. [User Status Management](#3-user-status-management)
4. [Password & PIN Management](#4-password--pin-management)
5. [Store Assignment](#5-store-assignment)
6. [Permissions Management](#6-permissions-management)
7. [Owner Protection](#7-owner-protection)
8. [Role Default Permissions](#8-role-default-permissions)

---

## Endpoints Overview

### User Profile (Own Account)
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/profile` | JWT | Get own profile with permissions |
| PUT/PATCH | `/tenant/profile` | JWT | Update own profile |
| POST | `/tenant/profile/change-password` | JWT | Change own password |
| POST | `/tenant/profile/set-pin` | JWT | Set own PIN code |

### User Management (Admin Only)
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/users` | JWT + Admin | List users (tenant) |
| POST | `/tenant/users` | JWT + Admin | Add user (tenant) |
| GET | `/tenant/users/{id}` | JWT + Admin | Get user details |
| PUT/PATCH | `/tenant/users/{id}` | JWT + Admin | Update user |
| DELETE | `/tenant/users/{id}` | JWT + Admin | Delete user |

### User Status Management (Admin Only)
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/tenant/users/{id}/suspend` | JWT + Admin | Suspend user |
| POST | `/tenant/users/{id}/block` | JWT + Admin | Block user |
| POST | `/tenant/users/{id}/activate` | JWT + Admin | Activate user |

### Password & PIN Management (Admin Only)
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/tenant/users/{id}/reset-password` | JWT + Admin | Reset user password |
| POST | `/tenant/users/{id}/set-pin` | JWT + Admin | Set user PIN code |
| POST | `/tenant/users/{id}/reset-pin` | JWT + Admin | Reset user PIN code |

### Store Assignment (Admin Only)
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/tenant/users/{id}/assign-store` | JWT + Admin | Assign user to store |

### Permissions Management (Admin Only)
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/users/permissions/available` | JWT + Admin | List all available permissions |
| GET | `/tenant/users/{id}/permissions` | JWT + Admin | Get user's permissions |
| POST | `/tenant/users/{id}/permissions/grant` | JWT + Admin | Grant permissions to user |
| POST | `/tenant/users/{id}/permissions/revoke` | JWT + Admin | Revoke permissions from user |
| PUT | `/tenant/users/{id}/permissions` | JWT + Admin | Set exact permissions (replace all) |
| POST | `/tenant/users/{id}/permissions/reset-to-default` | JWT + Admin | Reset to role default permissions |

---

## 1. User Profile (Own Account)

These endpoints allow any authenticated user to manage their own profile.

### 1.1 Get Own Profile

**Endpoint:** `GET /api/tenant/profile`  
**Auth:** JWT

**Success Response (200):**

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
  "has_pin": false,
  "is_owner": true,
  "last_login_at": "2026-01-29T12:00:00.000000Z",
  "created_at": "2026-01-29T10:00:00.000000Z",
  "tenant": {
    "id": "uuid",
    "business_name": "My Shop Ltd",
    "subscription_tier": "FREE"
  },
  "store": null,
  "permissions": [
    {
      "key": "sales.view",
      "label": "View Sales",
      "description": "View sales transactions and history",
      "module": "sales",
      "granted_at": "2026-01-29T14:00:00.000000Z",
      "granted_by": null
    }
  ]
}
```

---

### 1.2 Update Own Profile

**Endpoint:** `PUT /api/tenant/profile` or `PATCH /api/tenant/profile`  
**Auth:** JWT

**Request Body (all optional):**

| Field | Type | Description |
|-------|------|-------------|
| name | string | Full name (max 255) |
| phone_number | string | Phone number (max 20) |
| username | string | Unique username (max 255) |

**Example:**

```json
{
  "name": "John Admin Updated",
  "phone_number": "+255712345678"
}
```

**Success Response (200):**

```json
{
  "message": "Profile updated successfully.",
  "user": { ... }
}
```

---

### 1.3 Change Own Password

**Endpoint:** `POST /api/tenant/profile/change-password`  
**Auth:** JWT

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| current_password | string | Yes | Current password for verification |
| password | string | Yes | New password (min 8) |
| password_confirmation | string | Yes | Must match password |

**Example:**

```json
{
  "current_password": "OldPassword123",
  "password": "NewSecure456",
  "password_confirmation": "NewSecure456"
}
```

**Success Response (200):**

```json
{
  "message": "Password changed successfully."
}
```

**Error (422):** "Current password is incorrect."

---

### 1.4 Set Own PIN Code

**Endpoint:** `POST /api/tenant/profile/set-pin`  
**Auth:** JWT

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| current_password | string | Yes | Password for verification |
| pin_code | string | Yes | Exactly 4 digits |

**Example:**

```json
{
  "current_password": "MyPassword123",
  "pin_code": "1234"
}
```

**Success Response (200):**

```json
{
  "message": "PIN code set successfully."
}
```

---

## 2. User CRUD (Admin Only)

All user endpoints require **JWT** and **role = admin**. Users are scoped to the authenticated user's tenant.

### 2.1 List Users

**Endpoint:** `GET /api/tenant/users`  
**Auth:** JWT + Admin

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| role | string | Filter: `admin`, `staff`, `cashier`, `manager` |
| is_active | boolean | Filter by active flag |
| status | string | Filter: `active`, `suspended`, `blocked` |
| store_id | integer | Filter by store |
| search | string | Search by name, email, username, phone |
| per_page | integer | Pagination size (1–100, default 15) |

**Success Response (200):**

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
      "last_login_at": "2026-01-29T12:00:00.000000Z",
      "created_at": "2026-01-29T10:00:00.000000Z",
      "store": null
    }
  ],
  "current_page": 1,
  "last_page": 1,
  "per_page": 15,
  "total": 1
}
```

---

### 2.2 Add User

**Endpoint:** `POST /api/tenant/users`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| name | string | Yes | Full name (max 255) |
| email | string | Yes | Unique email (max 255) |
| password | string | Yes | Min 8 characters |
| password_confirmation | string | Yes | Must match password |
| role | string | Yes | `admin`, `staff`, `cashier`, `manager` |
| phone_number | string | No | Max 20 |
| username | string | No | Unique (max 255) |
| store_id | integer | No | Store to assign user to |
| pin_code | string | No | 4-digit PIN for POS login |
| permissions | array | No | Specific permission keys to grant |
| grant_default_permissions | boolean | No | If true (default), grants role defaults |

**Example with custom permissions:**

```json
{
  "name": "Senior Cashier",
  "email": "senior.cashier@example.com",
  "password": "SecurePass123",
  "password_confirmation": "SecurePass123",
  "role": "cashier",
  "store_id": 1,
  "pin_code": "5678",
  "permissions": [
    "sales.view",
    "sales.create",
    "sales.discount",
    "inventory.view",
    "customers.view",
    "customers.create",
    "cash.view",
    "cash.manage"
  ]
}
```

**Success Response (201):**

```json
{
  "message": "User created successfully.",
  "user": {
    "id": 3,
    "tenant_id": "uuid",
    "store_id": 1,
    "name": "Senior Cashier",
    "email": "senior.cashier@example.com",
    "role": "cashier",
    "is_active": true,
    "status": "active",
    "has_pin": true,
    "is_owner": false,
    "store": {
      "id": 1,
      "name": "Main Store"
    },
    "permissions": ["sales.view", "sales.create", ...]
  }
}
```

---

### 2.3 Get User

**Endpoint:** `GET /api/tenant/users/{id}`  
**Auth:** JWT + Admin

Returns user details with permissions. Returns 404 if user is not in the same tenant.

**Success Response (200):**

```json
{
  "id": 2,
  "tenant_id": "uuid",
  "store_id": 1,
  "name": "Jane Cashier",
  "email": "jane@example.com",
  "username": null,
  "phone_number": "+255787654321",
  "full_name": null,
  "role": "cashier",
  "is_active": true,
  "status": "active",
  "has_pin": true,
  "is_owner": false,
  "last_login_at": "2026-01-29T14:00:00.000000Z",
  "created_at": "2026-01-29T12:00:00.000000Z",
  "updated_at": "2026-01-29T14:00:00.000000Z",
  "tenant": { ... },
  "store": { "id": 1, "name": "Main Store" },
  "permissions": [ ... ]
}
```

---

### 2.4 Update User

**Endpoint:** `PUT /api/tenant/users/{id}` or `PATCH /api/tenant/users/{id}`  
**Auth:** JWT + Admin

**Request Body (all optional):**

| Field | Type | Description |
|-------|------|-------------|
| name | string | Max 255 |
| email | string | Unique, max 255 |
| role | string | `admin`, `staff`, `cashier`, `manager` (not for self) |
| phone_number | string | Max 20 |
| username | string | Unique, max 255 |
| store_id | integer | Store to assign |

**Success Response (200):**

```json
{
  "message": "User updated successfully.",
  "user": { ... }
}
```

**Restrictions:**
- Cannot change your own role
- Cannot change owner's role (must remain admin)
- Cannot modify owner account unless you are the owner

---

### 2.5 Delete User

Soft deletes a user by blocking them, anonymizing their email, and revoking all permissions.

**Endpoint:** `DELETE /api/tenant/users/{id}`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "message": "User deleted successfully."
}
```

**Errors:**
- **403**: "The owner account cannot be deleted."
- **422**: "You cannot delete yourself."

---

## 3. User Status Management

### 3.1 Suspend User

Suspends a user, setting status to "suspended" and is_active to false.

**Endpoint:** `POST /api/tenant/users/{id}/suspend`  
**Auth:** JWT + Admin

**Request Body (optional):**

| Field | Type | Description |
|-------|------|-------------|
| reason | string | Reason for suspension (max 500) |

**Success Response (200):**

```json
{
  "message": "User suspended successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "email": "jane@example.com",
    "status": "suspended",
    "is_active": false
  }
}
```

---

### 3.2 Block User

Blocks a user (more severe than suspension).

**Endpoint:** `POST /api/tenant/users/{id}/block`  
**Auth:** JWT + Admin

**Request Body (optional):**

| Field | Type | Description |
|-------|------|-------------|
| reason | string | Reason for blocking (max 500) |

**Success Response (200):**

```json
{
  "message": "User blocked successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "email": "jane@example.com",
    "status": "blocked",
    "is_active": false
  }
}
```

---

### 3.3 Activate User

Activates a user, setting status to "active" and is_active to true.

**Endpoint:** `POST /api/tenant/users/{id}/activate`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "message": "User activated successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "email": "jane@example.com",
    "status": "active",
    "is_active": true
  }
}
```

---

## 4. Password & PIN Management

### 4.1 Reset User Password (Admin)

Admin action to reset a user's password.

**Endpoint:** `POST /api/tenant/users/{id}/reset-password`  
**Auth:** JWT + Admin  
**Note:** Only the owner can reset another admin's password.

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| password | string | Conditional | New password (min 8) |
| password_confirmation | string | With password | Must match |
| generate_temporary | boolean | Conditional | Generate random 12-char password |

**Example (generate temporary):**

```json
{
  "generate_temporary": true
}
```

**Success Response (200):**

```json
{
  "message": "Password reset successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "email": "jane@example.com"
  },
  "temporary_password": "aB3dEf7hIjKl",
  "note": "Please share this temporary password securely. The user should change it immediately after logging in."
}
```

---

### 4.2 Set User PIN Code

**Endpoint:** `POST /api/tenant/users/{id}/set-pin`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| pin_code | string | Yes | Exactly 4 digits |

**Success Response (200):**

```json
{
  "message": "PIN code set successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "has_pin": true
  }
}
```

---

### 4.3 Reset User PIN Code

Remove a user's PIN code.

**Endpoint:** `POST /api/tenant/users/{id}/reset-pin`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "message": "PIN code reset successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "has_pin": false
  }
}
```

---

## 5. Store Assignment

### 5.1 Assign User to Store

**Endpoint:** `POST /api/tenant/users/{id}/assign-store`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| store_id | integer | No | Store ID to assign (null to remove) |

**Success Response (200):**

```json
{
  "message": "User assigned to store successfully.",
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "store_id": 1,
    "store": {
      "id": 1,
      "name": "Main Store"
    }
  }
}
```

---

## 6. Permissions Management

### 6.1 Available Permissions

Get all available permissions grouped by module.

**Endpoint:** `GET /api/tenant/users/permissions/available`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "permissions_by_module": {
    "sales": {
      "name": "Sales",
      "permissions": {
        "sales.view": {
          "key": "sales.view",
          "label": "View Sales",
          "description": "View sales transactions and history"
        },
        "sales.create": { ... },
        "sales.void": { ... },
        "sales.refund": { ... },
        "sales.discount": { ... },
        "sales.price_override": { ... }
      }
    },
    "inventory": { ... },
    "products": { ... },
    "customers": { ... },
    "reports": { ... },
    "expenses": { ... },
    "purchases": { ... },
    "suppliers": { ... },
    "cash": { ... },
    "settings": { ... },
    "users": { ... }
  },
  "modules": {
    "sales": "Sales",
    "inventory": "Inventory",
    "products": "Products",
    "customers": "Customers",
    "reports": "Reports",
    "expenses": "Expenses",
    "purchases": "Purchases",
    "suppliers": "Suppliers",
    "cash": "Cash Management",
    "settings": "Settings",
    "users": "Users"
  },
  "role_defaults": {
    "admin": "*",
    "manager": ["sales.view", "sales.create", ...],
    "cashier": ["sales.view", "sales.create", ...],
    "staff": ["sales.view", "inventory.view", ...]
  }
}
```

---

### 6.2 Get User Permissions

**Endpoint:** `GET /api/tenant/users/{id}/permissions`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "user": {
    "id": 2,
    "name": "Jane Cashier",
    "role": "cashier"
  },
  "permissions": [
    {
      "key": "sales.view",
      "label": "View Sales",
      "description": "View sales transactions and history",
      "module": "sales",
      "granted_at": "2026-01-29T14:00:00.000000Z",
      "granted_by": 1
    }
  ],
  "total_count": 7
}
```

---

### 6.3 Grant Permissions

**Endpoint:** `POST /api/tenant/users/{id}/permissions/grant`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| permissions | array | Yes | Permission keys to grant |

**Example:**

```json
{
  "permissions": ["sales.void", "sales.refund", "sales.discount"]
}
```

**Success Response (200):**

```json
{
  "message": "Permissions granted successfully.",
  "granted": ["sales.void", "sales.refund", "sales.discount"],
  "already_had": []
}
```

---

### 6.4 Revoke Permissions

**Endpoint:** `POST /api/tenant/users/{id}/permissions/revoke`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| permissions | array | Yes | Permission keys to revoke |

**Success Response (200):**

```json
{
  "message": "Permissions revoked successfully.",
  "revoked": ["sales.void", "sales.refund"],
  "not_found": []
}
```

---

### 6.5 Set Permissions (Replace All)

**Endpoint:** `PUT /api/tenant/users/{id}/permissions`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| permissions | array | Yes | Complete list of permission keys |

**Success Response (200):**

```json
{
  "message": "Permissions set successfully.",
  "permissions": ["sales.view", "sales.create", "inventory.view", "products.view"]
}
```

---

### 6.6 Reset Permissions to Role Defaults

**Endpoint:** `POST /api/tenant/users/{id}/permissions/reset-to-default`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "message": "Permissions reset to role defaults.",
  "role": "cashier",
  "permissions": ["sales.view", "sales.create", "inventory.view", ...]
}
```

---

## 7. Owner Protection

The **owner** is the first admin user created for a tenant (typically during business registration). The owner has special protections:

| Action | Result |
|--------|--------|
| Suspend owner | `403 Forbidden` |
| Block owner | `403 Forbidden` |
| Delete owner | `403 Forbidden` |
| Change owner's role | `422 Unprocessable Entity` |
| Reset another admin's password (non-owner) | `403 Forbidden` |

These protections ensure the business always has at least one active admin with full access.

---

## 8. Role Default Permissions

When creating a user without specifying custom permissions, these defaults are applied:

### Admin
All permissions (full access)

### Manager
| Module | Permissions |
|--------|-------------|
| Sales | view, create, void, refund, discount |
| Inventory | view, adjust, transfer, receive |
| Products | view, create, edit |
| Customers | view, create, edit, credit |
| Reports | view, export |
| Expenses | view, create, approve |
| Purchases | view, create |
| Suppliers | view |
| Cash | view, manage, close_day |

### Cashier
| Module | Permissions |
|--------|-------------|
| Sales | view, create |
| Inventory | view |
| Products | view |
| Customers | view, create |
| Cash | view |

### Staff
| Module | Permissions |
|--------|-------------|
| Sales | view |
| Inventory | view |
| Products | view |
| Customers | view |

---

## Permission Keys Reference

| Module | Permission Key | Description |
|--------|---------------|-------------|
| **Sales** | `sales.view` | View sales transactions |
| | `sales.create` | Process new sales |
| | `sales.void` | Cancel/void sales |
| | `sales.refund` | Process refunds |
| | `sales.discount` | Apply discounts |
| | `sales.price_override` | Override item prices |
| **Inventory** | `inventory.view` | View stock levels |
| | `inventory.adjust` | Adjust stock manually |
| | `inventory.transfer` | Transfer between stores |
| | `inventory.receive` | Receive from purchase orders |
| **Products** | `products.view` | View product catalog |
| | `products.create` | Add new products |
| | `products.edit` | Modify products |
| | `products.delete` | Delete products |
| **Customers** | `customers.view` | View customer info |
| | `customers.create` | Add customers |
| | `customers.edit` | Edit customers |
| | `customers.credit` | Manage credit/pay-later |
| **Reports** | `reports.view` | View reports |
| | `reports.export` | Export to PDF/Excel |
| | `reports.financial` | View financial reports |
| **Expenses** | `expenses.view` | View expenses |
| | `expenses.create` | Record expenses |
| | `expenses.approve` | Approve expense requests |
| **Purchases** | `purchases.view` | View purchase orders |
| | `purchases.create` | Create purchase orders |
| | `purchases.approve` | Approve purchase orders |
| **Suppliers** | `suppliers.view` | View suppliers |
| | `suppliers.manage` | Add/edit suppliers |
| **Cash** | `cash.view` | View cash drawer |
| | `cash.manage` | Cash in/out, petty cash |
| | `cash.close_day` | Close daily/shift register |
| **Settings** | `settings.view` | View system settings |
| | `settings.manage` | Modify settings |
| **Users** | `users.view` | View user list |
| | `users.manage` | Add/edit/suspend users |
