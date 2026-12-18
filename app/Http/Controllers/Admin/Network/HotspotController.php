<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Services\MikroTik\HotspotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HotspotController extends Controller
{
    public function __construct(protected HotspotService $hotspotService) {}

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.view') || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network view permission required.');
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network management permission required.');
    }

    /**
     * Display a listing of Hotspot users.
     */
    public function index(Request $request): View
    {
        $this->authorizeView();
        $routers = Router::active()->get();
        $selectedRouterId = $request->get('router_id', $routers->first()?->id);
        $selectedRouter = $selectedRouterId ? Router::find($selectedRouterId) : null;
        $search = $request->get('search');
        $statusFilter = $request->get('status');

        $users = [];
        $apiError = null;
        $activeCount = 0;
        $disabledCount = 0;
        $onlineCount = 0;

        if ($selectedRouter) {
            $res = $this->hotspotService->getUsers($selectedRouter, $search);
            if ($res['success']) {
                $rawList = $res['data'];
                foreach ($rawList as $item) {
                    if ($item['is_online']) {
                        $onlineCount++;
                    }
                    if ($item['disabled']) {
                        $disabledCount++;
                    } else {
                        $activeCount++;
                    }

                    if ($statusFilter === 'online' && ! $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'offline' && $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'disabled' && ! $item['disabled']) {
                        continue;
                    }
                    if ($statusFilter === 'active' && $item['disabled']) {
                        continue;
                    }

                    $users[] = $item;
                }
            } else {
                $apiError = $res['error'] ?? 'Unable to connect to router';
            }
        }

        return view('admin.network.hotspot.index', compact(
            'routers',
            'selectedRouter',
            'users',
            'apiError',
            'search',
            'statusFilter',
            'activeCount',
            'disabledCount',
            'onlineCount'
        ));
    }

    /**
     * Show the form for creating a new Hotspot user on router.
     */
    public function create(Request $request): View
    {
        $this->authorizeManage();

        $routers = Router::active()->get();
        $selectedRouterId = $request->get('router_id', $routers->first()?->id);
        $selectedRouter = $selectedRouterId ? Router::find($selectedRouterId) : null;

        $profiles = ['default'];
        if ($selectedRouter) {
            $fetched = $this->hotspotService->getProfiles($selectedRouter);
            if (! empty($fetched)) {
                $profiles = $fetched;
            }
        }

        return view('admin.network.hotspot.create', compact('routers', 'selectedRouter', 'profiles'));
    }

    /**
     * Store a newly created Hotspot user on router.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'router_id' => 'required|exists:routers,id',
            'username' => 'required|string|max:100',
            'password' => 'required|string|min:4|max:100',
            'profile' => 'nullable|string|max:100',
            'time_limit' => 'nullable|string|max:50',
            'comment' => 'nullable|string|max:255',
            'disabled' => 'nullable|boolean',
        ]);

        $router = Router::findOrFail($validated['router_id']);
        $res = $this->hotspotService->createUser($router, $validated);

        if (! $res['success']) {
            return back()->withInput()->with('error', 'RouterOS Error: '.$res['error']);
        }

        return redirect()->route('admin.network.hotspot.index', ['router_id' => $router->id])
            ->with('success', "Hotspot user '{$validated['username']}' created successfully on {$router->name}.");
    }

    /**
     * Show form for editing Hotspot user.
     */
    public function edit(Router $router, string $username): View
    {
        $this->authorizeManage();

        $profiles = ['default'];
        $fetched = $this->hotspotService->getProfiles($router);
        if (! empty($fetched)) {
            $profiles = $fetched;
        }

        return view('admin.network.hotspot.edit', compact('router', 'username', 'profiles'));
    }

    /**
     * Update existing Hotspot user on router.
     */
    public function update(Request $request, Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'password' => 'nullable|string|min:4|max:100',
            'profile' => 'nullable|string|max:100',
            'comment' => 'nullable|string|max:255',
            'disabled' => 'nullable|boolean',
        ]);

        $res = $this->hotspotService->updateUser($router, $username, $validated);

        if (! $res['success']) {
            return back()->withInput()->with('error', 'RouterOS Error: '.$res['error']);
        }

        return redirect()->route('admin.network.hotspot.index', ['router_id' => $router->id])
            ->with('success', "Hotspot user '{$username}' updated successfully.");
    }

    /**
     * Toggle enabled/disabled status of Hotspot user.
     */
    public function toggle(Request $request, Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();

        $enable = $request->boolean('enable', true);
        $res = $this->hotspotService->toggleUser($router, $username, $enable);

        if (! $res['success']) {
            return back()->with('error', 'RouterOS Error: '.$res['error']);
        }

        $action = $enable ? 'enabled' : 'disabled';

        return back()->with('success', "Hotspot user '{$username}' has been {$action}.");
    }

    /**
     * Terminate active Hotspot session.
     */
    public function disconnect(Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();

        $res = $this->hotspotService->disconnectUser($router, $username);

        if (! $res['success']) {
            return back()->with('error', 'Failed to disconnect session: '.$res['error']);
        }

        return back()->with('success', "Active Hotspot session for '{$username}' disconnected.");
    }
}
