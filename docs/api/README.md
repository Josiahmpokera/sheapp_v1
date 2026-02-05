# SheApp API Documentation

Central reference for all SheApp REST API endpoints. The API is **JSON-only** and uses **JWT Bearer** authentication for protected routes.

---

## Documentation Index

| Document | Description |
|----------|-------------|
| [Authentication API](./AUTH.md) | Login, registration, logout, token refresh |
| [Multi-Business Authentication](./MULTI_BUSINESS_AUTH.md) | Multi-tenant auth, business switching, tenant-scoped permissions |
| [User Management API](./USER_MANAGEMENT.md) | User CRUD, status management, permissions, profiles |
| [Multi-Shop Management API](./MULTI_SHOP_MANAGEMENT.md) | Stores, transfers, dashboard, shop-level permissions |
| [Multi-Shop Usage Guide](./MULTI_SHOP_USAGE_GUIDE.md) | Practical examples, workflows, best practices |
| [Inventory & Procurement API](./INVENTORY_PROCUREMENT.md) | Products, inventory, suppliers, POs, forecasting, reports |

---

## Base URL

```
/api
```

Example: `https://your-domain.com/api/auth/login`

**Structure:**
- Auth endpoints: `/api/auth/*`
- Tenant-scoped APIs: `/api/tenant/*` (users, stores, products, etc.)

All tenant routes require JWT and are scoped to the authenticated user's tenant.

**Tenant Context Header (Optional):**
```
X-Tenant-ID: <uuid>
```

For users with multiple businesses, you can optionally specify the tenant context via header. If not provided, the user's current `tenant_id` is used.

---

## Authentication

Protected endpoints require a JWT in the `Authorization` header:

```
Authorization: Bearer <access_token>
```

- **Token**: Returned by `POST /api/auth/login` or `POST /api/auth/register-business`
- **Expiry**: Use `expires_in` (seconds) from login response; refresh with `POST /api/auth/refresh`

---

## Rate Limits & Security

| Context | Limit | Response when exceeded |
|---------|-------|------------------------|
| Login | 5 requests per minute per IP | `429 Too Many Requests` |
| Register business | 3 requests per 15 min per IP | `429 Too Many Requests` |
| General API (auth) | 60 requests per minute | `429 Too Many Requests` |

Rate limit response example:

```json
{
  "message": "Too many login attempts. Please try again later."
}
```

---

## Common Error Responses

| Status | Description |
|--------|-------------|
| `400 Bad Request` | No tenant context (use `X-Tenant-ID` header or switch business) |
| `401 Unauthorized` | Missing or invalid JWT |
| `403 Forbidden` | Valid JWT but insufficient permissions or business access |
| `404 Not Found` | Resource not found or not in your tenant |
| `422 Unprocessable Entity` | Validation errors |
| `429 Too Many Requests` | Rate limit exceeded |

**Multi-Business Error Codes:**

| Code | Description |
|------|-------------|
| `NO_TENANT_CONTEXT` | No business selected |
| `ACCESS_DENIED` | User doesn't belong to requested business |
| `MEMBERSHIP_SUSPENDED` | User's access to business is suspended |
| `MEMBERSHIP_BLOCKED` | User's access to business is blocked |

**Validation error example:**

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

---

## JSON Only

All API responses (including errors like 404, 401, 422, 429, 500) return JSON. Use the correct HTTP method; browser URLs send GET and will return method not allowed errors.

---

## Changelog

- **2026-01-29**: Added Multi-Business Authentication support (user_tenants pivot, tenant-scoped permissions, business switching).
- **2026-01-29**: Added TenantContextMiddleware for automatic tenant validation.
- **2026-01-29**: Added Multi-Shop Management API (stores, transfers, dashboard, customers, shop-level permissions).
- **2026-01-29**: Split documentation into separate files. Added comprehensive User Management API.
- **2025-01-29**: Initial API release with auth and basic user management.
