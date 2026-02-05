<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\StockBatch;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StockBatchController extends Controller
{
    /**
     * List batches with filtering
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = StockBatch::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with(['product', 'store', 'purchase_order']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Filter by product
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'in_stock':
                    $query->where('quantity_remaining', '>', 0);
                    break;
                case 'depleted':
                    $query->where('quantity_remaining', '<=', 0);
                    break;
                case 'expiring':
                    $days = $request->input('expiry_days', 30);
                    $query->where('quantity_remaining', '>', 0)
                          ->whereNotNull('expiry_date')
                          ->where('expiry_date', '<=', now()->addDays($days))
                          ->where('expiry_date', '>', now());
                    break;
                case 'expired':
                    $query->where('quantity_remaining', '>', 0)
                          ->whereNotNull('expiry_date')
                          ->where('expiry_date', '<', now());
                    break;
            }
        }

        // Search by batch number
        if ($request->filled('search')) {
            $query->where('batch_number', 'like', "%{$request->search}%");
        }

        // Sort
        $sortBy = $request->input('sort_by', 'received_date');
        $sortDir = $request->input('sort_dir', 'desc');

        if ($sortBy === 'expiry') {
            $query->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                  ->orderBy('expiry_date', $sortDir);
        } else {
            $query->orderBy($sortBy, $sortDir);
        }

        $perPage = min($request->input('per_page', 50), 200);
        $batches = $query->paginate($perPage);

        return response()->json($batches);
    }

    /**
     * Get batch details
     */
    public function show(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $batch = StockBatch::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })
        ->with(['product', 'store', 'purchase_order', 'inventory_transactions'])
        ->find($id);

        if (!$batch) {
            return response()->json(['message' => 'Batch not found.'], 404);
        }

        return response()->json($batch);
    }

    /**
     * Get batches for a product (FIFO order)
     */
    public function productBatches(Request $request, string $productId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($productId);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $query = StockBatch::where('product_id', $productId)
            ->where('quantity_remaining', '>', 0)
            ->with('store');

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Sort by FIFO (oldest first) or FEFO (earliest expiry first)
        $method = $request->input('method', 'fifo');

        if ($method === 'fefo') {
            // First-Expiry-First-Out: prioritize by expiry date, then by received date
            $query->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                  ->orderBy('expiry_date', 'asc')
                  ->orderBy('received_date', 'asc');
        } else {
            // First-In-First-Out: by received date
            $query->orderBy('received_date', 'asc');
        }

        $batches = $query->get();

        // Calculate totals
        $totalQuantity = $batches->sum('quantity_remaining');
        $totalValue = $batches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost);
        $weightedAvgCost = $totalQuantity > 0 ? $totalValue / $totalQuantity : 0;

        return response()->json([
            'product' => $product->only(['id', 'product_name', 'product_code']),
            'summary' => [
                'total_quantity' => $totalQuantity,
                'total_value' => round($totalValue, 2),
                'weighted_average_cost' => round($weightedAvgCost, 2),
                'batch_count' => $batches->count(),
            ],
            'batches' => $batches,
        ]);
    }

    /**
     * Get expired batches
     */
    public function expired(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = StockBatch::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now())
            ->with(['product', 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $batches = $query->orderBy('expiry_date', 'asc')->get();

        $totalValue = $batches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost);

        return response()->json([
            'total_expired_batches' => $batches->count(),
            'total_expired_quantity' => $batches->sum('quantity_remaining'),
            'total_expired_value' => round($totalValue, 2),
            'batches' => $batches,
        ]);
    }

    /**
     * Get expiring soon batches
     */
    public function expiringSoon(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $days = $request->input('days', 30);

        $query = StockBatch::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now())
            ->where('expiry_date', '<=', now()->addDays($days))
            ->with(['product', 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $batches = $query->orderBy('expiry_date', 'asc')->get();

        // Group by days until expiry
        $grouped = $batches->groupBy(function ($batch) {
            $daysLeft = now()->diffInDays($batch->expiry_date, false);
            if ($daysLeft <= 7) return 'within_7_days';
            if ($daysLeft <= 14) return 'within_14_days';
            return 'within_30_days';
        });

        return response()->json([
            'days_threshold' => $days,
            'total_batches' => $batches->count(),
            'total_quantity' => $batches->sum('quantity_remaining'),
            'total_value' => round($batches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost), 2),
            'summary' => [
                'within_7_days' => [
                    'count' => ($grouped['within_7_days'] ?? collect())->count(),
                    'quantity' => ($grouped['within_7_days'] ?? collect())->sum('quantity_remaining'),
                ],
                'within_14_days' => [
                    'count' => ($grouped['within_14_days'] ?? collect())->count(),
                    'quantity' => ($grouped['within_14_days'] ?? collect())->sum('quantity_remaining'),
                ],
                'within_30_days' => [
                    'count' => ($grouped['within_30_days'] ?? collect())->count(),
                    'quantity' => ($grouped['within_30_days'] ?? collect())->sum('quantity_remaining'),
                ],
            ],
            'batches' => $batches,
        ]);
    }

    /**
     * Get inventory valuation (using different costing methods)
     */
    public function valuation(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $method = $request->input('method', 'weighted_average'); // fifo, weighted_average

        $query = Product::where('tenant_id', $tenantId)
            ->where('track_inventory', true)
            ->where('is_active', true)
            ->with(['inventories' => function ($q) use ($request) {
                if ($request->filled('store_id')) {
                    $q->where('store_id', $request->store_id);
                }
            }, 'stock_batches' => function ($q) use ($request) {
                $q->where('quantity_remaining', '>', 0);
                if ($request->filled('store_id')) {
                    $q->where('store_id', $request->store_id);
                }
            }]);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->whereHas('inventories', function ($q) use ($request) {
                $q->where('store_id', $request->store_id);
            });
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->get();

        $valuationData = $products->map(function ($product) use ($method) {
            $totalQuantity = $product->inventories->sum('quantity_on_hand');
            $batches = $product->stock_batches;

            if ($method === 'fifo') {
                // FIFO valuation: value based on oldest batches first
                $value = 0;
                $remaining = $totalQuantity;

                $sortedBatches = $batches->sortBy('received_date');

                foreach ($sortedBatches as $batch) {
                    if ($remaining <= 0) break;

                    $useQty = min($batch->quantity_remaining, $remaining);
                    $value += $useQty * $batch->unit_cost;
                    $remaining -= $useQty;
                }

                // If we have more inventory than batches track, use last known cost
                if ($remaining > 0) {
                    $lastCost = $batches->last()?->unit_cost ?? $product->cost_price;
                    $value += $remaining * $lastCost;
                }

                $unitCost = $totalQuantity > 0 ? $value / $totalQuantity : $product->cost_price;
            } else {
                // Weighted Average: total value / total quantity
                $totalBatchValue = $batches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost);
                $totalBatchQty = $batches->sum('quantity_remaining');

                if ($totalBatchQty > 0) {
                    $unitCost = $totalBatchValue / $totalBatchQty;
                    $value = $totalQuantity * $unitCost;
                } else {
                    $unitCost = $product->cost_price;
                    $value = $totalQuantity * $unitCost;
                }
            }

            return [
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'category' => $product->product_category?->category_name,
                'quantity_on_hand' => $totalQuantity,
                'unit_cost' => round($unitCost, 2),
                'total_value' => round($value, 2),
                'selling_price' => $product->selling_price,
                'potential_revenue' => round($totalQuantity * $product->selling_price, 2),
                'potential_profit' => round($totalQuantity * ($product->selling_price - $unitCost), 2),
            ];
        })->filter(fn($item) => $item['quantity_on_hand'] > 0);

        $summary = [
            'method' => $method === 'fifo' ? 'FIFO (First-In-First-Out)' : 'Weighted Average Cost',
            'total_products' => $valuationData->count(),
            'total_quantity' => $valuationData->sum('quantity_on_hand'),
            'total_inventory_value' => round($valuationData->sum('total_value'), 2),
            'total_potential_revenue' => round($valuationData->sum('potential_revenue'), 2),
            'total_potential_profit' => round($valuationData->sum('potential_profit'), 2),
        ];

        $perPage = min($request->input('per_page', 50), 200);
        $page = $request->input('page', 1);

        $paginatedData = $valuationData->forPage($page, $perPage)->values();

        return response()->json([
            'summary' => $summary,
            'products' => $paginatedData,
            'pagination' => [
                'current_page' => (int) $page,
                'per_page' => $perPage,
                'total' => $valuationData->count(),
                'last_page' => ceil($valuationData->count() / $perPage),
            ],
        ]);
    }

    /**
     * Update batch information
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $batch = StockBatch::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($id);

        if (!$batch) {
            return response()->json(['message' => 'Batch not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'unit_cost' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $batch->update($request->only(['batch_number', 'expiry_date', 'unit_cost']));

        return response()->json([
            'message' => 'Batch updated successfully.',
            'batch' => $batch->load(['product', 'store']),
        ]);
    }

    /**
     * Write off batch (for expired/damaged goods)
     */
    public function writeOff(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $batch = StockBatch::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with('product')->find($id);

        if (!$batch) {
            return response()->json(['message' => 'Batch not found.'], 404);
        }

        if ($batch->quantity_remaining <= 0) {
            return response()->json(['message' => 'Batch has no remaining quantity.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'quantity' => 'required|numeric|min:0.001|max:' . $batch->quantity_remaining,
            'reason' => 'required|string|in:expired,damaged,lost,other',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $writeOffQty = $request->quantity;
            $reason = $request->reason;

            // Update batch
            $batch->update([
                'quantity_remaining' => $batch->quantity_remaining - $writeOffQty,
            ]);

            // Update inventory
            $inventory = Inventory::where('store_id', $batch->store_id)
                ->where('product_id', $batch->product_id)
                ->first();

            if ($inventory) {
                $quantityBefore = $inventory->quantity_on_hand;
                $inventory->update([
                    'quantity_on_hand' => $quantityBefore - $writeOffQty,
                ]);

                // Record transaction
                InventoryTransaction::create([
                    'store_id' => $batch->store_id,
                    'product_id' => $batch->product_id,
                    'batch_id' => $batch->id,
                    'transaction_type' => 'write_off',
                    'quantity_change' => -$writeOffQty,
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $inventory->quantity_on_hand,
                    'cost_per_unit' => $batch->unit_cost,
                    'reason' => "Write-off ({$reason}): " . ($request->notes ?? ''),
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Batch written off successfully.',
                'batch' => $batch->fresh(['product', 'store']),
                'write_off_value' => round($writeOffQty * $batch->unit_cost, 2),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to write off batch.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get batch history (transactions)
     */
    public function history(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $batch = StockBatch::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->find($id);

        if (!$batch) {
            return response()->json(['message' => 'Batch not found.'], 404);
        }

        $transactions = InventoryTransaction::where('batch_id', $id)
            ->with('creator')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'batch' => $batch->load(['product', 'store']),
            'transactions' => $transactions,
        ]);
    }
}
