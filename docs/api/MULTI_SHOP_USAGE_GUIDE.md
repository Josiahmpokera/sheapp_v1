# Multi-Shop Management - Usage Guide

A practical guide for using the Multi-Shop Management API with real-world examples, workflows, and best practices.

---

## Table of Contents

1. [Getting Started](#1-getting-started)
2. [Setting Up Your First Multi-Shop Environment](#2-setting-up-your-first-multi-shop-environment)
3. [Managing Store Access (Shop-Level Permissions)](#3-managing-store-access-shop-level-permissions)
4. [Inter-Shop Stock Transfers](#4-inter-shop-stock-transfers)
5. [Using the Central Dashboard](#5-using-the-central-dashboard)
6. [Managing Customers Across Stores](#6-managing-customers-across-stores)
7. [Common Workflows](#7-common-workflows)
8. [Best Practices](#8-best-practices)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Getting Started

### Prerequisites

Before using the Multi-Shop Management features, ensure you have:

1. **Admin Account**: You need an admin role to manage stores and permissions
2. **JWT Token**: Obtain your token via login

```bash
# Login to get your JWT token
curl -X POST https://your-domain.com/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "your-password"
  }'
```

**Response:**
```json
{
  "access_token": "eyJ0eXAiOiJKV1Q...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

### Using the Token

Include the token in all subsequent requests:

```bash
Authorization: Bearer eyJ0eXAiOiJKV1Q...
```

---

## 2. Setting Up Your First Multi-Shop Environment

### Step 1: Create Your Main Store (if not exists)

When you register a business, you may want to create your primary store:

```bash
curl -X POST https://your-domain.com/api/tenant/stores \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "store_name": "Main Store - Dar es Salaam",
    "address": "123 Samora Avenue, Dar es Salaam",
    "region": "Dar es Salaam",
    "district": "Ilala",
    "phone_number": "+255712345678",
    "is_primary": true
  }'
```

### Step 2: Create Additional Branches

```bash
# Create Branch 1
curl -X POST https://your-domain.com/api/tenant/stores \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "store_name": "Kariakoo Branch",
    "address": "45 Kariakoo Market, Dar es Salaam",
    "region": "Dar es Salaam",
    "district": "Ilala",
    "phone_number": "+255723456789"
  }'

# Create Branch 2
curl -X POST https://your-domain.com/api/tenant/stores \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "store_name": "Arusha Branch",
    "address": "78 Clock Tower Road, Arusha",
    "region": "Arusha",
    "district": "Arusha City",
    "phone_number": "+255734567890"
  }'
```

### Step 3: List All Your Stores

```bash
curl -X GET "https://your-domain.com/api/tenant/stores" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Response:**
```json
{
  "data": [
    {
      "id": "550e8400-e29b-41d4-a716-446655440001",
      "store_name": "Main Store - Dar es Salaam",
      "store_code": "STORE-001",
      "is_primary": true,
      "is_active": true,
      "sales_count": 0,
      "users_count": 1
    },
    {
      "id": "550e8400-e29b-41d4-a716-446655440002",
      "store_name": "Kariakoo Branch",
      "store_code": "STORE-002",
      "is_primary": false,
      "is_active": true
    },
    {
      "id": "550e8400-e29b-41d4-a716-446655440003",
      "store_name": "Arusha Branch",
      "store_code": "STORE-003",
      "is_primary": false,
      "is_active": true
    }
  ]
}
```

---

## 3. Managing Store Access (Shop-Level Permissions)

### Understanding Access Levels

| Level | Can Do | Best For |
|-------|--------|----------|
| `view_only` | View dashboard, reports, inventory | Supervisors, auditors |
| `operate` | + Process sales, manage customers | Cashiers |
| `manage` | + Manage inventory, staff, expenses | Store managers |
| `full_access` | Everything including settings | Regional managers |

### Step 1: Create a Staff Member

First, create a user (if not exists):

```bash
curl -X POST https://your-domain.com/api/tenant/users \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Jane Mwangi",
    "email": "jane.mwangi@example.com",
    "password": "SecurePass123",
    "password_confirmation": "SecurePass123",
    "role": "cashier",
    "phone_number": "+255745678901"
  }'
```

**Note the user ID from the response (e.g., `user_id: 5`)**

### Step 2: Grant Store Access

Give Jane access to the Kariakoo Branch as a cashier:

```bash
curl -X POST https://your-domain.com/api/tenant/stores/550e8400-e29b-41d4-a716-446655440002/access \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 5,
    "access_level": "operate",
    "is_primary": true
  }'
```

**Response:**
```json
{
  "message": "Store access granted successfully.",
  "access": {
    "user_id": 5,
    "store_id": "550e8400-e29b-41d4-a716-446655440002",
    "access_level": "operate",
    "is_primary": true,
    "effective_permissions": [
      "dashboard.view",
      "reports.view",
      "inventory.view",
      "sales.view",
      "sales.create",
      "customers.view",
      "customers.create",
      "cash.view"
    ]
  }
}
```

### Step 3: Grant Access with Custom Permissions

Give a senior cashier extra discount permission:

```bash
curl -X POST https://your-domain.com/api/tenant/stores/550e8400-e29b-41d4-a716-446655440002/access \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 6,
    "access_level": "operate",
    "permissions_override": {
      "grant": ["sales.discount", "sales.refund"],
      "revoke": []
    }
  }'
```

### Step 4: Grant Temporary Access

Give a relief staff temporary access for one month:

```bash
curl -X POST https://your-domain.com/api/tenant/stores/550e8400-e29b-41d4-a716-446655440003/access \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 7,
    "access_level": "operate",
    "valid_from": "2026-02-01",
    "valid_until": "2026-02-28"
  }'
```

### Step 5: View All Users with Store Access

```bash
curl -X GET https://your-domain.com/api/tenant/stores/550e8400-e29b-41d4-a716-446655440002/users \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Step 6: Update Access Level

Promote Jane to store manager:

```bash
curl -X PUT https://your-domain.com/api/tenant/stores/550e8400-e29b-41d4-a716-446655440002/access/5 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "access_level": "manage"
  }'
```

### Step 7: Revoke Access

Remove user access when they leave:

```bash
curl -X DELETE https://your-domain.com/api/tenant/stores/550e8400-e29b-41d4-a716-446655440002/access/5 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### User View: Check My Stores

Users can check which stores they have access to:

```bash
curl -X GET https://your-domain.com/api/tenant/stores/my-stores \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## 4. Inter-Shop Stock Transfers

### Workflow Overview

```
1. REQUEST → 2. APPROVE → 3. SHIP → 4. RECEIVE
```

### Step 1: Check Stock Availability

Before creating a transfer, check if items are available:

```bash
curl -X POST https://your-domain.com/api/tenant/transfers/check-availability \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "from_store_id": "550e8400-e29b-41d4-a716-446655440001",
    "items": [
      { "product_id": "prod-uuid-001", "quantity": 50 },
      { "product_id": "prod-uuid-002", "quantity": 100 }
    ]
  }'
```

**Response:**
```json
{
  "store": { "id": "...", "store_name": "Main Store" },
  "items": [
    {
      "product_id": "prod-uuid-001",
      "product_name": "Coca Cola 500ml",
      "requested": 50,
      "available": 200,
      "is_available": true,
      "shortage": 0
    },
    {
      "product_id": "prod-uuid-002",
      "product_name": "Fanta Orange 500ml",
      "requested": 100,
      "available": 80,
      "is_available": false,
      "shortage": 20
    }
  ],
  "all_available": false
}
```

### Step 2: Create Transfer Request

```bash
curl -X POST https://your-domain.com/api/tenant/transfers \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "from_store_id": "550e8400-e29b-41d4-a716-446655440001",
    "to_store_id": "550e8400-e29b-41d4-a716-446655440002",
    "notes": "Weekly stock replenishment for Kariakoo",
    "items": [
      {
        "product_id": "prod-uuid-001",
        "quantity_requested": 50,
        "notes": "High demand this week"
      },
      {
        "product_id": "prod-uuid-002",
        "quantity_requested": 80
      }
    ]
  }'
```

**Response:**
```json
{
  "message": "Transfer request created successfully.",
  "transfer": {
    "id": "transfer-uuid-001",
    "transfer_number": "TRF-20260129-0001",
    "from_store": { "store_name": "Main Store" },
    "to_store": { "store_name": "Kariakoo Branch" },
    "status": "pending",
    "requested_at": "2026-01-29T10:00:00.000000Z"
  }
}
```

### Step 3: Approve Transfer (Source Store Manager)

The source store manager approves the transfer:

```bash
curl -X POST https://your-domain.com/api/tenant/transfers/transfer-uuid-001/approve \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Step 4: Ship Transfer (Dispatch from Source)

When items are dispatched, mark as shipped. This deducts inventory:

```bash
curl -X POST https://your-domain.com/api/tenant/transfers/transfer-uuid-001/ship \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "items": [
      { "product_id": "prod-uuid-001", "quantity_sent": 50 },
      { "product_id": "prod-uuid-002", "quantity_sent": 75 }
    ]
  }'
```

**Note:** If `items` is not provided, all requested quantities are assumed sent.

### Step 5: Receive Transfer (Destination Store)

When items arrive, receive them. This adds to destination inventory:

```bash
curl -X POST https://your-domain.com/api/tenant/transfers/transfer-uuid-001/receive \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "items": [
      { "product_id": "prod-uuid-001", "quantity_received": 50 },
      { "product_id": "prod-uuid-002", "quantity_received": 73, "notes": "2 bottles damaged in transit" }
    ]
  }'
```

### Step 6: Track Transfer Status

```bash
curl -X GET https://your-domain.com/api/tenant/transfers/transfer-uuid-001 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Response:**
```json
{
  "id": "transfer-uuid-001",
  "transfer_number": "TRF-20260129-0001",
  "status": "received",
  "from_store": { "store_name": "Main Store" },
  "to_store": { "store_name": "Kariakoo Branch" },
  "requested_by": { "name": "John Admin" },
  "approved_by": { "name": "John Admin" },
  "received_by": { "name": "Jane Manager" },
  "items": [
    {
      "product": { "product_name": "Coca Cola 500ml" },
      "quantity_requested": 50,
      "quantity_sent": 50,
      "quantity_received": 50
    },
    {
      "product": { "product_name": "Fanta Orange 500ml" },
      "quantity_requested": 80,
      "quantity_sent": 75,
      "quantity_received": 73,
      "notes": "2 bottles damaged in transit"
    }
  ]
}
```

### Handling Rejected Transfers

```bash
curl -X POST https://your-domain.com/api/tenant/transfers/transfer-uuid-002/reject \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "reason": "Insufficient stock at source. Main store needs to maintain minimum levels."
  }'
```

### Cancelling a Pending Transfer

```bash
curl -X POST https://your-domain.com/api/tenant/transfers/transfer-uuid-003/cancel \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "reason": "Destination store no longer needs these items."
  }'
