<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    protected function authorizeInventory(): void
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->hasPermission('inventory.manage')) {
            abort(403, 'Unauthorized. Access requires inventory.manage permission.');
        }
    }

    protected function authorizeInventoryAdmin(): void
    {
        $user = auth()->user();
        if ($user->isTechnician() && ! $user->isSuperAdmin() && ! $user->hasRole('admin')) {
            abort(403, 'Unauthorized. Technicians cannot create or delete catalog items.');
        }

        if (! $user->isSuperAdmin() && ! $user->hasPermission('inventory.manage')) {
            abort(403, 'Unauthorized. Modifying inventory requires inventory.manage permission.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeInventory();

        $query = InventoryItem::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        $items = $query->latest()->paginate(15)->withQueryString();

        $categories = [
            'ONU', 'Router', 'Fiber Cable', 'LAN Cable', 'Splitter', 'Connector', 'Adapter', 'Power Supply', 'Other',
        ];

        $counts = [
            'total_items' => InventoryItem::count(),
            'in_stock' => InventoryItem::where('status', 'in_stock')->count(),
            'low_stock' => InventoryItem::where('status', 'low_stock')->count(),
            'out_of_stock' => InventoryItem::where('status', 'out_of_stock')->count(),
            'total_assigned' => EquipmentAssignment::where('status', 'active')->count(),
        ];

        return view('admin.inventory.index', compact('items', 'categories', 'counts'));
    }

    public function create()
    {
        $this->authorizeInventoryAdmin();

        $categories = [
            'ONU', 'Router', 'Fiber Cable', 'LAN Cable', 'Splitter', 'Connector', 'Adapter', 'Power Supply', 'Other',
        ];

        return view('admin.inventory.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $this->authorizeInventoryAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:50',
            'brand' => 'nullable|string|max:50',
            'model' => 'nullable|string|max:50',
            'is_serialized' => 'nullable|boolean',
            'unit' => 'required|string|max:30',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|integer|min:0',
            'supplier' => 'nullable|string|max:255',
            'purchase_date' => 'nullable|date',
            'warranty_months' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'devices' => 'nullable|array',
            'devices.*.serial_number' => 'nullable|string|max:100',
            'devices.*.mac_address' => 'nullable|string|max:50',
        ]);

        $isSerialized = $request->boolean('is_serialized');
        $initialQty = (int) ($validated['quantity'] ?? 0);
        $devices = $isSerialized ? (array) $request->input('devices', []) : [];

        if ($isSerialized && $initialQty > 0 && $request->has('devices')) {
            $devices = array_values(array_filter($devices, fn ($d) => ! empty(trim((string) ($d['serial_number'] ?? '')))));
            if (count($devices) !== $initialQty) {
                return back()->withInput()->with('error', "Initial quantity is {$initialQty}, but {$initialQty} Serial Number(s) must be provided (provided: ".count($devices).').');
            }
        }

        try {
            $item = DB::transaction(function () use ($validated, $isSerialized, $initialQty, $devices) {
                $validated['item_code'] = InventoryItem::generateCode();
                $validated['quantity'] = 0;
                $validated['available_quantity'] = 0;
                $validated['assigned_quantity'] = 0;
                $validated['damaged_quantity'] = 0;
                $validated['is_serialized'] = $isSerialized;
                $validated['status'] = 'out_of_stock';

                $item = InventoryItem::create($validated);

                if ($initialQty > 0) {
                    $this->inventoryService->stockIn(
                        $item,
                        $initialQty,
                        $validated['purchase_price'] ?? null,
                        'Initial stock entry',
                        auth()->user(),
                        $devices
                    );
                }

                AuditLog::record('inventory.item_created', "Registered new inventory item {$item->name} ({$item->item_code})", $item);

                return $item;
            });

            return redirect()->route('admin.inventory.show', $item)
                ->with('success', "Inventory item '{$item->name}' created successfully.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(InventoryItem $inventory)
    {
        $this->authorizeInventory();

        $inventory->load([
            'transactions.performer',
            'assignments.assignee',
            'assignments.assigner',
            'assignments.device',
            'devices.currentAssignment.assignee',
        ]);

        $customers = Customer::orderBy('full_name')->get();
        $technicians = User::where('status', 'active')
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('slug', 'technician');
                })->orWhereHas('technicianProfile', function ($tq) {
                    $tq->where('status', '!=', 'inactive');
                });
            })->orderBy('name')->get();
        $installations = Installation::whereIn('status', ['assigned', 'in_progress', 'scheduled'])->latest()->get();
        $areas = Area::orderBy('name')->get();

        return view('admin.inventory.show', compact('inventory', 'customers', 'technicians', 'installations', 'areas'));
    }

    public function edit(InventoryItem $inventory)
    {
        $this->authorizeInventoryAdmin();

        $categories = [
            'ONU', 'Router', 'Fiber Cable', 'LAN Cable', 'Splitter', 'Connector', 'Adapter', 'Power Supply', 'Other',
        ];

        return view('admin.inventory.edit', compact('inventory', 'categories'));
    }

    public function update(Request $request, InventoryItem $inventory)
    {
        $this->authorizeInventoryAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:50',
            'brand' => 'nullable|string|max:50',
            'model' => 'nullable|string|max:50',
            'is_serialized' => 'nullable|boolean',
            'unit' => 'required|string|max:30',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
            'purchase_date' => 'nullable|date',
            'warranty_months' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $newSerialized = $request->boolean('is_serialized');

        if ($inventory->is_serialized && ! $newSerialized && $inventory->devices()->exists()) {
            return back()->withInput()->with('error', "Cannot disable Serial/MAC tracking because physical device records ({$inventory->devices()->count()} unit(s)) already exist for this item.");
        }

        $validated['is_serialized'] = $newSerialized;

        $inventory->update($validated);

        AuditLog::record('inventory.item_updated', "Updated inventory item {$inventory->item_code}", $inventory);

        return redirect()->route('admin.inventory.show', $inventory)
            ->with('success', "Inventory item '{$inventory->name}' updated successfully.");
    }

    public function destroy(InventoryItem $inventory)
    {
        $this->authorizeInventoryAdmin();

        if ($inventory->assignments()->where('status', 'active')->exists()) {
            return back()->with('error', "Cannot delete '{$inventory->name}' because it currently has active equipment assignments. Please return or reassign the equipment first.");
        }

        $name = $inventory->name;
        $inventory->delete();

        AuditLog::record('inventory.item_deleted', "Deleted inventory item {$name}");

        return redirect()->route('admin.inventory.index')
            ->with('success', "Item '{$name}' deleted.");
    }

    public function stockTransaction(Request $request, InventoryItem $inventory)
    {
        $this->authorizeInventory();

        $request->validate([
            'transaction_type' => 'required|string|in:stock_in,stock_out,damaged',
            // quantity is required for stock_in/stock_out; for serialized 'damaged' it is
            // derived from the selected device_id so we allow it to be absent.
            'quantity' => 'nullable|integer|min:1',
            'unit_price' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'devices' => 'nullable|array',
            'devices.*.serial_number' => 'nullable|string|max:100',
            'devices.*.mac_address' => 'nullable|string|max:50',
            'device_ids' => 'nullable|array',
            'device_ids.*' => 'integer',
            'device_id' => 'nullable|integer',
        ]);

        // Enforce quantity presence for transaction types that require it
        $transactionType = $request->input('transaction_type');
        $isSerializedDamage = $transactionType === 'damaged' && $inventory->is_serialized;
        if (! $isSerializedDamage && ! $request->filled('quantity')) {
            return back()->withInput()->with('error', 'The quantity field is required for this transaction type.');
        }

        try {
            if ($request->transaction_type === 'stock_in') {
                $devices = [];
                if ($inventory->is_serialized) {
                    $rawDevices = (array) $request->input('devices', []);
                    $devices = array_values(array_filter($rawDevices, fn ($d) => ! empty(trim((string) ($d['serial_number'] ?? '')))));
                }

                $this->inventoryService->stockIn(
                    $inventory,
                    (int) $request->quantity,
                    $request->unit_price ? (float) $request->unit_price : null,
                    $request->notes,
                    auth()->user(),
                    $devices
                );
                $msg = "Added {$request->quantity} {$inventory->unit} to stock.";
            } elseif ($request->transaction_type === 'stock_out') {
                $deviceIds = [];
                if ($inventory->is_serialized) {
                    $deviceIds = array_map('intval', (array) $request->input('device_ids', []));
                }

                $this->inventoryService->stockOut(
                    $inventory,
                    (int) $request->quantity,
                    $request->notes,
                    auth()->user(),
                    $deviceIds
                );
                $msg = "Removed {$request->quantity} {$inventory->unit} from stock.";
            } else {
                $deviceId = $request->filled('device_id') ? (int) $request->device_id : null;
                if ($inventory->is_serialized && ! $deviceId) {
                    return back()->withInput()->with('error', "Item '{$inventory->name}' is serialized. Please select a specific physical device to mark as damaged.");
                }

                $this->inventoryService->markDamaged(
                    $inventory,
                    $inventory->is_serialized ? 1 : (int) $request->quantity,
                    $request->notes,
                    auth()->user(),
                    $deviceId
                );
                $msg = $inventory->is_serialized
                    ? 'Physical device marked as damaged.'
                    : "Marked {$request->quantity} {$inventory->unit} as damaged.";
            }

            return back()->with('success', $msg);
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function assignEquipment(Request $request, InventoryItem $inventory)
    {
        $this->authorizeInventory();

        $request->validate([
            'assignee_type' => 'required|string|in:customer,technician,installation,area',
            'assignee_id' => 'required|integer',
            'device_id' => 'nullable|integer',
            'serial_number' => 'nullable|string|max:100',
            'mac_address' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $deviceId = $request->filled('device_id') ? (int) $request->device_id : null;
        $serialNumber = trim((string) $request->input('serial_number', ''));
        $macAddress = trim((string) $request->input('mac_address', ''));

        if ($inventory->is_serialized && ! $deviceId && empty($serialNumber)) {
            return back()->withInput()->with('error', "Item '{$inventory->name}' is serialized. Please select an available physical device to assign.");
        }

        $modelMap = [
            'customer' => Customer::class,
            'technician' => User::class,
            'installation' => Installation::class,
            'area' => Area::class,
        ];

        $targetClass = $modelMap[$request->assignee_type];
        $assignee = $targetClass::findOrFail($request->assignee_id);

        try {
            $this->inventoryService->assignEquipment(
                $inventory,
                $assignee,
                $serialNumber ?: null,
                $macAddress ?: null,
                $request->notes,
                auth()->user(),
                $deviceId
            );

            return back()->with('success', 'Equipment assigned successfully to '.class_basename($assignee)." #{$assignee->getKey()}.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function returnEquipment(EquipmentAssignment $assignment)
    {
        $this->authorizeInventory();

        try {
            $this->inventoryService->returnEquipment($assignment, request('notes'), auth()->user());

            return back()->with('success', 'Equipment marked as returned.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reconcileDevices(Request $request, InventoryItem $inventory)
    {
        $this->authorizeInventory();

        $request->validate([
            'devices' => 'required|array|min:1',
            'devices.*.serial_number' => 'required|string|max:100',
            'devices.*.mac_address' => 'nullable|string|max:50',
        ]);

        $rawDevices = (array) $request->input('devices', []);
        $devices = array_values(array_filter($rawDevices, fn ($d) => ! empty(trim((string) ($d['serial_number'] ?? '')))));

        if (empty($devices)) {
            return back()->withInput()->with('error', 'Please provide valid Serial Numbers for the physical devices.');
        }

        try {
            $count = $this->inventoryService->reconcileDevices($inventory, $devices, auth()->user());

            return back()->with('success', "Successfully registered {$count} physical device(s) for '{$inventory->name}'.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function repairEquipment(Request $request, InventoryItem $inventory)
    {
        $this->authorizeInventory();

        $request->validate([
            'device_id' => 'nullable|integer',
            'quantity' => 'nullable|integer|min:1',
            'notes' => 'required|string|max:500',
        ]);

        $deviceId = $request->filled('device_id') ? (int) $request->device_id : null;
        if ($inventory->is_serialized && ! $deviceId) {
            return back()->withInput()->with('error', 'Please select a specific physical device to restore to stock.');
        }

        $quantity = $inventory->is_serialized ? 1 : (int) ($request->quantity ?? 1);

        try {
            $this->inventoryService->repairDevice(
                $inventory,
                $deviceId,
                $quantity,
                $request->notes,
                auth()->user()
            );

            $msg = $inventory->is_serialized
                ? 'Physical device successfully repaired and restored to available stock.'
                : "Restored {$quantity} {$inventory->unit} of {$inventory->name} to available stock.";

            return back()->with('success', $msg);
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
