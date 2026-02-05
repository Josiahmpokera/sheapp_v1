# Inventory & Procurement Intelligence API

Complete API documentation for the comprehensive Inventory & Procurement Intelligence system.

---

## Table of Contents

1. [Overview](#1-overview)
2. [Product Catalog Management](#2-product-catalog-management)
3. [Product Categories](#3-product-categories)
4. [Inventory Management](#4-inventory-management)
5. [Stock Adjustments](#5-stock-adjustments)
6. [Stock Counts (Physical Inventory)](#6-stock-counts-physical-inventory)
7. [Supplier Management](#7-supplier-management)
8. [Purchase Order Management](#8-purchase-order-management)
9. [Stock Batch Management (FIFO/Expiry)](#9-stock-batch-management-fifoexpiry)
10. [Demand Forecasting](#10-demand-forecasting)
11. [Inventory Reports](#11-inventory-reports)
12. [Database Schema](#12-database-schema)

---

## 1. Overview

### Features

| Feature | Description |
|---------|-------------|
| **Smart Inventory Tracking** | Track items by SKU, batch, expiry, and supplier with automatic alerts |
| **Product Variants** | Handle sizes, colors, materials under one main product |
| **Multi-Location Tracking** | View exact quantities per store/warehouse |
| **Demand Forecasting** | AI-powered predictions based on historical sales |
| **Purchase Order Automation** | Auto-generate POs based on reorder levels |
| **FIFO/FEFO Costing** | Accurate inventory valuation methods |
| **Stock Counts** | Physical inventory with variance tracking |
| **Bulk Operations** | Mass price updates, category changes |

### Base URL

```
https://your-domain.com/api/tenant
```

### Authentication

All endpoints require JWT Bearer token:

```
Authorization: Bearer <your_jwt_token>
```

---

## 2. Product Catalog Management

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/products` | List all products |
| POST | `/products` | Create new product |
| GET | `/products/{id}` | Get product details |
| PUT | `/products/{id}` | Update product |
| DELETE | `/products/{id}` | Delete/deactivate product |
| POST | `/products/lookup-barcode` | Lookup by barcode |
| GET | `/products/variant-types` | Get variant types |
| POST | `/products/bulk/prices` | Bulk price update |
| POST | `/products/bulk/category` | Bulk category update |
| POST | `/products/bulk/status` | Bulk status update |
| POST | `/products/{id}/variants` | Add variant |
| PUT | `/products/{id}/variants/{vid}` | Update variant |
| DELETE | `/products/{id}/variants/{vid}` | Delete variant |

### List Products

```http
GET /products?store_id={store_id}&search={query}&category_id={id}&is_active=true&min_price=100&max_price=5000&per_page=25
```

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `store_id` | uuid | Include stock for specific store |
| `search` | string | Search by name, code, or barcode |
| `category_id` | uuid | Filter by category |
| `is_active` | boolean | Filter by active status |
| `is_service` | boolean | Filter services vs products |
| `track_inventory` | boolean | Filter inventory-tracked items |
| `min_price` | number | Minimum selling price |
| `max_price` | number | Maximum selling price |
| `sort_by` | string | Field to sort by (default: product_name) |
| `sort_dir` | string | asc or desc |
| `per_page` | integer | Items per page (max 100) |

### Create Product

```http
POST /products
Content-Type: application/json

{
  "product_name": "Cotton T-Shirt",
  "product_code": "TS-001",
  "barcode": "1234567890123",
  "category_id": "uuid-category",
  "description": "100% cotton comfortable t-shirt",
  "unit_of_measure": "pcs",
  "cost_price": 15000,
  "selling_price": 25000,
  "minimum_price": 20000,
  "tax_rate": 18,
  "is_active": true,
  "is_service": false,
  "track_inventory": true,
  "initial_stock": [
    {
      "store_id": "uuid-store-1",
      "quantity": 100,
      "reorder_level": 20,
      "reorder_quantity": 50,
      "location_in_store": "Shelf A-3"
    }
  ],
  "variants": [
    {
      "variant_name": "Small",
      "variant_type": "size",
      "sku": "TS-001-S",
      "barcode": "1234567890124"
    },
    {
      "variant_name": "Medium",
      "variant_type": "size",
      "sku": "TS-001-M"
    },
    {
      "variant_name": "Large",
      "variant_type": "size",
      "sku": "TS-001-L"
    }
  ]
}
```

**Response (201 Created):**

```json
{
  "message": "Product created successfully.",
  "product": {
    "id": "uuid-product",
    "product_name": "Cotton T-Shirt",
    "product_code": "TS-001",
    "barcode": "1234567890123",
    "cost_price": 15000,
    "selling_price": 25000,
    "variants": [
      {
        "id": "uuid-variant-1",
        "variant_name": "Small",
        "variant_type": "size",
        "sku": "TS-001-S"
      }
    ],
    "inventories": [
      {
        "id": "uuid-inventory",
        "store_id": "uuid-store-1",
        "quantity_on_hand": 100
      }
    ]
  }
}
```

### Lookup by Barcode

```http
POST /products/lookup-barcode
Content-Type: application/json

{
  "barcode": "1234567890123",
  "store_id": "uuid-store-1"
}
```

**Response:**

```json
{
  "found": true,
  "type": "product",
  "product": {
    "id": "uuid-product",
    "product_name": "Cotton T-Shirt",
    "selling_price": 25000,
    "store_inventory": {
      "quantity_on_hand": 100
    }
  }
}
```

### Bulk Price Update

```http
POST /products/bulk/prices
Content-Type: application/json

{
  "products": [
    {
      "product_id": "uuid-1",
      "cost_price": 12000,
      "selling_price": 20000
    },
    {
      "product_id": "uuid-2",
      "selling_price": 35000
    }
  ]
}
```

**Or percentage adjustment:**

```json
{
  "product_ids": ["uuid-1", "uuid-2", "uuid-3"],
  "percentage_adjustment": 10,
  "adjustment_type": "selling"
}
```

### Variant Types

```http
GET /products/variant-types
```

**Response:**

```json
{
  "variant_types": {
    "size": "Size",
    "color": "Color",
    "material": "Material",
    "volume": "Volume",
    "weight": "Weight",
    "flavor": "Flavor",
    "pack_size": "Pack Size"
  }
}
```

---

## 3. Product Categories

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/categories` | List categories (hierarchical) |
| POST | `/categories` | Create category |
| GET | `/categories/{id}` | Get category details |
| PUT | `/categories/{id}` | Update category |
| DELETE | `/categories/{id}` | Delete category |
| POST | `/categories/reorder` | Reorder categories |
| GET | `/categories/{id}/products` | Get products in category |

### List Categories

```http
GET /categories?flat=false&with_counts=true
```

**Response (Hierarchical):**

```json
{
  "categories": [
    {
      "id": "uuid-electronics",
      "category_name": "Electronics",
      "parent_category_id": null,
      "products_count": 45,
      "children": [
        {
          "id": "uuid-phones",
          "category_name": "Mobile Phones",
          "parent_category_id": "uuid-electronics",
          "products_count": 20,
          "children": []
        }
      ]
    }
  ]
}
```

### Create Category

```http
POST /categories
Content-Type: application/json

{
  "category_name": "Smartphones",
  "parent_category_id": "uuid-electronics",
  "description": "All smartphone devices",
  "sort_order": 1,
  "is_active": true
}
```

### Reorder Categories

```http
POST /categories/reorder
Content-Type: application/json

{
  "categories": [
    { "id": "uuid-1", "sort_order": 0, "parent_category_id": null },
    { "id": "uuid-2", "sort_order": 1, "parent_category_id": null },
    { "id": "uuid-3", "sort_order": 0, "parent_category_id": "uuid-1" }
  ]
}
```

---

## 4. Inventory Management

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/inventory` | List inventory for store |
| GET | `/inventory/low-stock` | Get low stock alerts |
| GET | `/inventory/near-expiry` | Get near expiry items |
| PUT | `/inventory/{id}/levels` | Update reorder levels |
| POST | `/inventory/bulk/levels` | Bulk update levels |

### List Inventory

```http
GET /inventory?store_id={store_id}&status=low_stock&category_id={id}&search={query}
```

**Status Options:** `in_stock`, `low_stock`, `out_of_stock`, `overstocked`

**Response:**

```json
{
  "data": [
    {
      "id": "uuid-inventory",
      "store_id": "uuid-store",
      "product_id": "uuid-product",
      "quantity_on_hand": 15,
      "reorder_level": 20,
      "reorder_quantity": 50,
      "maximum_stock_level": 200,
      "last_counted_at": "2026-01-15T10:00:00Z",
      "location_in_store": "Shelf A-3",
      "product": {
        "product_name": "Cotton T-Shirt",
        "product_code": "TS-001"
      }
    }
  ]
}
```

### Low Stock Alerts

```http
GET /inventory/low-stock?store_id={store_id}&include_out_of_stock=true
```

**Response:**

```json
{
  "total_alerts": 15,
  "alerts_by_store": [
    {
      "store": { "id": "uuid", "store_name": "Main Store" },
      "count": 10,
      "items": [...]
    }
  ]
}
```

### Near Expiry Items

```http
GET /inventory/near-expiry?store_id={store_id}&days=30
```

**Response:**

```json
{
  "expired": {
    "count": 3,
    "total_value": 45000,
    "items": [...]
  },
  "near_expiry": {
    "count": 12,
    "total_value": 180000,
    "items": [...]
  }
}
```

### Update Reorder Levels

```http
PUT /inventory/{id}/levels
Content-Type: application/json

{
  "reorder_level": 25,
  "reorder_quantity": 100,
  "maximum_stock_level": 500,
  "location_in_store": "Warehouse B-2"
}
```

---

## 5. Stock Adjustments

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/inventory/adjustments` | List adjustments |
| POST | `/inventory/adjustments` | Create adjustment |
| POST | `/inventory/adjustments/{id}/approve` | Approve adjustment |
| POST | `/inventory/adjustments/{id}/complete` | Apply adjustment |
| POST | `/inventory/adjustments/{id}/reject` | Reject adjustment |
| GET | `/inventory/adjustment-types` | Get adjustment types |

### Adjustment Types

```json
{
  "adjustment_types": {
    "damage": "Damage",
    "theft": "Theft/Shrinkage",
    "expiry": "Expiry/Obsolete",
    "correction": "Correction/Error Fix",
    "count_variance": "Count Variance",
    "return_to_supplier": "Return to Supplier",
    "found": "Found Stock",
    "other": "Other"
  }
}
```

### Workflow

```
1. Create (status: pending)
2. Approve (status: approved)
3. Complete (status: completed) → Inventory updated
```

### Create Stock Adjustment

```http
POST /inventory/adjustments
Content-Type: application/json

{
  "store_id": "uuid-store",
  "adjustment_type": "damage",
  "reason": "Water damage from roof leak",
  "notes": "Insurance claim filed",
  "items": [
    {
      "product_id": "uuid-product-1",
      "quantity_change": -10,
      "item_reason": "Water damaged packaging"
    },
    {
      "product_id": "uuid-product-2",
      "batch_id": "uuid-batch",
      "quantity_change": -5,
      "item_reason": "Completely destroyed"
    }
  ]
}
```

**Response (201 Created):**

```json
{
  "message": "Stock adjustment created successfully.",
  "adjustment": {
    "id": "uuid-adjustment",
    "adjustment_number": "ADJ-20260129-0001",
    "adjustment_type": "damage",
    "status": "pending",
    "total_value_change": -150000,
    "items": [...]
  }
}
```

### Approve & Complete

```http
POST /inventory/adjustments/{id}/approve
```

```http
POST /inventory/adjustments/{id}/complete
```

---

## 6. Stock Counts (Physical Inventory)

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/inventory/counts` | List stock counts |
| POST | `/inventory/counts` | Create stock count |
| GET | `/inventory/counts/{id}` | Get count details |
| POST | `/inventory/counts/{id}/start` | Start counting |
| POST | `/inventory/counts/{id}/items/{item}/record` | Record item count |
| POST | `/inventory/counts/{id}/bulk-record` | Bulk record counts |
| POST | `/inventory/counts/{id}/complete` | Complete count |
| POST | `/inventory/counts/{id}/reconcile` | Create adjustment for variances |
| GET | `/inventory/counts/{id}/discrepancies` | Get variance report |

### Count Types

| Type | Description |
|------|-------------|
| `full` | Complete physical inventory |
| `cycle` | Regular rotation counting |
| `spot` | Quick verification of specific items |
| `category` | Count all items in a category |

### Workflow

```
1. Create (status: draft) → Items populated
2. Start (status: in_progress) → Begin counting
3. Record counts for each item
4. Complete (status: completed) → Summary calculated
5. Reconcile (optional) → Create adjustment for variances
```

### Create Stock Count

```http
POST /inventory/counts
Content-Type: application/json

{
  "store_id": "uuid-store",
  "count_type": "category",
  "category_id": "uuid-electronics",
  "notes": "Monthly electronics count"
}
```

**Or spot count specific products:**

```json
{
  "store_id": "uuid-store",
  "count_type": "spot",
  "product_ids": ["uuid-product-1", "uuid-product-2"]
}
```

**Response:**

```json
{
  "message": "Stock count created successfully.",
  "stock_count": {
    "id": "uuid-count",
    "count_number": "CNT-20260129-0001",
    "count_type": "category",
    "status": "draft",
    "total_items_expected": 45,
    "total_items_counted": 0
  }
}
```

### Record Count

```http
POST /inventory/counts/{count}/items/{item}/record
Content-Type: application/json

{
  "counted_quantity": 48,
  "notes": "Found extra items in back storage"
}
```

### Bulk Record Counts

```http
POST /inventory/counts/{count}/bulk-record
Content-Type: application/json

{
  "counts": [
    { "item_id": "uuid-item-1", "counted_quantity": 100 },
    { "item_id": "uuid-item-2", "counted_quantity": 45, "notes": "Damaged box" },
    { "item_id": "uuid-item-3", "counted_quantity": 0 }
  ]
}
```

### Get Discrepancy Report

```http
GET /inventory/counts/{id}/discrepancies
```

**Response:**

```json
{
  "stock_count": {...},
  "summary": {
    "total_items_with_variance": 8,
    "total_negative_variance": -23,
    "total_positive_variance": 5,
    "total_negative_value": -115000,
    "total_positive_value": 25000,
    "net_variance_value": -90000
  },
  "discrepancies": [
    {
      "product": { "product_name": "Laptop Stand" },
      "expected_quantity": 50,
      "counted_quantity": 45,
      "variance": -5,
      "variance_value": -25000
    }
  ]
}
```

### Reconcile (Create Adjustment)

```http
POST /inventory/counts/{id}/reconcile
```

Creates a pending stock adjustment for all variances.

---

## 7. Supplier Management

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/suppliers` | List suppliers |
| POST | `/suppliers` | Create supplier |
| GET | `/suppliers/{id}` | Get supplier details |
| PUT | `/suppliers/{id}` | Update supplier |
| DELETE | `/suppliers/{id}` | Delete/deactivate supplier |
| POST | `/suppliers/{id}/rate` | Rate supplier |
| GET | `/suppliers/{id}/products` | Get supplier's products |
| POST | `/suppliers/{id}/products` | Add product to supplier |
| PUT | `/suppliers/{id}/products/{pid}` | Update product pricing |
| DELETE | `/suppliers/{id}/products/{pid}` | Remove product |
| GET | `/suppliers/{id}/purchase-history` | Get PO history |
| GET | `/suppliers/for-product/{pid}` | Get suppliers for product |

### Create Supplier

```http
POST /suppliers
Content-Type: application/json

{
  "supplier_name": "ABC Distributors Ltd",
  "contact_person": "John Doe",
  "phone_number": "+255712345678",
  "whatsapp_number": "+255712345678",
  "email": "orders@abcdist.co.tz",
  "address": "123 Industrial Area, Dar es Salaam",
  "payment_terms": "Net 30",
  "credit_limit": 5000000,
  "rating": 4.5,
  "products": [
    {
      "product_id": "uuid-product-1",
      "unit_price": 12000,
      "supplier_product_code": "ABC-TS001",
      "minimum_order_quantity": 50,
      "lead_time_days": 7,
      "is_preferred": true
    }
  ]
}
```

### Get Supplier Details

```http
GET /suppliers/{id}
```

**Response:**

```json
{
  "id": "uuid-supplier",
  "supplier_name": "ABC Distributors Ltd",
  "contact_person": "John Doe",
  "rating": 4.5,
  "products": [...],
  "purchase_stats": {
    "total_orders": 45,
    "total_value": 15000000,
    "average_order_value": 333333,
    "last_order_date": "2026-01-20T10:00:00Z"
  }
}
```

### Add/Update Product Pricing

```http
POST /suppliers/{id}/products
Content-Type: application/json

{
  "product_id": "uuid-product",
  "unit_price": 15000,
  "supplier_product_code": "SUP-001",
  "minimum_order_quantity": 20,
  "lead_time_days": 5,
  "is_preferred": true
}
```

---

## 8. Purchase Order Management

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/purchase-orders` | List POs |
| POST | `/purchase-orders` | Create PO |
| GET | `/purchase-orders/{id}` | Get PO details |
| PUT | `/purchase-orders/{id}` | Update draft PO |
| POST | `/purchase-orders/{id}/submit` | Submit for approval |
| POST | `/purchase-orders/{id}/approve` | Approve PO |
| POST | `/purchase-orders/{id}/send` | Mark as sent |
| POST | `/purchase-orders/{id}/receive` | Receive items |
| POST | `/purchase-orders/{id}/cancel` | Cancel PO |
| GET | `/purchase-orders/statuses` | Get status list |
| GET | `/purchase-orders/suggestions` | Get reorder suggestions |
| POST | `/purchase-orders/auto-generate` | Auto-create PO |

### PO Workflow

```
1. Draft → Can edit
2. Pending → Awaiting approval
3. Approved → Ready to send
4. Sent → Sent to supplier
5. Partial → Some items received
6. Received → All items received
7. Cancelled
```

### Create Purchase Order

```http
POST /purchase-orders
Content-Type: application/json

{
  "store_id": "uuid-store",
  "supplier_id": "uuid-supplier",
  "expected_delivery_date": "2026-02-10",
  "notes": "Urgent order for stock replenishment",
  "items": [
    {
      "product_id": "uuid-product-1",
      "quantity_ordered": 100,
      "unit_price": 12000,
      "notes": "Priority item"
    },
    {
      "product_id": "uuid-product-2",
      "quantity_ordered": 50,
      "unit_price": 25000
    }
  ]
}
```

**Response:**

```json
{
  "message": "Purchase order created successfully.",
  "purchase_order": {
    "id": "uuid-po",
    "po_number": "PO-20260129-0001",
    "status": "draft",
    "total_amount": 2450000,
    "items": [...]
  }
}
```

### Receive Items

```http
POST /purchase-orders/{id}/receive
Content-Type: application/json

{
  "items": [
    {
      "item_id": "uuid-po-item-1",
      "quantity_received": 100,
      "batch_number": "BATCH-2026-001",
      "expiry_date": "2027-01-29",
      "unit_cost": 12000
    },
    {
      "item_id": "uuid-po-item-2",
      "quantity_received": 45,
      "notes": "5 units damaged in shipping"
    }
  ]
}
```

**Effects:**
- Inventory automatically increased
- Stock batches created for FIFO tracking
- Inventory transactions recorded

### Get Reorder Suggestions

```http
GET /purchase-orders/suggestions?store_id={store_id}
```

**Response:**

```json
{
  "suggestions": [
    {
      "supplier": { "id": "uuid", "supplier_name": "ABC Distributors" },
      "items_count": 5,
      "total_value": 500000,
      "items": [
        {
          "product": { "product_name": "Cotton T-Shirt" },
          "current_stock": 15,
          "reorder_level": 20,
          "suggested_quantity": 50,
          "unit_price": 12000,
          "line_total": 600000
        }
      ]
    }
  ],
  "total_items": 12
}
```

### Auto-Generate PO

```http
POST /purchase-orders/auto-generate
Content-Type: application/json

{
  "store_id": "uuid-store",
  "supplier_id": "uuid-supplier",
  "items": [
    { "product_id": "uuid-1", "quantity": 50, "unit_price": 12000 },
    { "product_id": "uuid-2", "quantity": 100, "unit_price": 8000 }
  ]
}
```

---

## 9. Stock Batch Management (FIFO/Expiry)

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/batches` | List batches |
| GET | `/batches/{id}` | Get batch details |
| PUT | `/batches/{id}` | Update batch info |
| GET | `/batches/{id}/history` | Get batch transactions |
| POST | `/batches/{id}/write-off` | Write off batch |
| GET | `/batches/expired` | Get expired batches |
| GET | `/batches/expiring-soon` | Get near-expiry batches |
| GET | `/batches/valuation` | Inventory valuation |
| GET | `/batches/product/{pid}` | Get batches for product |

### List Batches

```http
GET /batches?store_id={id}&status=expiring&expiry_days=30
```

**Status Options:** `in_stock`, `depleted`, `expiring`, `expired`

### Get Product Batches (FIFO Order)

```http
GET /batches/product/{product_id}?store_id={id}&method=fifo
```

**Method Options:** `fifo` (First-In-First-Out), `fefo` (First-Expiry-First-Out)

**Response:**

```json
{
  "product": { "product_name": "Milk 1L" },
  "summary": {
    "total_quantity": 500,
    "total_value": 750000,
    "weighted_average_cost": 1500,
    "batch_count": 5
  },
  "batches": [
    {
      "id": "uuid-batch-1",
      "batch_number": "BATCH-001",
      "quantity_remaining": 100,
      "received_date": "2026-01-15",
      "expiry_date": "2026-02-15",
      "unit_cost": 1400
    }
  ]
}
```

### Inventory Valuation

```http
GET /batches/valuation?store_id={id}&method=weighted_average&category_id={id}
```

**Methods:** `fifo`, `weighted_average`

**Response:**

```json
{
  "summary": {
    "method": "Weighted Average Cost",
    "total_products": 150,
    "total_quantity": 5000,
    "total_inventory_value": 7500000,
    "total_potential_revenue": 12000000,
    "total_potential_profit": 4500000
  },
  "products": [
    {
      "product_name": "Cotton T-Shirt",
      "quantity_on_hand": 100,
      "unit_cost": 12000,
      "total_value": 1200000,
      "selling_price": 25000,
      "potential_profit": 1300000
    }
  ]
}
```

### Write Off Batch

```http
POST /batches/{id}/write-off
Content-Type: application/json

{
  "quantity": 50,
  "reason": "expired",
  "notes": "Past expiry date by 10 days"
}
```

**Reason Options:** `expired`, `damaged`, `lost`, `other`

---

## 10. Demand Forecasting

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/forecasting/forecast` | Get demand forecast |
| GET | `/forecasting/purchase-suggestions` | Smart reorder suggestions |
| GET | `/forecasting/sales-velocity` | Sales velocity analysis |
| GET | `/forecasting/dead-stock` | Dead stock report |
| GET | `/forecasting/predictions` | Get saved predictions |
| POST | `/forecasting/predictions` | Save prediction |

### Get Demand Forecast

```http
GET /forecasting/forecast?store_id={id}&forecast_days=30&category_id={id}
```

**Response:**

```json
{
  "store_id": "uuid-store",
  "forecast_period_days": 30,
  "generated_at": "2026-01-29T10:00:00Z",
  "forecasts": [
    {
      "product": { "product_name": "Cotton T-Shirt" },
      "current_stock": 50,
      "reorder_level": 20,
      "forecast": {
        "avg_daily_sales": 3.5,
        "std_deviation": 1.2,
        "predicted_demand": 105,
        "predicted_demand_high": 141
      },
      "days_until_stockout": 14.3,
      "suggested_order_quantity": 100,
      "confidence_level": 85.5,
      "needs_reorder": true
    }
  ]
}
```

### Smart Purchase Suggestions

```http
GET /forecasting/purchase-suggestions?store_id={id}&lead_time_buffer_days=7&min_days_coverage=30
```

**Response:**

```json
{
  "parameters": {
    "lead_time_buffer_days": 7,
    "min_days_coverage": 30
  },
  "summary": {
    "total_products_to_order": 15,
    "total_estimated_cost": 2500000,
    "critical_items": 3,
    "high_priority_items": 5
  },
  "by_supplier": [
    {
      "supplier": { "supplier_name": "ABC Distributors" },
      "items_count": 8,
      "total_estimated_cost": 1500000,
      "items": [...]
    }
  ]
}
```

### Sales Velocity Analysis

```http
GET /forecasting/sales-velocity?store_id={id}&days=30&category_id={id}
```

**Velocity Categories:**
- `fast_moving`: > 10 units/day
- `moderate`: 3-10 units/day
- `slow_moving`: > 0 but < 3 units/day
- `dead_stock`: 0 sales in period

**Response:**

```json
{
  "summary": {
    "period_days": 30,
    "total_products": 200,
    "velocity_breakdown": {
      "fast_moving": 25,
      "moderate": 75,
      "slow_moving": 60,
      "dead_stock": 40
    }
  },
  "products": [
    {
      "product_name": "Coca Cola 500ml",
      "metrics": {
        "total_quantity_sold": 500,
        "total_revenue": 500000,
        "avg_daily_sales": 16.67,
        "current_stock": 200,
        "days_of_stock": 12,
        "turnover_rate": 2.5
      },
      "velocity": "fast_moving"
    }
  ]
}
```

### Dead Stock Report

```http
GET /forecasting/dead-stock?store_id={id}&no_sale_days=60
```

**Response:**

```json
{
  "threshold_days": 60,
  "summary": {
    "total_dead_stock_items": 40,
    "total_dead_stock_value": 2500000,
    "total_dead_stock_quantity": 500
  },
  "products": [
    {
      "product_name": "Old Model Phone Case",
      "current_stock": 50,
      "stock_value": 100000,
      "last_sale_date": "2025-11-15",
      "days_since_last_sale": 75,
      "recommendation": "Consider clearance sale or donation"
    }
  ]
}
```

---

## 11. Inventory Reports

### Endpoints Overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/inventory-reports/summary` | Overall inventory summary |
| GET | `/inventory-reports/movement` | Inventory movement report |
| GET | `/inventory-reports/aging` | Stock aging report |
| GET | `/inventory-reports/product-performance` | Product performance |
| GET | `/inventory-reports/abc-analysis` | ABC/Pareto analysis |
| GET | `/inventory-reports/adjustments` | Adjustment history |
| GET | `/inventory-reports/count-accuracy` | Count accuracy metrics |
| GET | `/inventory-reports/reorder` | Reorder report |

### Inventory Summary

```http
GET /inventory-reports/summary?store_id={id}
```

**Response:**

```json
{
  "summary": {
    "total_items": 500,
    "total_quantity": 15000,
    "total_value_at_cost": 25000000,
    "total_value_at_retail": 40000000,
    "potential_profit": 15000000
  },
  "stock_status": {
    "in_stock": 400,
    "low_stock": 60,
    "out_of_stock": 30,
    "overstocked": 10
  },
  "by_store": [
    {
      "store": { "store_name": "Main Store" },
      "total_items": 300,
      "total_quantity": 10000,
      "total_value": 18000000,
      "low_stock_count": 40,
      "out_of_stock_count": 20
    }
  ]
}
```

### Inventory Movement Report

```http
GET /inventory-reports/movement?store_id={id}&date_from=2026-01-01&date_to=2026-01-31
```

**Response:**

```json
{
  "period": { "from": "2026-01-01", "to": "2026-01-31" },
  "summary": {
    "total_transactions": 1500,
    "inbound": {
      "count": 200,
      "total_quantity": 5000,
      "total_value": 7500000
    },
    "outbound": {
      "count": 1300,
      "total_quantity": 4500,
      "total_value": 6750000
    }
  },
  "by_transaction_type": [
    { "type": "sale", "count": 1200, "total_quantity_change": -4000 },
    { "type": "purchase_receipt", "count": 150, "total_quantity_change": 4500 },
    { "type": "adjustment", "count": 50, "total_quantity_change": -200 }
  ]
}
```

### ABC Analysis (Pareto)

```http
GET /inventory-reports/abc-analysis?store_id={id}&date_from=2026-01-01&date_to=2026-01-31
```

**Response:**

```json
{
  "total_revenue": 50000000,
  "total_products": 200,
  "class_summary": [
    { "class": "A", "product_count": 20, "total_revenue": 40000000, "revenue_percent": 80 },
    { "class": "B", "product_count": 50, "total_revenue": 7500000, "revenue_percent": 15 },
    { "class": "C", "product_count": 130, "total_revenue": 2500000, "revenue_percent": 5 }
  ],
  "classification_rules": {
    "A": "Products contributing to 80% of revenue (high value)",
    "B": "Products contributing to next 15% of revenue (medium value)",
    "C": "Products contributing to bottom 5% of revenue (low value)"
  },
  "products": [
    {
      "product_name": "iPhone 15",
      "revenue": 10000000,
      "revenue_percent": 20,
      "cumulative_percent": 20,
      "abc_class": "A"
    }
  ]
}
```

### Count Accuracy Report

```http
GET /inventory-reports/count-accuracy?store_id={id}&date_from=2026-01-01&date_to=2026-01-31
```

**Response:**

```json
{
  "summary": {
    "total_count_sessions": 12,
    "total_items_counted": 1500,
    "items_with_variance": 150,
    "accuracy_rate_by_items": 90,
    "accuracy_rate_by_value": 95.5,
    "total_variance_value": 250000
  },
  "by_store": [
    {
      "store": { "store_name": "Main Store" },
      "count_sessions": 8,
      "accuracy_rate": 92,
      "total_variance_value": 150000
    }
  ]
}
```

---

## 12. Database Schema

### New Tables Created

#### `product_variants`

| Column | Type | Description |
|--------|------|-------------|
| id | uuid | Primary key |
| product_id | uuid | FK to products |
| variant_name | string | e.g., "Small", "Red" |
| variant_type | string | size, color, material, etc. |
| sku | string | Variant-specific SKU |
| barcode | string | Variant-specific barcode |
| cost_price | decimal | Override parent if set |
| selling_price | decimal | Override parent if set |
| weight | decimal | Product weight |
| weight_unit | string | kg, g, lb, etc. |
| attributes | json | Additional attributes |
| is_active | boolean | Active status |
| sort_order | integer | Display order |

#### `stock_adjustments`

| Column | Type | Description |
|--------|------|-------------|
| id | uuid | Primary key |
| store_id | uuid | FK to stores |
| adjustment_number | string | Unique identifier |
| adjustment_type | string | damage, theft, expiry, etc. |
| status | string | pending, approved, rejected, completed |
| reason | text | Overall reason |
| total_value_change | decimal | Financial impact |
| created_by | integer | FK to users |
| approved_by | integer | FK to users |
| stock_count_id | uuid | Link to physical count |

#### `stock_adjustment_items`

| Column | Type | Description |
|--------|------|-------------|
| id | uuid | Primary key |
| adjustment_id | uuid | FK to stock_adjustments |
| product_id | uuid | FK to products |
| variant_id | uuid | FK to product_variants |
| batch_id | uuid | FK to stock_batches |
| quantity_before | decimal | Stock before adjustment |
| quantity_change | decimal | +/- change |
| quantity_after | decimal | Stock after adjustment |
| unit_cost | decimal | Cost per unit |
| value_change | decimal | Financial impact |

#### `stock_counts`

| Column | Type | Description |
|--------|------|-------------|
| id | uuid | Primary key |
| store_id | uuid | FK to stores |
| count_number | string | Unique identifier |
| count_type | string | full, cycle, spot, category |
| status | string | draft, in_progress, completed, reconciled |
| category_id | uuid | For category-specific counts |
| total_items_expected | integer | Items to count |
| total_items_counted | integer | Items counted |
| items_with_variance | integer | Items with differences |
| total_variance_value | decimal | Total variance amount |

#### `stock_count_items`

| Column | Type | Description |
|--------|------|-------------|
| id | uuid | Primary key |
| stock_count_id | uuid | FK to stock_counts |
| product_id | uuid | FK to products |
| expected_quantity | decimal | System quantity |
| counted_quantity | decimal | Physical count |
| variance | decimal | counted - expected |
| variance_reason | string | Categorized reason |
| counted_by | integer | FK to users |
| is_reconciled | boolean | Adjustment created |

### Modified Tables

#### `inventory` (added column)

| Column | Type | Description |
|--------|------|-------------|
| variant_id | uuid | FK to product_variants (nullable) |

---

## Error Codes

| Code | Description |
|------|-------------|
| 400 | Bad Request - Invalid parameters |
| 401 | Unauthorized - Invalid or expired token |
| 403 | Forbidden - Insufficient permissions |
| 404 | Not Found - Resource doesn't exist |
| 422 | Validation Error - Check errors field |
| 500 | Server Error - Contact support |

## Rate Limits

- Standard API: 60 requests/minute
- Bulk operations: 10 requests/minute

---

## Summary

This Inventory & Procurement Intelligence API provides:

1. **Complete Product Management** - SKU, variants, categories, bulk operations
2. **Multi-Location Inventory** - Track stock per store with alerts
3. **Stock Adjustments** - Formal workflow with approvals
4. **Physical Inventory** - Stock counts with variance tracking
5. **Supplier Management** - Directory, pricing, ratings
6. **Purchase Orders** - Full lifecycle with auto-suggestions
7. **FIFO/FEFO Tracking** - Batch management and valuation
8. **Demand Forecasting** - AI-powered predictions
9. **Comprehensive Reports** - ABC analysis, aging, movement
