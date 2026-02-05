<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductCategoryController extends Controller
{
    /**
     * List all categories with hierarchy
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = ProductCategory::where('tenant_id', $tenantId);

        // Return flat list or hierarchical
        if ($request->boolean('flat', false)) {
            $categories = $query->with('parent_category')
                ->orderBy('sort_order')
                ->orderBy('category_name')
                ->get();
        } else {
            // Get only root categories with children
            $categories = $query->whereNull('parent_category_id')
                ->with(['children' => function ($q) {
                    $q->with('children')->orderBy('sort_order')->orderBy('category_name');
                }])
                ->orderBy('sort_order')
                ->orderBy('category_name')
                ->get();
        }

        // Include product counts if requested
        if ($request->boolean('with_counts', false)) {
            $categories->each(function ($category) {
                $category->products_count = $category->products()->count();
                if ($category->children) {
                    $category->children->each(function ($child) {
                        $child->products_count = $child->products()->count();
                    });
                }
            });
        }

        return response()->json(['categories' => $categories]);
    }

    /**
     * Create a new category
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'category_name' => 'required|string|max:255',
            'parent_category_id' => 'nullable|uuid|exists:product_categories,id',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        // Validate parent belongs to same tenant
        if ($request->filled('parent_category_id')) {
            $parent = ProductCategory::where('tenant_id', $tenantId)
                ->find($request->parent_category_id);
            if (!$parent) {
                return response()->json([
                    'message' => 'Parent category not found.',
                ], 422);
            }
        }

        // Check for duplicate name at same level
        $existingCategory = ProductCategory::where('tenant_id', $tenantId)
            ->where('category_name', $request->category_name)
            ->where('parent_category_id', $request->parent_category_id)
            ->exists();

        if ($existingCategory) {
            return response()->json([
                'message' => 'A category with this name already exists at this level.',
            ], 422);
        }

        $sortOrder = $request->input('sort_order');
        if ($sortOrder === null) {
            $sortOrder = ProductCategory::where('tenant_id', $tenantId)
                ->where('parent_category_id', $request->parent_category_id)
                ->max('sort_order') + 1;
        }

        $category = ProductCategory::create([
            'tenant_id' => $tenantId,
            'category_name' => $request->category_name,
            'parent_category_id' => $request->parent_category_id,
            'description' => $request->description,
            'sort_order' => $sortOrder,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $category->load('parent_category', 'children');

        return response()->json([
            'message' => 'Category created successfully.',
            'category' => $category,
        ], 201);
    }

    /**
     * Get category details
     */
    public function show(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $category = ProductCategory::where('tenant_id', $tenantId)
            ->with(['parent_category', 'children', 'products' => function ($q) {
                $q->where('is_active', true)->limit(10);
            }])
            ->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        $category->products_count = $category->products()->count();
        $category->total_products_count = $this->getTotalProductsCount($category);

        return response()->json($category);
    }

    /**
     * Update category
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $category = ProductCategory::where('tenant_id', $tenantId)->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'category_name' => 'sometimes|required|string|max:255',
            'parent_category_id' => 'nullable|uuid|exists:product_categories,id',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Prevent setting self as parent
        if ($request->parent_category_id === $id) {
            return response()->json([
                'message' => 'Category cannot be its own parent.',
            ], 422);
        }

        // Prevent circular reference
        if ($request->filled('parent_category_id')) {
            if ($this->isDescendant($id, $request->parent_category_id)) {
                return response()->json([
                    'message' => 'Cannot set a child category as parent (circular reference).',
                ], 422);
            }
        }

        // Check for duplicate name at same level
        if ($request->filled('category_name') || $request->has('parent_category_id')) {
            $parentId = $request->input('parent_category_id', $category->parent_category_id);
            $name = $request->input('category_name', $category->category_name);

            $existingCategory = ProductCategory::where('tenant_id', $tenantId)
                ->where('category_name', $name)
                ->where('parent_category_id', $parentId)
                ->where('id', '!=', $id)
                ->exists();

            if ($existingCategory) {
                return response()->json([
                    'message' => 'A category with this name already exists at this level.',
                ], 422);
            }
        }

        $category->update($request->only([
            'category_name', 'parent_category_id', 'description', 'sort_order', 'is_active',
        ]));

        $category->load('parent_category', 'children');

        return response()->json([
            'message' => 'Category updated successfully.',
            'category' => $category,
        ]);
    }

    /**
     * Delete category
     */
    public function destroy(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $category = ProductCategory::where('tenant_id', $tenantId)->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        // Check for child categories
        if ($category->children()->exists()) {
            return response()->json([
                'message' => 'Cannot delete category with child categories. Delete or move children first.',
            ], 422);
        }

        // Check for products
        $productsCount = $category->products()->count();
        if ($productsCount > 0) {
            return response()->json([
                'message' => "Cannot delete category with {$productsCount} products. Move products first.",
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted successfully.']);
    }

    /**
     * Reorder categories
     */
    public function reorder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'categories' => 'required|array|min:1',
            'categories.*.id' => 'required|uuid|exists:product_categories,id',
            'categories.*.sort_order' => 'required|integer|min:0',
            'categories.*.parent_category_id' => 'nullable|uuid|exists:product_categories,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        foreach ($request->categories as $categoryData) {
            ProductCategory::where('tenant_id', $tenantId)
                ->where('id', $categoryData['id'])
                ->update([
                    'sort_order' => $categoryData['sort_order'],
                    'parent_category_id' => $categoryData['parent_category_id'] ?? null,
                ]);
        }

        return response()->json(['message' => 'Categories reordered successfully.']);
    }

    /**
     * Get products in category
     */
    public function products(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $category = ProductCategory::where('tenant_id', $tenantId)->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        $query = $category->products();

        // Include subcategory products
        if ($request->boolean('include_subcategories', false)) {
            $categoryIds = $this->getAllDescendantIds($id);
            $categoryIds[] = $id;
            $query = \App\Models\Product::where('tenant_id', $tenantId)
                ->whereIn('category_id', $categoryIds);
        }

        // Filter active only
        if ($request->boolean('active_only', true)) {
            $query->where('is_active', true);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        $perPage = min($request->input('per_page', 25), 100);
        $products = $query->orderBy('product_name')->paginate($perPage);

        return response()->json($products);
    }

    /**
     * Check if a category is a descendant of another
     */
    private function isDescendant(string $parentId, string $childId): bool
    {
        $category = ProductCategory::find($childId);

        while ($category && $category->parent_category_id) {
            if ($category->parent_category_id === $parentId) {
                return true;
            }
            $category = $category->parent_category;
        }

        return false;
    }

    /**
     * Get all descendant IDs
     */
    private function getAllDescendantIds(string $categoryId): array
    {
        $descendants = [];
        $children = ProductCategory::where('parent_category_id', $categoryId)->get();

        foreach ($children as $child) {
            $descendants[] = $child->id;
            $descendants = array_merge($descendants, $this->getAllDescendantIds($child->id));
        }

        return $descendants;
    }

    /**
     * Get total products count including subcategories
     */
    private function getTotalProductsCount(ProductCategory $category): int
    {
        $count = $category->products()->count();

        foreach ($category->children as $child) {
            $count += $this->getTotalProductsCount($child);
        }

        return $count;
    }
}