```

---

## 5. Using the Central Dashboard

### Get Overview of All Stores

```bash
curl -X GET "https://your-domain.com/api/tenant/dashboard/overview?date_from=2026-01-01&date_to=2026-01-31" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Response:**
```json
{
  "period": { "from": "2026-01-01", "to": "2026-01-31" },
  "stores_count": 3,
  "sales": {
    "total_transactions": 1250,
    "total_revenue": 15750000.00,
    "total_discounts": 125000.00,
    "average_transaction": 12600.00
  },
  "inventory": {
    "total_value": 45000000.00,
    "low_stock_items": 23,
    "out_of_stock_items": 5
  },
  "transfers": { "pending_count": 3 },
  "customers": { "active_in_period": 456 }
}
```

### Compare Sales Across Stores

```bash
curl -X GET "https://your-domain.com/api/tenant/dashboard/sales-by-store?date_from=2026-01-01&date_to=2026-01-31" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Use Case:** Identify best-performing stores and those needing attention.

### Check Inventory Status by Store

```bash
curl -X GET https://your-domain.com/api/tenant/dashboard/inventory-by-store \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Use Case:** Find stores with low stock to plan transfers.

### View Staff Performance

```bash
curl -X GET "https://your-domain.com/api/tenant/dashboard/staff-performance?date_from=2026-01-01&date_to=2026-01-31" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Use Case:** Identify top performers for recognition and those needing training.

### Get Real-Time Activity

```bash
curl -X GET https://your-domain.com/api/tenant/dashboard/realtime \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Use Case:** Monitor live activity across all stores from HQ.

