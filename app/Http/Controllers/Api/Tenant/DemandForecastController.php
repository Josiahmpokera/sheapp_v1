<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\InventoryPrediction;
use App\Models\SalesPattern;
use App\Models\SaleItem;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DemandForecastController extends Controller
{
    /**
     * Get demand forecast for products
     */
    public function forecast(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'forecast_days' => 'nullable|integer|min:7|max:90',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'uuid|exists:products,id',
            'category_id' => 'nullable|uuid|exists:product_categories,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $storeId = $request->store_id;
        $forecastDays = $request->input('forecast_days', 30);

        // Build product query
        $productQuery = Product::where('tenant_id', $tenantId)
            ->where('track_inventory', true)
            ->where('is_active', true);

        if ($request->filled('product_ids')) {
            $productQuery->whereIn('id', $request->product_ids);
        }

        if ($request->filled('category_id')) {
            $productQuery->where('category_id', $request->category_id);
        }

        $products = $productQuery->get();

        $forecasts = [];

        foreach ($products as $product) {
            $forecast = $this->generateProductForecast($product, $storeId, $forecastDays);
            if ($forecast) {
                $forecasts[] = $forecast;
            }
        }

        // Sort by urgency (stockout risk)
        usort($forecasts, function ($a, $b) {
            return $a['days_until_stockout'] <=> $b['days_until_stockout'];
        });

        return response()->json([
            'store_id' => $storeId,
            'forecast_period_days' => $forecastDays,
            'generated_at' => now()->toISOString(),
            'total_products' => count($forecasts),
            'forecasts' => $forecasts,
        ]);
    }

    /**
     * Get purchase suggestions based on forecasting
     */
    public function purchaseSuggestions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'lead_time_buffer_days' => 'nullable|integer|min:0|max:30',
            'min_days_coverage' => 'nullable|integer|min:7|max:90',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $storeId = $request->store_id;
        $leadTimeBuffer = $request->input('lead_time_buffer_days', 7);
        $minDaysCoverage = $request->input('min_days_coverage', 30);

        $products = Product::where('tenant_id', $tenantId)
            ->where('track_inventory', true)
            ->where('is_active', true)
            ->with(['inventories' => function ($q) use ($storeId) {
                $q->where('store_id', $storeId);
            }, 'suppliers' => function ($q) {
                $q->where('is_active', true)
                  ->orderBy('pivot_is_preferred', 'desc')
                  ->orderBy('pivot_unit_price', 'asc');
            }])
            ->get();

        $suggestions = [];

        foreach ($products as $product) {
            $inventory = $product->inventories->first();
            $currentStock = $inventory ? $inventory->quantity_on_hand : 0;

            // Calculate average daily sales
            $avgDailySales = $this->calculateAverageDailySales($product->id, $storeId, 30);

            if ($avgDailySales <= 0) {
                continue; // No sales history
            }

            // Calculate days of stock remaining
            $daysOfStock = $currentStock / $avgDailySales;

            // Get supplier lead time
            $preferredSupplier = $product->suppliers->first();
            $leadTime = $preferredSupplier ? $preferredSupplier->pivot->lead_time_days : 7;
            $totalLeadTime = $leadTime + $leadTimeBuffer;

            // Calculate reorder point
            $reorderPoint = $avgDailySales * $totalLeadTime;

            // Check if we need to order
            if ($currentStock <= $reorderPoint || $daysOfStock < $minDaysCoverage) {
                // Calculate suggested order quantity
                $targetStock = $avgDailySales * ($minDaysCoverage + $totalLeadTime);
                $suggestedQuantity = max($targetStock - $currentStock, 0);

                // Round up to minimum order quantity
                $minOrderQty = $preferredSupplier ? $preferredSupplier->pivot->minimum_order_quantity : 1;
                $suggestedQuantity = max($suggestedQuantity, $minOrderQty);

                $unitPrice = $preferredSupplier ? $preferredSupplier->pivot->unit_price : $product->cost_price;

                $suggestions[] = [
                    'product' => [
                        'id' => $product->id,
                        'product_name' => $product->product_name,
                        'product_code' => $product->product_code,
                        'unit_of_measure' => $product->unit_of_measure,
                    ],
                    'current_stock' => round($currentStock, 2),
                    'avg_daily_sales' => round($avgDailySales, 2),
                    'days_of_stock' => round($daysOfStock, 1),
                    'reorder_point' => round($reorderPoint, 2),
                    'lead_time_days' => $leadTime,
                    'suggested_quantity' => ceil($suggestedQuantity),
                    'unit_price' => $unitPrice,
                    'estimated_cost' => round(ceil($suggestedQuantity) * $unitPrice, 2),
                    'preferred_supplier' => $preferredSupplier ? [
                        'id' => $preferredSupplier->id,
                        'supplier_name' => $preferredSupplier->supplier_name,
                    ] : null,
                    'urgency' => $daysOfStock < 7 ? 'critical' : ($daysOfStock < 14 ? 'high' : 'medium'),
                ];
            }
        }

        // Sort by urgency
        usort($suggestions, function ($a, $b) {
            $urgencyOrder = ['critical' => 0, 'high' => 1, 'medium' => 2];
            return $urgencyOrder[$a['urgency']] <=> $urgencyOrder[$b['urgency']];
        });

        // Group by supplier
        $bySupplier = collect($suggestions)->groupBy(function ($item) {
            return $item['preferred_supplier']['id'] ?? 'no_supplier';
        })->map(function ($items, $supplierId) {
            $supplier = $items->first()['preferred_supplier'];
            return [
                'supplier' => $supplier,
                'items_count' => $items->count(),
                'total_estimated_cost' => $items->sum('estimated_cost'),
                'items' => $items->values(),
            ];
        })->values();

        return response()->json([
            'store_id' => $storeId,
            'parameters' => [
                'lead_time_buffer_days' => $leadTimeBuffer,
                'min_days_coverage' => $minDaysCoverage,
            ],
            'summary' => [
                'total_products_to_order' => count($suggestions),
                'total_estimated_cost' => collect($suggestions)->sum('estimated_cost'),
                'critical_items' => collect($suggestions)->where('urgency', 'critical')->count(),
                'high_priority_items' => collect($suggestions)->where('urgency', 'high')->count(),
            ],
            'by_supplier' => $bySupplier,
            'all_suggestions' => $suggestions,
        ]);
    }

    /**
     * Get sales velocity analysis
     */
    public function salesVelocity(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $days = $request->input('days', 30);

        $query = Product::where('tenant_id', $tenantId)
            ->where('track_inventory', true)
            ->where('is_active', true)
            ->with(['product_category']);

        // Filter by store
        if ($request->filled('store_id')) {
            $storeId = $request->store_id;
            $query->with(['inventories' => function ($q) use ($storeId) {
                $q->where('store_id', $storeId);
            }]);
        } else {
            $query->with('inventories');
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->get();

        $analysis = $products->map(function ($product) use ($request, $days) {
            $storeId = $request->store_id;

            // Get sales data
            $salesQuery = SaleItem::where('product_id', $product->id)
                ->whereHas('sale', function ($q) use ($storeId, $days) {
                    $q->where('created_at', '>=', now()->subDays($days));
                    if ($storeId) {
                        $q->where('store_id', $storeId);
                    }
                });

            $totalSold = $salesQuery->sum('quantity');
            $totalRevenue = $salesQuery->sum('line_total');
            $salesCount = $salesQuery->count();

            $avgDailySales = $totalSold / $days;

            // Get current stock
            $currentStock = $storeId
                ? ($product->inventories->first()?->quantity_on_hand ?? 0)
                : $product->inventories->sum('quantity_on_hand');

            // Calculate turnover rate
            $avgInventory = $currentStock; // Simplified; ideally use average over period
            $turnoverRate = $avgInventory > 0 ? ($totalSold / $avgInventory) : 0;

            // Classify velocity
            $velocity = 'dead_stock';
            if ($avgDailySales > 10) {
                $velocity = 'fast_moving';
            } elseif ($avgDailySales > 3) {
                $velocity = 'moderate';
            } elseif ($avgDailySales > 0) {
                $velocity = 'slow_moving';
            }

            return [
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'category' => $product->product_category?->category_name,
                'metrics' => [
                    'total_quantity_sold' => $totalSold,
                    'total_revenue' => round($totalRevenue, 2),
                    'sales_transactions' => $salesCount,
                    'avg_daily_sales' => round($avgDailySales, 2),
                    'current_stock' => $currentStock,
                    'days_of_stock' => $avgDailySales > 0 ? round($currentStock / $avgDailySales, 1) : null,
                    'turnover_rate' => round($turnoverRate, 2),
                ],
                'velocity' => $velocity,
            ];
        });

        // Group by velocity
        $grouped = $analysis->groupBy('velocity');

        $summary = [
            'period_days' => $days,
            'total_products' => $analysis->count(),
            'velocity_breakdown' => [
                'fast_moving' => ($grouped['fast_moving'] ?? collect())->count(),
                'moderate' => ($grouped['moderate'] ?? collect())->count(),
                'slow_moving' => ($grouped['slow_moving'] ?? collect())->count(),
                'dead_stock' => ($grouped['dead_stock'] ?? collect())->count(),
            ],
        ];

        // Sort by average daily sales descending
        $sortedAnalysis = $analysis->sortByDesc('metrics.avg_daily_sales')->values();

        return response()->json([
            'summary' => $summary,
            'products' => $sortedAnalysis,
        ]);
    }

    /**
     * Get dead stock analysis
     */
    public function deadStock(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $noSaleDays = $request->input('no_sale_days', 60);

        $cutoffDate = now()->subDays($noSaleDays);

        // Get products with no sales in the period
        $query = Product::where('tenant_id', $tenantId)
            ->where('track_inventory', true)
            ->where('is_active', true)
            ->whereHas('inventories', function ($q) use ($request) {
                $q->where('quantity_on_hand', '>', 0);
                if ($request->filled('store_id')) {
                    $q->where('store_id', $request->store_id);
                }
            })
            ->with(['product_category', 'inventories' => function ($q) use ($request) {
                if ($request->filled('store_id')) {
                    $q->where('store_id', $request->store_id);
                }
            }]);

        $products = $query->get();

        $deadStock = $products->filter(function ($product) use ($cutoffDate, $request) {
            // Check for recent sales
            $recentSalesQuery = SaleItem::where('product_id', $product->id)
                ->whereHas('sale', function ($q) use ($cutoffDate, $request) {
                    $q->where('created_at', '>=', $cutoffDate);
                    if ($request->filled('store_id')) {
                        $q->where('store_id', $request->store_id);
                    }
                });

            return !$recentSalesQuery->exists();
        })->map(function ($product) use ($noSaleDays, $request) {
            // Get last sale date
            $lastSaleQuery = SaleItem::where('product_id', $product->id)
                ->whereHas('sale', function ($q) use ($request) {
                    if ($request->filled('store_id')) {
                        $q->where('store_id', $request->store_id);
                    }
                })
                ->latest('created_at');

            $lastSale = $lastSaleQuery->first();
            $lastSaleDate = $lastSale?->created_at;

            $currentStock = $product->inventories->sum('quantity_on_hand');
            $stockValue = $currentStock * $product->cost_price;

            return [
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'category' => $product->product_category?->category_name,
                'current_stock' => $currentStock,
                'cost_price' => $product->cost_price,
                'stock_value' => round($stockValue, 2),
                'selling_price' => $product->selling_price,
                'last_sale_date' => $lastSaleDate?->format('Y-m-d'),
                'days_since_last_sale' => $lastSaleDate ? now()->diffInDays($lastSaleDate) : null,
                'recommendation' => $this->getDeadStockRecommendation($currentStock, $stockValue),
            ];
        })->values();

        // Sort by stock value descending
        $deadStock = $deadStock->sortByDesc('stock_value')->values();

        return response()->json([
            'threshold_days' => $noSaleDays,
            'summary' => [
                'total_dead_stock_items' => $deadStock->count(),
                'total_dead_stock_value' => round($deadStock->sum('stock_value'), 2),
                'total_dead_stock_quantity' => $deadStock->sum('current_stock'),
            ],
            'products' => $deadStock,
        ]);
    }

    /**
     * Save/Update inventory prediction
     */
    public function savePrediction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'product_id' => 'required|uuid|exists:products,id',
            'predicted_date' => 'required|date|after:today',
            'predicted_quantity_needed' => 'required|numeric|min:0',
            'suggested_order_quantity' => 'required|numeric|min:0',
            'confidence_level' => 'nullable|numeric|min:0|max:100',
            'factors_considered' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        // Verify product belongs to tenant
        $product = Product::where('tenant_id', $tenantId)->find($request->product_id);
        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        // Get current stock
        $inventory = Inventory::where('store_id', $request->store_id)
            ->where('product_id', $request->product_id)
            ->first();

        $currentStock = $inventory ? $inventory->quantity_on_hand : 0;

        $prediction = InventoryPrediction::updateOrCreate(
            [
                'store_id' => $request->store_id,
                'product_id' => $request->product_id,
                'predicted_date' => $request->predicted_date,
            ],
            [
                'predicted_quantity_needed' => $request->predicted_quantity_needed,
                'current_stock' => $currentStock,
                'suggested_order_quantity' => $request->suggested_order_quantity,
                'confidence_level' => $request->confidence_level ?? 70,
                'factors_considered' => $request->factors_considered ?? [],
                'is_actioned' => false,
            ]
        );

        return response()->json([
            'message' => 'Prediction saved successfully.',
            'prediction' => $prediction->load('product'),
        ]);
    }

    /**
     * Get active predictions
     */
    public function predictions(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = InventoryPrediction::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->where('predicted_date', '>=', now())
            ->where('is_actioned', false)
            ->with(['product', 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $predictions = $query->orderBy('predicted_date', 'asc')->get();

        return response()->json([
            'total_predictions' => $predictions->count(),
            'predictions' => $predictions,
        ]);
    }

    /**
     * Generate forecast for a single product
     */
    private function generateProductForecast(Product $product, string $storeId, int $forecastDays): ?array
    {
        // Get historical sales data (last 90 days)
        $historicalSales = SaleItem::where('product_id', $product->id)
            ->whereHas('sale', function ($q) use ($storeId) {
                $q->where('store_id', $storeId)
                  ->where('created_at', '>=', now()->subDays(90));
            })
            ->selectRaw('DATE(created_at) as sale_date, SUM(quantity) as daily_quantity')
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get();

        if ($historicalSales->isEmpty()) {
            return null;
        }

        // Calculate statistics
        $dailyQuantities = $historicalSales->pluck('daily_quantity');
        $avgDailySales = $dailyQuantities->avg();
        $stdDev = $this->calculateStdDev($dailyQuantities->toArray());

        // Get current inventory
        $inventory = Inventory::where('store_id', $storeId)
            ->where('product_id', $product->id)
            ->first();

        $currentStock = $inventory ? $inventory->quantity_on_hand : 0;
        $reorderLevel = $inventory ? $inventory->reorder_level : 10;

        // Calculate forecast
        $predictedDemand = $avgDailySales * $forecastDays;
        $predictedDemandHigh = ($avgDailySales + $stdDev) * $forecastDays;

        // Days until stockout
        $daysUntilStockout = $avgDailySales > 0 ? $currentStock / $avgDailySales : 999;

        // Suggested order quantity
        $suggestedOrder = max(0, $predictedDemandHigh - $currentStock + $reorderLevel);

        // Confidence level based on data availability
        $confidence = min(90, 50 + ($historicalSales->count() / 90 * 40));

        return [
            'product' => [
                'id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
            ],
            'current_stock' => round($currentStock, 2),
            'reorder_level' => $reorderLevel,
            'forecast' => [
                'avg_daily_sales' => round($avgDailySales, 2),
                'std_deviation' => round($stdDev, 2),
                'predicted_demand' => round($predictedDemand, 2),
                'predicted_demand_high' => round($predictedDemandHigh, 2),
            ],
            'days_until_stockout' => round($daysUntilStockout, 1),
            'suggested_order_quantity' => ceil($suggestedOrder),
            'confidence_level' => round($confidence, 1),
            'needs_reorder' => $currentStock <= $reorderLevel || $daysUntilStockout < 14,
        ];
    }

    /**
     * Calculate average daily sales
     */
    private function calculateAverageDailySales(string $productId, string $storeId, int $days): float
    {
        $totalSold = SaleItem::where('product_id', $productId)
            ->whereHas('sale', function ($q) use ($storeId, $days) {
                $q->where('store_id', $storeId)
                  ->where('created_at', '>=', now()->subDays($days));
            })
            ->sum('quantity');

        return $totalSold / $days;
    }

    /**
     * Calculate standard deviation
     */
    private function calculateStdDev(array $values): float
    {
        if (count($values) < 2) {
            return 0;
        }

        $mean = array_sum($values) / count($values);
        $squaredDiffs = array_map(fn($x) => pow($x - $mean, 2), $values);

        return sqrt(array_sum($squaredDiffs) / (count($values) - 1));
    }

    /**
     * Get dead stock recommendation
     */
    private function getDeadStockRecommendation(float $quantity, float $value): string
    {
        if ($value > 100000) {
            return 'Consider significant discount promotion or return to supplier';
        } elseif ($value > 50000) {
            return 'Promote with moderate discount or bundle with fast-moving items';
        } elseif ($quantity > 100) {
            return 'Consider clearance sale or donation';
        } else {
            return 'Write off or dispose';
        }
    }
}
