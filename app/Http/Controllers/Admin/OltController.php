<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Olt;
use App\Services\Olt\OltConnectionService;
use App\Services\Olt\OltMonitoringService;
use Illuminate\Http\Request;

class OltController extends Controller
{
    public function __construct(
        protected OltConnectionService $connectionService,
        protected OltMonitoringService $monitoringService
    ) {}

    protected function authorizeOltManage(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && ! $user->hasPermission('olt.manage')) {
            abort(403, 'Unauthorized. OLT/Fiber management permission required.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeOltManage();

        $query = Olt::with(['area', 'ponPorts'])->withCount(['onus', 'customers']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('vendor', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $olts = $query->latest()->paginate(15)->withQueryString();
        $areas = Area::orderBy('name')->get();
        $stats = $this->monitoringService->getDashboardStats();

        return view('admin.olt.index', compact('olts', 'areas', 'stats'));
    }

    public function create()
    {
        $this->authorizeOltManage();

        $areas = Area::orderBy('name')->get();
        $vendors = ['VSOL', 'Huawei', 'ZTE', 'BDCOM', 'Generic'];
        $protocols = ['snmp' => 'SNMP (UDP 161)', 'telnet' => 'Telnet (TCP 23)', 'ssh' => 'SSH (TCP 22)', 'api' => 'Vendor REST / Management API'];

        return view('admin.olt.create', compact('areas', 'vendors', 'protocols'));
    }

    public function store(Request $request)
    {
        $this->authorizeOltManage();

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:olts,name',
            'vendor' => 'required|string|max:50',
            'model' => 'nullable|string|max:100',
            'ip_address' => 'required|string|max:100',
            'management_port' => 'nullable|integer|min:1|max:65535',
            'protocol' => 'required|string|in:snmp,api,telnet,ssh',
            'snmp_community' => 'nullable|string|max:100',
            'snmp_port' => 'nullable|integer|min:1|max:65535',
            'snmp_version' => 'nullable|string|in:v1,v2c,v3',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|max:255',
            'area_id' => 'nullable|exists:areas,id',
            'location' => 'nullable|string|max:255',
            'total_pons' => 'nullable|integer|min:1|max:64',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['management_port'] = $validated['management_port'] ?? 23;
        $validated['snmp_port'] = $validated['snmp_port'] ?? 161;
        $validated['snmp_version'] = $validated['snmp_version'] ?? 'v2c';
        $validated['total_pons'] = $validated['total_pons'] ?? 8;
        $validated['is_active'] = $request->has('is_active');
        $validated['status'] = 'unconfigured';

        $olt = Olt::create($validated);

        // Auto-populate default PON ports based on total_pons
        $this->connectionService->syncPonPorts($olt);

        AuditLog::record('olt.created', "Registered new OLT: {$olt->name} ({$olt->ip_address})", $olt);

        return redirect()->route('admin.olt.show', $olt)
            ->with('success', "OLT '{$olt->name}' registered successfully with {$olt->total_pons} PON ports initialized.");
    }

    public function show(Olt $olt)
    {
        $this->authorizeOltManage();

        $olt->load(['area', 'ponPorts.onus', 'onus.customer']);

        return view('admin.olt.show', compact('olt'));
    }

    public function edit(Olt $olt)
    {
        $this->authorizeOltManage();

        $areas = Area::orderBy('name')->get();
        $vendors = ['VSOL', 'Huawei', 'ZTE', 'BDCOM', 'Generic'];
        $protocols = ['snmp' => 'SNMP (UDP 161)', 'telnet' => 'Telnet (TCP 23)', 'ssh' => 'SSH (TCP 22)', 'api' => 'Vendor REST / Management API'];

        return view('admin.olt.edit', compact('olt', 'areas', 'vendors', 'protocols'));
    }

    public function update(Request $request, Olt $olt)
    {
        $this->authorizeOltManage();

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:olts,name,'.$olt->id,
            'vendor' => 'required|string|max:50',
            'model' => 'nullable|string|max:100',
            'ip_address' => 'required|string|max:100',
            'management_port' => 'nullable|integer|min:1|max:65535',
            'protocol' => 'required|string|in:snmp,api,telnet,ssh',
            'snmp_community' => 'nullable|string|max:100',
            'snmp_port' => 'nullable|integer|min:1|max:65535',
            'snmp_version' => 'nullable|string|in:v1,v2c,v3',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|max:255',
            'area_id' => 'nullable|exists:areas,id',
            'location' => 'nullable|string|max:255',
            'total_pons' => 'nullable|integer|min:1|max:64',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if (empty($validated['snmp_community'])) {
            unset($validated['snmp_community']);
        }

        $validated['is_active'] = $request->has('is_active');

        $olt->update($validated);

        AuditLog::record('olt.updated', "Updated OLT details for: {$olt->name}", $olt);

        return redirect()->route('admin.olt.show', $olt)
            ->with('success', "OLT '{$olt->name}' updated successfully.");
    }

    public function destroy(Olt $olt)
    {
        $this->authorizeOltManage();

        if ($olt->onus()->exists()) {
            return back()->with('error', "Cannot delete OLT '{$olt->name}' because it currently has registered ONUs. Please migrate or remove the ONUs first.");
        }

        $name = $olt->name;
        $olt->delete();

        AuditLog::record('olt.deleted', "Deleted OLT: {$name}");

        return redirect()->route('admin.olt.index')
            ->with('success', "OLT '{$name}' deleted successfully.");
    }

    public function testConnection(Olt $olt)
    {
        $this->authorizeOltManage();

        $result = $this->connectionService->testConnection($olt);

        if (request()->wantsJson()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function syncPons(Olt $olt)
    {
        $this->authorizeOltManage();

        $count = $this->connectionService->syncPonPorts($olt);

        return back()->with('success', "Synchronized {$count} PON ports for OLT '{$olt->name}'.");
    }
}
