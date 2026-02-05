<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\StockBatch;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use App\Models\StockCount;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InventoryReportController extends Controller
{
    /**
     * Get inventory summary report
     */
    public function summary(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Inventory::whereHas('product', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->with(['product', 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $inventories = $query->get();

        // Calculate totals
        $totalItems = $inventories->count();
        $totalQuantity = $inventories->sum('quantity_on_hand');
        $totalValueAtCost = $inventories->sum(fn($i) => $i->quantity_on_hand * $i->product->cost_price);
        $totalValueAtRetail = $inventories->sum(fn($i) => $i->quantity_on_hand * $i->product->selling_price);

        // Stock status breakdown
        $lowStock = $inventories->filter(fn($i) => $i->quantity_on_hand <= $i->reorder_level && $i->quantity_on_hand > 0)->count();
        $outOfStock = $inventories->filter(fn($i) => $i->quantity_on_hand <= 0)->count();
        $overstocked = $inventories->filter(fn($i) => $i->maximum_stock_level && $i->quantity_on_hand > $i->maximum_stock_level)->count();
        $inStock = $inventories->filter(fn($i) => $i->quantity_on_hand > $i->reorder_level)->count();

        // By store breakdown
        $byStore = $inventories->groupBy('store_id')->map(function ($items) {
            $store = $items->first()->store;
            return [
                'store' => $store->only(['id', 'store_name']),
                'total_items' => $items->count(),
                'total_quantity' => $items->sum('quantity_on_hand'),
                'total_value' => round($items->sum(fn($i) => $i->quantity_on_hand * $i->product->cost_price), 2),
                'low_stock_count' => $items->filter(fn($i) => $i->quantity_on_hand <= $i->reorder_level && $i->quantity_on_hand > 0)->count(),
                'out_of_stock_count' => $items->filter(fn($i) => $i->quantity_on_hand <= 0)->count(),
            ];
        })->values();

        return response()->json([
            'summary' => [
                'total_items' => $totalItems,
                'total_quantity' => round($totalQuantity, 2),
                'total_value_at_cost' => round($totalValueAtCost, 2),
                'total_value_at_retail' => round($totalValueAtRetail, 2),
                'potential_profit' => round($totalValueAtRetail - $totalValueAtCost, 2),
            ],
            'stock_status' => [
                'in_stock' => $inStock,
                'low_stock' => $lowStock,
                'out_of_stock' => $outOfStock,
                'overstocked' => $overstocked,
            ],
            'by_store' => $byStore,
        ]);
    }

    /**
     * Get inventory movement report
     */
    public function movement(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        $query = InventoryTransaction::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Filter by product
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by transaction type
        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        $transactions = $query->with(['product', 'store', 'creator'])->get();

        // Group by transaction type
        $byType = $transactions->groupBy('transaction_type')->map(function ($items, $type) {
            return [
                'type' => $type,
                'count' => $items->count(),
                'total_quantity_change' => $items->sum('quantity_change'),
                'total_value' => round($items->sum(fn($t) => abs($t->quantity_change) * ($t->cost_per_unit ?? 0)), 2),
            ];
        })->values();

        // Summary by movement direction
        $inbound = $transactions->filter(fn($t) => $t->quantity_change > 0);
        $outbound = $transactions->filter(fn($t) => $t->quantity_change < 0);

        return response()->json([
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
            'summary' => [
                'total_transactions' => $transactions->count(),
                'inbound' => [
                    'count' => $inbound->count(),
                    'total_quantity' => $inbound->sum('quantity_change'),
                    'total_value' => round($inbound->sum(fn($t) => $t->quantity_change * ($t->cost_per_unit ?? 0)), 2),
                ],
                'outbound' => [
                    'count' => $outbound->count(),
                    'total_quantity' => abs($outbound->sum('quantity_change')),
                    'total_value' => round(abs($outbound->sum(fn($t) => $t->quantity_change * ($t->cost_per_unit ?? 0))), 2),
                ],
            ],
            'by_transaction_type' => $byType,
            'transaction_types' => [
                'sale' => 'Sales',
                'purchase_receipt' => 'Purchase Receipt',
                'adjustment' => 'Stock Adjustment',
                'transfer_out' => 'Transfer Out',
                'transfer_in' => 'Transfer In',
                'write_off' => 'Write Off',
                'initial_stock' => 'Initial Stock',
            ],
        ]);
    }

    /**
     * Get stock aging report
     */
    public function aging(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = StockBatch::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->where('quantity_remaining', '>', 0)
            ->with(['product', 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $batches = $query->get();

        // Age buckets (days since received)
        $ageBuckets = [
            '0-30' => ['min' => 0, 'max' => 30],
            '31-60' => ['min' => 31, 'max' => 60],
            '61-90' => ['min' => 61, 'max' => 90],
            '91-180' => ['min' => 91, 'max' => 180],
            '180+' => ['min' => 181, 'max' => 9999],
        ];

        $agingReport = [];

        foreach ($ageBuckets as $bucket => $range) {
            $bucketBatches = $batches->filter(function ($batch) use ($range) {
                $age = now()->diffInDays($batch->received_date);
                return $age >= $range['min'] && $age <= $range['max'];
            });

            $agingReport[$bucket] = [
                'batch_count' => $bucketBatches->count(),
                'total_quantity' => $bucketBatches->sum('quantity_remaining'),
                'total_value' => round($bucketBatches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost), 2),
            ];
        }

        // Top aged products
        $agedProducts = $batches->filter(function ($batch) {
            return now()->diffInDays($batch->received_date) > 90;
        })->groupBy('product_id')->map(function ($productBatches) {
            $product = $productBatches->first()->product;
            return [
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'total_quantity' => $productBatches->sum('quantity_remaining'),
                'total_value' => round($productBatches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost), 2),
                'oldest_batch_age' => $productBatches->max(fn($b) => now()->diffInDays($b->received_date)),
            ];
        })->sortByDesc('total_value')->values()->take(20);

        return response()->json([
            'aging_buckets' => $agingReport,
            'summary' => [
                'total_batches' => $batches->count(),
                'total_quantity' => $batches->sum('quantity_remaining'),
                'total_value' => round($batches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost), 2),
            ],
            'top_aged_products' => $agedProducts,
        ]);
    }

    /**
     * Get product performance report
     */
    public function productPerformance(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        $query = Product::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['product_category']);

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->get();

        $performance = $products->map(function ($product) use ($dateFrom, $dateTo, $request) {
            // Get sales data
            $salesQuery = SaleItem::where('product_id', $product->id)
                ->whereHas('sale', function ($q) use ($dateFrom, $dateTo, $request) {
                    $q->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59']);
                    if ($request->filled('store_id')) {
                        $q->where('store_id', $request->store_id);
                    }
                });

            $quantitySold = $salesQuery->sum('quantity');
            $revenue = $salesQuery->sum('line_total');
            $cogs = $quantitySold * $product->cost_price;
            $grossProfit = $revenue - $cogs;
            $profitMargin = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0;

            // Get current stock
            $stockQuery = Inventory::where('product_id', $product->id);
            if ($request->filled('store_id')) {
                $stockQuery->where('store_id', $request->store_id);
            }
            $currentStock = $stockQuery->sum('quantity_on_hand');

            return [
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'category' => $product->product_category?->category_name,
                'quantity_sold' => $quantitySold,
                'revenue' => round($revenue, 2),
                'cogs' => round($cogs, 2),
                'gross_profit' => round($grossProfit, 2),
                'profit_margin_percent' => round($profitMargin, 2),
                'current_stock' => $currentStock,
                'stock_value' => round($currentStock * $product->cost_price, 2),
            ];
        })->filter(fn($p) => $p['quantity_sold'] > 0 || $p['current_stock'] > 0);

        // Calculate totals
        $totals = [
            'total_revenue' => $performance->sum('revenue'),
            'total_cogs' => $performance->sum('cogs'),
            'total_gross_profit' => $performance->sum('gross_profit'),
            'total_stock_value' => $performance->sum('stock_value'),
        ];

        // Sort by revenue
        $sorted = $performance->sortByDesc('revenue')->values();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'totals' => $totals,
            'products' => $sorted,
        ]);
    }

    /**
     * Get ABC analysis (Pareto analysis)
     */
    public function abcAnalysis(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->input('date_from', now()->subDays(90)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        // Get sales by product
        $salesData = SaleItem::whereHas('sale', function ($q) use ($dateFrom, $dateTo, $request, $tenantId) {
                $q->whereHas('store', function ($sq) use ($tenantId) {
                    $sq->where('tenant_id', $tenantId);
                })
                ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59']);

                if ($request->filled('store_id')) {
                    $q->where('store_id', $request->store_id);
                }
            })
            ->select('product_id', DB::raw('SUM(line_total) as total_revenue'))
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenue = $salesData->sum('total_revenue');

        // Calculate cumulative percentages and assign classes
        $cumulativeRevenue = 0;
        $analysisData = $salesData->map(function ($item) use ($totalRevenue, &$cumulativeRevenue) {
            $cumulativeRevenue += $item->total_revenue;
            $cumulativePercent = ($cumulativeRevenue / $totalRevenue) * 100;

            $product = Product::find($item->product_id);

            // ABC Classification
            if ($cumulativePercent <= 80) {
                $class = 'A'; // Top 80% of revenue
            } elseif ($cumulativePercent <= 95) {
                $class = 'B'; // Next 15% of revenue
            } else {
                $class = 'C'; // Bottom 5% of revenue
            }

            return [
                'product_id' => $item->product_id,
                'product_name' => $product?->product_name,
                'product_code' => $product?->product_code,
                'revenue' => round($item->total_revenue, 2),
                'revenue_percent' => round(($item->total_revenue / $totalRevenue) * 100, 2),
                'cumulative_percent' => round($cumulativePercent, 2),
                'abc_class' => $class,
            ];
        });

        // Summary by class
        $byClass = $analysisData->groupBy('abc_class')->map(function ($items, $class) use ($totalRevenue) {
            return [
                'class' => $class,
                'product_count' => $items->count(),
                'total_revenue' => round($items->sum('revenue'), 2),
                'revenue_percent' => round(($items->sum('revenue') / $totalRevenue) * 100, 2),
            ];
        })->values();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'total_revenue' => round($totalRevenue, 2),
            'total_products' => $analysisData->count(),
            'class_summary' => $byClass,
            'classification_rules' => [
                'A' => 'Products contributing to 80% of revenue (high value)',
                'B' => 'Products contributing to next 15% of revenue (medium value)',
                'C' => 'Products contributing to bottom 5% of revenue (low value)',
            ],
            'products' => $analysisData,
        ]);
    }

    /**
     * Get adjustment history report
     */
    public function adjustments(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        $query = StockAdjustment::whereHas('store', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->with(['store', 'creator', 'items']);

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

        $adjustments = $query->get();

        // Summary by type
        $byType = $adjustments->groupBy('adjustment_type')->map(function ($items, $type) {
            return [
                'type' => $type,
                'count' => $items->count(),
                'total_value_change' => round($items->sum('total_value_change'), 2),
            ];
        })->values();

        // Summary by status
        $byStatus = $adjustments->groupBy('status')->map(function ($items, $status) {
            return [
                'status' => $status,
                'count' => $items->count(),
                'total_value_change' => round($items->sum('total_value_change'), 2),
            ];
        })->values();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'summary' => [
                'total_adjustments' => $adjustments->count(),
                'total_value_change' => round($adjustments->sum('total_value_change'), 2),
                'positive_adjustments' => round($adjustments->where('total_value_change', '>', 0)->sum('total_value_change'), 2),
                'negative_adjustments' => round($adjustments->where('total_value_change', '<', 0)->sum('total_value_change'), 2),
            ],
            'by_type' => $byType,
            'by_status' => $byStatus,
        ]);
    }

    /**
     * Get stock count accuracy report
     */
    public function countAccuracy(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->input('date_from', now()->subDays(90)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        $query = StockCount::whereHas('store', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->whereIn('status', ['completed', 'reconciled'])
            ->whereBetween('completed_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->with(['store', 'items']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $counts = $query->get();

        // Calculate accuracy metrics
        $totalItems = 0;
        $itemsWithVariance = 0;
        $totalVarianceValue = 0;
        $totalExpectedValue = 0;

        foreach ($counts as $count) {
            $totalItems += $count->total_items_expected;
            $itemsWithVariance += $count->items_with_variance;
            $totalVarianceValue += abs($count->total_variance_value);

            foreach ($count->items as $item) {
                $totalExpectedValue += $item->expected_quantity * ($item->unit_cost ?? 0);
            }
        }

        $accuracyRate = $totalItems > 0
            ? (($totalItems - $itemsWithVariance) / $totalItems) * 100
            : 100;

        $valueAccuracy = $totalExpectedValue > 0
            ? (1 - ($totalVarianceValue / $totalExpectedValue)) * 100
            : 100;

        // By store
        $byStore = $counts->groupBy('store_id')->map(function ($storeCounts) {
            $store = $storeCounts->first()->store;
            $storeItems = $storeCounts->sum('total_items_expected');
            $storeVariances = $storeCounts->sum('items_with_variance');

            return [
                'store' => $store->only(['id', 'store_name']),
                'count_sessions' => $storeCounts->count(),
                'total_items_counted' => $storeItems,
                'items_with_variance' => $storeVariances,
                'accuracy_rate' => $storeItems > 0 ? round((($storeItems - $storeVariances) / $storeItems) * 100, 2) : 100,
                'total_variance_value' => round($storeCounts->sum(fn($c) => abs($c->total_variance_value)), 2),
            ];
        })->values();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'summary' => [
                'total_count_sessions' => $counts->count(),
                'total_items_counted' => $totalItems,
                'items_with_variance' => $itemsWithVariance,
                'accuracy_rate_by_items' => round($accuracyRate, 2),
                'accuracy_rate_by_value' => round($valueAccuracy, 2),
                'total_variance_value' => round($totalVarianceValue, 2),
            ],
            'by_store' => $byStore,
        ]);
    }

    /**
     * Get reorder report
     */
    public function reorderReport(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Inventory::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)
                  ->where('track_inventory', true)
                  ->where('is_active', true);
            })
            ->whereColumn('quantity_on_hand', '<=', 'reorder_level')
            ->with(['product.suppliers' => function ($q) {
                $q->where('is_active', true)->orderBy('pivot_is_preferred', 'desc');
            }, 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $items = $query->get();

        $reorderList = $items->map(function ($inventory) {
            $product = $inventory->product;
            $preferredSupplier = $product->suppliers->first();

            $orderQuantity = max(
                $inventory->reorder_quantity,
                $inventory->reorder_level - $inventory->quantity_on_hand + $inventory->reorder_quantity
            );

            $unitPrice = $preferredSupplier
                ? $preferredSupplier->pivot->unit_price
                : $product->cost_price;

            return [
                'inventory_id' => $inventory->id,
                'store' => $inventory->store->only(['id', 'store_name']),
                'product' => $product->only(['id', 'product_name', 'product_code', 'barcode', 'unit_of_measure']),
                'current_stock' => $inventory->quantity_on_hand,
                'reorder_level' => $inventory->reorder_level,
                'suggested_order_qty' => ceil($orderQuantity),
                'unit_price' => $unitPrice,
                'estimated_cost' => round(ceil($orderQuantity) * $unitPrice, 2),
                'preferred_supplier' => $preferredSupplier ? $preferredSupplier->only(['id', 'supplier_name']) : null,
                'lead_time_days' => $preferredSupplier ? $preferredSupplier->pivot->lead_time_days : null,
                'is_out_of_stock' => $inventory->quantity_on_hand <= 0,
            ];
        })->sortBy('current_stock')->values();

        // Group by supplier for easy PO creation
        $bySupplier = $reorderList->groupBy(fn($item) => $item['preferred_supplier']['id'] ?? 'no_supplier')
            ->map(function ($items, $supplierId) {
                $supplier = $items->first()['preferred_supplier'];
                return [
                    'supplier' => $supplier,
                    'items_count' => $items->count(),
                    'total_estimated_cost' => $items->sum('estimated_cost'),
                    'items' => $items->values(),
                ];
            })->values();

        return response()->json([
            'summary' => [
                'total_items_to_reorder' => $reorderList->count(),
                'out_of_stock_items' => $reorderList->where('is_out_of_stock', true)->count(),
                'total_estimated_cost' => round($reorderList->sum('estimated_cost'), 2),
            ],
            'by_supplier' => $bySupplier,
            'all_items' => $reorderList,
        ]);
    }
}
