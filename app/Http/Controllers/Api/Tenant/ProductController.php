<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * List all products with filtering and search
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Product::where('tenant_id', $tenantId)
            ->with(['product_category', 'variants']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('search_terms', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Filter by type
        if ($request->has('is_service')) {
            $query->where('is_service', $request->boolean('is_service'));
        }

        // Filter by inventory tracking
        if ($request->has('track_inventory')) {
            $query->where('track_inventory', $request->boolean('track_inventory'));
        }

        // Price range
        if ($request->filled('min_price')) {
            $query->where('selling_price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('selling_price', '<=', $request->max_price);
        }

        // Include stock for specific store
        if ($request->filled('store_id')) {
            $storeId = $request->store_id;
            $query->with(['inventories' => function ($q) use ($storeId) {
                $q->where('store_id', $storeId);
            }]);
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'product_name');
        $sortDir = $request->input('sort_dir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        // Pagination
        $perPage = min($request->input('per_page', 25), 100);
        $products = $query->paginate($perPage);

        return response()->json($products);
    }

    /**
     * Create a new product
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_name' => 'required|string|max:255',
            'product_code' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'category_id' => 'nullable|uuid|exists:product_categories,id',
            'description' => 'nullable|string',
            'unit_of_measure' => 'nullable|string|max:50',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'minimum_price' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
            'is_service' => 'nullable|boolean',
            'track_inventory' => 'nullable|boolean',
            'search_terms' => 'nullable|string',
            'image_url' => 'nullable|url',
            // Initial inventory setup
            'initial_stock' => 'nullable|array',
            'initial_stock.*.store_id' => 'required_with:initial_stock|uuid|exists:stores,id',
            'initial_stock.*.quantity' => 'required_with:initial_stock|numeric|min:0',
            'initial_stock.*.reorder_level' => 'nullable|numeric|min:0',
            'initial_stock.*.reorder_quantity' => 'nullable|numeric|min:0',
            'initial_stock.*.location_in_store' => 'nullable|string|max:100',
            // Variants
            'variants' => 'nullable|array',
            'variants.*.variant_name' => 'required_with:variants|string|max:255',
            'variants.*.variant_type' => 'required_with:variants|string|max:50',
            'variants.*.sku' => 'nullable|string|max:100',
            'variants.*.barcode' => 'nullable|string|max:100',
            'variants.*.cost_price' => 'nullable|numeric|min:0',
            'variants.*.selling_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        // Check for duplicate barcode within tenant
        if ($request->filled('barcode')) {
            $existingBarcode = Product::where('tenant_id', $tenantId)
                ->where('barcode', $request->barcode)
                ->exists();
            if ($existingBarcode) {
                return response()->json([
                    'message' => 'Barcode already exists for another product.',
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            // Create product
            $product = Product::create([
                'tenant_id' => $tenantId,
                'product_name' => $request->product_name,
                'product_code' => $request->product_code ?? $this->generateProductCode($tenantId),
                'barcode' => $request->barcode,
                'category_id' => $request->category_id,
                'description' => $request->description,
                'unit_of_measure' => $request->unit_of_measure ?? 'pcs',
                'cost_price' => $request->cost_price,
                'selling_price' => $request->selling_price,
                'minimum_price' => $request->minimum_price,
                'tax_rate' => $request->tax_rate ?? 18.00,
                'is_active' => $request->boolean('is_active', true),
                'is_service' => $request->boolean('is_service', false),
                'track_inventory' => $request->boolean('track_inventory', true),
                'search_terms' => $request->search_terms,
                'image_url' => $request->image_url,
            ]);

            // Create variants if provided
            if ($request->filled('variants')) {
                foreach ($request->variants as $index => $variantData) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'variant_name' => $variantData['variant_name'],
                        'variant_type' => $variantData['variant_type'],
                        'sku' => $variantData['sku'] ?? null,
                        'barcode' => $variantData['barcode'] ?? null,
                        'cost_price' => $variantData['cost_price'] ?? null,
                        'selling_price' => $variantData['selling_price'] ?? null,
                        'sort_order' => $index,
                    ]);
                }
            }

            // Create initial inventory if provided
            if ($request->filled('initial_stock') && $product->track_inventory) {
                foreach ($request->initial_stock as $stockData) {
                    $inventory = Inventory::create([
                        'store_id' => $stockData['store_id'],
                        'product_id' => $product->id,
                        'quantity_on_hand' => $stockData['quantity'],
                        'reorder_level' => $stockData['reorder_level'] ?? 10,
                        'reorder_quantity' => $stockData['reorder_quantity'] ?? 50,
                        'location_in_store' => $stockData['location_in_store'] ?? null,
                        'last_restocked_at' => now(),
                    ]);

                    // Record initial stock transaction
                    if ($stockData['quantity'] > 0) {
                        InventoryTransaction::create([
                            'store_id' => $stockData['store_id'],
                            'product_id' => $product->id,
                            'transaction_type' => 'initial_stock',
                            'quantity_change' => $stockData['quantity'],
                            'quantity_before' => 0,
                            'quantity_after' => $stockData['quantity'],
                            'cost_per_unit' => $product->cost_price,
                            'reason' => 'Initial stock setup',
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
            }

            DB::commit();

            $product->load(['product_category', 'variants', 'inventories.store']);

            return response()->json([
                'message' => 'Product created successfully.',
                'product' => $product,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create product.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get product details
     */
    public function show(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)
            ->with([
                'product_category',
                'variants',
                'inventories.store',
                'suppliers',
                'stock_batches' => function ($q) {
                    $q->where('quantity_remaining', '>', 0)->orderBy('expiry_date');
                },
            ])
            ->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        // Add computed attributes
        $product->total_stock = $product->inventories->sum('quantity_on_hand');
        $product->profit_margin = $product->profit_margin;

        return response()->json($product);
    }

    /**
     * Update product
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'product_name' => 'sometimes|required|string|max:255',
            'product_code' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'category_id' => 'nullable|uuid|exists:product_categories,id',
            'description' => 'nullable|string',
            'unit_of_measure' => 'nullable|string|max:50',
            'cost_price' => 'sometimes|required|numeric|min:0',
            'selling_price' => 'sometimes|required|numeric|min:0',
            'minimum_price' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
            'is_service' => 'nullable|boolean',
            'track_inventory' => 'nullable|boolean',
            'search_terms' => 'nullable|string',
            'image_url' => 'nullable|url',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check for duplicate barcode
        if ($request->filled('barcode') && $request->barcode !== $product->barcode) {
            $existingBarcode = Product::where('tenant_id', $tenantId)
                ->where('barcode', $request->barcode)
                ->where('id', '!=', $id)
                ->exists();
            if ($existingBarcode) {
                return response()->json([
                    'message' => 'Barcode already exists for another product.',
                ], 422);
            }
        }

        $product->update($request->only([
            'product_name', 'product_code', 'barcode', 'category_id',
            'description', 'unit_of_measure', 'cost_price', 'selling_price',
            'minimum_price', 'tax_rate', 'is_active', 'is_service',
            'track_inventory', 'search_terms', 'image_url',
        ]));

        $product->load(['product_category', 'variants', 'inventories.store']);

        return response()->json([
            'message' => 'Product updated successfully.',
            'product' => $product,
        ]);
    }

    /**
     * Delete product (soft delete by deactivating)
     */
    public function destroy(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        // Check if product has sales
        $hasSales = $product->sale_items()->exists();
        if ($hasSales) {
            // Deactivate instead of delete
            $product->update(['is_active' => false]);
            return response()->json([
                'message' => 'Product has sales history and was deactivated instead of deleted.',
            ]);
        }

        // Delete variants first
        $product->variants()->delete();
        $product->delete();

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    /**
     * Lookup product by barcode
     */
    public function lookupByBarcode(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'barcode' => 'required|string',
            'store_id' => 'nullable|uuid|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $barcode = $request->barcode;

        // Search in products
        $product = Product::where('tenant_id', $tenantId)
            ->where('barcode', $barcode)
            ->with(['product_category', 'variants'])
            ->first();

        // If not found, search in variants
        if (!$product) {
            $variant = ProductVariant::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })->where('barcode', $barcode)->with(['product.product_category'])->first();

            if ($variant) {
                return response()->json([
                    'found' => true,
                    'type' => 'variant',
                    'variant' => $variant,
                    'product' => $variant->product,
                ]);
            }
        }

        if (!$product) {
            return response()->json([
                'found' => false,
                'message' => 'Product not found for barcode.',
            ], 404);
        }

        // Include store inventory if store_id provided
        if ($request->filled('store_id')) {
            $inventory = Inventory::where('store_id', $request->store_id)
                ->where('product_id', $product->id)
                ->first();
            $product->store_inventory = $inventory;
        }

        return response()->json([
            'found' => true,
            'type' => 'product',
            'product' => $product,
        ]);
    }

    /**
     * Bulk price update
     */
    public function bulkPriceUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|uuid|exists:products,id',
            'products.*.cost_price' => 'nullable|numeric|min:0',
            'products.*.selling_price' => 'nullable|numeric|min:0',
            'products.*.minimum_price' => 'nullable|numeric|min:0',
            // Or percentage adjustment
            'percentage_adjustment' => 'nullable|numeric',
            'adjustment_type' => 'nullable|in:cost,selling,both',
            'product_ids' => 'required_with:percentage_adjustment|array',
            'product_ids.*' => 'uuid|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;
        $updated = 0;

        DB::beginTransaction();
        try {
            // Individual price updates
            if ($request->filled('products')) {
                foreach ($request->products as $productData) {
                    $product = Product::where('tenant_id', $tenantId)
                        ->find($productData['product_id']);

                    if ($product) {
                        $updateData = [];
                        if (isset($productData['cost_price'])) {
                            $updateData['cost_price'] = $productData['cost_price'];
                        }
                        if (isset($productData['selling_price'])) {
                            $updateData['selling_price'] = $productData['selling_price'];
                        }
                        if (isset($productData['minimum_price'])) {
                            $updateData['minimum_price'] = $productData['minimum_price'];
                        }
                        if (!empty($updateData)) {
                            $product->update($updateData);
                            $updated++;
                        }
                    }
                }
            }

            // Percentage adjustment
            if ($request->filled('percentage_adjustment') && $request->filled('product_ids')) {
                $percentage = $request->percentage_adjustment / 100;
                $type = $request->input('adjustment_type', 'selling');

                foreach ($request->product_ids as $productId) {
                    $product = Product::where('tenant_id', $tenantId)->find($productId);
                    if ($product) {
                        $updateData = [];
                        if (in_array($type, ['cost', 'both'])) {
                            $updateData['cost_price'] = $product->cost_price * (1 + $percentage);
                        }
                        if (in_array($type, ['selling', 'both'])) {
                            $updateData['selling_price'] = $product->selling_price * (1 + $percentage);
                        }
                        $product->update($updateData);
                        $updated++;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'message' => "Successfully updated prices for {$updated} products.",
                'updated_count' => $updated,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update prices.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk category update
     */
    public function bulkCategoryUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'uuid|exists:products,id',
            'category_id' => 'required|uuid|exists:product_categories,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        $updated = Product::where('tenant_id', $tenantId)
            ->whereIn('id', $request->product_ids)
            ->update(['category_id' => $request->category_id]);

        return response()->json([
            'message' => "Successfully updated category for {$updated} products.",
            'updated_count' => $updated,
        ]);
    }

    /**
     * Bulk status update (activate/deactivate)
     */
    public function bulkStatusUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'uuid|exists:products,id',
            'is_active' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        $updated = Product::where('tenant_id', $tenantId)
            ->whereIn('id', $request->product_ids)
            ->update(['is_active' => $request->boolean('is_active')]);

        $status = $request->boolean('is_active') ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Successfully {$status} {$updated} products.",
            'updated_count' => $updated,
        ]);
    }

    /**
     * Add variant to product
     */
    public function addVariant(Request $request, string $productId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($productId);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'variant_name' => 'required|string|max:255',
            'variant_type' => 'required|string|max:50',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'cost_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'weight_unit' => 'nullable|string|max:20',
            'attributes' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $sortOrder = $product->variants()->max('sort_order') + 1;

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'variant_name' => $request->variant_name,
            'variant_type' => $request->variant_type,
            'sku' => $request->sku,
            'barcode' => $request->barcode,
            'cost_price' => $request->cost_price,
            'selling_price' => $request->selling_price,
            'weight' => $request->weight,
            'weight_unit' => $request->weight_unit,
            'attributes' => $request->attributes,
            'sort_order' => $sortOrder,
        ]);

        return response()->json([
            'message' => 'Variant added successfully.',
            'variant' => $variant,
        ], 201);
    }

    /**
     * Update variant
     */
    public function updateVariant(Request $request, string $productId, string $variantId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($productId);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $variant = $product->variants()->find($variantId);

        if (!$variant) {
            return response()->json(['message' => 'Variant not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'variant_name' => 'sometimes|required|string|max:255',
            'variant_type' => 'sometimes|required|string|max:50',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'cost_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'weight_unit' => 'nullable|string|max:20',
            'attributes' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $variant->update($request->only([
            'variant_name', 'variant_type', 'sku', 'barcode',
            'cost_price', 'selling_price', 'weight', 'weight_unit',
            'attributes', 'is_active',
        ]));

        return response()->json([
            'message' => 'Variant updated successfully.',
            'variant' => $variant,
        ]);
    }

    /**
     * Delete variant
     */
    public function deleteVariant(string $productId, string $variantId): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $product = Product::where('tenant_id', $tenantId)->find($productId);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $variant = $product->variants()->find($variantId);

        if (!$variant) {
            return response()->json(['message' => 'Variant not found.'], 404);
        }

        // Check if variant has inventory
        $hasInventory = $variant->inventories()->where('quantity_on_hand', '>', 0)->exists();
        if ($hasInventory) {
            return response()->json([
                'message' => 'Cannot delete variant with existing inventory.',
            ], 422);
        }

        $variant->delete();

        return response()->json(['message' => 'Variant deleted successfully.']);
    }

    /**
     * Get variant types
     */
    public function variantTypes(): JsonResponse
    {
        return response()->json([
            'variant_types' => ProductVariant::getVariantTypes(),
        ]);
    }

    /**
     * Generate product code
     */
    private function generateProductCode(string $tenantId): string
    {
        $lastProduct = Product::where('tenant_id', $tenantId)
            ->whereNotNull('product_code')
            ->orderBy('product_code', 'desc')
            ->first();

        if ($lastProduct && preg_match('/PRD-(\d+)/', $lastProduct->product_code, $matches)) {
            $nextNumber = (int)$matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        return 'PRD-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }
}
