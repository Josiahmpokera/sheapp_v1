# Multi-Shop Management API

Comprehensive API for managing multiple stores/shops within a single tenant, including central dashboard analytics, inter-shop inventory transfers, shop-level permissions, and unified customer management.

**Base path:** `/api/tenant`

---

## Table of Contents

1. [Central Dashboard](#1-central-dashboard)
2. [Store Management](#2-store-management)
3. [Shop-Level Permissions](#3-shop-level-permissions)
4. [Inter-Shop Inventory Transfer](#4-inter-shop-inventory-transfer)
5. [Unified Customer Database](#5-unified-customer-database)

---

## Feature Overview

| Feature | Description | Business Value |
|---------|-------------|----------------|
| Central Dashboard | View all sales, inventory, staff performance across stores | One-pane control for chains |
| Shop-Level Permissions | Control who sees what per location | Better than generic roles |
| Inter-Shop Stock Transfer | Move stock electronically between stores | Saves manual tracking |
| Unified Customer Database | One customer profile across all stores | Powerful for loyalty & analysis |

---

## Endpoints Overview

### Central Dashboard
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/dashboard/overview` | JWT | Overall metrics for all stores |
| GET | `/tenant/dashboard/sales-by-store` | JWT | Sales comparison across stores |
| GET | `/tenant/dashboard/inventory-by-store` | JWT | Inventory status per store |
| GET | `/tenant/dashboard/staff-performance` | JWT | Staff sales performance |
| GET | `/tenant/dashboard/top-products` | JWT | Best selling products |
| GET | `/tenant/dashboard/sales-trends` | JWT | Sales trends over time |
| GET | `/tenant/dashboard/store-comparison` | JWT | Full store comparison |
| GET | `/tenant/dashboard/realtime` | JWT | Real-time activity feed |

### Store Management
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/stores` | JWT + Admin | List all stores |
| POST | `/tenant/stores` | JWT + Admin | Create new store |
| GET | `/tenant/stores/{id}` | JWT + Admin | Get store details |
| PUT | `/tenant/stores/{id}` | JWT + Admin | Update store |
| POST | `/tenant/stores/{id}/set-primary` | JWT + Admin | Set as primary store |
| POST | `/tenant/stores/{id}/activate` | JWT + Admin | Activate store |
| POST | `/tenant/stores/{id}/deactivate` | JWT + Admin | Deactivate store |
| GET | `/tenant/stores/my-stores` | JWT | Get user's accessible stores |
| GET | `/tenant/stores/access-levels` | JWT | Get access level definitions |

### Shop-Level Permissions
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/stores/{id}/users` | JWT + Admin | Get users with store access |
| POST | `/tenant/stores/{id}/access` | JWT + Admin | Grant store access to user |
| PUT | `/tenant/stores/{id}/access/{user}` | JWT + Admin | Update user's store access |
| DELETE | `/tenant/stores/{id}/access/{user}` | JWT + Admin | Revoke store access |

### Inventory Transfers
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/transfers` | JWT | List transfers |
| POST | `/tenant/transfers` | JWT | Create transfer request |
| GET | `/tenant/transfers/{id}` | JWT | Get transfer details |
| POST | `/tenant/transfers/{id}/approve` | JWT | Approve transfer |
| POST | `/tenant/transfers/{id}/reject` | JWT | Reject transfer |
| POST | `/tenant/transfers/{id}/ship` | JWT | Mark as shipped |
| POST | `/tenant/transfers/{id}/receive` | JWT | Receive transfer |
| POST | `/tenant/transfers/{id}/cancel` | JWT | Cancel transfer |
| GET | `/tenant/transfers/statistics` | JWT | Transfer statistics |
| POST | `/tenant/transfers/check-availability` | JWT | Check stock availability |

### Customer Management
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tenant/customers` | JWT | List customers |
| POST | `/tenant/customers` | JWT | Create customer |
| GET | `/tenant/customers/{id}` | JWT | Get customer with analytics |
| PUT | `/tenant/customers/{id}` | JWT | Update customer |
| GET | `/tenant/customers/{id}/purchase-history` | JWT | Purchase history across stores |
| POST | `/tenant/customers/{id}/credit-limit` | JWT | Update credit limit |
| POST | `/tenant/customers/{id}/loyalty/add` | JWT | Add loyalty points |
| POST | `/tenant/customers/{id}/loyalty/redeem` | JWT | Redeem loyalty points |
| GET | `/tenant/customers/statistics` | JWT | Customer statistics |
| GET | `/tenant/customers/with-credit` | JWT | Customers with outstanding credit |
| GET | `/tenant/customers/loyalty-tiers` | JWT | Loyalty tier definitions |
| POST | `/tenant/customers/find-by-phone` | JWT | Find customer by phone |

---

## 1. Central Dashboard

The central dashboard provides a unified view of all stores' performance.

### 1.1 Overview

Get high-level metrics across all accessible stores.

**Endpoint:** `GET /api/tenant/dashboard/overview`  
**Auth:** JWT

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| date_from | date | Start date (default: start of month) |
| date_to | date | End date (default: today) |

**Success Response (200):**

```json
{
  "period": {
    "from": "2026-01-01",
    "to": "2026-01-29"
  },
  "stores_count": 5,
  "sales": {
    "total_transactions": 1250,
    "total_revenue": 15750000.00,
    "total_discounts": 125000.00,
    "total_tax": 2835000.00,
    "average_transaction": 12600.00
  },
  "inventory": {
    "total_value": 45000000.00,
    "low_stock_items": 23,
    "out_of_stock_items": 5
  },
  "transfers": {
    "pending_count": 3
  },
  "customers": {
    "active_in_period": 456
  }
}
```

---

### 1.2 Sales by Store

Compare sales performance across all stores.

**Endpoint:** `GET /api/tenant/dashboard/sales-by-store`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "period": { "from": "2026-01-01", "to": "2026-01-29" },
  "stores": [
    {
      "store": {
        "id": "uuid",
        "store_name": "Main Store",
        "store_code": "STORE-001",
        "is_primary": true
      },
      "transaction_count": 450,
      "total_revenue": 5600000.00,
      "total_discounts": 45000.00,
      "avg_transaction": 12444.44
    },
    {
      "store": {
        "id": "uuid",
        "store_name": "Branch Store",
        "store_code": "STORE-002",
        "is_primary": false
      },
      "transaction_count": 320,
      "total_revenue": 3200000.00,
      "total_discounts": 28000.00,
      "avg_transaction": 10000.00
    }
  ],
  "totals": {
    "total_transactions": 770,
    "total_revenue": 8800000.00,
    "total_discounts": 73000.00
  }
}
```

---

### 1.3 Store Comparison

Full comparison of all stores including sales, inventory, expenses, and profit.

**Endpoint:** `GET /api/tenant/dashboard/store-comparison`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "period": { "from": "2026-01-01", "to": "2026-01-29" },
  "stores": [
    {
      "store": {
        "id": "uuid",
        "store_name": "Main Store",
        "store_code": "STORE-001",
        "is_primary": true,
        "region": "Dar es Salaam"
      },
      "sales": {
        "transactions": 450,
        "revenue": 5600000.00
      },
      "inventory": {
        "value": 15000000.00,
        "low_stock_count": 8
      },
      "expenses": 1200000.00,
      "profit": 4400000.00,
      "staff_count": 12
    }
  ],
  "summary": {
    "total_revenue": 8800000.00,
    "total_expenses": 2500000.00,
    "total_profit": 6300000.00,
    "total_transactions": 770
  }
}
```

---

### 1.4 Real-time Activity

Get live activity feed across all stores.

**Endpoint:** `GET /api/tenant/dashboard/realtime`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "today": {
    "total_transactions": 45,
    "total_revenue": 560000.00,
    "by_store": [
      { "store_name": "Main Store", "transactions": 28, "revenue": 350000.00 },
      { "store_name": "Branch Store", "transactions": 17, "revenue": 210000.00 }
    ]
  },
  "recent_transactions": [
    {
      "id": "uuid",
      "sale_number": "INV-20260129-0045",
      "store_name": "Main Store",
      "total_amount": 25000.00,
      "time": "2026-01-29T14:30:00.000000Z"
    }
  ],
  "pending_transfers": [
    {
      "id": "uuid",
      "transfer_number": "TRF-20260129-0001",
      "from_store": "Main Store",
      "to_store": "Branch Store",
      "status": "in_transit"
    }
  ]
}
```

---

## 2. Store Management

### 2.1 List Stores

**Endpoint:** `GET /api/tenant/stores`  
**Auth:** JWT + Admin

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| is_active | boolean | Filter by active status |
| search | string | Search by name, code, or address |
| region | string | Filter by region |
| per_page | integer | Items per page (1-100, default 15) |

**Success Response (200):**

```json
{
  "data": [
    {
      "id": "uuid",
      "tenant_id": "uuid",
      "store_name": "Main Store",
      "store_code": "STORE-001",
      "address": "123 Main Street, Dar es Salaam",
      "region": "Dar es Salaam",
      "district": "Ilala",
      "phone_number": "+255712345678",
      "is_primary": true,
      "is_active": true,
      "sales_count": 1250,
      "inventories_count": 450,
      "users_count": 12
    }
  ],
  "current_page": 1,
  "total": 5
}
```

---

### 2.2 Create Store

**Endpoint:** `POST /api/tenant/stores`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| store_name | string | Yes | Store name (max 255) |
| store_code | string | No | Unique code (auto-generated if empty) |
| address | string | No | Full address |
| region | string | No | Region/State |
| district | string | No | District |
| phone_number | string | No | Contact phone |
| gps_latitude | decimal | No | GPS latitude (-90 to 90) |
| gps_longitude | decimal | No | GPS longitude (-180 to 180) |
| is_primary | boolean | No | Set as primary store |

**Example:**

```json
{
  "store_name": "Downtown Branch",
  "address": "456 Commerce Street, Arusha",
  "region": "Arusha",
  "district": "Arusha City",
  "phone_number": "+255723456789"
}
```

**Success Response (201):**

```json
{
  "message": "Store created successfully.",
  "store": {
    "id": "uuid",
    "store_name": "Downtown Branch",
    "store_code": "STORE-003",
    "is_primary": false,
    "is_active": true
  }
}
```

---

### 2.3 Get User's Accessible Stores

Get list of stores the current user can access (based on permissions).

**Endpoint:** `GET /api/tenant/stores/my-stores`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "stores": [
    {
      "id": "uuid",
      "store_name": "Main Store",
      "store_code": "STORE-001",
      "address": "123 Main Street",
      "is_primary": true,
      "is_active": true,
      "access_level": "full_access",
      "is_my_primary": true
    },
    {
      "id": "uuid",
      "store_name": "Branch Store",
      "store_code": "STORE-002",
      "address": "456 Branch Road",
      "is_primary": false,
      "is_active": true,
      "access_level": "operate",
      "is_my_primary": false
    }
  ],
  "total_count": 2
}
```

---

## 3. Shop-Level Permissions

Control user access to specific stores with different permission levels.

### 3.1 Access Levels

**Endpoint:** `GET /api/tenant/stores/access-levels`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "access_levels": {
    "view_only": {
      "label": "View Only",
      "description": "Can only view store data (dashboard, reports)"
    },
    "operate": {
      "label": "Operate",
      "description": "Can process sales, view inventory"
    },
    "manage": {
      "label": "Manage",
      "description": "Can manage inventory, staff, view reports"
    },
    "full_access": {
      "label": "Full Access",
      "description": "All permissions including settings"
    }
  }
}
```

### Access Level Permissions

| Level | Permissions |
|-------|-------------|
| **view_only** | dashboard.view, reports.view, inventory.view, sales.view |
| **operate** | + sales.create, customers.view, customers.create, cash.view |
| **manage** | + inventory.adjust, inventory.transfer, sales.void, sales.refund, sales.discount, products.view/create/edit, expenses.view/create, cash.manage, staff.view |
| **full_access** | All permissions (wildcard) |

---

### 3.2 Get Store Users

Get all users with access to a specific store.

**Endpoint:** `GET /api/tenant/stores/{store_id}/users`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "store": {
    "id": "uuid",
    "store_name": "Main Store"
  },
  "explicit_access": [
    {
      "user_id": 5,
      "name": "Jane Cashier",
      "email": "jane@example.com",
      "role": "cashier",
      "access_level": "operate",
      "is_primary": true,
      "valid_until": null,
      "is_active": true
    }
  ],
  "admins_with_implicit_access": [
    {
      "user_id": 1,
      "name": "John Admin",
      "email": "admin@example.com",
      "role": "admin",
      "access_level": "full_access",
      "note": "Admins have implicit full access to all stores"
    }
  ]
}
```

---

### 3.3 Grant Store Access

Grant a user access to a store.

**Endpoint:** `POST /api/tenant/stores/{store_id}/access`  
**Auth:** JWT + Admin

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| user_id | integer | Yes | User to grant access |
| access_level | string | Yes | view_only, operate, manage, full_access |
| is_primary | boolean | No | Set as user's primary store |
| valid_from | date | No | Access start date |
| valid_until | date | No | Access expiry date |
| permissions_override | object | No | Grant/revoke specific permissions |

**Example:**

```json
{
  "user_id": 5,
  "access_level": "operate",
  "is_primary": true,
  "valid_until": "2026-12-31",
  "permissions_override": {
    "grant": ["sales.discount"],
    "revoke": []
  }
}
```

**Success Response (200):**

```json
{
  "message": "Store access granted successfully.",
  "access": {
    "user_id": 5,
    "store_id": "uuid",
    "access_level": "operate",
    "is_primary": true,
    "valid_from": null,
    "valid_until": "2026-12-31",
    "effective_permissions": [
      "dashboard.view", "reports.view", "inventory.view", "sales.view",
      "sales.create", "sales.discount", "customers.view", "customers.create", "cash.view"
    ]
  }
}
```

---

### 3.4 Update Store Access

**Endpoint:** `PUT /api/tenant/stores/{store_id}/access/{user_id}`  
**Auth:** JWT + Admin

**Request Body (all optional):**

| Field | Type | Description |
|-------|------|-------------|
| access_level | string | New access level |
| is_primary | boolean | Primary store flag |
| valid_from | date | Access start date |
| valid_until | date | Access expiry date |
| is_active | boolean | Enable/disable access |

---

### 3.5 Revoke Store Access

**Endpoint:** `DELETE /api/tenant/stores/{store_id}/access/{user_id}`  
**Auth:** JWT + Admin

**Success Response (200):**

```json
{
  "message": "Store access revoked successfully."
}
```

---

## 4. Inter-Shop Inventory Transfer

Electronic stock movement between stores with approval workflow.

### Transfer Workflow

```
[PENDING] → [APPROVED] → [IN_TRANSIT] → [RECEIVED/PARTIAL]
    ↓           ↓
[REJECTED]  [CANCELLED]
```

### 4.1 Create Transfer Request

**Endpoint:** `POST /api/tenant/transfers`  
**Auth:** JWT (with inventory.transfer permission)

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| from_store_id | uuid | Yes | Source store |
| to_store_id | uuid | Yes | Destination store |
| notes | string | No | Transfer notes |
| items | array | Yes | Items to transfer |
| items.*.product_id | uuid | Yes | Product ID |
| items.*.quantity_requested | decimal | Yes | Quantity to transfer |
| items.*.notes | string | No | Item-level notes |

**Example:**

```json
{
  "from_store_id": "uuid-store-1",
  "to_store_id": "uuid-store-2",
  "notes": "Urgent stock replenishment",
  "items": [
    {
      "product_id": "uuid-product-1",
      "quantity_requested": 50,
      "notes": "High demand item"
    },
    {
      "product_id": "uuid-product-2",
      "quantity_requested": 25
    }
  ]
}
```

**Success Response (201):**

```json
{
  "message": "Transfer request created successfully.",
  "transfer": {
    "id": "uuid",
    "transfer_number": "TRF-20260129-0001",
    "from_store": {
      "id": "uuid",
      "store_name": "Main Store",
      "store_code": "STORE-001"
    },
    "to_store": {
      "id": "uuid",
      "store_name": "Branch Store",
      "store_code": "STORE-002"
    },
    "status": "pending",
    "requested_at": "2026-01-29T10:00:00.000000Z"
  }
}
```

---

### 4.2 List Transfers

**Endpoint:** `GET /api/tenant/transfers`  
**Auth:** JWT

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| from_store_id | uuid | Filter by source store |
| to_store_id | uuid | Filter by destination store |
| status | string | pending, approved, in_transit, received, partial, cancelled, rejected |
| date_from | date | Filter by request date from |
| date_to | date | Filter by request date to |
| per_page | integer | Items per page (1-100) |

---

### 4.3 Approve Transfer

**Endpoint:** `POST /api/tenant/transfers/{transfer_id}/approve`  
**Auth:** JWT (with inventory.transfer permission at source store)

**Success Response (200):**

```json
{
  "message": "Transfer approved successfully.",
  "transfer": {
    "id": "uuid",
    "transfer_number": "TRF-20260129-0001",
    "status": "approved",
    "approved_at": "2026-01-29T11:00:00.000000Z"
  }
}
```

---

### 4.4 Ship Transfer

Mark transfer as shipped and deduct inventory from source store.

**Endpoint:** `POST /api/tenant/transfers/{transfer_id}/ship`  
**Auth:** JWT

**Request Body (optional):**

| Field | Type | Description |
|-------|------|-------------|
| items | array | Override quantities sent |
| items.*.product_id | uuid | Product ID |
| items.*.quantity_sent | decimal | Actual quantity sent |

**Success Response (200):**

```json
{
  "message": "Transfer marked as shipped. Inventory deducted from source store.",
  "transfer": {
    "status": "in_transit"
  }
}
```

---

### 4.5 Receive Transfer

Receive transfer at destination and add inventory.

**Endpoint:** `POST /api/tenant/transfers/{transfer_id}/receive`  
**Auth:** JWT (with inventory.receive permission at destination store)

**Request Body (optional):**

| Field | Type | Description |
|-------|------|-------------|
| items | array | Record actual quantities received |
| items.*.product_id | uuid | Product ID |
| items.*.quantity_received | decimal | Actual quantity received |
| items.*.notes | string | Notes (e.g., damage) |

**Success Response (200):**

```json
{
  "message": "Transfer received successfully. Inventory added to destination store.",
  "transfer": {
    "status": "received",
    "received_at": "2026-01-29T15:00:00.000000Z"
  }
}
```

---

### 4.6 Check Stock Availability

Check if items are available for transfer before creating request.

**Endpoint:** `POST /api/tenant/transfers/check-availability`  
**Auth:** JWT

**Request Body:**

```json
{
  "from_store_id": "uuid",
  "items": [
    { "product_id": "uuid-1", "quantity": 50 },
    { "product_id": "uuid-2", "quantity": 100 }
  ]
}
```

**Success Response (200):**

```json
{
  "store": { "id": "uuid", "store_name": "Main Store" },
  "items": [
    {
      "product_id": "uuid-1",
      "product_name": "Product A",
      "requested": 50,
      "available": 75,
      "is_available": true,
      "shortage": 0
    },
    {
      "product_id": "uuid-2",
      "product_name": "Product B",
      "requested": 100,
      "available": 80,
      "is_available": false,
      "shortage": 20
    }
  ],
  "all_available": false
}
```

---

## 5. Unified Customer Database

Customers are managed at the tenant level and accessible across all stores.

### 5.1 Get Customer with Cross-Store Analytics

**Endpoint:** `GET /api/tenant/customers/{customer_id}`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "customer": {
    "id": "uuid",
    "phone_number": "+255712345678",
    "full_name": "John Customer",
    "email": "john@example.com",
    "customer_type": "retail",
    "credit_limit": 500000.00,
    "current_credit_balance": 50000.00,
    "available_credit": 450000.00,
    "loyalty_points": 1250,
    "loyalty_tier": "silver",
    "total_purchases": 2500000.00,
    "total_visits": 45,
    "first_purchase_date": "2025-06-15",
    "last_purchase_date": "2026-01-28",
    "credit_score": 85
  },
  "analytics": {
    "purchases_by_store": [
      {
        "store": { "id": "uuid", "store_name": "Main Store", "store_code": "STORE-001" },
        "transaction_count": 30,
        "total_spent": 1800000.00
      },
      {
        "store": { "id": "uuid", "store_name": "Branch Store", "store_code": "STORE-002" },
        "transaction_count": 15,
        "total_spent": 700000.00
      }
    ],
    "stores_visited": 2,
    "average_transaction_value": 55555.56
  },
  "recent_purchases": [
    {
      "id": "uuid",
      "sale_number": "INV-20260128-0045",
      "store_name": "Main Store",
      "total_amount": 75000.00,
      "date": "2026-01-28T14:30:00.000000Z"
    }
  ]
}
```

---

### 5.2 Purchase History Across Stores

**Endpoint:** `GET /api/tenant/customers/{customer_id}/purchase-history`  
**Auth:** JWT

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| store_id | uuid | Filter by specific store |
| date_from | date | Filter from date |
| date_to | date | Filter to date |
| per_page | integer | Items per page |

---

### 5.3 Customer Statistics

**Endpoint:** `GET /api/tenant/customers/statistics`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "total_customers": 1250,
  "active_customers": 1180,
  "by_type": {
    "retail": 1050,
    "wholesale": 150,
    "corporate": 50
  },
  "by_loyalty_tier": {
    "bronze": 800,
    "silver": 300,
    "gold": 120,
    "platinum": 30
  },
  "credit_summary": {
    "total_outstanding": 15000000.00,
    "total_credit_limit": 50000000.00,
    "customers_with_credit": 85
  },
  "loyalty_summary": {
    "total_points_in_system": 2500000,
    "average_points": 2000
  }
}
```

---

### 5.4 Loyalty Tiers

**Endpoint:** `GET /api/tenant/customers/loyalty-tiers`  
**Auth:** JWT

**Success Response (200):**

```json
{
  "tiers": {
    "bronze": {
      "min_points": 0,
      "benefits": ["Basic membership", "1% cashback"]
    },
    "silver": {
      "min_points": 500,
      "benefits": ["2% cashback", "Birthday bonus", "Early access to promotions"]
    },
    "gold": {
      "min_points": 2000,
      "benefits": ["3% cashback", "Birthday bonus", "Priority support", "Exclusive offers"]
    },
    "platinum": {
      "min_points": 5000,
      "benefits": ["5% cashback", "Birthday bonus", "VIP support", "Exclusive offers", "Free delivery"]
    }
  }
}
```

---

### 5.5 Find Customer by Phone

Quick lookup for POS terminal.

**Endpoint:** `POST /api/tenant/customers/find-by-phone`  
**Auth:** JWT

**Request Body:**

```json
{
  "phone_number": "+255712345678"
}
```

**Success Response (200):**

```json
{
  "found": true,
  "customer": {
    "id": "uuid",
    "phone_number": "+255712345678",
    "full_name": "John Customer",
    "loyalty_points": 1250,
    "loyalty_tier": "silver",
    "available_credit": 450000.00
  }
}
```

---

## Database Schema

### user_store_access Table

```sql
CREATE TABLE user_store_access (
    id UUID PRIMARY KEY,
    user_id BIGINT REFERENCES users(id) ON DELETE CASCADE,
    store_id UUID REFERENCES stores(id) ON DELETE CASCADE,
    access_level VARCHAR(50) DEFAULT 'operate',
    permissions_override JSON,
    is_primary BOOLEAN DEFAULT FALSE,
    valid_from TIMESTAMP,
    valid_until TIMESTAMP,
    granted_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(user_id, store_id)
);
```

---

## Migration Notes

The `user_store_access` table is a new addition. To apply:

```bash
php artisan migrate
```

This migration is safe and does not modify existing tables. It creates a new table for shop-level permissions that integrates with existing `users` and `stores` tables.

---

## Changelog

- **2026-01-29**: Initial Multi-Shop Management API release
  - Central dashboard with cross-store analytics
  - Shop-level permissions system
  - Inter-shop inventory transfer workflow
  - Unified customer database with cross-store purchase history
