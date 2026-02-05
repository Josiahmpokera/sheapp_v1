<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\StockBatch;
use App\Models\InventoryPrediction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PurchaseOrderController extends Controller
{
    // PO Statuses
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_SENT = 'sent';
    const STATUS_PARTIAL = 'partial';
    const STATUS_RECEIVED = 'received';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * List purchase orders
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = PurchaseOrder::where('tenant_id', $tenantId)
            ->with(['supplier', 'store', 'creator']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        // Filter by supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter auto-generated
        if ($request->has('is_auto_generated')) {
            $query->where('is_auto_generated', $request->boolean('is_auto_generated'));
        }

        // Date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search by PO number
        if ($request->filled('search')) {
            $query->where('po_number', 'like', "%{$request->search}%");
        }

        $query->orderBy('created_at', 'desc');

        $perPage = min($request->input('per_page', 25), 100);
        $orders = $query->paginate($perPage);

        return response()->json($orders);
    }

    /**
     * Create purchase order
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'supplier_id' => 'required|uuid|exists:suppliers,id',
            'expected_delivery_date' => 'nullable|date|after_or_equal:today',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity_ordered' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        // Verify supplier belongs to tenant
        $supplier = Supplier::where('tenant_id', $tenantId)->find($request->supplier_id);
        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }

        DB::beginTransaction();
        try {
            // Generate PO number
            $poNumber = $this->generatePONumber($tenantId);

            // Calculate total
            $totalAmount = collect($request->items)->sum(function ($item) {
                return $item['quantity_ordered'] * $item['unit_price'];
            });

            // Create PO header
            $purchaseOrder = PurchaseOrder::create([
                'po_number' => $poNumber,
                'tenant_id' => $tenantId,
                'store_id' => $request->store_id,
                'supplier_id' => $request->supplier_id,
                'status' => self::STATUS_DRAFT,
                'total_amount' => $totalAmount,
                'is_auto_generated' => false,
                'created_by' => auth()->id(),
                'expected_delivery_date' => $request->expected_delivery_date,
                'notes' => $request->notes,
            ]);

            // Create PO items
            foreach ($request->items as $itemData) {
                $lineTotal = $itemData['quantity_ordered'] * $itemData['unit_price'];

                PurchaseOrderItem::create([
                    'po_id' => $purchaseOrder->id,
                    'product_id' => $itemData['product_id'],
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'unit_price' => $itemData['unit_price'],
                    'quantity_received' => 0,
                    'line_total' => $lineTotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            DB::commit();

            $purchaseOrder->load(['supplier', 'store', 'items.product']);

            return response()->json([
                'message' => 'Purchase order created successfully.',
                'purchase_order' => $purchaseOrder,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create purchase order.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get purchase order details
     */
    public function show(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)
            ->with(['supplier', 'store', 'creator', 'approver', 'items.product'])
            ->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        return response()->json($purchaseOrder);
    }

    /**
     * Update purchase order (only draft status)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        if ($purchaseOrder->status !== self::STATUS_DRAFT) {
            return response()->json([
                'message' => 'Only draft purchase orders can be edited.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'expected_delivery_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'items' => 'sometimes|required|array|min:1',
            'items.*.product_id' => 'required_with:items|uuid|exists:products,id',
            'items.*.quantity_ordered' => 'required_with:items|numeric|min:0.001',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Update header
            $purchaseOrder->update($request->only(['expected_delivery_date', 'notes']));

            // Update items if provided
            if ($request->has('items')) {
                // Delete existing items
                $purchaseOrder->items()->delete();

                $totalAmount = 0;

                // Create new items
                foreach ($request->items as $itemData) {
                    $lineTotal = $itemData['quantity_ordered'] * $itemData['unit_price'];
                    $totalAmount += $lineTotal;

                    PurchaseOrderItem::create([
                        'po_id' => $purchaseOrder->id,
                        'product_id' => $itemData['product_id'],
                        'quantity_ordered' => $itemData['quantity_ordered'],
                        'unit_price' => $itemData['unit_price'],
                        'quantity_received' => 0,
                        'line_total' => $lineTotal,
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                }

                $purchaseOrder->update(['total_amount' => $totalAmount]);
            }

            DB::commit();

            $purchaseOrder->load(['supplier', 'store', 'items.product']);

            return response()->json([
                'message' => 'Purchase order updated successfully.',
                'purchase_order' => $purchaseOrder,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update purchase order.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Submit PO for approval
     */
    public function submit(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        if ($purchaseOrder->status !== self::STATUS_DRAFT) {
            return response()->json([
                'message' => 'Only draft purchase orders can be submitted.',
            ], 422);
        }

        $purchaseOrder->update(['status' => self::STATUS_PENDING]);

        return response()->json([
            'message' => 'Purchase order submitted for approval.',
            'purchase_order' => $purchaseOrder->load(['supplier', 'store', 'items.product']),
        ]);
    }

    /**
     * Approve purchase order
     */
    public function approve(string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        if ($purchaseOrder->status !== self::STATUS_PENDING) {
            return response()->json([
                'message' => 'Only pending purchase orders can be approved.',
            ], 422);
        }

        $purchaseOrder->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Purchase order approved.',
            'purchase_order' => $purchaseOrder->load(['supplier', 'store', 'approver', 'items.product']),
        ]);
    }

    /**
     * Send PO to supplier
     */
    public function send(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)
            ->with(['supplier', 'items.product'])
            ->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        if (!in_array($purchaseOrder->status, [self::STATUS_APPROVED, self::STATUS_PENDING])) {
            return response()->json([
                'message' => 'Purchase order must be approved before sending.',
            ], 422);
        }

        // Here you would integrate with email/WhatsApp to send PO
        // For now, just mark as sent

        $purchaseOrder->update([
            'status' => self::STATUS_SENT,
            'sent_at' => now(),
            'whatsapp_sent' => $request->boolean('via_whatsapp', false),
        ]);

        return response()->json([
            'message' => 'Purchase order marked as sent to supplier.',
            'purchase_order' => $purchaseOrder,
        ]);
    }

    /**
     * Receive items from purchase order
     */
    public function receive(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:purchase_order_items,id',
            'items.*.quantity_received' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)
            ->with('items')
            ->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        if (!in_array($purchaseOrder->status, [self::STATUS_APPROVED, self::STATUS_SENT, self::STATUS_PARTIAL])) {
            return response()->json([
                'message' => 'Purchase order cannot receive items in current status: ' . $purchaseOrder->status,
            ], 422);
        }

        DB::beginTransaction();
        try {
            $allFullyReceived = true;
            $anyReceived = false;

            foreach ($request->items as $receiveData) {
                $poItem = $purchaseOrder->items()->find($receiveData['item_id']);

                if (!$poItem) {
                    continue;
                }

                $quantityReceiving = $receiveData['quantity_received'];
                $totalReceived = $poItem->quantity_received + $quantityReceiving;

                // Validate not over-receiving
                if ($totalReceived > $poItem->quantity_ordered * 1.1) { // Allow 10% over
                    throw new \Exception("Cannot receive more than 110% of ordered quantity for {$poItem->product->product_name}.");
                }

                if ($quantityReceiving > 0) {
                    $anyReceived = true;

                    // Update PO item
                    $poItem->update([
                        'quantity_received' => $totalReceived,
                    ]);

                    // Update or create inventory
                    $inventory = Inventory::firstOrCreate(
                        [
                            'store_id' => $purchaseOrder->store_id,
                            'product_id' => $poItem->product_id,
                        ],
                        [
                            'quantity_on_hand' => 0,
                            'reorder_level' => 10,
                            'reorder_quantity' => 50,
                        ]
                    );

                    $quantityBefore = $inventory->quantity_on_hand;
                    $inventory->update([
                        'quantity_on_hand' => $quantityBefore + $quantityReceiving,
                        'last_restocked_at' => now(),
                    ]);

                    // Create stock batch
                    $unitCost = $receiveData['unit_cost'] ?? $poItem->unit_price;

                    $batch = StockBatch::create([
                        'store_id' => $purchaseOrder->store_id,
                        'product_id' => $poItem->product_id,
                        'batch_number' => $receiveData['batch_number'] ?? $this->generateBatchNumber(),
                        'quantity_received' => $quantityReceiving,
                        'quantity_remaining' => $quantityReceiving,
                        'received_date' => now(),
                        'purchase_order_id' => $purchaseOrder->id,
                        'purchase_order_item_id' => $poItem->id,
                        'expiry_date' => $receiveData['expiry_date'] ?? null,
                        'unit_cost' => $unitCost,
                    ]);

                    // Record inventory transaction
                    InventoryTransaction::create([
                        'store_id' => $purchaseOrder->store_id,
                        'product_id' => $poItem->product_id,
                        'batch_id' => $batch->id,
                        'transaction_type' => 'purchase_receipt',
                        'quantity_change' => $quantityReceiving,
                        'quantity_before' => $quantityBefore,
                        'quantity_after' => $inventory->quantity_on_hand,
                        'cost_per_unit' => $unitCost,
                        'reference_id' => $purchaseOrder->id,
                        'reference_type' => 'purchase_order',
                        'reason' => "Received from PO {$purchaseOrder->po_number}",
                        'created_by' => auth()->id(),
                    ]);
                }

                // Check if all items fully received
                if ($totalReceived < $poItem->quantity_ordered) {
                    $allFullyReceived = false;
                }
            }

            // Update PO status
            if ($allFullyReceived && $anyReceived) {
                $purchaseOrder->update([
                    'status' => self::STATUS_RECEIVED,
                    'received_at' => now(),
                ]);
            } elseif ($anyReceived) {
                $purchaseOrder->update(['status' => self::STATUS_PARTIAL]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Items received successfully.',
                'purchase_order' => $purchaseOrder->load(['supplier', 'store', 'items.product']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to receive items.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel purchase order
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $purchaseOrder = PurchaseOrder::where('tenant_id', $tenantId)->find($id);

        if (!$purchaseOrder) {
            return response()->json(['message' => 'Purchase order not found.'], 404);
        }

        if (in_array($purchaseOrder->status, [self::STATUS_RECEIVED, self::STATUS_CANCELLED])) {
            return response()->json([
                'message' => 'Cannot cancel this purchase order.',
            ], 422);
        }

        // Check if any items already received
        $hasReceived = $purchaseOrder->items()->where('quantity_received', '>', 0)->exists();
        if ($hasReceived) {
            return response()->json([
                'message' => 'Cannot cancel purchase order with received items.',
            ], 422);
        }

        $purchaseOrder->update([
            'status' => self::STATUS_CANCELLED,
            'notes' => ($purchaseOrder->notes ? $purchaseOrder->notes . "\n" : '') .
                       'Cancelled: ' . ($request->reason ?? 'No reason provided'),
        ]);

        return response()->json([
            'message' => 'Purchase order cancelled.',
            'purchase_order' => $purchaseOrder,
        ]);
    }

    /**
     * Generate purchase suggestions based on reorder levels
     */
    public function suggestions(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Inventory::whereHas('product', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)
                  ->where('track_inventory', true)
                  ->where('is_active', true);
            })
            ->whereColumn('quantity_on_hand', '<=', 'reorder_level')
            ->with(['product.suppliers' => function ($q) {
                $q->where('is_active', true)
                  ->orderBy('pivot_is_preferred', 'desc')
                  ->orderBy('pivot_unit_price', 'asc');
            }, 'store']);

        // Filter by store
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $lowStockItems = $query->get();

        // Group by preferred supplier
        $suggestionsBySupplier = [];

        foreach ($lowStockItems as $inventory) {
            $preferredSupplier = $inventory->product->suppliers->first();

            if (!$preferredSupplier) {
                // Items without supplier
                $supplierId = 'no_supplier';
                if (!isset($suggestionsBySupplier[$supplierId])) {
                    $suggestionsBySupplier[$supplierId] = [
                        'supplier' => null,
                        'items' => [],
                        'total_value' => 0,
                    ];
                }
            } else {
                $supplierId = $preferredSupplier->id;
                if (!isset($suggestionsBySupplier[$supplierId])) {
                    $suggestionsBySupplier[$supplierId] = [
                        'supplier' => $preferredSupplier->only(['id', 'supplier_name', 'contact_person', 'phone_number', 'email']),
                        'items' => [],
                        'total_value' => 0,
                    ];
                }
            }

            $suggestedQty = max(
                $inventory->reorder_quantity,
                $inventory->reorder_level - $inventory->quantity_on_hand + $inventory->reorder_quantity
            );

            $unitPrice = $preferredSupplier ? $preferredSupplier->pivot->unit_price : $inventory->product->cost_price;

            $suggestionsBySupplier[$supplierId]['items'][] = [
                'inventory_id' => $inventory->id,
                'store' => $inventory->store->only(['id', 'store_name']),
                'product' => $inventory->product->only(['id', 'product_name', 'product_code', 'barcode', 'unit_of_measure']),
                'current_stock' => $inventory->quantity_on_hand,
                'reorder_level' => $inventory->reorder_level,
                'suggested_quantity' => $suggestedQty,
                'unit_price' => $unitPrice,
                'line_total' => $suggestedQty * $unitPrice,
            ];

            $suggestionsBySupplier[$supplierId]['total_value'] += $suggestedQty * $unitPrice;
        }

        return response()->json([
            'suggestions' => array_values($suggestionsBySupplier),
            'total_items' => $lowStockItems->count(),
        ]);
    }

    /**
     * Auto-generate PO from suggestions
     */
    public function autoGenerate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|uuid|exists:stores,id',
            'supplier_id' => 'required|uuid|exists:suppliers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenantId = auth()->user()->tenant_id;

        DB::beginTransaction();
        try {
            $totalAmount = collect($request->items)->sum(function ($item) {
                return $item['quantity'] * $item['unit_price'];
            });

            $purchaseOrder = PurchaseOrder::create([
                'po_number' => $this->generatePONumber($tenantId),
                'tenant_id' => $tenantId,
                'store_id' => $request->store_id,
                'supplier_id' => $request->supplier_id,
                'status' => self::STATUS_PENDING,
                'total_amount' => $totalAmount,
                'is_auto_generated' => true,
                'created_by' => auth()->id(),
                'notes' => 'Auto-generated based on reorder levels',
            ]);

            foreach ($request->items as $itemData) {
                PurchaseOrderItem::create([
                    'po_id' => $purchaseOrder->id,
                    'product_id' => $itemData['product_id'],
                    'quantity_ordered' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'quantity_received' => 0,
                    'line_total' => $itemData['quantity'] * $itemData['unit_price'],
                ]);

                // Mark prediction as actioned if exists
                InventoryPrediction::where('store_id', $request->store_id)
                    ->where('product_id', $itemData['product_id'])
                    ->where('is_actioned', false)
                    ->update(['is_actioned' => true]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Purchase order auto-generated successfully.',
                'purchase_order' => $purchaseOrder->load(['supplier', 'store', 'items.product']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to auto-generate purchase order.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get PO statuses
     */
    public function statuses(): JsonResponse
    {
        return response()->json([
            'statuses' => [
                self::STATUS_DRAFT => 'Draft',
                self::STATUS_PENDING => 'Pending Approval',
                self::STATUS_APPROVED => 'Approved',
                self::STATUS_SENT => 'Sent to Supplier',
                self::STATUS_PARTIAL => 'Partially Received',
                self::STATUS_RECEIVED => 'Fully Received',
                self::STATUS_CANCELLED => 'Cancelled',
            ],
        ]);
    }

    /**
     * Generate PO number
     */
    private function generatePONumber(string $tenantId): string
    {
        $date = now()->format('Ymd');
        $prefix = 'PO-' . $date;

        $lastPO = PurchaseOrder::where('tenant_id', $tenantId)
            ->where('po_number', 'like', $prefix . '%')
            ->orderBy('po_number', 'desc')
            ->first();

        if ($lastPO) {
            $lastNumber = (int) substr($lastPO->po_number, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate batch number
     */
    private function generateBatchNumber(): string
    {
        return 'BATCH-' . now()->format('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
    }
}
