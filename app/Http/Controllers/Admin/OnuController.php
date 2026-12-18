<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\OltPonPort;
use App\Models\Onu;
use App\Services\Olt\OnuService;
use Illuminate\Http\Request;

class OnuController extends Controller
{
    public function __construct(
        protected OnuService $onuService
    ) {}

    protected function authorizeOnuManage(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && ! $user->hasPermission('olt.manage')) {
            abort(403, 'Unauthorized. OLT/ONU management permission required.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeOnuManage();

        $query = Onu::with(['olt', 'ponPort', 'customer', 'area']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('mac_address', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('pppoe_username', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('olt_id')) {
            $query->where('olt_id', $request->olt_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }

        $onus = $query->latest()->paginate(20)->withQueryString();
        $olts = Olt::where('is_active', true)->orderBy('name')->get();
        $areas = Area::orderBy('name')->get();

        return view('admin.onus.index', compact('onus', 'olts', 'areas'));
    }

    public function create()
    {
        $this->authorizeOnuManage();

        $olts = Olt::with('ponPorts')->where('is_active', true)->orderBy('name')->get();
        $customers = Customer::whereNull('onu_id')->orderBy('full_name')->get();
        $areas = Area::orderBy('name')->get();

        return view('admin.onus.create', compact('olts', 'customers', 'areas'));
    }

    public function store(Request $request)
    {
        $this->authorizeOnuManage();

        $validated = $request->validate([
            'serial_number' => 'required|string|max:100|unique:onus,serial_number',
            'name' => 'nullable|string|max:100',
            'mac_address' => 'nullable|string|max:50|unique:onus,mac_address',
            'olt_id' => 'nullable|exists:olts,id',
            'olt_pon_port_id' => 'nullable|exists:olt_pon_ports,id',
            'pon_port_name' => 'nullable|string|max:50',
            'customer_id' => 'nullable|exists:customers,id',
            'area_id' => 'nullable|exists:areas,id',
            'brand' => 'nullable|string|max:50',
            'model' => 'nullable|string|max:50',
            'status' => 'required|string|in:online,offline,active,disabled,pending',
            'rx_power' => 'nullable|numeric|between:-50,10',
            'tx_power' => 'nullable|numeric|between:-10,20',
            'notes' => 'nullable|string',
        ]);

        if (! empty($validated['olt_pon_port_id']) && empty($validated['pon_port_name'])) {
            $port = OltPonPort::find($validated['olt_pon_port_id']);
            $validated['pon_port_name'] = $port?->port_name;
        }

        $onu = Onu::create($validated);

        if (! empty($validated['customer_id'])) {
            $customer = Customer::find($validated['customer_id']);
            if ($customer) {
                $this->onuService->assignToCustomer($onu, $customer, $onu->pon_port_name);
            }
        }

        AuditLog::record('onu.created', "Registered new ONU: {$onu->serial_number}", $onu);

        return redirect()->route('admin.onus.show', $onu)
            ->with('success', 'ONU registered successfully.');
    }

    public function show(Onu $onu)
    {
        $this->authorizeOnuManage();

        $onu->load(['olt', 'ponPort', 'customer.package', 'area']);
        $customers = Customer::whereNull('onu_id')->orderBy('full_name')->get();

        return view('admin.onus.show', compact('onu', 'customers'));
    }

    public function edit(Onu $onu)
    {
        $this->authorizeOnuManage();

        $olts = Olt::with('ponPorts')->where('is_active', true)->orderBy('name')->get();
        $customers = Customer::whereNull('onu_id')
            ->orWhere('id', $onu->customer_id)
            ->orderBy('full_name')
            ->get();
        $areas = Area::orderBy('name')->get();

        return view('admin.onus.edit', compact('onu', 'olts', 'customers', 'areas'));
    }

    public function update(Request $request, Onu $onu)
    {
        $this->authorizeOnuManage();

        $validated = $request->validate([
            'serial_number' => 'required|string|max:100|unique:onus,serial_number,'.$onu->id,
            'name' => 'nullable|string|max:100',
            'mac_address' => 'nullable|string|max:50|unique:onus,mac_address,'.$onu->id,
            'olt_id' => 'nullable|exists:olts,id',
            'olt_pon_port_id' => 'nullable|exists:olt_pon_ports,id',
            'pon_port_name' => 'nullable|string|max:50',
            'customer_id' => 'nullable|exists:customers,id',
            'area_id' => 'nullable|exists:areas,id',
            'brand' => 'nullable|string|max:50',
            'model' => 'nullable|string|max:50',
            'status' => 'required|string|in:online,offline,active,disabled,pending',
            'rx_power' => 'nullable|numeric|between:-50,10',
            'tx_power' => 'nullable|numeric|between:-10,20',
            'notes' => 'nullable|string',
        ]);

        if (! empty($validated['olt_pon_port_id']) && empty($validated['pon_port_name'])) {
            $port = OltPonPort::find($validated['olt_pon_port_id']);
            $validated['pon_port_name'] = $port?->port_name;
        }

        $onu->update($validated);

        if (! empty($validated['customer_id'])) {
            $customer = Customer::find($validated['customer_id']);
            if ($customer && $customer->id !== $onu->customer_id) {
                $this->onuService->assignToCustomer($onu, $customer, $onu->pon_port_name);
            }
        } elseif ($onu->customer_id) {
            $this->onuService->unassign($onu);
        }

        AuditLog::record('onu.updated', "Updated ONU details: {$onu->serial_number}", $onu);

        return redirect()->route('admin.onus.show', $onu)
            ->with('success', "ONU '{$onu->serial_number}' updated successfully.");
    }

    public function destroy(Onu $onu)
    {
        $this->authorizeOnuManage();

        $sn = $onu->serial_number;
        $this->onuService->unassign($onu);
        $onu->delete();

        AuditLog::record('onu.deleted', "Deleted ONU: {$sn}");

        return redirect()->route('admin.onus.index')
            ->with('success', "ONU '{$sn}' deleted successfully.");
    }

    public function assignCustomer(Request $request, Onu $onu)
    {
        $this->authorizeOnuManage();

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'pon_port_name' => 'nullable|string|max:50',
        ]);

        $customer = Customer::findOrFail($request->customer_id);
        $this->onuService->assignToCustomer($onu, $customer, $request->pon_port_name);

        return back()->with('success', "ONU {$onu->serial_number} assigned to customer {$customer->full_name}.");
    }

    public function unassignCustomer(Onu $onu)
    {
        $this->authorizeOnuManage();

        $this->onuService->unassign($onu);

        return back()->with('success', "ONU {$onu->serial_number} has been unassigned.");
    }

    public function refreshOptical(Onu $onu)
    {
        $this->authorizeOnuManage();

        $result = $this->onuService->refreshOpticalInfo($onu);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('info', $result['message']);
    }
}
