<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterProfileMapping;
use App\Services\MikroTik\ProfileMappingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouterProfileMappingController extends Controller
{
    public function __construct(
        protected ProfileMappingService $mappingService
    ) {}

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && ! $user->hasPermission('network.manage')) {
            abort(403, 'Unauthorized. Network management permission required.');
        }
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && ! $user->hasPermission('network.view') && ! $user->hasPermission('network.manage')) {
            abort(403, 'Unauthorized. Network view permission required.');
        }
    }

    /**
     * Display profile mappings for a specific router.
     */
    public function index(Router $router): View
    {
        $this->authorizeView();

        $profilesWithMappings = $this->mappingService->getProfilesWithMappings($router);
        $packages = Package::where('is_active', true)->orderBy('price')->get();

        return view('admin.network.routers.profile_mappings', compact(
            'router',
            'profilesWithMappings',
            'packages'
        ));
    }

    /**
     * Store or update a profile mapping for a router.
     * ZERO commands are executed against RouterOS.
     */
    public function store(Request $request, Router $router): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'routeros_profile' => ['required', 'string', 'max:100'],
            'package_id' => ['required', 'exists:packages,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $mapping = $this->mappingService->createOrUpdateMapping(
            $router,
            $validated['routeros_profile'],
            (int) $validated['package_id'],
            auth()->id(),
            $validated['notes'] ?? null
        );

        $packageName = $mapping->package?->name ?? 'Package';

        return redirect()->back()
            ->with('success', "Profile '{$mapping->routeros_profile}' successfully mapped to '{$packageName}'. RouterOS profile remains untouched.");
    }

    /**
     * Update an existing mapping.
     */
    public function update(Request $request, Router $router, RouterProfileMapping $mapping): RedirectResponse
    {
        $this->authorizeManage();

        if ($mapping->router_id !== $router->id) {
            abort(404, 'Mapping does not belong to this router.');
        }

        $validated = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->mappingService->createOrUpdateMapping(
            $router,
            $mapping->routeros_profile,
            (int) $validated['package_id'],
            auth()->id(),
            $validated['notes'] ?? null
        );

        $packageName = $updated->package?->name ?? 'Package';

        return redirect()->back()
            ->with('success', "Mapping for '{$updated->routeros_profile}' updated to '{$packageName}'.");
    }

    /**
     * Delete a local mapping.
     * CRITICAL: Does NOT modify or remove the profile from RouterOS.
     */
    public function destroy(Router $router, RouterProfileMapping $mapping): RedirectResponse
    {
        $this->authorizeManage();

        if ($mapping->router_id !== $router->id) {
            abort(404, 'Mapping does not belong to this router.');
        }

        $profileName = $mapping->routeros_profile;
        $this->mappingService->deleteMapping($mapping, auth()->id());

        return redirect()->back()
            ->with('success', "Local mapping for RouterOS profile '{$profileName}' removed. RouterOS profile was not modified.");
    }
}