### Full Store Comparison (Revenue, Expenses, Profit)

```bash
curl -X GET "https://your-domain.com/api/tenant/dashboard/store-comparison?date_from=2026-01-01&date_to=2026-01-31" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## 6. Managing Customers Across Stores

### The Unified Customer Database

Customers are shared across all stores. When a customer visits any store, their profile is the same.

### Step 1: Create a Customer (from any store)

```bash
curl -X POST https://your-domain.com/api/tenant/customers \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "phone_number": "+255756789012",
    "full_name": "Mary Kimaro",
    "email": "mary.kimaro@email.com",
    "customer_type": "retail",
    "credit_limit": 100000
  }'
```

### Step 2: Find Customer by Phone (for POS lookup)

```bash
curl -X POST https://your-domain.com/api/tenant/customers/find-by-phone \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "phone_number": "+255756789012"
  }'
```

**Response:**
```json
{
  "found": true,
  "customer": {
    "id": "cust-uuid-001",
    "phone_number": "+255756789012",
    "full_name": "Mary Kimaro",
    "loyalty_points": 250,
    "loyalty_tier": "bronze",
    "available_credit": 100000.00
  }
}
```

### Step 3: View Customer with Cross-Store Analytics

```bash
curl -X GET https://your-domain.com/api/tenant/customers/cust-uuid-001 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Response:**
```json
{
  "customer": {
    "full_name": "Mary Kimaro",
    "total_purchases": 450000.00,
    "total_visits": 15,
    "loyalty_tier": "bronze"
  },
  "analytics": {
    "purchases_by_store": [
      {
        "store": { "store_name": "Main Store" },
        "transaction_count": 10,
        "total_spent": 300000.00
      },
      {
        "store": { "store_name": "Kariakoo Branch" },
        "transaction_count": 5,
        "total_spent": 150000.00
      }
    ],
    "stores_visited": 2,
    "average_transaction_value": 30000.00
  }
}
```

