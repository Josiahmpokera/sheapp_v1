<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransfer;
use App\Models\InventoryTransferItem;
use App\Models\Product;
use App\Models\Store;
use App\Services\StoreAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InventoryTransferController extends Controller
{
    protected StoreAccessService $storeAccessService;

    /**
     * Transfer statuses
     */
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REJECTED = 'rejected';

    public function __construct(StoreAccessService $storeAccessService)
    {
        $this->storeAccessService = $storeAccessService;
    }

    /**
     * List inventory transfers.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $request->validate([
            'from_store_id' => ['nullable', 'uuid', 'exists:stores,id'],
            'to_store_id' => ['nullable', 'uuid', 'exists:stores,id'],
            'status' => ['nullable', 'string', 'in:pending,approved,in_transit,received,partial,cancelled,rejected'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Get accessible stores for the user
        $accessibleStores = $this->storeAccessService->getUserAccessibleStores($user)->pluck('id');

        $query = InventoryTransfer::query()
            ->where(function ($q) use ($accessibleStores, $tenantId) {
                // Must involve stores in the tenant
                $q->whereIn('from_store_id', function ($sq) use ($tenantId) {
                    $sq->select('id')->from('stores')->where('tenant_id', $tenantId);
                })->orWhereIn('to_store_id', function ($sq) use ($tenantId) {
                    $sq->select('id')->from('stores')->where('tenant_id', $tenantId);
                });
            })
            ->with([
                'from_store:id,store_name,store_code',
                'to_store:id,store_name,store_code',
                'requestedByUser:id,name',
            ]);

        // Non-admins can only see transfers for their accessible stores
        if ($user->role !== 'admin') {
            $query->where(function ($q) use ($accessibleStores) {
                $q->whereIn('from_store_id', $accessibleStores)
                    ->orWhereIn('to_store_id', $accessibleStores);
            });
        }

        if ($request->filled('from_store_id')) {
            $query->where('from_store_id', $request->from_store_id);
        }

        if ($request->filled('to_store_id')) {
            $query->where('to_store_id', $request->to_store_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->where('requested_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('requested_at', '<=', $request->date_to . ' 23:59:59');
        }

        $perPage = $request->integer('per_page', 15);
        $transfers = $query->orderBy('requested_at', 'desc')->paginate($perPage);

        return response()->json($transfers);
    }

    /**
     * Create a new inventory transfer request.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $validated = $request->validate([
            'from_store_id' => ['required', 'uuid', 'exists:stores,id'],
            'to_store_id' => ['required', 'uuid', 'exists:stores,id', 'different:from_store_id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.quantity_requested' => ['required', 'numeric', 'min:0.001'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Verify both stores belong to the tenant
        $fromStore = Store::where('id', $validated['from_store_id'])
            ->where('tenant_id', $tenantId)
            ->first();
        $toStore = Store::where('id', $validated['to_store_id'])
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$fromStore || !$toStore) {
            return response()->json(['message' => 'Invalid store(s) for this tenant.'], 422);
        }

        // Check user has access to at least one of the stores (or is admin)
        if ($user->role !== 'admin') {
            $hasFromAccess = $this->storeAccessService->userHasStorePermission($user, $fromStore->id, 'inventory.transfer');
            $hasToAccess = $this->storeAccessService->userHasStorePermission($user, $toStore->id, 'inventory.transfer');
            
            if (!$hasFromAccess && !$hasToAccess) {
                return response()->json(['message' => 'You do not have permission to transfer inventory.'], 403);
            }
        }

        // Validate products and stock availability
        $errors = [];
        foreach ($validated['items'] as $index => $item) {
            $product = Product::where('id', $item['product_id'])
                ->where('tenant_id', $tenantId)
                ->first();

            if (!$product) {
                $errors["items.{$index}.product_id"] = ['Product not found in this tenant.'];
                continue;
            }

            // Check stock availability at source store
            $inventory = Inventory::where('store_id', $fromStore->id)
                ->where('product_id', $item['product_id'])
                ->first();

            if (!$inventory || $inventory->quantity_on_hand < $item['quantity_requested']) {
                $available = $inventory ? $inventory->quantity_on_hand : 0;
                $errors["items.{$index}.quantity_requested"] = [
                    "Insufficient stock. Available: {$available}, Requested: {$item['quantity_requested']}"
                ];
            }
        }

        if (!empty($errors)) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $errors,
            ], 422);
        }

        $transfer = DB::transaction(function () use ($validated, $user) {
            // Create transfer record
            $transfer = InventoryTransfer::create([
                'transfer_number' => $this->generateTransferNumber(),
                'from_store_id' => $validated['from_store_id'],
                'to_store_id' => $validated['to_store_id'],
                'status' => self::STATUS_PENDING,
                'requested_by' => $user->id,
                'notes' => $validated['notes'] ?? null,
                'requested_at' => now(),
            ]);

            // Create transfer items
            foreach ($validated['items'] as $item) {
                InventoryTransferItem::create([
                    'transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'quantity_requested' => $item['quantity_requested'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $transfer;
        });

        $transfer->load([
            'from_store:id,store_name,store_code',
            'to_store:id,store_name,store_code',
            'inventory_transfer_items.product:id,product_name,product_code',
        ]);

        return response()->json([
            'message' => 'Transfer request created successfully.',
            'transfer' => $this->formatTransferResponse($transfer),
        ], 201);
    }

    /**
     * Get transfer details.
     */
    public function show(Request $request, InventoryTransfer $transfer): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        // Verify transfer belongs to tenant
        $fromStore = Store::find($transfer->from_store_id);
        $toStore = Store::find($transfer->to_store_id);

        if ((!$fromStore || $fromStore->tenant_id !== $tenantId) && 
            (!$toStore || $toStore->tenant_id !== $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $transfer->load([
            'from_store:id,store_name,store_code,address',
            'to_store:id,store_name,store_code,address',
            'requestedByUser:id,name,email',
            'approvedByUser:id,name,email',
            'receivedByUser:id,name,email',
            'inventory_transfer_items.product:id,product_name,product_code,unit_of_measure',
        ]);

        return response()->json($this->formatTransferResponse($transfer, true));
    }

    /**
     * Approve a transfer request.
     */
    public function approve(Request $request, InventoryTransfer $transfer): JsonResponse
    {
        $user = $request->user();

        if (!$this->verifyTenantAccess($transfer, $user->tenant_id)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($transfer->status !== self::STATUS_PENDING) {
            return response()->json([
                'message' => "Cannot approve transfer with status '{$transfer->status}'.",
            ], 422);
        }

        // Check permission
        if ($user->role !== 'admin' && 
            !$this->storeAccessService->userHasStorePermission($user, $transfer->from_store_id, 'inventory.transfer')) {
            return response()->json(['message' => 'You do not have permission to approve this transfer.'], 403);
        }

        $transfer->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Transfer approved successfully.',
            'transfer' => $this->formatTransferResponse($transfer),
        ]);
    }

    /**
     * Reject a transfer request.
     */
    public function reject(Request $request, InventoryTransfer $transfer): JsonResponse
    {
        $user = $request->user();

        if (!$this->verifyTenantAccess($transfer, $user->tenant_id)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($transfer->status !== self::STATUS_PENDING) {
            return response()->json([
                'message' => "Cannot reject transfer with status '{$transfer->status}'.",
            ], 422);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $notes = $transfer->notes;
        if ($validated['reason'] ?? false) {
            $notes = ($notes ? $notes . "\n\n" : '') . "Rejection reason: " . $validated['reason'];
        }

        $transfer->update([
            'status' => self::STATUS_REJECTED,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'notes' => $notes,
        ]);

        return response()->json([
            'message' => 'Transfer rejected.',
            'transfer' => $this->formatTransferResponse($transfer),
        ]);
    }

    /**
     * Mark transfer as shipped (in transit).
     */
    public function ship(Request $request, InventoryTransfer $transfer): JsonResponse
    {
        $user = $request->user();

        if (!$this->verifyTenantAccess($transfer, $user->tenant_id)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($transfer->status !== self::STATUS_APPROVED) {
            return response()->json([
                'message' => "Transfer must be approved before shipping.",
            ], 422);
        }

        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity_sent' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($transfer, $user, $validated) {
            // Update quantities sent
            if (isset($validated['items'])) {
                foreach ($validated['items'] as $itemData) {
                    $transfer->inventory_transfer_items()
                        ->where('product_id', $itemData['product_id'])
                        ->update(['quantity_sent' => $itemData['quantity_sent']]);
                }
            } else {
                // Default: sent = requested
                $transfer->inventory_transfer_items()->update([
                    'quantity_sent' => DB::raw('quantity_requested'),
                ]);
            }

            // Deduct from source store inventory
            $items = $transfer->inventory_transfer_items;
            foreach ($items as $item) {
                $quantitySent = $item->quantity_sent ?? $item->quantity_requested;
                
                if ($quantitySent > 0) {
                    $this->adjustInventory(
                        $transfer->from_store_id,
                        $item->product_id,
                        -$quantitySent,
                        'transfer_out',
                        $transfer->id,
                        'InventoryTransfer',
                        "Transfer to " . ($transfer->to_store->store_name ?? 'store'),
                        $user->id
                    );
                }
            }

            $transfer->update([
                'status' => self::STATUS_IN_TRANSIT,
            ]);
        });

        return response()->json([
            'message' => 'Transfer marked as shipped. Inventory deducted from source store.',
            'transfer' => $this->formatTransferResponse($transfer->fresh()),
        ]);
    }

    /**
     * Receive a transfer at destination store.
     */
    public function receive(Request $request, InventoryTransfer $transfer): JsonResponse
    {
        $user = $request->user();

        if (!$this->verifyTenantAccess($transfer, $user->tenant_id)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($transfer->status !== self::STATUS_IN_TRANSIT) {
            return response()->json([
                'message' => "Transfer must be in transit to receive.",
            ], 422);
        }

        // Check permission
        if ($user->role !== 'admin' && 
            !$this->storeAccessService->userHasStorePermission($user, $transfer->to_store_id, 'inventory.receive')) {
            return response()->json(['message' => 'You do not have permission to receive this transfer.'], 403);
        }

        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity_received' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $transfer = DB::transaction(function () use ($transfer, $user, $validated) {
            $hasPartial = false;
            $receivedItems = collect($validated['items'] ?? []);

            // Update quantities received
            $items = $transfer->inventory_transfer_items;
            foreach ($items as $item) {
                $receivedData = $receivedItems->firstWhere('product_id', $item->product_id);
                $quantityReceived = $receivedData['quantity_received'] ?? $item->quantity_sent ?? $item->quantity_requested;
                $notes = $receivedData['notes'] ?? null;

                $item->update([
                    'quantity_received' => $quantityReceived,
                    'notes' => $notes ? ($item->notes ? $item->notes . "\n" : '') . $notes : $item->notes,
                ]);

                // Check for partial receipt
                if ($quantityReceived < ($item->quantity_sent ?? $item->quantity_requested)) {
                    $hasPartial = true;
                }

                // Add to destination store inventory
                if ($quantityReceived > 0) {
                    $this->adjustInventory(
                        $transfer->to_store_id,
                        $item->product_id,
                        $quantityReceived,
                        'transfer_in',
                        $transfer->id,
                        'InventoryTransfer',
                        "Transfer from " . ($transfer->from_store->store_name ?? 'store'),
                        $user->id
                    );
                }
            }

            $transfer->update([
                'status' => $hasPartial ? self::STATUS_PARTIAL : self::STATUS_RECEIVED,
                'received_by' => $user->id,
                'received_at' => now(),
            ]);

            return $transfer->fresh();
        });

        return response()->json([
            'message' => 'Transfer received successfully. Inventory added to destination store.',
            'transfer' => $this->formatTransferResponse($transfer),
        ]);
    }

    /**
     * Cancel a transfer.
     */
    public function cancel(Request $request, InventoryTransfer $transfer): JsonResponse
    {
        $user = $request->user();

        if (!$this->verifyTenantAccess($transfer, $user->tenant_id)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if (!in_array($transfer->status, [self::STATUS_PENDING, self::STATUS_APPROVED])) {
            return response()->json([
                'message' => "Cannot cancel transfer with status '{$transfer->status}'.",
            ], 422);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $notes = $transfer->notes;
        if ($validated['reason'] ?? false) {
            $notes = ($notes ? $notes . "\n\n" : '') . "Cancellation reason: " . $validated['reason'];
        }

        $transfer->update([
            'status' => self::STATUS_CANCELLED,
            'notes' => $notes,
        ]);

        return response()->json([
            'message' => 'Transfer cancelled.',
            'transfer' => $this->formatTransferResponse($transfer),
        ]);
    }

    /**
     * Get transfer statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $request->validate([
            'store_id' => ['nullable', 'uuid', 'exists:stores,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $storeIds = Store::where('tenant_id', $tenantId)->pluck('id');

        $query = InventoryTransfer::whereIn('from_store_id', $storeIds)
            ->orWhereIn('to_store_id', $storeIds);

        if ($request->filled('store_id')) {
            $storeId = $request->store_id;
            $query->where(function ($q) use ($storeId) {
                $q->where('from_store_id', $storeId)
                    ->orWhere('to_store_id', $storeId);
            });
        }

        if ($request->filled('date_from')) {
            $query->where('requested_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('requested_at', '<=', $request->date_to . ' 23:59:59');
        }

        $transfers = $query->get();

        $stats = [
            'total_transfers' => $transfers->count(),
            'by_status' => $transfers->groupBy('status')->map->count(),
            'pending_count' => $transfers->where('status', self::STATUS_PENDING)->count(),
            'in_transit_count' => $transfers->where('status', self::STATUS_IN_TRANSIT)->count(),
            'completed_count' => $transfers->whereIn('status', [self::STATUS_RECEIVED, self::STATUS_PARTIAL])->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Check stock availability for transfer.
     */
    public function checkAvailability(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $validated = $request->validate([
            'from_store_id' => ['required', 'uuid', 'exists:stores,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
        ]);

        $store = Store::where('id', $validated['from_store_id'])
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$store) {
            return response()->json(['message' => 'Store not found.'], 404);
        }

        $availability = [];
        foreach ($validated['items'] as $item) {
            $product = Product::find($item['product_id']);
            $inventory = Inventory::where('store_id', $store->id)
                ->where('product_id', $item['product_id'])
                ->first();

            $available = $inventory ? $inventory->quantity_on_hand : 0;
            
            $availability[] = [
                'product_id' => $item['product_id'],
                'product_name' => $product?->product_name,
                'requested' => $item['quantity'],
                'available' => $available,
                'is_available' => $available >= $item['quantity'],
                'shortage' => max(0, $item['quantity'] - $available),
            ];
        }

        return response()->json([
            'store' => [
                'id' => $store->id,
                'store_name' => $store->store_name,
            ],
            'items' => $availability,
            'all_available' => collect($availability)->every('is_available'),
        ]);
    }

    /**
     * Verify transfer belongs to tenant.
     */
    protected function verifyTenantAccess(InventoryTransfer $transfer, string $tenantId): bool
    {
        $fromStore = Store::find($transfer->from_store_id);
        $toStore = Store::find($transfer->to_store_id);

        return ($fromStore && $fromStore->tenant_id === $tenantId) ||
               ($toStore && $toStore->tenant_id === $tenantId);
    }

    /**
     * Adjust inventory and create transaction record.
     */
    protected function adjustInventory(
        string $storeId,
        string $productId,
        float $quantityChange,
        string $transactionType,
        ?string $referenceId,
        ?string $referenceType,
        ?string $reason,
        ?int $createdBy
    ): void {
        $inventory = Inventory::firstOrCreate(
            ['store_id' => $storeId, 'product_id' => $productId],
            ['quantity_on_hand' => 0]
        );

        $quantityBefore = $inventory->quantity_on_hand;
        $quantityAfter = max(0, $quantityBefore + $quantityChange);

        $inventory->update(['quantity_on_hand' => $quantityAfter]);

        InventoryTransaction::create([
            'store_id' => $storeId,
            'product_id' => $productId,
            'transaction_type' => $transactionType,
            'quantity_change' => $quantityChange,
            'quantity_before' => $quantityBefore,
            'quantity_after' => $quantityAfter,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'reason' => $reason,
            'created_by' => $createdBy,
            'created_at' => now(),
        ]);
    }

    /**
     * Generate unique transfer number.
     */
    protected function generateTransferNumber(): string
    {
        $prefix = 'TRF-' . date('Ymd') . '-';
        $lastNumber = InventoryTransfer::where('transfer_number', 'like', $prefix . '%')
            ->orderBy('transfer_number', 'desc')
            ->value('transfer_number');

        if ($lastNumber) {
            $lastSeq = (int) substr($lastNumber, -4);
            $newSeq = str_pad($lastSeq + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newSeq = '0001';
        }

        return $prefix . $newSeq;
    }

    /**
     * Format transfer response.
     */
    protected function formatTransferResponse(InventoryTransfer $transfer, bool $detailed = false): array
    {
        $response = [
            'id' => $transfer->id,
            'transfer_number' => $transfer->transfer_number,
            'from_store' => $transfer->from_store ? [
                'id' => $transfer->from_store->id,
                'store_name' => $transfer->from_store->store_name,
                'store_code' => $transfer->from_store->store_code,
            ] : null,
            'to_store' => $transfer->to_store ? [
                'id' => $transfer->to_store->id,
                'store_name' => $transfer->to_store->store_name,
                'store_code' => $transfer->to_store->store_code,
            ] : null,
            'status' => $transfer->status,
            'notes' => $transfer->notes,
            'requested_at' => $transfer->requested_at,
            'approved_at' => $transfer->approved_at,
            'received_at' => $transfer->received_at,
        ];

        if ($detailed) {
            $response['requested_by'] = $transfer->requestedByUser ? [
                'id' => $transfer->requestedByUser->id,
                'name' => $transfer->requestedByUser->name,
            ] : null;
            $response['approved_by'] = $transfer->approvedByUser ? [
                'id' => $transfer->approvedByUser->id,
                'name' => $transfer->approvedByUser->name,
            ] : null;
            $response['received_by'] = $transfer->receivedByUser ? [
                'id' => $transfer->receivedByUser->id,
                'name' => $transfer->receivedByUser->name,
            ] : null;

            $response['items'] = $transfer->inventory_transfer_items->map(fn ($item) => [
                'id' => $item->id,
                'product' => $item->product ? [
                    'id' => $item->product->id,
                    'product_name' => $item->product->product_name,
                    'product_code' => $item->product->product_code,
                    'unit_of_measure' => $item->product->unit_of_measure,
                ] : null,
                'quantity_requested' => $item->quantity_requested,
                'quantity_sent' => $item->quantity_sent,
                'quantity_received' => $item->quantity_received,
                'notes' => $item->notes,
            ]);

            $response['from_store']['address'] = $transfer->from_store?->address;
            $response['to_store']['address'] = $transfer->to_store?->address;
        }

        return $response;
    }
}
