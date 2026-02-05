<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Tenant\CustomerController;
use App\Http\Controllers\Api\Tenant\DemandForecastController;
use App\Http\Controllers\Api\Tenant\InventoryController;
use App\Http\Controllers\Api\Tenant\InventoryReportController;
use App\Http\Controllers\Api\Tenant\InventoryTransferController;
use App\Http\Controllers\Api\Tenant\MultiShopDashboardController;
use App\Http\Controllers\Api\Tenant\ProductCategoryController;
use App\Http\Controllers\Api\Tenant\ProductController;
use App\Http\Controllers\Api\Tenant\PurchaseOrderController;
use App\Http\Controllers\Api\Tenant\StockBatchController;
use App\Http\Controllers\Api\Tenant\StoreController;
use App\Http\Controllers\Api\Tenant\SupplierController;
use App\Http\Controllers\Api\Tenant\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth module (rate limited)
|--------------------------------------------------------------------------
| Public: register-business, login
| Protected: logout, refresh, me, switch-tenant, my-businesses, add-business
*/
Route::prefix('auth')->group(function () {
    // Public routes
    Route::post('register-business', [AuthController::class, 'registerBusiness'])
        ->middleware('throttle:auth-register-business');

    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login');

    // Reference data (public)
    Route::get('roles', [AuthController::class, 'roles']);

    // Protected routes
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);

        // Multi-business management
        Route::get('my-businesses', [AuthController::class, 'myBusinesses']);
        Route::post('add-business', [AuthController::class, 'addBusiness']);
        Route::post('switch-tenant', [AuthController::class, 'switchTenant']);
        Route::post('set-primary-business', [AuthController::class, 'setPrimaryBusiness']);
    });
});

