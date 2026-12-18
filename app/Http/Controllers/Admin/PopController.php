<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Olt;
use App\Models\Pop;
use App\Models\Router;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PopController extends Controller
{
    protected function authorizePop(): void
    {
        if (! auth()->user()->hasPermission('network.view') && ! auth()->user()->hasPermission('network.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Point of Presence (POP) requires network.view or network.manage permission.');
        }
    }

    protected function authorizeManage(): void
    {
        if (! auth()->user()->hasPermission('network.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Point of Presence (POP) management requires network.manage permission.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizePop();

        $query = Pop::with(['area', 'router', 'olt'])->orderBy('name');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('upstream_provider', 'like', "%{$search}%");
            });
        }

        $pops = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => Pop::count(),
            'operational' => Pop::where('status', 'operational')->count(),
            'maintenance' => Pop::where('status', 'maintenance')->count(),
            'total_capacity' => Pop::sum('capacity_mbps'),
        ];

        return view('admin.pop.index', compact('pops', 'stats'));
    }

    public function create(): View
    {
        $this->authorizeManage();

        $areas = Area::orderBy('name')->get();
        $routers = Router::orderBy('name')->get();
        $olts = Olt::orderBy('name')->get();

        return view('admin.pop.create', compact('areas', 'routers', 'olts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'unique:pops,code'],
            'location' => ['required', 'string', 'max:255'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'olt_id' => ['nullable', 'exists:olts,id'],
            'upstream_provider' => ['nullable', 'string', 'max:150'],
            'capacity_mbps' => ['required', 'integer', 'min:10'],
            'backup_power' => ['required', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:operational,degraded,maintenance,down'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $pop = Pop::create($validated);

        AuditLog::record(
            'pop_node_created',
            "Created Point of Presence (POP) distribution node: {$pop->name} ({$pop->code})",
            $pop,
            $validated
        );

        return redirect()->route('admin.pop.index')->with('success', "POP Node {$pop->name} created successfully.");
    }

    public function edit(Pop $pop): View
    {
        $this->authorizeManage();

        $areas = Area::orderBy('name')->get();
        $routers = Router::orderBy('name')->get();
        $olts = Olt::orderBy('name')->get();

        return view('admin.pop.edit', compact('pop', 'areas', 'routers', 'olts'));
    }

    public function update(Request $request, Pop $pop): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'unique:pops,code,'.$pop->id],
            'location' => ['required', 'string', 'max:255'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'olt_id' => ['nullable', 'exists:olts,id'],
            'upstream_provider' => ['nullable', 'string', 'max:150'],
            'capacity_mbps' => ['required', 'integer', 'min:10'],
            'backup_power' => ['required', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:operational,degraded,maintenance,down'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $pop->update($validated);

        AuditLog::record(
            'pop_node_updated',
            "Updated Point of Presence node: {$pop->name} ({$pop->code})",
            $pop,
            $validated
        );

        return redirect()->route('admin.pop.index')->with('success', "POP Node {$pop->name} updated successfully.");
    }

    public function destroy(Pop $pop): RedirectResponse
    {
        $this->authorizeManage();

        $name = $pop->name;
        $pop->delete();

        AuditLog::record(
            'pop_node_deleted',
            "Removed POP node: {$name}",
            null
        );

        return redirect()->route('admin.pop.index')->with('success', "POP Node {$name} removed successfully.");
    }
}
