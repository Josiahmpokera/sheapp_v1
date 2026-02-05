<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InventoryController extends Controller
{
    /**
     * Get inventory for a store
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $storeId = $request->store_id;

        $query = Inventory::where('store_id', $storeId)
            ->whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->with(['product.product_category', 'variant']);

        // Filter by status
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'low_stock':
                    $query->whereColumn('quantity_on_hand', '<=', 'reorder_level')
                          ->where('quantity_on_hand', '>', 0);
                    break;
                case 'out_of_stock':
                    $query->where('quantity_on_hand', '<=', 0);
                    break;
                case 'overstocked':
                    $query->whereNotNull('maximum_stock_level')
                          ->whereColumn('quantity_on_hand', '>', 'maximum_stock_level');
                    break;
                case 'in_stock':
                    $query->where('quantity_on_hand', '>', 0);
                    break;
            }
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->input('sort_by', 'quantity_on_hand');
        $sortDir = $request->input('sort_dir', 'asc');

        if ($sortBy === 'product_name') {
            $query->join('products', 'inventory.product_id', '=', 'products.id')
                  ->orderBy('products.product_name', $sortDir)
                  ->select('inventory.*');
        } else {
            $query->orderBy($sortBy, $sortDir);
        }

        $perPage = min($request->input('per_page', 50), 200);
        $inventory = $query->paginate($perPage);

        return response()->json($inventory);
    }

    /**
     * Get low stock alerts
     */
    public function lowStockAlerts(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Inventory::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->where('track_inventory', true);
            })
            ->whereColumn('quantity_on_hand', '<=', 'reorder_level')
            ->with(['product', 'store', 'variant']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Include out of stock
        if (!$request->boolean('include_out_of_stock', true)) {
            $query->where('quantity_on_hand', '>', 0);
        }

        $alerts = $query->orderBy('quantity_on_hand', 'asc')->get();

        // Group by store
        $groupedAlerts = $alerts->groupBy('store_id');

        return response()->json([
            'total_alerts' => $alerts->count(),
            'alerts_by_store' => $groupedAlerts->map(function ($items, $storeId) {
                return [
                    'store' => $items->first()->store,
                    'count' => $items->count(),
                    'items' => $items,
                ];
            })->values(),
        ]);
    }

    /**
     * Get near expiry items
     */
    public function nearExpiry(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $daysThreshold = $request->input('days', 30);

        $expiryDate = now()->addDays($daysThreshold);

        $query = StockBatch::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $expiryDate)
            ->with(['product', 'store'])
            ->orderBy('expiry_date', 'asc');

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $batches = $query->get();

        // Separate expired from near expiry
        $expired = $batches->filter(fn($b) => $b->expiry_date < now());
        $nearExpiry = $batches->filter(fn($b) => $b->expiry_date >= now());

        return response()->json([
            'expired' => [
                'count' => $expired->count(),
                'total_value' => $expired->sum(fn($b) => $b->quantity_remaining * $b->unit_cost),
                'items' => $expired->values(),
            ],
            'near_expiry' => [
                'count' => $nearExpiry->count(),
                'total_value' => $nearExpiry->sum(fn($b) => $b->quantity_remaining * $b->unit_cost),
                'items' => $nearExpiry->values(),
            ],
        ]);
    }

    /**
     * Update inventory levels (reorder points, etc.)
     */
    public function updateLevels(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $inventory = Inventory::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($id);

        if (!$inventory) {
            return response()->json(['message' => 'Inventory record not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'reorder_level' => 'nullable|numeric|min:0',
            'reorder_quantity' => 'nullable|numeric|min:0',
            'maximum_stock_level' => 'nullable|numeric|min:0',
            'location_in_store' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $inventory->update($request->only([
            'reorder_level', 'reorder_quantity', 'maximum_stock_level', 'location_in_store',
        ]));

        return response()->json([
            'message' => 'Inventory levels updated successfully.',
            'inventory' => $inventory->load(['product', 'store']),
        ]);
    }

    /**
     * Bulk update reorder levels
     */
    public function bulkUpdateLevels(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.inventory_id' => 'required|uuid|exists:inventory,id',
            'items.*.reorder_level' => 'nullable|numeric|min:0',
            'items.*.reorder_quantity' => 'nullable|numeric|min:0',
            'items.*.maximum_stock_level' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $updated = 0;

        foreach ($request->items as $item) {
            $inventory = Inventory::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })->find($item['inventory_id']);

            if ($inventory) {
                $updateData = [];
                if (isset($item['reorder_level'])) {
                    $updateData['reorder_level'] = $item['reorder_level'];
                }
                if (isset($item['reorder_quantity'])) {
                    $updateData['reorder_quantity'] = $item['reorder_quantity'];
                }
                if (isset($item['maximum_stock_level'])) {
                    $updateData['maximum_stock_level'] = $item['maximum_stock_level'];
                }
                if (!empty($updateData)) {
                    $inventory->update($updateData);
                    $updated++;
                }
            }
        }

        return response()->json([
            'message' => "Successfully updated {$updated} inventory items.",
            'updated_count' => $updated,
        ]);
    }

    // ==================== STOCK ADJUSTMENTS ====================

    /**
     * List stock adjustments
     */
    public function adjustments(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = StockAdjustment::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with(['store', 'creator', 'approver', 'items.product']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->filled('adjustment_type')) {
            $query->where('adjustment_type', $request->adjustment_type);
        }

        // Date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $query->orderBy('created_at', 'desc');

        $perPage = min($request->input('per_page', 25), 100);
        $adjustments = $query->paginate($perPage);

        return response()->json($adjustments);
    }

    /**
     * Create stock adjustment
     */
    public function createAdjustment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'adjustment_type' => 'required|string|in:damage,theft,expiry,correction,count_variance,return_to_supplier,found,other',
            'reason' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.variant_id' => 'nullable|uuid|exists:product_variants,id',
            'items.*.batch_id' => 'nullable|uuid|exists:stock_batches,id',
            'items.*.quantity_change' => 'required|numeric', // Positive for increase, negative for decrease
            'items.*.item_reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $storeId = $request->store_id;

        DB::beginTransaction();
        try {
            // Create adjustment header
            $adjustment = StockAdjustment::create([
                'store_id' => $storeId,
                'adjustment_number' => StockAdjustment::generateAdjustmentNumber($storeId),
                'adjustment_type' => $request->adjustment_type,
                'status' => StockAdjustment::STATUS_PENDING,
                'reason' => $request->reason,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            $totalValueChange = 0;

            // Create adjustment items
            foreach ($request->items as $itemData) {
                $product = Product::where('tenant_id', $tenantId)->find($itemData['product_id']);
                if (!$product) {
                    throw new \Exception("Product {$itemData['product_id']} not found.");
                }

                // Get current inventory
                $inventory = Inventory::where('store_id', $storeId)
                    ->where('product_id', $itemData['product_id'])
                    ->first();

                $quantityBefore = $inventory ? $inventory->quantity_on_hand : 0;
                $quantityAfter = $quantityBefore + $itemData['quantity_change'];

                if ($quantityAfter < 0) {
                    throw new \Exception("Adjustment would result in negative inventory for {$product->product_name}.");
                }

                $unitCost = $product->cost_price;
                $valueChange = $itemData['quantity_change'] * $unitCost;

                StockAdjustmentItem::create([
                    'adjustment_id' => $adjustment->id,
                    'product_id' => $itemData['product_id'],
                    'variant_id' => $itemData['variant_id'] ?? null,
                    'batch_id' => $itemData['batch_id'] ?? null,
                    'quantity_before' => $quantityBefore,
                    'quantity_change' => $itemData['quantity_change'],
                    'quantity_after' => $quantityAfter,
                    'unit_cost' => $unitCost,
                    'value_change' => $valueChange,
                    'item_reason' => $itemData['item_reason'] ?? null,
                ]);

                $totalValueChange += $valueChange;
            }

            $adjustment->update(['total_value_change' => $totalValueChange]);

            DB::commit();

            $adjustment->load(['store', 'creator', 'items.product']);

            return response()->json([
                'message' => 'Stock adjustment created successfully.',
                'adjustment' => $adjustment,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create adjustment.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Approve stock adjustment
     */
    public function approveAdjustment(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $adjustment = StockAdjustment::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with('items')->find($id);

        if (!$adjustment) {
            return response()->json(['message' => 'Adjustment not found.'], 404);
        }

        if (!$adjustment->canBeApproved()) {
            return response()->json([
                'message' => 'Adjustment cannot be approved. Current status: ' . $adjustment->status,
            ], 422);
        }

        $adjustment->update([
            'status' => StockAdjustment::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Adjustment approved successfully.',
            'adjustment' => $adjustment->load(['store', 'creator', 'approver', 'items.product']),
        ]);
    }

    /**
     * Complete/Apply stock adjustment
     */
    public function completeAdjustment(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $adjustment = StockAdjustment::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with('items')->find($id);

        if (!$adjustment) {
            return response()->json(['message' => 'Adjustment not found.'], 404);
        }

        if (!$adjustment->canBeCompleted()) {
            return response()->json([
                'message' => 'Adjustment must be approved before completion. Current status: ' . $adjustment->status,
            ], 422);
        }

        DB::beginTransaction();
        try {
            foreach ($adjustment->items as $item) {
                // Update or create inventory
                $inventory = Inventory::firstOrCreate(
                    [
                        'store_id' => $adjustment->store_id,
                        'product_id' => $item->product_id,
                    ],
                    [
                        'quantity_on_hand' => 0,
                        'reorder_level' => 10,
                        'reorder_quantity' => 50,
                    ]
                );

                $newQuantity = $inventory->quantity_on_hand + $item->quantity_change;
                $inventory->update(['quantity_on_hand' => $newQuantity]);

                // Record transaction
                InventoryTransaction::create([
                    'store_id' => $adjustment->store_id,
                    'product_id' => $item->product_id,
                    'batch_id' => $item->batch_id,
                    'transaction_type' => 'adjustment',
                    'quantity_change' => $item->quantity_change,
                    'quantity_before' => $inventory->quantity_on_hand - $item->quantity_change,
                    'quantity_after' => $newQuantity,
                    'cost_per_unit' => $item->unit_cost,
                    'reference_id' => $adjustment->id,
                    'reference_type' => 'stock_adjustment',
                    'reason' => $item->item_reason ?? $adjustment->reason,
                    'created_by' => auth()->id(),
                ]);

                // Update batch if specified
                if ($item->batch_id) {
                    $batch = StockBatch::find($item->batch_id);
                    if ($batch) {
                        $batch->update([
                            'quantity_remaining' => $batch->quantity_remaining + $item->quantity_change,
                        ]);
                    }
                }
            }

            $adjustment->update([
                'status' => StockAdjustment::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Adjustment completed successfully. Inventory has been updated.',
                'adjustment' => $adjustment->load(['store', 'creator', 'approver', 'items.product']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to complete adjustment.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reject stock adjustment
     */
    public function rejectAdjustment(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $adjustment = StockAdjustment::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($id);

        if (!$adjustment) {
            return response()->json(['message' => 'Adjustment not found.'], 404);
        }

        if ($adjustment->status !== StockAdjustment::STATUS_PENDING) {
            return response()->json([
                'message' => 'Only pending adjustments can be rejected.',
            ], 422);
        }

        $adjustment->update([
            'status' => StockAdjustment::STATUS_REJECTED,
            'notes' => ($adjustment->notes ? $adjustment->notes . "\n" : '') . 
                       'Rejected: ' . ($request->reason ?? 'No reason provided'),
        ]);

        return response()->json([
            'message' => 'Adjustment rejected.',
            'adjustment' => $adjustment->load(['store', 'creator', 'items.product']),
        ]);
    }

    /**
     * Get adjustment types
     */
    public function adjustmentTypes(): JsonResponse
    {
        return response()->json([
            'adjustment_types' => StockAdjustment::getAdjustmentTypes(),
        ]);
    }

    // ==================== STOCK COUNTS ====================

    /**
     * List stock counts
     */
    public function stockCounts(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with(['store', 'creator', 'category']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->filled('count_type')) {
            $query->where('count_type', $request->count_type);
        }

        $query->orderBy('created_at', 'desc');

        $perPage = min($request->input('per_page', 25), 100);
        $counts = $query->paginate($perPage);

        return response()->json($counts);
    }

    /**
     * Create a new stock count
     */
    public function createStockCount(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'count_type' => 'required|string|in:full,cycle,spot,category',
            'category_id' => 'required_if:count_type,category|nullable|uuid|exists:product_categories,id',
            'location_filter' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'product_ids' => 'nullable|array', // For spot counts
            'product_ids.*' => 'uuid|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $storeId = $request->store_id;

        DB::beginTransaction();
        try {
            // Create count header
            $stockCount = StockCount::create([
                'store_id' => $storeId,
                'count_number' => StockCount::generateCountNumber($storeId),
                'count_type' => $request->count_type,
                'status' => StockCount::STATUS_DRAFT,
                'category_id' => $request->category_id,
                'location_filter' => $request->location_filter,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            // Build query for items to count
            $inventoryQuery = Inventory::where('store_id', $storeId)
                ->whereHas('product', function ($q) use ($tenantId) {
                    $q->where('tenant_id', $tenantId)
                      ->where('is_active', true)
                      ->where('track_inventory', true);
                })
                ->with('product');

            // Apply filters based on count type
            if ($request->count_type === 'category' && $request->filled('category_id')) {
                $inventoryQuery->whereHas('product', function ($q) use ($request) {
                    $q->where('category_id', $request->category_id);
                });
            }

            if ($request->filled('location_filter')) {
                $inventoryQuery->where('location_in_store', 'like', "%{$request->location_filter}%");
            }

            if ($request->count_type === 'spot' && $request->filled('product_ids')) {
                $inventoryQuery->whereIn('product_id', $request->product_ids);
            }

            $inventoryItems = $inventoryQuery->get();

            // Create count items
            foreach ($inventoryItems as $inventory) {
                StockCountItem::create([
                    'stock_count_id' => $stockCount->id,
                    'product_id' => $inventory->product_id,
                    'variant_id' => $inventory->variant_id,
                    'expected_quantity' => $inventory->quantity_on_hand,
                    'unit_cost' => $inventory->product->cost_price,
                ]);
            }

            $stockCount->update([
                'total_items_expected' => $inventoryItems->count(),
            ]);

            DB::commit();

            $stockCount->load(['store', 'creator', 'category']);
            $stockCount->items_count = $inventoryItems->count();

            return response()->json([
                'message' => 'Stock count created successfully.',
                'stock_count' => $stockCount,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create stock count.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Start stock count
     */
    public function startStockCount(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($id);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        if (!$stockCount->canBeStarted()) {
            return response()->json([
                'message' => 'Stock count cannot be started. Current status: ' . $stockCount->status,
            ], 422);
        }

        $stockCount->update([
            'status' => StockCount::STATUS_IN_PROGRESS,
            'started_at' => now(),
        ]);

        return response()->json([
            'message' => 'Stock count started.',
            'stock_count' => $stockCount->load(['store', 'creator']),
        ]);
    }

    /**
     * Get stock count details with items
     */
    public function showStockCount(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })
        ->with(['store', 'creator', 'completer', 'category', 'items.product', 'items.counter'])
        ->find($id);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        return response()->json($stockCount);
    }

    /**
     * Record count for an item
     */
    public function recordCount(Request $request, string $countId, string $itemId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'counted_quantity' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($countId);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        if ($stockCount->status !== StockCount::STATUS_IN_PROGRESS) {
            return response()->json([
                'message' => 'Stock count must be in progress to record counts.',
            ], 422);
        }

        $item = $stockCount->items()->find($itemId);

        if (!$item) {
            return response()->json(['message' => 'Count item not found.'], 404);
        }

        $item->recordCount(
            $request->counted_quantity,
            auth()->id(),
            $request->notes
        );

        return response()->json([
            'message' => 'Count recorded successfully.',
            'item' => $item->load('product'),
        ]);
    }

    /**
     * Bulk record counts
     */
    public function bulkRecordCounts(Request $request, string $countId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'counts' => 'required|array|min:1',
            'counts.*.item_id' => 'required|uuid|exists:stock_count_items,id',
            'counts.*.counted_quantity' => 'required|numeric|min:0',
            'counts.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($countId);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        if ($stockCount->status !== StockCount::STATUS_IN_PROGRESS) {
            return response()->json([
                'message' => 'Stock count must be in progress to record counts.',
            ], 422);
        }

        $recorded = 0;

        foreach ($request->counts as $countData) {
            $item = $stockCount->items()->find($countData['item_id']);
            if ($item) {
                $item->recordCount(
                    $countData['counted_quantity'],
                    auth()->id(),
                    $countData['notes'] ?? null
                );
                $recorded++;
            }
        }

        return response()->json([
            'message' => "Successfully recorded {$recorded} counts.",
            'recorded_count' => $recorded,
        ]);
    }

    /**
     * Complete stock count
     */
    public function completeStockCount(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with('items')->find($id);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        if (!$stockCount->canBeCompleted()) {
            return response()->json([
                'message' => 'Stock count cannot be completed. Current status: ' . $stockCount->status,
            ], 422);
        }

        // Check if all items are counted
        $uncounted = $stockCount->items()->whereNull('counted_quantity')->count();
        if ($uncounted > 0) {
            return response()->json([
                'message' => "{$uncounted} items have not been counted yet.",
                'uncounted_count' => $uncounted,
            ], 422);
        }

        $stockCount->recalculateSummary();

        $stockCount->update([
            'status' => StockCount::STATUS_COMPLETED,
            'completed_by' => auth()->id(),
            'completed_at' => now(),
        ]);

        // Update last_counted_at for inventories
        foreach ($stockCount->items as $item) {
            Inventory::where('store_id', $stockCount->store_id)
                ->where('product_id', $item->product_id)
                ->update(['last_counted_at' => now()]);
        }

        return response()->json([
            'message' => 'Stock count completed successfully.',
            'stock_count' => $stockCount->load(['store', 'creator', 'completer']),
            'summary' => [
                'total_items' => $stockCount->total_items_expected,
                'items_with_variance' => $stockCount->items_with_variance,
                'total_variance_value' => $stockCount->total_variance_value,
            ],
        ]);
    }

    /**
     * Reconcile stock count (create adjustments for variances)
     */
    public function reconcileStockCount(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with('items.product')->find($id);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        if (!$stockCount->canBeReconciled()) {
            return response()->json([
                'message' => 'Stock count cannot be reconciled. It must be completed and have variances.',
            ], 422);
        }

        $itemsWithVariance = $stockCount->items()->withVariance()->get();

        if ($itemsWithVariance->isEmpty()) {
            return response()->json([
                'message' => 'No variances to reconcile.',
            ]);
        }

        DB::beginTransaction();
        try {
            // Create adjustment for variances
            $adjustment = StockAdjustment::create([
                'store_id' => $stockCount->store_id,
                'adjustment_number' => StockAdjustment::generateAdjustmentNumber($stockCount->store_id),
                'adjustment_type' => StockAdjustment::TYPE_COUNT_VARIANCE,
                'status' => StockAdjustment::STATUS_PENDING,
                'reason' => "Reconciliation from stock count {$stockCount->count_number}",
                'stock_count_id' => $stockCount->id,
                'created_by' => auth()->id(),
            ]);

            $totalValueChange = 0;

            foreach ($itemsWithVariance as $item) {
                StockAdjustmentItem::create([
                    'adjustment_id' => $adjustment->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'batch_id' => $item->batch_id,
                    'quantity_before' => $item->expected_quantity,
                    'quantity_change' => $item->variance,
                    'quantity_after' => $item->counted_quantity,
                    'unit_cost' => $item->unit_cost,
                    'value_change' => $item->variance_value,
                    'item_reason' => $item->variance_reason ?? 'Count variance',
                ]);

                $totalValueChange += $item->variance_value;

                // Mark item as reconciled
                $item->update(['is_reconciled' => true]);
            }

            $adjustment->update(['total_value_change' => $totalValueChange]);

            $stockCount->update(['status' => StockCount::STATUS_RECONCILED]);

            DB::commit();

            return response()->json([
                'message' => 'Stock count reconciled successfully. Adjustment created pending approval.',
                'adjustment' => $adjustment->load(['items.product']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to reconcile stock count.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get discrepancy report for a count
     */
    public function countDiscrepancies(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $stockCount = StockCount::whereHas('store', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($id);

        if (!$stockCount) {
            return response()->json(['message' => 'Stock count not found.'], 404);
        }

        $discrepancies = $stockCount->items()
            ->withVariance()
            ->with(['product', 'counter'])
            ->orderBy('variance_value', 'asc')
            ->get();

        $summary = [
            'total_items_with_variance' => $discrepancies->count(),
            'total_negative_variance' => $discrepancies->where('variance', '<', 0)->sum('variance'),
            'total_positive_variance' => $discrepancies->where('variance', '>', 0)->sum('variance'),
            'total_negative_value' => $discrepancies->where('variance_value', '<', 0)->sum('variance_value'),
            'total_positive_value' => $discrepancies->where('variance_value', '>', 0)->sum('variance_value'),
            'net_variance_value' => $discrepancies->sum('variance_value'),
        ];

        return response()->json([
            'stock_count' => $stockCount,
            'summary' => $summary,
            'discrepancies' => $discrepancies,
        ]);
    }

    /**
     * Get count types
     */
    public function countTypes(): JsonResponse
    {
        return response()->json([
            'count_types' => StockCount::getCountTypes(),
        ]);
    }

    /**
     * Get variance reasons
     */
    public function varianceReasons(): JsonResponse
    {
        return response()->json([
            'variance_reasons' => StockCountItem::getVarianceReasons(),
        ]);
    }
}
