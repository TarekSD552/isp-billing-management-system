<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Installation;
use App\Models\Role;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TechnicianController extends Controller
{
    protected function authorizeTechnicianManage(): void
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->hasPermission('technicians.manage')) {
            abort(403, 'Unauthorized. Technician management requires technicians.manage permission.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeTechnicianManage();

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $query = User::where('tenant_id', $tenantId)
            ->where(function ($sq) {
                $sq->whereHas('roles', function ($q) {
                    $q->where('slug', 'technician');
                })->orWhereHas('technicianProfile');
            })
            ->with(['technicianProfile.area', 'roles'])
            ->withCount([
                'assignedInstallations as active_installations_count' => function ($q) {
                    $q->whereIn('status', ['assigned', 'in_progress', 'scheduled']);
                },
                'assignedInstallations as completed_installations_count' => function ($q) {
                    $q->where('status', 'completed');
                },
                'assignedComplaints as active_complaints_count' => function ($q) {
                    $q->whereIn('status', ['assigned', 'in_progress', 'processing']);
                },
                'assignedComplaints as resolved_complaints_count' => function ($q) {
                    $q->whereIn('status', ['resolved', 'closed']);
                },
            ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $technicians = $query->paginate(15)->withQueryString();

        return view('admin.technicians.index', compact('technicians'));
    }

    public function create()
    {
        $this->authorizeTechnicianManage();

        $areas = Area::orderBy('name')->get();

        return view('admin.technicians.create', compact('areas'));
    }

    public function store(Request $request)
    {
        $this->authorizeTechnicianManage();

        if (! app(TenantControlService::class)->canCreateResource('staff')) {
            return back()->withInput()->with('error', 'You have reached your subscription staff limit. Please upgrade your SaaS plan to add more technicians.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|min:3|max:50|regex:/^[a-zA-Z0-9_.-]+$/|unique:users,username',
            'email' => 'nullable|email|max:255|unique:users,email',
            'phone' => 'required|string|max:30',
            'password' => 'required|string|min:6',
            'address' => 'nullable|string',
            'area_id' => 'nullable|exists:areas,id',
            'status' => 'required|string|in:active,inactive,on_duty,off_duty',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $username = ! empty($validated['username'])
                ? strtolower(trim($validated['username']))
                : strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $request->input('email', $request->input('name')))[0]));

            if (empty($username) || strlen($username) < 3) {
                $username = 'tech_'.uniqid();
            }
            $baseUser = $username;
            $idx = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUser.$idx;
                $idx++;
            }

            $user = User::create([
                'tenant_id' => tenant('id') ?? auth()->user()?->tenant_id,
                'name' => $validated['name'],
                'username' => $username,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'],
                'user_type' => 'staff',
                'status' => $validated['status'] === 'inactive' ? 'inactive' : 'active',
                'password' => Hash::make($validated['password']),
            ]);

            $techRole = Role::where('slug', 'technician')->first();
            if ($techRole) {
                $user->roles()->sync([$techRole->id]);
            }

            TechnicianProfile::create([
                'user_id' => $user->id,
                'status' => $validated['status'],
                'address' => $validated['address'] ?? null,
                'area_id' => $validated['area_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            AuditLog::record('technician.created', "Registered field technician: {$user->name} ({$user->username})", $user);

            return redirect()->route('admin.technicians.show', $user)
                ->with('success', "Technician '{$user->name}' created successfully.");
        });
    }

    public function show(User $technician)
    {
        $currentTenantId = (int) (tenant('id') ?? auth()->user()?->tenant_id);
        if ((int) $technician->tenant_id !== $currentTenantId) {
            abort(404);
        }

        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->hasPermission('technicians.manage')) {
            if ($technician->id !== $user->id) {
                abort(403, 'Unauthorized. You can only view your own technician dashboard.');
            }
        }

        $technician->load(['technicianProfile.area', 'roles']);

        $activeInstallations = Installation::where('technician_id', $technician->id)
            ->whereIn('status', ['assigned', 'in_progress', 'scheduled'])
            ->with(['customer', 'area', 'package'])
            ->latest()
            ->get();

        $activeComplaints = Complaint::where('technician_id', $technician->id)
            ->whereIn('status', ['assigned', 'in_progress', 'processing'])
            ->with(['customer', 'category'])
            ->latest()
            ->get();

        $completedInstallations = Installation::where('technician_id', $technician->id)
            ->where('status', 'completed')
            ->latest()
            ->take(10)
            ->get();

        $resolvedComplaints = Complaint::where('technician_id', $technician->id)
            ->whereIn('status', ['resolved', 'closed'])
            ->latest()
            ->take(10)
            ->get();

        return view('admin.technicians.show', compact(
            'technician',
            'activeInstallations',
            'activeComplaints',
            'completedInstallations',
            'resolvedComplaints'
        ));
    }

    public function edit(User $technician)
    {
        $this->authorizeTechnicianManage();

        $currentTenantId = (int) (tenant('id') ?? auth()->user()?->tenant_id);
        if ((int) $technician->tenant_id !== $currentTenantId) {
            abort(404);
        }

        $technician->load('technicianProfile');
        $areas = Area::orderBy('name')->get();

        return view('admin.technicians.edit', compact('technician', 'areas'));
    }

    public function update(Request $request, User $technician)
    {
        $this->authorizeTechnicianManage();

        $currentTenantId = (int) (tenant('id') ?? auth()->user()?->tenant_id);
        if ((int) $technician->tenant_id !== $currentTenantId) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|min:3|max:50|regex:/^[a-zA-Z0-9_.-]+$/|unique:users,username,'.$technician->id,
            'email' => 'nullable|email|max:255|unique:users,email,'.$technician->id,
            'phone' => 'required|string|max:30',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string',
            'area_id' => 'nullable|exists:areas,id',
            'status' => 'required|string|in:active,inactive,on_duty,off_duty',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated, $technician) {
            $username = ! empty($validated['username'])
                ? strtolower(trim($validated['username']))
                : $technician->username;

            $userUpdate = [
                'name' => $validated['name'],
                'username' => $username,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'],
                'status' => $validated['status'] === 'inactive' ? 'inactive' : 'active',
            ];

            if (! empty($validated['password'])) {
                $userUpdate['password'] = Hash::make($validated['password']);
            }

            $technician->update($userUpdate);

            TechnicianProfile::updateOrCreate(
                ['user_id' => $technician->id],
                [
                    'status' => $validated['status'],
                    'address' => $validated['address'] ?? null,
                    'area_id' => $validated['area_id'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            AuditLog::record('technician.updated', "Updated technician profile for: {$technician->name}", $technician);

            return redirect()->route('admin.technicians.show', $technician)
                ->with('success', "Technician '{$technician->name}' updated successfully.");
        });
    }

    public function destroy(User $technician)
    {
        $this->authorizeTechnicianManage();

        $currentTenantId = (int) (tenant('id') ?? auth()->user()?->tenant_id);
        if ((int) $technician->tenant_id !== $currentTenantId) {
            abort(404);
        }

        $name = $technician->name;
        $technician->update(['status' => 'inactive']);

        if ($technician->technicianProfile) {
            $technician->technicianProfile->update(['status' => 'inactive']);
        }

        AuditLog::record('technician.deactivated', "Deactivated technician: {$name}", $technician);

        return redirect()->route('admin.technicians.index')
            ->with('success', "Technician '{$name}' deactivated.");
    }
}
