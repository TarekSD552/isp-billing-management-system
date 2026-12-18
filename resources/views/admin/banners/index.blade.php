@extends('layouts.app')

@section('title', __('banners.promotional_banners'))

@section('content')
<div class="page-header" style="margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 class="page-title" style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.25rem;">
            {{ __('banners.promotional_banners') }}
        </h1>
        <p class="page-desc" style="color: var(--text-dim); font-size: 0.85rem; margin: 0;">
            {{ __('banners.subtitle') }}
        </p>
    </div>
    @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('banners.manage') || auth()->user()?->hasPermission('settings.manage'))
    <div>
        <a href="{{ route('admin.banners.create') }}" class="rd-btn rd-btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1.15rem; font-weight: 600; box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('banners.add_banner') }}</span>
        </a>
    </div>
    @endif
</div>

<!-- Quick Statistics Row -->
<div class="stat-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('banners.total_banners') }}</span>
            <div class="stat-icon purple" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem; font-weight: 800; font-family: var(--font-mono);">
            {{ $totalCount }}
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('banners.active_banners') }}</span>
            <div class="stat-icon green" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem; font-weight: 800; font-family: var(--font-mono); color: var(--success, #10b981);">
            {{ $activeCount }}
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('banners.inactive_banners') }}</span>
            <div class="stat-icon gray" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-dim);">
            {{ $inactiveCount }}
        </div>
    </div>
</div>

<!-- Banners Card & Table -->
<div class="rd-card" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md); overflow: hidden; background: var(--bg-card);">
    @if($banners->isEmpty())
        <div style="padding: 4rem 2rem; text-align: center;">
            <div style="width: 64px; height: 64px; margin: 0 auto 1.25rem auto; border-radius: 16px; background: rgba(99, 102, 241, 0.1); color: var(--primary); display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.5rem;">
                {{ __('banners.no_banners_found') }}
            </h3>
            <p style="color: var(--text-dim); font-size: 0.88rem; max-width: 480px; margin: 0 auto 1.5rem auto; line-height: 1.5;">
                {{ __('banners.no_banners_desc') }}
            </p>
            @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('banners.manage') || auth()->user()?->hasPermission('settings.manage'))
            <a href="{{ route('admin.banners.create') }}" class="rd-btn rd-btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1.15rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('banners.add_banner') }}</span>
            </a>
            @endif
        </div>
    @else
        <div style="overflow-x: auto;">
            <table class="rd-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-subtle); background: var(--bg-surface);">
                        <th style="padding: 0.85rem 1rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); width: 140px;">
                            {{ __('banners.preview') }}
                        </th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted);">
                            {{ __('banners.title') }}
                        </th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted);">
                            {{ __('banners.link_url') }}
                        </th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); text-align: center; width: 100px;">
                            {{ __('banners.sort_order') }}
                        </th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); text-align: center; width: 120px;">
                            {{ __('banners.status') }}
                        </th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); text-align: right; width: 160px;">
                            {{ __('banners.actions') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($banners as $banner)
                    <tr style="border-bottom: 1px solid var(--border-subtle); transition: background 0.15s ease;">
                        <td style="padding: 0.75rem 1rem; vertical-align: middle;">
                            <div style="width: 128px; height: 40px; border-radius: 6px; overflow: hidden; border: 1px solid var(--border-subtle); background: rgba(0,0,0,0.2); position: relative; box-shadow: 0 2px 6px rgba(0,0,0,0.15); display: flex; align-items: center; justify-content: center;">
                                @if($banner->image_url)
                                    <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center; gap: 0.25rem; color: #ef4444; font-size: 0.7rem; padding: 0.25rem; text-align: center; background: rgba(239, 68, 68, 0.08);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <span>{{ __('banners.file_missing') }}</span>
                                    </div>
                                @else
                                    <span style="font-size: 0.7rem; color: var(--text-dim);">{{ __('banners.no_image') }}</span>
                                @endif
                            </div>
                        </td>
                        <td style="padding: 0.75rem 1rem; vertical-align: middle;">
                            <div style="font-weight: 700; color: var(--text-main); font-size: 0.92rem; margin-bottom: 0.2rem;">
                                {{ $banner->title }}
                            </div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                {{ $banner->created_at->format('M d, Y H:i') }}
                            </div>
                        </td>
                        <td style="padding: 0.75rem 1rem; vertical-align: middle;">
                            @if($banner->hasLink())
                                <a href="{{ $banner->link_url }}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--primary); text-decoration: none; font-size: 0.82rem; font-family: var(--font-mono); max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                    <span title="{{ $banner->link_url }}">{{ $banner->link_url }}</span>
                                </a>
                            @else
                                <span style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">
                                    {{ __('banners.no_link') }}
                                </span>
                            @endif
                        </td>
                        <td style="padding: 0.75rem 1rem; vertical-align: middle; text-align: center;">
                            <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.8rem; font-weight: 700; padding: 0.2rem 0.6rem;">
                                {{ $banner->sort_order }}
                            </span>
                        </td>
                        <td style="padding: 0.75rem 1rem; vertical-align: middle; text-align: center;">
                            @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('banners.manage') || auth()->user()?->hasPermission('settings.manage'))
                            <form action="{{ route('admin.banners.toggle', $banner) }}" method="POST" style="margin: 0; display: inline-block;">
                                @csrf
                                <button type="submit" class="rd-badge {{ $banner->is_active ? 'badge-success' : 'badge-neutral' }}" style="cursor: pointer; border: none; font-size: 0.78rem; padding: 0.3rem 0.65rem;" title="{{ __('banners.status') }}">
                                    @if($banner->is_active)
                                        <span class="pulse-dot"></span>
                                        {{ __('banners.active') }}
                                    @else
                                        {{ __('banners.inactive') }}
                                    @endif
                                </button>
                            </form>
                            @else
                            <span class="rd-badge {{ $banner->is_active ? 'badge-success' : 'badge-neutral' }}" style="font-size: 0.78rem; padding: 0.3rem 0.65rem;">
                                @if($banner->is_active)
                                    <span class="pulse-dot"></span>
                                    {{ __('banners.active') }}
                                @else
                                    {{ __('banners.inactive') }}
                                @endif
                            </span>
                            @endif
                        </td>
                        <td style="padding: 0.75rem 1rem; vertical-align: middle; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('banners.manage') || auth()->user()?->hasPermission('settings.manage'))
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.35rem 0.6rem; font-size: 0.8rem; border-color: var(--border-subtle); color: var(--text-main);" title="{{ __('banners.edit_banner') }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>

                                <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" style="margin: 0; display: inline-block;" onsubmit="return confirm('{{ __('banners.confirm_delete') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.35rem 0.6rem; font-size: 0.8rem; border-color: rgba(239, 68, 68, 0.3); color: #ef4444;" title="{{ __('banners.delete') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($banners->hasPages())
        <div style="padding: 1rem; border-top: 1px solid var(--border-subtle);">
            {{ $banners->links() }}
        </div>
        @endif
    @endif
</div>
@endsection
