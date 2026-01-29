# Model Review – Auto-Generated from Database

Summary of changes made and what to add to remaining UUID models so auth, JWT, and UUID creation work correctly.

---

## 1. User model (critical for auth/JWT)

**Issue:** The generator created `User extends Model`. Laravel auth and JWT require `Authenticatable` and `JWTSubject`.

**Fixed:**
- Extends `Illuminate\Foundation\Auth\User as Authenticatable`
- Implements `Tymon\JWTAuth\Contracts\JWTSubject`
- Uses `Notifiable` trait
- Added `getJWTIdentifier()` and `getJWTCustomClaims()` for JWT
- Cast `password` => `'hashed'`
- Removed `remember_token` from `$fillable` (security)
- Added `pin_code` to `$hidden` (security)

**Result:** Login, register, and `auth('api')->user()` work with JWT.

---

## 2. UUID models – HasUuids + keyType

**Issue:** Tables use UUID primary keys (`id` char(36)). Without `HasUuids` and `$keyType = 'string'`, `Model::create([...])` does not set `id` and can fail or behave wrongly.

**Fixed (already added):**
- Tenant, Store, Product, Sale, Customer
- InventoryTransfer, StockBatch
- Payment, PurchaseOrder, Supplier

**Pattern to add to every other UUID model** (those with `public $incrementing = false`):

1. At top with other `use`:
   ```php
   use Illuminate\Database\Eloquent\Concerns\HasUuids;
   ```
2. In the class:
   ```php
   use HasUuids;
   ```
3. After `public $incrementing = false;`:
   ```php
   protected $keyType = 'string';
   ```

**UUID models – all updated:** All UUID models listed above now have HasUuids + keyType.

**Excluded (non-UUID or framework):** User (bigint id), Session, Job, JobBatch, Cache, CacheLock.

---

## 3. InventoryTransfer relationships

**Issue:** Only one `store()` (to_store) and one `user()` (requested_by). Missing from_store and other user FKs.

**Fixed:**
- `from_store()` → belongsTo Store (from_store_id)
- `to_store()` → belongsTo Store (to_store_id)
- `store()` kept as alias of `to_store()` for backward compatibility
- `requestedByUser()`, `approvedByUser()`, `receivedByUser()` for user FKs
- `user()` kept as alias of `requestedByUser()`

**Store model:** Added `inventory_transfers_to()` and `inventory_transfers_from()`; `inventory_transfers()` is alias of `inventory_transfers_to()`.

---

## 4. Table names

Generator used correct table names (e.g. `tenants`, `stores`, `sales`). No change needed.

---

## 5. Relationships

Relationships match the migrations (belongsTo / hasMany / belongsToMany). Optional improvements:

- **Sale:** `cashier()` added for `cashier_id`; `user()` kept as alias for backward compatibility.
- **Product:** `suppliers()` is belongsToMany via `supplier_products` – correct.
- **Tenant:** `product_borrowings()` uses `lender_tenant_id` – you may also want relations for `borrower_tenant_id` if needed.

---

## 6. Quick checklist

| Item | Status |
|------|--------|
| User extends Authenticatable, implements JWTSubject | Done |
| User: getJWTIdentifier, getJWTCustomClaims | Done |
| User: pin_code hidden, password hashed cast | Done |
| Tenant, Store, Product, Sale, Customer: HasUuids + keyType | Done |
| InventoryTransfer, StockBatch, Payment, PurchaseOrder, Supplier: HasUuids + keyType | Done |
| InventoryTransfer: from_store, to_store, requestedByUser, etc. | Done |
| Store: inventory_transfers_to, inventory_transfers_from | Done |
| Other UUID models: add HasUuids + keyType | Done (all UUID models updated) |

---

## 7. Adding HasUuids to remaining models (bulk)

For each file in the list in §2, add:

1. `use Illuminate\Database\Eloquent\Concerns\HasUuids;`
2. In class: `use HasUuids;`
3. `protected $keyType = 'string';` (after `$incrementing = false`)

Then `Model::create([...])` will auto-set UUID `id` for all those models.
