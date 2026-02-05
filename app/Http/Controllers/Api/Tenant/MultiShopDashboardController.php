<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\InventoryTransfer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MultiShopDashboardController extends Controller
{
    protected StoreAccessService $storeAccessService;

    public function __construct(StoreAccessService $storeAccessService)
    {
        $this->storeAccessService = $storeAccessService;
    }

    /**
     * Get central dashboard overview for all stores.
     */
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();

        // Get accessible stores
        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        // Overall sales summary
        $salesSummary = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->select([
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('SUM(discount_amount) as total_discounts'),
                DB::raw('SUM(tax_amount) as total_tax'),
                DB::raw('AVG(total_amount) as average_transaction'),
            ])
            ->first();

        // Inventory value across all stores
        $inventoryValue = Inventory::whereIn('store_id', $storeIds)
            ->join('products', 'inventory.product_id', '=', 'products.id')
            ->select(DB::raw('SUM(inventory.quantity_on_hand * products.cost_price) as total_value'))
            ->value('total_value') ?? 0;

        // Low stock items count
        $lowStockCount = Inventory::whereIn('store_id', $storeIds)
            ->whereColumn('quantity_on_hand', '<=', 'reorder_level')
            ->where('quantity_on_hand', '>', 0)
            ->count();

        // Out of stock count
        $outOfStockCount = Inventory::whereIn('store_id', $storeIds)
            ->where('quantity_on_hand', '<=', 0)
            ->count();

        // Pending transfers
        $pendingTransfers = InventoryTransfer::where(function ($q) use ($storeIds) {
            $q->whereIn('from_store_id', $storeIds)
                ->orWhereIn('to_store_id', $storeIds);
        })->whereIn('status', ['pending', 'approved', 'in_transit'])->count();

        // Active customers (purchased in date range)
        $activeCustomers = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->whereNotNull('customer_id')
            ->distinct('customer_id')
            ->count('customer_id');

        return response()->json([
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
            'stores_count' => $stores->count(),
            'sales' => [
                'total_transactions' => (int) $salesSummary->total_transactions,
                'total_revenue' => (float) ($salesSummary->total_revenue ?? 0),
                'total_discounts' => (float) ($salesSummary->total_discounts ?? 0),
                'total_tax' => (float) ($salesSummary->total_tax ?? 0),
                'average_transaction' => (float) ($salesSummary->average_transaction ?? 0),
            ],
            'inventory' => [
                'total_value' => (float) $inventoryValue,
                'low_stock_items' => $lowStockCount,
                'out_of_stock_items' => $outOfStockCount,
            ],
            'transfers' => [
                'pending_count' => $pendingTransfers,
            ],
            'customers' => [
                'active_in_period' => $activeCustomers,
            ],
        ]);
    }

    /**
     * Get sales comparison across all stores.
     */
    public function salesByStore(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();

        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        $salesByStore = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->select([
                'store_id',
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('SUM(discount_amount) as total_discounts'),
                DB::raw('AVG(total_amount) as avg_transaction'),
            ])
            ->groupBy('store_id')
            ->get();

        // Map to stores
        $result = $stores->map(function ($store) use ($salesByStore) {
            $storeData = $salesByStore->firstWhere('store_id', $store->id);
            return [
                'store' => [
                    'id' => $store->id,
                    'store_name' => $store->store_name,
                    'store_code' => $store->store_code,
                    'is_primary' => $store->is_primary,
                ],
                'transaction_count' => (int) ($storeData->transaction_count ?? 0),
                'total_revenue' => (float) ($storeData->total_revenue ?? 0),
                'total_discounts' => (float) ($storeData->total_discounts ?? 0),
                'avg_transaction' => (float) ($storeData->avg_transaction ?? 0),
            ];
        });

        // Calculate totals
        $totals = [
            'total_transactions' => $result->sum('transaction_count'),
            'total_revenue' => $result->sum('total_revenue'),
            'total_discounts' => $result->sum('total_discounts'),
        ];

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'stores' => $result,
            'totals' => $totals,
        ]);
    }

    /**
     * Get inventory overview across all stores.
     */
    public function inventoryByStore(Request $request): JsonResponse
    {
        $user = $request->user();
        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        $inventoryByStore = Inventory::whereIn('inventory.store_id', $storeIds)
            ->join('products', 'inventory.product_id', '=', 'products.id')
            ->select([
                'inventory.store_id',
                DB::raw('COUNT(DISTINCT inventory.product_id) as product_count'),
                DB::raw('SUM(inventory.quantity_on_hand) as total_quantity'),
                DB::raw('SUM(inventory.quantity_on_hand * products.cost_price) as total_value'),
                DB::raw('SUM(CASE WHEN inventory.quantity_on_hand <= inventory.reorder_level AND inventory.quantity_on_hand > 0 THEN 1 ELSE 0 END) as low_stock_count'),
                DB::raw('SUM(CASE WHEN inventory.quantity_on_hand <= 0 THEN 1 ELSE 0 END) as out_of_stock_count'),
            ])
            ->groupBy('inventory.store_id')
            ->get();

        $result = $stores->map(function ($store) use ($inventoryByStore) {
            $storeData = $inventoryByStore->firstWhere('store_id', $store->id);
            return [
                'store' => [
                    'id' => $store->id,
                    'store_name' => $store->store_name,
                    'store_code' => $store->store_code,
                ],
                'product_count' => (int) ($storeData->product_count ?? 0),
                'total_quantity' => (float) ($storeData->total_quantity ?? 0),
                'total_value' => (float) ($storeData->total_value ?? 0),
                'low_stock_count' => (int) ($storeData->low_stock_count ?? 0),
                'out_of_stock_count' => (int) ($storeData->out_of_stock_count ?? 0),
            ];
        });

        return response()->json([
            'stores' => $result,
            'totals' => [
                'total_value' => $result->sum('total_value'),
                'total_low_stock' => $result->sum('low_stock_count'),
                'total_out_of_stock' => $result->sum('out_of_stock_count'),
            ],
        ]);
    }

    /**
     * Get staff performance across all stores.
     */
    public function staffPerformance(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'store_id' => ['nullable', 'uuid', 'exists:stores,id'],
        ]);

        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();

        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        if ($request->filled('store_id') && $storeIds->contains($request->store_id)) {
            $storeIds = collect([$request->store_id]);
        }

        $staffPerformance = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->whereNotNull('cashier_id')
            ->select([
                'cashier_id',
                'store_id',
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(total_amount) as total_sales'),
                DB::raw('AVG(total_amount) as avg_transaction'),
            ])
            ->groupBy('cashier_id', 'store_id')
            ->with(['user:id,name,email,role', 'store:id,store_name'])
            ->get();

        // Group by user
        $byUser = $staffPerformance->groupBy('cashier_id')->map(function ($items) {
            $user = $items->first()->user;
            return [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ] : null,
                'total_transactions' => $items->sum('transaction_count'),
                'total_sales' => (float) $items->sum('total_sales'),
                'avg_transaction' => (float) ($items->sum('total_sales') / max(1, $items->sum('transaction_count'))),
                'stores_worked' => $items->count(),
                'by_store' => $items->map(fn ($item) => [
                    'store_name' => $item->store?->store_name,
                    'transaction_count' => $item->transaction_count,
                    'total_sales' => (float) $item->total_sales,
                ]),
            ];
        })->sortByDesc('total_sales')->values();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'staff' => $byUser,
        ]);
    }

    /**
     * Get top selling products across all stores.
     */
    public function topProducts(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'store_id' => ['nullable', 'uuid', 'exists:stores,id'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();
        $limit = $request->integer('limit', 20);

        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        if ($request->filled('store_id') && $storeIds->contains($request->store_id)) {
            $storeIds = collect([$request->store_id]);
        }

        $topProducts = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereIn('sales.store_id', $storeIds)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->select([
                'sale_items.product_id',
                'sale_items.product_name',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.line_total) as total_revenue'),
                DB::raw('COUNT(DISTINCT sales.id) as transaction_count'),
            ])
            ->groupBy('sale_items.product_id', 'sale_items.product_name')
            ->orderByDesc('total_revenue')
            ->limit($limit)
            ->get();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'products' => $topProducts->map(fn ($p) => [
                'product_id' => $p->product_id,
                'product_name' => $p->product_name,
                'total_quantity' => (float) $p->total_quantity,
                'total_revenue' => (float) $p->total_revenue,
                'transaction_count' => (int) $p->transaction_count,
            ]),
        ]);
    }

    /**
     * Get sales trends (daily/weekly/monthly).
     */
    public function salesTrends(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'store_id' => ['nullable', 'uuid', 'exists:stores,id'],
            'group_by' => ['nullable', 'string', 'in:day,week,month'],
        ]);

        $dateFrom = $request->date_from ?? now()->subDays(30)->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();
        $groupBy = $request->group_by ?? 'day';

        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        if ($request->filled('store_id') && $storeIds->contains($request->store_id)) {
            $storeIds = collect([$request->store_id]);
        }

        // Group expression based on database
        $dateFormat = match ($groupBy) {
            'day' => '%Y-%m-%d',
            'week' => '%Y-%u',
            'month' => '%Y-%m',
        };

        $trends = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->select([
                DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as period"),
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('AVG(total_amount) as avg_transaction'),
            ])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return response()->json([
            'date_range' => ['from' => $dateFrom, 'to' => $dateTo],
            'group_by' => $groupBy,
            'trends' => $trends,
        ]);
    }

    /**
     * Get store comparison summary.
     */
    public function storeComparison(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();

        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        $comparison = collect();

        foreach ($stores as $store) {
            // Sales data
            $sales = Sale::where('store_id', $store->id)
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
                ->select([
                    DB::raw('COUNT(*) as transactions'),
                    DB::raw('SUM(total_amount) as revenue'),
                ])
                ->first();

            // Inventory data
            $inventory = Inventory::where('store_id', $store->id)
                ->join('products', 'inventory.product_id', '=', 'products.id')
                ->select([
                    DB::raw('SUM(inventory.quantity_on_hand * products.cost_price) as value'),
                    DB::raw('SUM(CASE WHEN inventory.quantity_on_hand <= inventory.reorder_level THEN 1 ELSE 0 END) as low_stock'),
                ])
                ->first();

            // Expense data
            $expenses = Expense::where('store_id', $store->id)
                ->whereBetween('expense_date', [$dateFrom, $dateTo])
                ->sum('amount');

            // Staff count
            $staffCount = User::where('store_id', $store->id)->where('is_active', true)->count();

            $comparison->push([
                'store' => [
                    'id' => $store->id,
                    'store_name' => $store->store_name,
                    'store_code' => $store->store_code,
                    'is_primary' => $store->is_primary,
                    'region' => $store->region,
                ],
                'sales' => [
                    'transactions' => (int) ($sales->transactions ?? 0),
                    'revenue' => (float) ($sales->revenue ?? 0),
                ],
                'inventory' => [
                    'value' => (float) ($inventory->value ?? 0),
                    'low_stock_count' => (int) ($inventory->low_stock ?? 0),
                ],
                'expenses' => (float) $expenses,
                'profit' => (float) (($sales->revenue ?? 0) - $expenses),
                'staff_count' => $staffCount,
            ]);
        }

        // Sort by revenue descending
        $comparison = $comparison->sortByDesc('sales.revenue')->values();

        return response()->json([
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'stores' => $comparison,
            'summary' => [
                'total_revenue' => $comparison->sum('sales.revenue'),
                'total_expenses' => $comparison->sum('expenses'),
                'total_profit' => $comparison->sum('profit'),
                'total_transactions' => $comparison->sum('sales.transactions'),
            ],
        ]);
    }

    /**
     * Get real-time activity across all stores.
     */
    public function realtimeActivity(Request $request): JsonResponse
    {
        $user = $request->user();
        $stores = $this->storeAccessService->getUserAccessibleStores($user);
        $storeIds = $stores->pluck('id');

        // Today's sales
        $todaySales = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->whereDate('created_at', today())
            ->select([
                'store_id',
                DB::raw('COUNT(*) as transactions'),
                DB::raw('SUM(total_amount) as revenue'),
            ])
            ->groupBy('store_id')
            ->get();

        // Recent transactions (last 10)
        $recentTransactions = Sale::whereIn('store_id', $storeIds)
            ->where('status', 'completed')
            ->with('store:id,store_name')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'sale_number', 'store_id', 'total_amount', 'created_at']);

        // Pending transfers
        $pendingTransfers = InventoryTransfer::where(function ($q) use ($storeIds) {
            $q->whereIn('from_store_id', $storeIds)
                ->orWhereIn('to_store_id', $storeIds);
        })
            ->whereIn('status', ['pending', 'in_transit'])
            ->with(['from_store:id,store_name', 'to_store:id,store_name'])
            ->orderBy('requested_at', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'today' => [
                'total_transactions' => $todaySales->sum('transactions'),
                'total_revenue' => (float) $todaySales->sum('revenue'),
                'by_store' => $stores->map(fn ($store) => [
                    'store_name' => $store->store_name,
                    'transactions' => (int) ($todaySales->firstWhere('store_id', $store->id)?->transactions ?? 0),
                    'revenue' => (float) ($todaySales->firstWhere('store_id', $store->id)?->revenue ?? 0),
                ]),
            ],
            'recent_transactions' => $recentTransactions->map(fn ($sale) => [
                'id' => $sale->id,
                'sale_number' => $sale->sale_number,
                'store_name' => $sale->store?->store_name,
                'total_amount' => $sale->total_amount,
                'time' => $sale->created_at,
            ]),
            'pending_transfers' => $pendingTransfers->map(fn ($transfer) => [
                'id' => $transfer->id,
                'transfer_number' => $transfer->transfer_number,
                'from_store' => $transfer->from_store?->store_name,
                'to_store' => $transfer->to_store?->store_name,
                'status' => $transfer->status,
            ]),
        ]);
    }
}
