<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupplierController extends Controller
{
    /**
     * List all suppliers
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Supplier::where('tenant_id', $tenantId);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Filter by rating
        if ($request->filled('min_rating')) {
            $query->where('rating', '>=', $request->min_rating);
        }

        // Include product count
        $query->withCount('products');

        // Sort
        $sortBy = $request->input('sort_by', 'supplier_name');
        $sortDir = $request->input('sort_dir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = min($request->input('per_page', 25), 100);
        $suppliers = $query->paginate($perPage);

        return response()->json($suppliers);
    }

    /**
     * Create a new supplier
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'payment_terms' => 'nullable|string|max:100',
            'credit_limit' => 'nullable|numeric|min:0',
            'rating' => 'nullable|numeric|min:0|max:5',
            'is_active' => 'nullable|boolean',
            // Products this supplier can provide
            'products' => 'nullable|array',
            'products.*.product_id' => 'required_with:products|uuid|exists:products,id',
            'products.*.unit_price' => 'required_with:products|numeric|min:0',
            'products.*.supplier_product_code' => 'nullable|string|max:100',
            'products.*.minimum_order_quantity' => 'nullable|integer|min:1',
            'products.*.lead_time_days' => 'nullable|integer|min:0',
            'products.*.is_preferred' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        // Check for duplicate supplier name
        $existingSupplier = Supplier::where('tenant_id', $tenantId)
            ->where('supplier_name', $request->supplier_name)
            ->exists();

        if ($existingSupplier) {
            return response()->json([
                'message' => 'A supplier with this name already exists.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $supplier = Supplier::create([
                'tenant_id' => $tenantId,
                'supplier_name' => $request->supplier_name,
                'contact_person' => $request->contact_person,
                'phone_number' => $request->phone_number,
                'whatsapp_number' => $request->whatsapp_number,
                'email' => $request->email,
                'address' => $request->address,
                'payment_terms' => $request->payment_terms,
                'credit_limit' => $request->credit_limit,
                'rating' => $request->rating ?? 0,
                'is_active' => $request->boolean('is_active', true),
            ]);

            // Add products
            if ($request->filled('products')) {
                foreach ($request->products as $productData) {
                    SupplierProduct::create([
                        'supplier_id' => $supplier->id,
                        'product_id' => $productData['product_id'],
                        'unit_price' => $productData['unit_price'],
                        'supplier_product_code' => $productData['supplier_product_code'] ?? null,
                        'minimum_order_quantity' => $productData['minimum_order_quantity'] ?? 1,
                        'lead_time_days' => $productData['lead_time_days'] ?? 0,
                        'is_preferred' => $productData['is_preferred'] ?? false,
                        'last_price_update' => now(),
                    ]);
                }
            }

            DB::commit();

            $supplier->load('products');

            return response()->json([
                'message' => 'Supplier created successfully.',
                'supplier' => $supplier,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create supplier.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get supplier details
     */
    public function show(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)
            ->with(['products' => function ($q) {
                $q->withPivot('unit_price', 'supplier_product_code', 'minimum_order_quantity', 'lead_time_days', 'is_preferred');
            }])
            ->find($id);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        // Get purchase history stats
        $supplier->purchase_stats = [
            'total_orders' => $supplier->purchase_orders()->count(),
            'total_value' => $supplier->purchase_orders()
                ->where('status', 'received')
                ->sum('total_amount'),
            'average_order_value' => $supplier->purchase_orders()
                ->where('status', 'received')
                ->avg('total_amount') ?? 0,
            'last_order_date' => $supplier->purchase_orders()
                ->latest()
                ->value('created_at'),
        ];

        return response()->json($supplier);
    }

    /**
     * Update supplier
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($id);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'supplier_name' => 'sometimes|required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'payment_terms' => 'nullable|string|max:100',
            'credit_limit' => 'nullable|numeric|min:0',
            'rating' => 'nullable|numeric|min:0|max:5',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check for duplicate name
        if ($request->filled('supplier_name') && $request->supplier_name !== $supplier->supplier_name) {
            $existingSupplier = Supplier::where('tenant_id', $tenantId)
                ->where('supplier_name', $request->supplier_name)
                ->where('id', '!=', $id)
                ->exists();

            if ($existingSupplier) {
                return response()->json([
                    'message' => 'A supplier with this name already exists.',
                ], 422);
            }
        }

        $supplier->update($request->only([
            'supplier_name', 'contact_person', 'phone_number', 'whatsapp_number',
            'email', 'address', 'payment_terms', 'credit_limit', 'rating', 'is_active',
        ]));

        return response()->json([
            'message' => 'Supplier updated successfully.',
            'supplier' => $supplier,
        ]);
    }

    /**
     * Delete supplier
     */
    public function destroy(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($id);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        // Check for purchase orders
        $hasPOs = $supplier->purchase_orders()->exists();
        if ($hasPOs) {
            // Deactivate instead of delete
            $supplier->update(['is_active' => false]);
            return response()->json([
                'message' => 'Supplier has purchase orders and was deactivated instead of deleted.',
            ]);
        }

        // Delete product associations
        $supplier->products()->detach();
        $supplier->delete();

        return response()->json(['message' => 'Supplier deleted successfully.']);
    }

    /**
     * Add product to supplier
     */
    public function addProduct(Request $request, string $supplierId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($supplierId);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|uuid|exists:products,id',
            'unit_price' => 'required|numeric|min:0',
            'supplier_product_code' => 'nullable|string|max:100',
            'minimum_order_quantity' => 'nullable|integer|min:1',
            'lead_time_days' => 'nullable|integer|min:0',
            'is_preferred' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check product belongs to tenant
        $product = Product::where('tenant_id', $tenantId)->find($request->product_id);
        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        // Check if already exists
        $existing = SupplierProduct::where('supplier_id', $supplierId)
            ->where('product_id', $request->product_id)
            ->exists();

        if ($existing) {
            return response()->json([
                'message' => 'This product is already associated with this supplier.',
            ], 422);
        }

        // If setting as preferred, remove preferred flag from other suppliers
        if ($request->boolean('is_preferred', false)) {
            SupplierProduct::where('product_id', $request->product_id)
                ->update(['is_preferred' => false]);
        }

        $supplierProduct = SupplierProduct::create([
            'supplier_id' => $supplierId,
            'product_id' => $request->product_id,
            'unit_price' => $request->unit_price,
            'supplier_product_code' => $request->supplier_product_code,
            'minimum_order_quantity' => $request->minimum_order_quantity ?? 1,
            'lead_time_days' => $request->lead_time_days ?? 0,
            'is_preferred' => $request->boolean('is_preferred', false),
            'last_price_update' => now(),
        ]);

        return response()->json([
            'message' => 'Product added to supplier successfully.',
            'supplier_product' => $supplierProduct->load('product'),
        ], 201);
    }

    /**
     * Update product pricing for supplier
     */
    public function updateProduct(Request $request, string $supplierId, string $productId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($supplierId);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $supplierProduct = SupplierProduct::where('supplier_id', $supplierId)
            ->where('product_id', $productId)
            ->first();

        if (!$supplierProduct) {
            return response()->json(['message' => 'Product not associated with this supplier.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'unit_price' => 'sometimes|required|numeric|min:0',
            'supplier_product_code' => 'nullable|string|max:100',
            'minimum_order_quantity' => 'nullable|integer|min:1',
            'lead_time_days' => 'nullable|integer|min:0',
            'is_preferred' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // If setting as preferred, remove preferred flag from other suppliers
        if ($request->boolean('is_preferred', false) && !$supplierProduct->is_preferred) {
            SupplierProduct::where('product_id', $productId)
                ->where('id', '!=', $supplierProduct->id)
                ->update(['is_preferred' => false]);
        }

        $updateData = $request->only([
            'unit_price', 'supplier_product_code', 'minimum_order_quantity', 'lead_time_days', 'is_preferred',
        ]);

        if ($request->has('unit_price')) {
            $updateData['last_price_update'] = now();
        }

        $supplierProduct->update($updateData);

        return response()->json([
            'message' => 'Supplier product updated successfully.',
            'supplier_product' => $supplierProduct->load('product'),
        ]);
    }

    /**
     * Remove product from supplier
     */
    public function removeProduct(string $supplierId, string $productId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($supplierId);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $deleted = SupplierProduct::where('supplier_id', $supplierId)
            ->where('product_id', $productId)
            ->delete();

        if (!$deleted) {
            return response()->json(['message' => 'Product not associated with this supplier.'], 404);
        }

        return response()->json(['message' => 'Product removed from supplier successfully.']);
    }

    /**
     * Get supplier's products
     */
    public function products(Request $request, string $supplierId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($supplierId);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $query = $supplier->products()
            ->withPivot('unit_price', 'supplier_product_code', 'minimum_order_quantity', 'lead_time_days', 'is_preferred', 'last_price_update');

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('product_name')->get();

        return response()->json([
            'supplier' => $supplier->only(['id', 'supplier_name']),
            'products' => $products,
        ]);
    }

    /**
     * Get suppliers for a product
     */
    public function suppliersForProduct(string $productId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($productId);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $suppliers = $product->suppliers()
            ->withPivot('unit_price', 'supplier_product_code', 'minimum_order_quantity', 'lead_time_days', 'is_preferred', 'last_price_update')
            ->where('is_active', true)
            ->orderBy('pivot_is_preferred', 'desc')
            ->orderBy('pivot_unit_price', 'asc')
            ->get();

        return response()->json([
            'product' => $product->only(['id', 'product_name', 'product_code']),
            'suppliers' => $suppliers,
        ]);
    }

    /**
     * Get purchase history for supplier
     */
    public function purchaseHistory(Request $request, string $supplierId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($supplierId);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $query = $supplier->purchase_orders()
            ->with(['store', 'creator', 'items.product']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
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
        $orders = $query->paginate($perPage);

        return response()->json($orders);
    }

    /**
     * Rate supplier
     */
    public function rate(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $supplier = Supplier::where('tenant_id', $tenantId)->find($id);

        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'rating' => 'required|numeric|min:0|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier->update(['rating' => $request->rating]);

        return response()->json([
            'message' => 'Supplier rating updated.',
            'supplier' => $supplier,
        ]);
    }
}
