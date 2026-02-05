<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Loyalty tier thresholds
     */
    protected array $loyaltyTiers = [
        'bronze' => 0,
        'silver' => 500,
        'gold' => 2000,
        'platinum' => 5000,
    ];

    /**
     * List customers (unified across all stores).
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'customer_type' => ['nullable', 'string', 'in:retail,wholesale,corporate'],
            'loyalty_tier' => ['nullable', 'string', 'in:bronze,silver,gold,platinum'],
            'is_active' => ['nullable', 'boolean'],
            'has_credit' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tenantId = $request->user()->tenant_id;

        $query = Customer::where('tenant_id', $tenantId);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->customer_type);
        }

        if ($request->filled('loyalty_tier')) {
            $query->where('loyalty_tier', $request->loyalty_tier);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        if ($request->has('has_credit') && $request->has_credit) {
            $query->where('current_credit_balance', '>', 0);
        }

        $perPage = $request->integer('per_page', 15);
        $customers = $query->orderBy('full_name', 'asc')->paginate($perPage);

        return response()->json($customers);
    }

    /**
     * Create a new customer.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'max:20', 'unique:customers,phone_number'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'customer_type' => ['nullable', 'string', 'in:retail,wholesale,corporate'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $customer = Customer::create([
            'tenant_id' => $tenantId,
            'phone_number' => $validated['phone_number'],
            'full_name' => $validated['full_name'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'customer_type' => $validated['customer_type'] ?? 'retail',
            'credit_limit' => $validated['credit_limit'] ?? 0,
            'loyalty_tier' => 'bronze',
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Customer created successfully.',
            'customer' => $this->formatCustomerResponse($customer),
        ], 201);
    }

    /**
     * Get customer details with cross-store analytics.
     */
    public function show(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Get purchase history by store
        $purchasesByStore = Sale::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->select('store_id', DB::raw('COUNT(*) as transaction_count'), DB::raw('SUM(total_amount) as total_spent'))
            ->groupBy('store_id')
            ->with('store:id,store_name,store_code')
            ->get()
            ->map(fn ($item) => [
                'store' => $item->store ? [
                    'id' => $item->store->id,
                    'store_name' => $item->store->store_name,
                    'store_code' => $item->store->store_code,
                ] : null,
                'transaction_count' => $item->transaction_count,
                'total_spent' => (float) $item->total_spent,
            ]);

        // Get recent purchases
        $recentPurchases = Sale::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->with('store:id,store_name')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'sale_number', 'store_id', 'total_amount', 'created_at']);

        return response()->json([
            'customer' => $this->formatCustomerResponse($customer, true),
            'analytics' => [
                'purchases_by_store' => $purchasesByStore,
                'stores_visited' => $purchasesByStore->count(),
                'average_transaction_value' => $customer->total_visits > 0 
                    ? round($customer->total_purchases / $customer->total_visits, 2) 
                    : 0,
            ],
            'recent_purchases' => $recentPurchases->map(fn ($sale) => [
                'id' => $sale->id,
                'sale_number' => $sale->sale_number,
                'store_name' => $sale->store?->store_name,
                'total_amount' => $sale->total_amount,
                'date' => $sale->created_at,
            ]),
        ]);
    }

    /**
     * Update customer details.
     */
    public function update(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'phone_number' => ['sometimes', 'string', 'max:20', Rule::unique('customers', 'phone_number')->ignore($customer->id)],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'customer_type' => ['sometimes', 'string', 'in:retail,wholesale,corporate'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'reminder_preference' => ['nullable', 'string', 'in:sms,whatsapp,both,none'],
        ]);

        $customer->update($validated);

        return response()->json([
            'message' => 'Customer updated successfully.',
            'customer' => $this->formatCustomerResponse($customer),
        ]);
    }

    /**
     * Update customer's credit limit.
     */
    public function updateCreditLimit(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0'],
        ]);

        $customer->update(['credit_limit' => $validated['credit_limit']]);

        return response()->json([
            'message' => 'Credit limit updated successfully.',
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'credit_limit' => $customer->credit_limit,
                'current_credit_balance' => $customer->current_credit_balance,
                'available_credit' => max(0, $customer->credit_limit - $customer->current_credit_balance),
            ],
        ]);
    }

    /**
     * Get customer's purchase history across all stores.
     */
    public function purchaseHistory(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $request->validate([
            'store_id' => ['nullable', 'uuid', 'exists:stores,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Sale::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->with(['store:id,store_name,store_code', 'sale_items:id,sale_id,product_name,quantity,line_total']);

        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->date_to . ' 23:59:59');
        }

        $perPage = $request->integer('per_page', 15);
        $purchases = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($purchases);
    }

    /**
     * Get customers with outstanding credit.
     */
    public function withCredit(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'min_balance' => ['nullable', 'numeric', 'min:0'],
            'overdue_only' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Customer::where('tenant_id', $tenantId)
            ->where('current_credit_balance', '>', 0);

        if ($request->filled('min_balance')) {
            $query->where('current_credit_balance', '>=', $request->min_balance);
        }

        $perPage = $request->integer('per_page', 15);
        $customers = $query->orderBy('current_credit_balance', 'desc')->paginate($perPage);

        $totalCredit = Customer::where('tenant_id', $tenantId)
            ->sum('current_credit_balance');

        return response()->json([
            'data' => $customers->items(),
            'pagination' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
            'summary' => [
                'total_outstanding_credit' => $totalCredit,
                'customers_with_credit' => $customers->total(),
            ],
        ]);
    }

    /**
     * Add loyalty points to customer.
     */
    public function addLoyaltyPoints(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $newPoints = $customer->loyalty_points + $validated['points'];
        $newTier = $this->calculateLoyaltyTier($newPoints);

        $customer->update([
            'loyalty_points' => $newPoints,
            'loyalty_tier' => $newTier,
        ]);

        return response()->json([
            'message' => 'Loyalty points added successfully.',
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'loyalty_points' => $customer->loyalty_points,
                'loyalty_tier' => $customer->loyalty_tier,
                'points_added' => $validated['points'],
            ],
        ]);
    }

    /**
     * Redeem loyalty points.
     */
    public function redeemLoyaltyPoints(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['points'] > $customer->loyalty_points) {
            return response()->json([
                'message' => 'Insufficient loyalty points.',
                'available_points' => $customer->loyalty_points,
            ], 422);
        }

        $newPoints = $customer->loyalty_points - $validated['points'];
        $newTier = $this->calculateLoyaltyTier($newPoints);

        $customer->update([
            'loyalty_points' => $newPoints,
            'loyalty_tier' => $newTier,
        ]);

        return response()->json([
            'message' => 'Loyalty points redeemed successfully.',
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'loyalty_points' => $customer->loyalty_points,
                'loyalty_tier' => $customer->loyalty_tier,
                'points_redeemed' => $validated['points'],
            ],
        ]);
    }

    /**
     * Get loyalty tiers and benefits.
     */
    public function loyaltyTiers(): JsonResponse
    {
        return response()->json([
            'tiers' => [
                'bronze' => [
                    'min_points' => 0,
                    'benefits' => ['Basic membership', '1% cashback'],
                ],
                'silver' => [
                    'min_points' => 500,
                    'benefits' => ['2% cashback', 'Birthday bonus', 'Early access to promotions'],
                ],
                'gold' => [
                    'min_points' => 2000,
                    'benefits' => ['3% cashback', 'Birthday bonus', 'Priority support', 'Exclusive offers'],
                ],
                'platinum' => [
                    'min_points' => 5000,
                    'benefits' => ['5% cashback', 'Birthday bonus', 'VIP support', 'Exclusive offers', 'Free delivery'],
                ],
            ],
        ]);
    }

    /**
     * Get customer statistics across all stores.
     */
    public function statistics(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $stats = [
            'total_customers' => Customer::where('tenant_id', $tenantId)->count(),
            'active_customers' => Customer::where('tenant_id', $tenantId)->where('is_active', true)->count(),
            'by_type' => Customer::where('tenant_id', $tenantId)
                ->select('customer_type', DB::raw('COUNT(*) as count'))
                ->groupBy('customer_type')
                ->pluck('count', 'customer_type'),
            'by_loyalty_tier' => Customer::where('tenant_id', $tenantId)
                ->select('loyalty_tier', DB::raw('COUNT(*) as count'))
                ->groupBy('loyalty_tier')
                ->pluck('count', 'loyalty_tier'),
            'credit_summary' => [
                'total_outstanding' => Customer::where('tenant_id', $tenantId)->sum('current_credit_balance'),
                'total_credit_limit' => Customer::where('tenant_id', $tenantId)->sum('credit_limit'),
                'customers_with_credit' => Customer::where('tenant_id', $tenantId)->where('current_credit_balance', '>', 0)->count(),
            ],
            'loyalty_summary' => [
                'total_points_in_system' => Customer::where('tenant_id', $tenantId)->sum('loyalty_points'),
                'average_points' => (int) Customer::where('tenant_id', $tenantId)->avg('loyalty_points'),
            ],
        ];

        return response()->json($stats);
    }

    /**
     * Search customer by phone number.
     */
    public function findByPhone(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'max:20'],
        ]);

        $customer = Customer::where('tenant_id', $tenantId)
            ->where('phone_number', $validated['phone_number'])
            ->first();

        if (!$customer) {
            return response()->json([
                'found' => false,
                'message' => 'Customer not found.',
            ]);
        }

        return response()->json([
            'found' => true,
            'customer' => $this->formatCustomerResponse($customer),
        ]);
    }

    /**
     * Calculate loyalty tier based on points.
     */
    protected function calculateLoyaltyTier(int $points): string
    {
        $tier = 'bronze';
        foreach ($this->loyaltyTiers as $tierName => $minPoints) {
            if ($points >= $minPoints) {
                $tier = $tierName;
            }
        }
        return $tier;
    }

    /**
     * Format customer response.
     */
    protected function formatCustomerResponse(Customer $customer, bool $detailed = false): array
    {
        $response = [
            'id' => $customer->id,
            'tenant_id' => $customer->tenant_id,
            'phone_number' => $customer->phone_number,
            'full_name' => $customer->full_name,
            'email' => $customer->email,
            'address' => $customer->address,
            'customer_type' => $customer->customer_type,
            'credit_limit' => $customer->credit_limit,
            'current_credit_balance' => $customer->current_credit_balance,
            'available_credit' => max(0, $customer->credit_limit - $customer->current_credit_balance),
            'loyalty_points' => $customer->loyalty_points,
            'loyalty_tier' => $customer->loyalty_tier,
            'is_active' => $customer->is_active,
            'created_at' => $customer->created_at,
        ];

        if ($detailed) {
            $response['total_purchases'] = $customer->total_purchases;
            $response['total_visits'] = $customer->total_visits;
            $response['first_purchase_date'] = $customer->first_purchase_date;
            $response['last_purchase_date'] = $customer->last_purchase_date;
            $response['credit_score'] = $customer->credit_score;
            $response['default_count'] = $customer->default_count;
            $response['on_time_payment_count'] = $customer->on_time_payment_count;
            $response['reminder_preference'] = $customer->reminder_preference;
            $response['updated_at'] = $customer->updated_at;
        }

        return $response;
    }
}