### Step 4: View Purchase History Across All Stores

```bash
curl -X GET "https://your-domain.com/api/tenant/customers/cust-uuid-001/purchase-history?per_page=10" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Step 5: Filter Purchase History by Store

```bash
curl -X GET "https://your-domain.com/api/tenant/customers/cust-uuid-001/purchase-history?store_id=550e8400-e29b-41d4-a716-446655440001" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Step 6: Add Loyalty Points

```bash
curl -X POST https://your-domain.com/api/tenant/customers/cust-uuid-001/loyalty/add \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "points": 100,
    "reason": "Bonus for repeat customer"
  }'
```

### Step 7: Redeem Loyalty Points

```bash
curl -X POST https://your-domain.com/api/tenant/customers/cust-uuid-001/loyalty/redeem \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "points": 200,
    "reason": "Discount redemption"
  }'
```

### Step 8: Update Credit Limit

```bash
curl -X POST https://your-domain.com/api/tenant/customers/cust-uuid-001/credit-limit \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "credit_limit": 200000
  }'
```

### Step 9: View Customers with Outstanding Credit

```bash
curl -X GET "https://your-domain.com/api/tenant/customers/with-credit?min_balance=50000" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## 7. Common Workflows

### Workflow 1: Opening a New Branch

```bash
# 1. Create the store
POST /api/tenant/stores
{
  "store_name": "Mwanza Branch",
  "address": "123 Lake Street, Mwanza",
  "region": "Mwanza"
}

# 2. Create store manager
POST /api/tenant/users
{
  "name": "Store Manager Name",
  "email": "manager@branch.com",
  "role": "manager",
  ...
}

# 3. Grant manager full access
POST /api/tenant/stores/{store_id}/access
{
  "user_id": X,
  "access_level": "full_access",
  "is_primary": true
}

# 4. Create cashiers and grant operate access
# ... repeat for each staff

# 5. Transfer initial stock from main store
POST /api/tenant/transfers
{
  "from_store_id": "main-store-id",
  "to_store_id": "new-store-id",
  "items": [...]
}
```

### Workflow 2: Weekly Stock Replenishment

```bash
# 1. Check what's running low at branch
GET /api/tenant/dashboard/inventory-by-store

# 2. Check availability at main store
POST /api/tenant/transfers/check-availability
{
  "from_store_id": "main-store",
  "items": [
    { "product_id": "...", "quantity": 100 },
    { "product_id": "...", "quantity": 50 }
  ]
}

# 3. Create transfer request
POST /api/tenant/transfers
{ ... }

# 4. Approve (main store manager)
POST /api/tenant/transfers/{id}/approve

# 5. Ship (main store)
POST /api/tenant/transfers/{id}/ship

# 6. Receive (branch)
POST /api/tenant/transfers/{id}/receive
```

### Workflow 3: End-of-Day Multi-Store Report

```bash
# Get today's activity
GET /api/tenant/dashboard/realtime

# Get detailed breakdown
GET /api/tenant/dashboard/sales-by-store?date_from=today&date_to=today

