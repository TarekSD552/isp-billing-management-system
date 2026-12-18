<?php

namespace App\Services\Inventory;

use App\Models\AuditLog;
use App\Models\EquipmentAssignment;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\InventoryDevice;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Record a Stock-In transaction and increase available quantity.
     * For serialized items, accepts an array of device records: [['serial_number' => '...', 'mac_address' => '...']]
     */
    public function stockIn(
        InventoryItem $item,
        int $quantity,
        ?float $unitPrice = null,
        ?string $notes = null,
        ?User $user = null,
        array $devices = []
    ): InventoryTransaction {
        if ($quantity <= 0) {
            throw new Exception('Stock-in quantity must be greater than zero.');
        }

        if ($item->is_serialized && ! empty($devices)) {
            if (count($devices) !== $quantity) {
                throw new Exception("Serialized equipment requires {$quantity} device serial record(s). Provided: ".count($devices));
            }

            // Validate uniqueness & format within the devices array
            $seenSerials = [];
            $seenMacs = [];
            $tenantId = $user?->tenant_id ?? auth()->user()?->tenant_id ?? $item->tenant_id;

            foreach ($devices as $idx => $dev) {
                $rowNum = $idx + 1;
                $sn = trim((string) ($dev['serial_number'] ?? ''));
                if (empty($sn)) {
                    throw new Exception("Device #{$rowNum}: Serial Number is required.");
                }

                $snKey = strtoupper($sn);
                if (isset($seenSerials[$snKey])) {
                    throw new Exception("Duplicate Serial Number '{$sn}' entered in this batch.");
                }
                $seenSerials[$snKey] = true;

                // Check against database for existing serial number in current tenant
                $existsQuery = InventoryDevice::where('serial_number', $sn);
                if ($tenantId) {
                    $existsQuery->where('tenant_id', $tenantId);
                }
                if ($existsQuery->exists()) {
                    throw new Exception("Serial Number '{$sn}' already exists in inventory.");
                }

                $rawMac = trim((string) ($dev['mac_address'] ?? ''));
                if (! empty($rawMac)) {
                    if (! InventoryDevice::isValidMac($rawMac)) {
                        throw new Exception("Device #{$rowNum}: Invalid MAC address '{$rawMac}'. Format must be valid (e.g. AA:BB:CC:DD:EE:01).");
                    }
                    $normalizedMac = InventoryDevice::normalizeMac($rawMac);
                    if (isset($seenMacs[$normalizedMac])) {
                        throw new Exception("Duplicate MAC address '{$normalizedMac}' entered in this batch.");
                    }
                    $seenMacs[$normalizedMac] = true;

                    $macQuery = InventoryDevice::where('mac_address', $normalizedMac);
                    if ($tenantId) {
                        $macQuery->where('tenant_id', $tenantId);
                    }
                    if ($macQuery->exists()) {
                        throw new Exception("MAC Address '{$normalizedMac}' already exists in inventory.");
                    }
                }
            }
        }

        return DB::transaction(function () use ($item, $quantity, $unitPrice, $notes, $user, $devices) {
            $lockedItem = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            $price = $unitPrice ?? (float) $lockedItem->purchase_price;
            $total = $price * $quantity;

            $lockedItem->quantity += $quantity;
            $lockedItem->available_quantity += $quantity;
            $lockedItem->status = $lockedItem->available_quantity > 0 ? 'in_stock' : 'out_of_stock';
            $lockedItem->save();

            // Create individual InventoryDevice records if serialized
            if ($lockedItem->is_serialized && ! empty($devices)) {
                foreach ($devices as $dev) {
                    InventoryDevice::create([
                        'tenant_id' => $lockedItem->tenant_id,
                        'inventory_item_id' => $lockedItem->id,
                        'serial_number' => trim((string) $dev['serial_number']),
                        'mac_address' => InventoryDevice::normalizeMac($dev['mac_address'] ?? null),
                        'status' => 'in_stock',
                        'notes' => $notes,
                    ]);
                }
            }

            $transaction = InventoryTransaction::create([
                'inventory_item_id' => $lockedItem->id,
                'transaction_type' => 'stock_in',
                'quantity' => $quantity,
                'unit_price' => $price,
                'total_price' => $total,
                'notes' => $notes,
                'performed_by' => $user?->id ?? auth()->id(),
            ]);

            AuditLog::record(
                'inventory.stock_in',
                "Added {$quantity} {$lockedItem->unit} to {$lockedItem->name} ({$lockedItem->item_code})",
                $lockedItem,
                ['quantity' => $quantity, 'new_total' => $lockedItem->quantity]
            );

            // Record procurement in expense ledger if total price > 0
            if ($total > 0) {
                $ref = "INV-TXN-{$transaction->id}";
                if (! FinancialTransaction::where('reference', $ref)->exists()) {
                    $category = FinancialCategory::firstOrCreate(
                        ['name' => 'Network Equipment & Fiber', 'type' => 'expense'],
                        [
                            'name' => 'Network Equipment & Fiber',
                            'description' => 'Purchase of switches, media converters, splitters, fiber rolls',
                            'is_system' => false,
                        ]
                    );

                    FinancialTransaction::create([
                        'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
                        'category_id' => $category->id,
                        'type' => 'expense',
                        'amount' => $total,
                        'transaction_date' => now()->toDateString(),
                        'payment_method' => 'cash',
                        'reference' => $ref,
                        'description' => "Inventory procurement: {$quantity}x {$lockedItem->name} ({$lockedItem->item_code})",
                        'created_by' => $user?->id ?? auth()->id(),
                    ]);
                }
            }

            return $transaction;
        });
    }

    /**
     * Record a Stock-Out transaction and decrease available quantity.
     * For serialized items, accepts an array of physical device IDs to remove.
     */
    public function stockOut(
        InventoryItem $item,
        int $quantity,
        ?string $notes = null,
        ?User $user = null,
        array $deviceIds = []
    ): InventoryTransaction {
        if ($quantity <= 0) {
            throw new Exception('Stock-out quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($item, $quantity, $notes, $user, $deviceIds) {
            $lockedItem = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            if ($lockedItem->available_quantity < $quantity) {
                throw new Exception("Insufficient stock! Available: {$lockedItem->available_quantity}, Requested: {$quantity}.");
            }

            $devices = collect();
            if ($lockedItem->is_serialized) {
                if (empty($deviceIds)) {
                    throw new Exception('Please select the exact physical device(s) to remove from stock.');
                }
                if (count($deviceIds) !== $quantity) {
                    throw new Exception('Selected devices count ('.count($deviceIds).") does not match requested stock-out quantity ({$quantity}).");
                }

                $devices = InventoryDevice::whereIn('id', $deviceIds)
                    ->where('inventory_item_id', $lockedItem->id)
                    ->lockForUpdate()
                    ->get();

                if ($devices->count() !== count($deviceIds)) {
                    throw new Exception('One or more selected physical devices were not found for this inventory item.');
                }

                foreach ($devices as $dev) {
                    if ($dev->status !== 'in_stock') {
                        throw new Exception("Device '{$dev->serial_number}' cannot be removed because it is currently {$dev->status}. Only in-stock devices can be stocked out.");
                    }
                }

                foreach ($devices as $dev) {
                    $dev->update([
                        'status' => 'stocked_out',
                        'notes' => $notes ? ($dev->notes ? $dev->notes.' | '.$notes : $notes) : 'Stocked out',
                    ]);
                }
            }

            $lockedItem->quantity -= $quantity;
            $lockedItem->available_quantity -= $quantity;
            $lockedItem->status = $lockedItem->available_quantity <= 0 ? 'out_of_stock' : ($lockedItem->available_quantity < 5 ? 'low_stock' : 'in_stock');
            $lockedItem->save();

            $auditNotes = $notes;
            if ($devices->isNotEmpty()) {
                $serials = $devices->pluck('serial_number')->implode(', ');
                $auditNotes = ($notes ? $notes.' ' : '')."(S/N: {$serials})";
            }

            $transaction = InventoryTransaction::create([
                'inventory_item_id' => $lockedItem->id,
                'transaction_type' => 'stock_out',
                'quantity' => $quantity,
                'unit_price' => $lockedItem->purchase_price,
                'total_price' => (float) $lockedItem->purchase_price * $quantity,
                'notes' => $auditNotes,
                'performed_by' => $user?->id ?? auth()->id(),
            ]);

            AuditLog::record(
                'inventory.stock_out',
                "Removed {$quantity} {$lockedItem->unit} from {$lockedItem->name} ({$lockedItem->item_code})".($devices->isNotEmpty() ? ' (S/N: '.$devices->pluck('serial_number')->implode(', ').')' : ''),
                $lockedItem,
                ['quantity' => $quantity, 'new_total' => $lockedItem->quantity]
            );

            return $transaction;
        });
    }

    /**
     * Assign equipment to a Customer, Technician, Installation, or Area.
     * Can accept a specific physical device ID for tracked equipment.
     */
    public function assignEquipment(
        InventoryItem $item,
        Model $assignee,
        ?string $serialNumber = null,
        ?string $macAddress = null,
        ?string $notes = null,
        ?User $user = null,
        ?int $deviceId = null
    ): EquipmentAssignment {
        return DB::transaction(function () use ($item, $assignee, $serialNumber, $macAddress, $notes, $user, $deviceId) {
            $lockedItem = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            $device = null;
            if ($deviceId) {
                $device = InventoryDevice::where('id', $deviceId)
                    ->where('inventory_item_id', $lockedItem->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($device->status !== 'in_stock') {
                    throw new Exception("Physical device '{$device->serial_number}' is not available for assignment (Status: {$device->status}).");
                }

                $serialNumber = $device->serial_number;
                $macAddress = $device->mac_address ?: $macAddress;
            } elseif ($serialNumber) {
                // Find device by serial number if exists
                $device = InventoryDevice::where('inventory_item_id', $lockedItem->id)
                    ->where('serial_number', $serialNumber)
                    ->lockForUpdate()
                    ->first();

                if ($device && $device->status !== 'in_stock') {
                    throw new Exception("Equipment with serial number '{$serialNumber}' is currently {$device->status} and cannot be assigned!");
                }
            }

            // Validate active assignment duplicate
            if ($serialNumber) {
                $activeAssignment = EquipmentAssignment::where('serial_number', $serialNumber)
                    ->where('status', 'active')
                    ->first();

                if ($activeAssignment) {
                    throw new Exception("Equipment with serial number '{$serialNumber}' is already actively assigned!");
                }
            }

            if ($lockedItem->available_quantity < 1) {
                throw new Exception("No available stock for {$lockedItem->name}. Available: 0");
            }

            $lockedItem->available_quantity -= 1;
            $lockedItem->assigned_quantity += 1;
            $lockedItem->status = $lockedItem->available_quantity <= 0 ? 'out_of_stock' : ($lockedItem->available_quantity < 5 ? 'low_stock' : 'in_stock');
            $lockedItem->save();

            $assignment = EquipmentAssignment::create([
                'tenant_id' => $lockedItem->tenant_id,
                'inventory_item_id' => $lockedItem->id,
                'inventory_device_id' => $device?->id,
                'serial_number' => $serialNumber,
                'mac_address' => $macAddress,
                'assignee_type' => get_class($assignee),
                'assignee_id' => $assignee->getKey(),
                'assigned_by' => $user?->id ?? auth()->id(),
                'assigned_at' => now(),
                'status' => 'active',
                'notes' => $notes,
            ]);

            if ($device) {
                $device->update([
                    'status' => 'assigned',
                    'current_assignment_id' => $assignment->id,
                ]);
            }

            InventoryTransaction::create([
                'inventory_item_id' => $lockedItem->id,
                'transaction_type' => 'assigned',
                'quantity' => 1,
                'unit_price' => $lockedItem->purchase_price,
                'total_price' => $lockedItem->purchase_price,
                'reference_type' => get_class($assignee),
                'reference_id' => $assignee->getKey(),
                'notes' => 'Assigned to '.class_basename($assignee)." #{$assignee->getKey()}".($serialNumber ? " (S/N: {$serialNumber})" : ''),
                'performed_by' => $user?->id ?? auth()->id(),
            ]);

            AuditLog::record(
                'inventory.assigned',
                "Assigned {$lockedItem->name}".($serialNumber ? " (S/N: {$serialNumber})" : '').' to '.class_basename($assignee)." #{$assignee->getKey()}",
                $lockedItem,
                ['assignment_id' => $assignment->id]
            );

            return $assignment;
        });
    }

    /**
     * Process equipment return back into available stock.
     */
    public function returnEquipment(
        EquipmentAssignment $assignment,
        ?string $notes = null,
        ?User $user = null
    ): bool {
        return DB::transaction(function () use ($assignment, $notes, $user) {
            $lockedItem = InventoryItem::where('id', $assignment->inventory_item_id)->lockForUpdate()->firstOrFail();

            if ($assignment->status !== 'active') {
                throw new Exception("This equipment assignment is already '{$assignment->status}'.");
            }

            $assignment->update([
                'status' => 'returned',
                'returned_at' => now(),
                'notes' => $notes ? ($assignment->notes.' | Returned: '.$notes) : $assignment->notes,
            ]);

            // Locate the device and mark it in_stock
            $device = null;
            if ($assignment->inventory_device_id) {
                $device = InventoryDevice::where('id', $assignment->inventory_device_id)->lockForUpdate()->first();
            } elseif ($assignment->serial_number) {
                $device = InventoryDevice::where('inventory_item_id', $lockedItem->id)
                    ->where('serial_number', $assignment->serial_number)
                    ->lockForUpdate()
                    ->first();
            }

            if ($device) {
                $device->update([
                    'status' => 'in_stock',
                    'current_assignment_id' => null,
                ]);
            }

            $lockedItem->available_quantity += 1;
            $lockedItem->assigned_quantity = max(0, $lockedItem->assigned_quantity - 1);
            $lockedItem->status = $lockedItem->available_quantity > 0 ? 'in_stock' : 'out_of_stock';
            $lockedItem->save();

            InventoryTransaction::create([
                'inventory_item_id' => $lockedItem->id,
                'transaction_type' => 'returned',
                'quantity' => 1,
                'unit_price' => $lockedItem->purchase_price,
                'total_price' => $lockedItem->purchase_price,
                'reference_type' => $assignment->assignee_type,
                'reference_id' => $assignment->assignee_id,
                'notes' => 'Equipment returned'.($assignment->serial_number ? " (S/N: {$assignment->serial_number})" : ''),
                'performed_by' => $user?->id ?? auth()->id(),
            ]);

            AuditLog::record(
                'inventory.returned',
                "Returned {$lockedItem->name}".($assignment->serial_number ? " (S/N: {$assignment->serial_number})" : ''),
                $lockedItem,
                ['assignment_id' => $assignment->id]
            );

            return true;
        });
    }

    /**
     * Reconcile legacy or un-identified serialized stock by creating InventoryDevice records.
     */
    public function reconcileDevices(
        InventoryItem $item,
        array $devices,
        ?User $user = null
    ): int {
        if (! $item->is_serialized) {
            throw new Exception("Item '{$item->name}' is not marked as Serial/MAC tracked.");
        }

        $count = count($devices);
        if ($count <= 0) {
            throw new Exception('Please provide at least one device serial number to register.');
        }

        $tenantId = $user?->tenant_id ?? auth()->user()?->tenant_id ?? $item->tenant_id;
        $seenSerials = [];
        $seenMacs = [];

        foreach ($devices as $idx => $dev) {
            $rowNum = $idx + 1;
            $sn = trim((string) ($dev['serial_number'] ?? ''));
            if (empty($sn)) {
                throw new Exception("Device #{$rowNum}: Serial Number is required.");
            }

            $snKey = strtoupper($sn);
            if (isset($seenSerials[$snKey])) {
                throw new Exception("Duplicate Serial Number '{$sn}' in this reconciliation batch.");
            }
            $seenSerials[$snKey] = true;

            $existsQuery = InventoryDevice::where('serial_number', $sn);
            if ($tenantId) {
                $existsQuery->where('tenant_id', $tenantId);
            }
            if ($existsQuery->exists()) {
                throw new Exception("Serial Number '{$sn}' already exists in inventory.");
            }

            $rawMac = trim((string) ($dev['mac_address'] ?? ''));
            if (! empty($rawMac)) {
                if (! InventoryDevice::isValidMac($rawMac)) {
                    throw new Exception("Device #{$rowNum}: Invalid MAC address '{$rawMac}'.");
                }
                $normalizedMac = InventoryDevice::normalizeMac($rawMac);
                if (isset($seenMacs[$normalizedMac])) {
                    throw new Exception("Duplicate MAC address '{$normalizedMac}' in this reconciliation batch.");
                }
                $seenMacs[$normalizedMac] = true;

                $macQuery = InventoryDevice::where('mac_address', $normalizedMac);
                if ($tenantId) {
                    $macQuery->where('tenant_id', $tenantId);
                }
                if ($macQuery->exists()) {
                    throw new Exception("MAC Address '{$normalizedMac}' already exists in inventory.");
                }
            }
        }

        return DB::transaction(function () use ($item, $devices) {
            $lockedItem = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            $unregistered = $lockedItem->unregistered_count;
            if (count($devices) > $unregistered) {
                throw new Exception('Cannot register '.count($devices)." devices. Only {$unregistered} units are awaiting identification.");
            }

            foreach ($devices as $dev) {
                InventoryDevice::create([
                    'tenant_id' => $lockedItem->tenant_id,
                    'inventory_item_id' => $lockedItem->id,
                    'serial_number' => trim((string) $dev['serial_number']),
                    'mac_address' => InventoryDevice::normalizeMac($dev['mac_address'] ?? null),
                    'status' => 'in_stock',
                    'notes' => 'Reconciled legacy stock identification',
                ]);
            }

            AuditLog::record(
                'inventory.reconciled',
                'Registered '.count($devices)." physical device identities for {$lockedItem->name} ({$lockedItem->item_code})",
                $lockedItem
            );

            return count($devices);
        });
    }

    /**
     * Mark stock as damaged.
     */
    public function markDamaged(
        InventoryItem $item,
        int $quantity,
        ?string $notes = null,
        ?User $user = null,
        ?int $deviceId = null
    ): InventoryTransaction {
        if ($quantity <= 0) {
            throw new Exception('Damaged quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($item, $quantity, $notes, $user, $deviceId) {
            $lockedItem = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            $device = null;
            if ($lockedItem->is_serialized) {
                if (empty($deviceId)) {
                    throw new Exception("Item '{$lockedItem->name}' is serialized. Please select a specific physical device to mark as damaged.");
                }

                $device = InventoryDevice::where('id', $deviceId)
                    ->where('inventory_item_id', $lockedItem->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($device->status === 'damaged') {
                    throw new Exception("Device '{$device->serial_number}' is already marked as damaged.");
                }

                if ($device->status === 'stocked_out') {
                    throw new Exception("Device '{$device->serial_number}' is stocked out and cannot be marked as damaged.");
                }

                if ($device->status === 'assigned') {
                    throw new Exception("Device '{$device->serial_number}' is currently assigned. Please return it to stock before marking as damaged.");
                }

                if ($device->status !== 'in_stock') {
                    throw new Exception("Device '{$device->serial_number}' cannot be marked damaged because it is currently {$device->status}.");
                }

                $quantity = 1;
                $damageNote = $notes ? trim($notes) : 'Marked as damaged equipment';
                $device->update([
                    'status' => 'damaged',
                    'notes' => $device->notes ? ($device->notes.' | Damaged: '.$damageNote) : ('Damaged: '.$damageNote),
                ]);
            }

            if ($lockedItem->available_quantity < $quantity) {
                throw new Exception("Insufficient available stock to mark as damaged. Available: {$lockedItem->available_quantity}");
            }

            $lockedItem->quantity -= $quantity;
            $lockedItem->available_quantity -= $quantity;
            $lockedItem->damaged_quantity += $quantity;
            $lockedItem->status = $lockedItem->available_quantity <= 0 ? 'out_of_stock' : ($lockedItem->available_quantity < 5 ? 'low_stock' : 'in_stock');
            $lockedItem->save();

            $txnNote = $device
                ? "Device marked damaged (S/N: {$device->serial_number})".($notes ? " - {$notes}" : '')
                : ($notes ?: 'Marked as damaged equipment');

            $transaction = InventoryTransaction::create([
                'inventory_item_id' => $lockedItem->id,
                'transaction_type' => 'damaged',
                'quantity' => $quantity,
                'unit_price' => $lockedItem->purchase_price,
                'total_price' => (float) $lockedItem->purchase_price * $quantity,
                'notes' => $txnNote,
                'performed_by' => $user?->id ?? auth()->id(),
            ]);

            AuditLog::record(
                'inventory.damaged',
                "Marked {$quantity} {$lockedItem->unit} of {$lockedItem->name} as damaged".($device ? " (S/N: {$device->serial_number})" : ''),
                $lockedItem,
                ['quantity' => $quantity, 'notes' => $notes]
            );

            return $transaction;
        });
    }

    /**
     * Restore/repair damaged inventory back to available in-stock.
     */
    public function repairDevice(
        InventoryItem $item,
        ?int $deviceId = null,
        int $quantity = 1,
        ?string $notes = null,
        ?User $user = null
    ): InventoryTransaction {
        if ($quantity <= 0) {
            throw new Exception('Repaired quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($item, $deviceId, $quantity, $notes, $user) {
            $lockedItem = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            if ($lockedItem->damaged_quantity < $quantity) {
                throw new Exception("Cannot restore {$quantity} unit(s). Current damaged quantity: {$lockedItem->damaged_quantity}.");
            }

            $device = null;
            if ($lockedItem->is_serialized) {
                if (empty($deviceId)) {
                    throw new Exception('Please select a specific physical device to restore to stock.');
                }

                $device = InventoryDevice::where('id', $deviceId)
                    ->where('inventory_item_id', $lockedItem->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($device->status !== 'damaged') {
                    throw new Exception("Device '{$device->serial_number}' is not marked as damaged (current status: {$device->status}).");
                }

                $repairNote = $notes ? trim($notes) : 'Repaired and restored to stock';
                $device->update([
                    'status' => 'in_stock',
                    'notes' => $device->notes ? ($device->notes.' | Repaired: '.$repairNote) : ('Repaired: '.$repairNote),
                ]);
                $quantity = 1;
            }

            $lockedItem->quantity += $quantity;
            $lockedItem->available_quantity += $quantity;
            $lockedItem->damaged_quantity = max(0, $lockedItem->damaged_quantity - $quantity);
            $lockedItem->status = $lockedItem->available_quantity > 0 ? 'in_stock' : 'out_of_stock';
            $lockedItem->save();

            $txnNote = $device
                ? "Device repaired and restored to stock (S/N: {$device->serial_number})".($notes ? " - {$notes}" : '')
                : 'Restored repaired equipment to available stock'.($notes ? " - {$notes}" : '');

            $transaction = InventoryTransaction::create([
                'inventory_item_id' => $lockedItem->id,
                'transaction_type' => 'repaired',
                'quantity' => $quantity,
                'unit_price' => $lockedItem->purchase_price,
                'total_price' => (float) $lockedItem->purchase_price * $quantity,
                'notes' => $txnNote,
                'performed_by' => $user?->id ?? auth()->id(),
            ]);

            AuditLog::record(
                'inventory.repaired',
                "Restored {$quantity} {$lockedItem->unit} of {$lockedItem->name} from damaged to in-stock".($device ? " (S/N: {$device->serial_number})" : ''),
                $lockedItem,
                ['quantity' => $quantity, 'notes' => $notes]
            );

            return $transaction;
        });
    }
}
