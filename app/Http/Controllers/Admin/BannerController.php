<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BannerController extends Controller
{
    /**
     * Display a listing of promotional banners.
     */
    public function index(): View
    {
        $banners = Banner::orderBy('sort_order', 'asc')
            ->orderByDesc('id')
            ->paginate(15);

        $totalCount = Banner::count();
        $activeCount = Banner::where('is_active', true)->count();
        $inactiveCount = Banner::where('is_active', false)->count();

        return view('admin.banners.index', compact('banners', 'totalCount', 'activeCount', 'inactiveCount'));
    }

    /**
     * Show the form for creating a new promotional banner.
     */
    public function create(): View
    {
        return view('admin.banners.create');
    }

    /**
     * Store a newly created promotional banner in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'banner_image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'link_url' => [
                'nullable',
                'url',
                'max:500',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $scheme = strtolower(parse_url($value, PHP_URL_SCHEME) ?? '');
                        if (! in_array($scheme, ['http', 'https'])) {
                            $fail('The destination link URL must use http or https.');
                        }
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('banner_image');
        $extension = strtolower($file->getClientOriginalExtension());
        $safeName = Str::random(32).'.'.$extension;
        $path = $file->storeAs('banners', $safeName, 'public');

        $banner = Banner::create([
            'title' => $validated['title'],
            'image_path' => $path,
            'link_url' => $validated['link_url'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record(
            'banner_created',
            "Promotional banner '{$banner->title}' created.",
            $banner,
            [
                'title' => $banner->title,
                'image_path' => $banner->image_path,
                'link_url' => $banner->link_url,
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
            ]
        );

        return redirect()->route('admin.banners.index')
            ->with('success', __('banners.created_success'));
    }

    /**
     * Show the form for editing the specified promotional banner.
     */
    public function edit(Banner $banner): View
    {
        return view('admin.banners.edit', compact('banner'));
    }

    /**
     * Update the specified promotional banner in storage.
     */
    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'banner_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'link_url' => [
                'nullable',
                'url',
                'max:500',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $scheme = strtolower(parse_url($value, PHP_URL_SCHEME) ?? '');
                        if (! in_array($scheme, ['http', 'https'])) {
                            $fail('The destination link URL must use http or https.');
                        }
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $banner->only(['title', 'image_path', 'link_url', 'sort_order', 'is_active']);

        if ($request->hasFile('banner_image')) {
            // Safely delete previous image
            if ($banner->image_path && Storage::disk('public')->exists($banner->image_path)) {
                Storage::disk('public')->delete($banner->image_path);
            }

            $file = $request->file('banner_image');
            $extension = strtolower($file->getClientOriginalExtension());
            $safeName = Str::random(32).'.'.$extension;
            $banner->image_path = $file->storeAs('banners', $safeName, 'public');
        }

        $banner->title = $validated['title'];
        $banner->link_url = $validated['link_url'] ?? null;
        $banner->sort_order = $validated['sort_order'] ?? 0;
        $banner->is_active = $request->boolean('is_active');
        $banner->save();

        AuditLog::record(
            'banner_updated',
            "Promotional banner '{$banner->title}' updated.",
            $banner,
            [
                'title' => $banner->title,
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
            ]
        );

        return redirect()->route('admin.banners.index')
            ->with('success', __('banners.updated_success'));
    }

    /**
     * Remove the specified promotional banner from storage.
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $title = $banner->title;

        // Safely remove associated image
        if ($banner->image_path && Storage::disk('public')->exists($banner->image_path)) {
            Storage::disk('public')->delete($banner->image_path);
        }

        AuditLog::record(
            'banner_deleted',
            "Promotional banner '{$title}' deleted.",
            $banner,
            ['title' => $title]
        );

        $banner->delete();

        return redirect()->route('admin.banners.index')
            ->with('success', __('banners.deleted_success'));
    }

    /**
     * Toggle active/inactive status of a promotional banner.
     */
    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->is_active = ! $banner->is_active;
        $banner->save();

        $action = $banner->is_active ? 'banner_activated' : 'banner_deactivated';
        AuditLog::record(
            $action,
            "Promotional banner '{$banner->title}' status toggled to ".($banner->is_active ? 'active' : 'inactive').'.',
            $banner,
            ['is_active' => $banner->is_active]
        );

        return redirect()->route('admin.banners.index')
            ->with('success', __('banners.status_toggled'));
    }
}