# Check any pending transfers
GET /api/tenant/transfers?status=pending
```

### Workflow 4: Staff Rotation Between Stores

```bash
# Grant temporary access to new store
POST /api/tenant/stores/{new-store}/access
{
  "user_id": X,
  "access_level": "operate",
  "valid_from": "2026-02-01",
  "valid_until": "2026-02-15"
}

# Update original store access (optional - make inactive)
PUT /api/tenant/stores/{original-store}/access/{user}
{
  "is_active": false
}

# After rotation, revert
DELETE /api/tenant/stores/{new-store}/access/{user}
PUT /api/tenant/stores/{original-store}/access/{user}
{
  "is_active": true
}
```

---

## 8. Best Practices

### Store Access Management

1. **Use appropriate access levels** - Don't give full_access to everyone
2. **Set expiry for temporary staff** - Use `valid_until` for relief workers
3. **Review access regularly** - Audit who has access to each store monthly
4. **Set primary store** - Each staff should have one primary store

### Inventory Transfers

1. **Always check availability first** - Avoid failed transfers
2. **Document discrepancies** - Use notes field for damaged goods
3. **Process transfers promptly** - Don't leave transfers in pending state
4. **Use meaningful notes** - Help with tracking and auditing

### Customer Management

1. **Always search before creating** - Avoid duplicate customers
2. **Keep phone numbers unique** - Use phone as primary identifier
3. **Review credit regularly** - Monitor customers with high outstanding balances
4. **Track loyalty across stores** - Use analytics to identify VIP customers

### Dashboard Usage

1. **Check overview daily** - Stay on top of business performance
2. **Compare stores weekly** - Identify trends and issues
3. **Monitor real-time during peak hours** - Catch issues early
4. **Export for monthly reviews** - Use data for strategic decisions

---

## 9. Troubleshooting

### Common Errors

#### "User does not have access to this store"

```json
{ "message": "You do not have permission to transfer inventory." }
```

**Solution:** Grant the user appropriate store access:
```bash
POST /api/tenant/stores/{store_id}/access
```

#### "Insufficient stock"

```json
{
  "message": "Validation failed.",
  "errors": {
    "items.0.quantity_requested": ["Insufficient stock. Available: 50, Requested: 100"]
  }
}
```

**Solution:** Check availability and adjust quantity or wait for restock.

#### "Cannot deactivate primary store"

```json
{ "message": "Cannot deactivate the primary store. Set another store as primary first." }
```

**Solution:** Set another store as primary first:
```bash
POST /api/tenant/stores/{other-store}/set-primary
```

#### "Transfer must be approved before shipping"

```json
{ "message": "Transfer must be approved before shipping." }
```

**Solution:** Approve the transfer first:
```bash
POST /api/tenant/transfers/{id}/approve
```

#### "Admins have implicit full access"

```json
{ "message": "Admins have implicit full access to all stores. No explicit grant needed." }
```

**Note:** This is informational. Admins automatically have full access to all stores - you don't need to grant them explicit access.

### Getting Help

If you encounter issues:

1. **Check the status codes** - 422 means validation error, 403 means permission denied
2. **Read the error message** - It usually tells you what's wrong
3. **Verify your token** - Make sure it's not expired
4. **Check store ownership** - Ensure stores belong to your tenant

---

## Quick Reference

### Endpoint Cheatsheet

| Action | Method | Endpoint |
|--------|--------|----------|
| List stores | GET | `/tenant/stores` |
| Create store | POST | `/tenant/stores` |
| My stores | GET | `/tenant/stores/my-stores` |
| Grant access | POST | `/tenant/stores/{id}/access` |
| List transfers | GET | `/tenant/transfers` |
| Create transfer | POST | `/tenant/transfers` |
| Approve transfer | POST | `/tenant/transfers/{id}/approve` |
| Ship transfer | POST | `/tenant/transfers/{id}/ship` |
| Receive transfer | POST | `/tenant/transfers/{id}/receive` |
| Dashboard overview | GET | `/tenant/dashboard/overview` |
| Store comparison | GET | `/tenant/dashboard/store-comparison` |
| List customers | GET | `/tenant/customers` |
| Find by phone | POST | `/tenant/customers/find-by-phone` |
| Customer analytics | GET | `/tenant/customers/{id}` |

### Access Level Quick Guide

| Level | Sales | Inventory | Reports | Settings |
|-------|-------|-----------|---------|----------|
| view_only | View | View | View | - |
| operate | Create | View | View | - |
| manage | Full | Adjust/Transfer | Export | - |
| full_access | Full | Full | Full | Full |