/*
|--------------------------------------------------------------------------
| Tenant module (JWT + admin + tenant context, scoped to current tenant)
|--------------------------------------------------------------------------
| All routes under /tenant/* require auth and are tenant-scoped.
| The 'tenant' middleware ensures a valid tenant context exists.
| User management requires admin role.
*/
Route::middleware(['auth:api', 'tenant', 'throttle:api'])->prefix('tenant')->group(function () {
    /*
    |----------------------------------------------------------------------
    | User Profile Routes (authenticated user's own profile)
    |----------------------------------------------------------------------
    */
    Route::prefix('profile')->group(function () {
        Route::get('/', [UserController::class, 'profile']);
        Route::put('/', [UserController::class, 'updateProfile']);
        Route::patch('/', [UserController::class, 'updateProfile']);
        Route::post('change-password', [UserController::class, 'changeOwnPassword']);
        Route::post('set-pin', [UserController::class, 'setOwnPin']);
    });

    /*
    |----------------------------------------------------------------------
    | User Management Routes (admin only)
    |----------------------------------------------------------------------
    */
    Route::middleware('admin')->prefix('users')->group(function () {
        // Available permissions list (for UI dropdowns)
        Route::get('permissions/available', [UserController::class, 'availablePermissions']);

        // User CRUD
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('{user}', [UserController::class, 'show']);
        Route::put('{user}', [UserController::class, 'update']);
        Route::patch('{user}', [UserController::class, 'update']);
        Route::delete('{user}', [UserController::class, 'destroy']);

        // User Status Management
        Route::post('{user}/suspend', [UserController::class, 'suspend']);
        Route::post('{user}/block', [UserController::class, 'block']);
        Route::post('{user}/activate', [UserController::class, 'activate']);

        // Password Management
        Route::post('{user}/reset-password', [UserController::class, 'resetPassword']);

        // PIN Management
        Route::post('{user}/set-pin', [UserController::class, 'setPin']);
        Route::post('{user}/reset-pin', [UserController::class, 'resetPin']);

        // Store Assignment
        Route::post('{user}/assign-store', [UserController::class, 'assignStore']);

        // Permission Management
        Route::get('{user}/permissions', [UserController::class, 'getPermissions']);
        Route::post('{user}/permissions/grant', [UserController::class, 'grantPermissions']);
        Route::post('{user}/permissions/revoke', [UserController::class, 'revokePermissions']);
        Route::put('{user}/permissions', [UserController::class, 'setPermissions']);
        Route::post('{user}/permissions/reset-to-default', [UserController::class, 'resetPermissionsToDefault']);
    });

    /*
    |----------------------------------------------------------------------
    | Multi-Shop Dashboard (analytics across all stores)
    |----------------------------------------------------------------------
    */
    Route::prefix('dashboard')->group(function () {
        Route::get('overview', [MultiShopDashboardController::class, 'overview']);
        Route::get('sales-by-store', [MultiShopDashboardController::class, 'salesByStore']);
        Route::get('inventory-by-store', [MultiShopDashboardController::class, 'inventoryByStore']);
        Route::get('staff-performance', [MultiShopDashboardController::class, 'staffPerformance']);
        Route::get('top-products', [MultiShopDashboardController::class, 'topProducts']);
        Route::get('sales-trends', [MultiShopDashboardController::class, 'salesTrends']);
        Route::get('store-comparison', [MultiShopDashboardController::class, 'storeComparison']);
        Route::get('realtime', [MultiShopDashboardController::class, 'realtimeActivity']);
    });

    /*
    |----------------------------------------------------------------------
    | Store Management Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('stores')->group(function () {
        // My accessible stores (any authenticated user)
        Route::get('my-stores', [StoreController::class, 'myStores']);
        
        // Access levels reference
        Route::get('access-levels', [StoreController::class, 'accessLevels']);

        // Store CRUD (admin only)
        Route::middleware('admin')->group(function () {
            Route::get('/', [StoreController::class, 'index']);
            Route::post('/', [StoreController::class, 'store']);
            Route::get('{store}', [StoreController::class, 'show']);
            Route::put('{store}', [StoreController::class, 'update']);
            Route::patch('{store}', [StoreController::class, 'update']);

            // Store status management
            Route::post('{store}/set-primary', [StoreController::class, 'setPrimary']);
            Route::post('{store}/activate', [StoreController::class, 'activate']);
            Route::post('{store}/deactivate', [StoreController::class, 'deactivate']);

            // Store access management (shop-level permissions)
            Route::get('{store}/users', [StoreController::class, 'getStoreUsers']);
            Route::post('{store}/access', [StoreController::class, 'grantAccess']);
            Route::put('{store}/access/{user}', [StoreController::class, 'updateAccess']);
            Route::delete('{store}/access/{user}', [StoreController::class, 'revokeAccess']);
        });
    });

    /*
    |----------------------------------------------------------------------
    | Inventory Transfer Routes (inter-shop stock transfer)
    |----------------------------------------------------------------------
    */
    Route::prefix('transfers')->group(function () {
        Route::get('/', [InventoryTransferController::class, 'index']);
        Route::post('/', [InventoryTransferController::class, 'store']);
        Route::get('statistics', [InventoryTransferController::class, 'statistics']);
        Route::post('check-availability', [InventoryTransferController::class, 'checkAvailability']);
        
        Route::get('{transfer}', [InventoryTransferController::class, 'show']);
        Route::post('{transfer}/approve', [InventoryTransferController::class, 'approve']);
        Route::post('{transfer}/reject', [InventoryTransferController::class, 'reject']);
        Route::post('{transfer}/ship', [InventoryTransferController::class, 'ship']);
        Route::post('{transfer}/receive', [InventoryTransferController::class, 'receive']);
        Route::post('{transfer}/cancel', [InventoryTransferController::class, 'cancel']);
    });

    /*
    |----------------------------------------------------------------------
    | Customer Management Routes (unified across all stores)
    |----------------------------------------------------------------------
    */
    Route::prefix('customers')->group(function () {
        Route::get('/', [CustomerController::class, 'index']);
        Route::post('/', [CustomerController::class, 'store']);
        Route::get('statistics', [CustomerController::class, 'statistics']);
        Route::get('with-credit', [CustomerController::class, 'withCredit']);
        Route::get('loyalty-tiers', [CustomerController::class, 'loyaltyTiers']);
        Route::post('find-by-phone', [CustomerController::class, 'findByPhone']);

        Route::get('{customer}', [CustomerController::class, 'show']);
        Route::put('{customer}', [CustomerController::class, 'update']);
        Route::patch('{customer}', [CustomerController::class, 'update']);
        Route::get('{customer}/purchase-history', [CustomerController::class, 'purchaseHistory']);
        Route::post('{customer}/credit-limit', [CustomerController::class, 'updateCreditLimit']);
        Route::post('{customer}/loyalty/add', [CustomerController::class, 'addLoyaltyPoints']);
        Route::post('{customer}/loyalty/redeem', [CustomerController::class, 'redeemLoyaltyPoints']);
    });

    /*
    |----------------------------------------------------------------------
    | Product Catalog Management Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('products')->group(function () {
        // Reference data
        Route::get('variant-types', [ProductController::class, 'variantTypes']);
        Route::post('lookup-barcode', [ProductController::class, 'lookupByBarcode']);

        // Bulk operations
        Route::post('bulk/prices', [ProductController::class, 'bulkPriceUpdate']);
        Route::post('bulk/category', [ProductController::class, 'bulkCategoryUpdate']);
        Route::post('bulk/status', [ProductController::class, 'bulkStatusUpdate']);

        // Product CRUD
        Route::get('/', [ProductController::class, 'index']);
        Route::post('/', [ProductController::class, 'store']);
        Route::get('{product}', [ProductController::class, 'show']);
        Route::put('{product}', [ProductController::class, 'update']);
        Route::patch('{product}', [ProductController::class, 'update']);
        Route::delete('{product}', [ProductController::class, 'destroy']);

        // Product Variants
        Route::post('{product}/variants', [ProductController::class, 'addVariant']);
        Route::put('{product}/variants/{variant}', [ProductController::class, 'updateVariant']);
        Route::delete('{product}/variants/{variant}', [ProductController::class, 'deleteVariant']);
    });

    /*
    |----------------------------------------------------------------------
    | Product Category Management Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('categories')->group(function () {
        Route::get('/', [ProductCategoryController::class, 'index']);
        Route::post('/', [ProductCategoryController::class, 'store']);
        Route::post('reorder', [ProductCategoryController::class, 'reorder']);
        Route::get('{category}', [ProductCategoryController::class, 'show']);
        Route::put('{category}', [ProductCategoryController::class, 'update']);
        Route::patch('{category}', [ProductCategoryController::class, 'update']);
        Route::delete('{category}', [ProductCategoryController::class, 'destroy']);
        Route::get('{category}/products', [ProductCategoryController::class, 'products']);
    });

    /*
    |----------------------------------------------------------------------
    | Inventory Management Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('inventory')->group(function () {
        // Inventory listing and alerts
        Route::get('/', [InventoryController::class, 'index']);
        Route::get('low-stock', [InventoryController::class, 'lowStockAlerts']);
        Route::get('near-expiry', [InventoryController::class, 'nearExpiry']);
        
        // Reference data
        Route::get('adjustment-types', [InventoryController::class, 'adjustmentTypes']);
        Route::get('count-types', [InventoryController::class, 'countTypes']);
        Route::get('variance-reasons', [InventoryController::class, 'varianceReasons']);

        // Inventory level management
        Route::put('{inventory}/levels', [InventoryController::class, 'updateLevels']);
        Route::post('bulk/levels', [InventoryController::class, 'bulkUpdateLevels']);

        // Stock Adjustments
        Route::prefix('adjustments')->group(function () {
            Route::get('/', [InventoryController::class, 'adjustments']);
            Route::post('/', [InventoryController::class, 'createAdjustment']);
            Route::post('{adjustment}/approve', [InventoryController::class, 'approveAdjustment']);
            Route::post('{adjustment}/complete', [InventoryController::class, 'completeAdjustment']);
            Route::post('{adjustment}/reject', [InventoryController::class, 'rejectAdjustment']);
        });

        // Stock Counts (Physical Inventory)
        Route::prefix('counts')->group(function () {
            Route::get('/', [InventoryController::class, 'stockCounts']);
            Route::post('/', [InventoryController::class, 'createStockCount']);
            Route::get('{count}', [InventoryController::class, 'showStockCount']);
            Route::post('{count}/start', [InventoryController::class, 'startStockCount']);
            Route::post('{count}/items/{item}/record', [InventoryController::class, 'recordCount']);
            Route::post('{count}/bulk-record', [InventoryController::class, 'bulkRecordCounts']);
            Route::post('{count}/complete', [InventoryController::class, 'completeStockCount']);
            Route::post('{count}/reconcile', [InventoryController::class, 'reconcileStockCount']);
            Route::get('{count}/discrepancies', [InventoryController::class, 'countDiscrepancies']);
        });
    });

    /*
    |----------------------------------------------------------------------
    | Supplier Management Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('suppliers')->group(function () {
        Route::get('/', [SupplierController::class, 'index']);
        Route::post('/', [SupplierController::class, 'store']);
        Route::get('for-product/{product}', [SupplierController::class, 'suppliersForProduct']);
        
        Route::get('{supplier}', [SupplierController::class, 'show']);
        Route::put('{supplier}', [SupplierController::class, 'update']);
        Route::patch('{supplier}', [SupplierController::class, 'update']);
        Route::delete('{supplier}', [SupplierController::class, 'destroy']);
        Route::post('{supplier}/rate', [SupplierController::class, 'rate']);

        // Supplier Products
        Route::get('{supplier}/products', [SupplierController::class, 'products']);
        Route::post('{supplier}/products', [SupplierController::class, 'addProduct']);
        Route::put('{supplier}/products/{product}', [SupplierController::class, 'updateProduct']);
        Route::delete('{supplier}/products/{product}', [SupplierController::class, 'removeProduct']);

        // Purchase History
        Route::get('{supplier}/purchase-history', [SupplierController::class, 'purchaseHistory']);
    });

    /*
    |----------------------------------------------------------------------
    | Purchase Order Management Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('purchase-orders')->group(function () {
        // Reference data
        Route::get('statuses', [PurchaseOrderController::class, 'statuses']);
        Route::get('suggestions', [PurchaseOrderController::class, 'suggestions']);
        Route::post('auto-generate', [PurchaseOrderController::class, 'autoGenerate']);

        // PO CRUD
        Route::get('/', [PurchaseOrderController::class, 'index']);
        Route::post('/', [PurchaseOrderController::class, 'store']);
        Route::get('{po}', [PurchaseOrderController::class, 'show']);
        Route::put('{po}', [PurchaseOrderController::class, 'update']);
        Route::patch('{po}', [PurchaseOrderController::class, 'update']);

        // PO Workflow
        Route::post('{po}/submit', [PurchaseOrderController::class, 'submit']);
        Route::post('{po}/approve', [PurchaseOrderController::class, 'approve']);
        Route::post('{po}/send', [PurchaseOrderController::class, 'send']);
        Route::post('{po}/receive', [PurchaseOrderController::class, 'receive']);
        Route::post('{po}/cancel', [PurchaseOrderController::class, 'cancel']);
    });

    /*
    |----------------------------------------------------------------------
    | Stock Batch Management Routes (FIFO/Expiry Tracking)
    |----------------------------------------------------------------------
    */
    Route::prefix('batches')->group(function () {
        Route::get('/', [StockBatchController::class, 'index']);
        Route::get('expired', [StockBatchController::class, 'expired']);
        Route::get('expiring-soon', [StockBatchController::class, 'expiringSoon']);
        Route::get('valuation', [StockBatchController::class, 'valuation']);
        Route::get('product/{product}', [StockBatchController::class, 'productBatches']);

        Route::get('{batch}', [StockBatchController::class, 'show']);
        Route::put('{batch}', [StockBatchController::class, 'update']);
        Route::get('{batch}/history', [StockBatchController::class, 'history']);
        Route::post('{batch}/write-off', [StockBatchController::class, 'writeOff']);
    });

    /*
    |----------------------------------------------------------------------
    | Demand Forecasting Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('forecasting')->group(function () {
        Route::get('forecast', [DemandForecastController::class, 'forecast']);
        Route::get('purchase-suggestions', [DemandForecastController::class, 'purchaseSuggestions']);
        Route::get('sales-velocity', [DemandForecastController::class, 'salesVelocity']);
        Route::get('dead-stock', [DemandForecastController::class, 'deadStock']);
        Route::get('predictions', [DemandForecastController::class, 'predictions']);
        Route::post('predictions', [DemandForecastController::class, 'savePrediction']);
    });

    /*
    |----------------------------------------------------------------------
    | Inventory Reports Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('inventory-reports')->group(function () {
        Route::get('summary', [InventoryReportController::class, 'summary']);
        Route::get('movement', [InventoryReportController::class, 'movement']);
        Route::get('aging', [InventoryReportController::class, 'aging']);
        Route::get('product-performance', [InventoryReportController::class, 'productPerformance']);
        Route::get('abc-analysis', [InventoryReportController::class, 'abcAnalysis']);
        Route::get('adjustments', [InventoryReportController::class, 'adjustments']);
        Route::get('count-accuracy', [InventoryReportController::class, 'countAccuracy']);
        Route::get('reorder', [InventoryReportController::class, 'reorderReport']);
    });
});
