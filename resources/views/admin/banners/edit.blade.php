@extends('layouts.app')

@section('title', __('banners.edit_banner'))

@section('content')
<div class="page-header" style="margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 class="page-title" style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.25rem;">
            {{ __('banners.edit_banner') }}
        </h1>
        <p class="page-desc" style="color: var(--text-dim); font-size: 0.85rem; margin: 0;">
            {{ __('banners.subtitle') }}
        </p>
    </div>
    <div>
        <a href="{{ route('admin.banners.index') }}" class="rd-btn rd-btn-outline" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1.15rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>{{ __('banners.back_to_list') }}</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 840px; border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 2rem; background: var(--bg-card);">
    @if ($errors->any())
        <div style="padding: 1rem 1.25rem; border-radius: var(--radius-sm); background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); margin-bottom: 1.5rem;">
            <div style="font-weight: 700; color: #ef4444; margin-bottom: 0.5rem; font-size: 0.9rem;">
                Please correct the following errors:
            </div>
            <ul style="margin: 0; padding-left: 1.25rem; color: #f87171; font-size: 0.85rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.banners.update', $banner) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <!-- Banner Title -->
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="title" style="display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.4rem;">
                {{ __('banners.title') }} <span style="color: #ef4444;">*</span>
            </label>
            <input type="text" name="title" id="title" class="rd-input" value="{{ old('title', $banner->title) }}" required placeholder="e.g. Eid Mega Discount Offer 2026" style="width: 100%;">
        </div>

        <!-- Banner Image Upload & Current Preview -->
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="banner_image" style="display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.4rem;">
                {{ __('banners.banner_image') }}
            </label>

            <!-- Current Image Preview -->
            <div style="margin-bottom: 1rem;">
                <div style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.35rem;">
                    Current Banner Preview
                </div>
                <div style="width: 100%; aspect-ratio: 1920 / 600; max-height: 240px; border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-subtle); background: rgba(0,0,0,0.2); position: relative; display: flex; align-items: center; justify-content: center;">
                    <img id="currentImage" src="{{ $banner->image_url }}" alt="{{ $banner->title }}" style="width: 100%; height: 100%; object-fit: cover; display: block;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center; gap: 0.5rem; color: #ef4444; font-size: 0.85rem; padding: 1rem; text-align: center; background: rgba(239, 68, 68, 0.06);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>{{ __('banners.file_missing') }}</span>
                    </div>
                </div>
            </div>

            <!-- Recommendation Alert / Badge -->
            <div style="display: flex; align-items: center; gap: 0.6rem; padding: 0.65rem 0.85rem; border-radius: var(--radius-sm); background: rgba(6, 182, 212, 0.08); border: 1px solid rgba(6, 182, 212, 0.25); margin-bottom: 0.75rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber); flex-shrink: 0;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div style="font-size: 0.82rem; color: var(--text-main);">
                    <strong>{{ __('banners.recommended_image_size') }}:</strong>
                    <span style="font-family: var(--font-mono); color: var(--cyan-fiber); font-weight: 700;">{{ __('banners.recommended_size_hint') }}</span>
                    <span style="color: var(--text-dim); margin-left: 0.5rem;">({{ __('banners.upload_help') }})</span>
                </div>
            </div>

            <input type="file" name="banner_image" id="banner_image" accept="image/jpeg,image/png,image/jpg,image/webp" class="rd-input" style="width: 100%; padding: 0.5rem;" onchange="previewBannerImage(this)">
            <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.3rem;">
                Leave empty to preserve the existing banner image.
            </div>

            <!-- Live New Image Preview Box -->
            <div id="imagePreviewContainer" style="display: none; margin-top: 1rem;">
                <div style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.35rem;">
                    New Image Selected Preview
                </div>
                <div style="width: 100%; max-height: 240px; border-radius: var(--radius-md); overflow: hidden; border: 2px dashed var(--primary); background: #000; display: flex; align-items: center; justify-content: center;">
                    <img id="imagePreview" src="" alt="New Banner Preview" style="width: 100%; max-height: 240px; object-fit: cover; display: block;">
                </div>
            </div>
        </div>

        <!-- Destination Link URL (Optional) -->
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="link_url" style="display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.4rem;">
                {{ __('banners.link_url') }} <span style="font-size: 0.78rem; color: var(--text-muted); font-weight: normal;">({{ __('banners.optional') }})</span>
            </label>
            <input type="url" name="link_url" id="link_url" class="rd-input" value="{{ old('link_url', $banner->link_url) }}" placeholder="https://rongdhonu.net/offers" style="width: 100%;">
            <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.3rem;">
                If provided, clicking the banner will open this destination link. Leave blank for non-clickable banners.
            </div>
        </div>

        <!-- Row: Sort Order & Active Status -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
            <div class="form-group">
                <label for="sort_order" style="display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.4rem;">
                    {{ __('banners.sort_order') }}
                </label>
                <input type="number" name="sort_order" id="sort_order" class="rd-input" value="{{ old('sort_order', $banner->sort_order) }}" min="0" style="width: 100%;">
                <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.3rem;">
                    Lower numbers display first (e.g. 0, 1, 2).
                </div>
            </div>

            <div class="form-group" style="display: flex; flex-direction: column; justify-content: center;">
                <label style="display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.4rem;">
                    {{ __('banners.status') }}
                </label>
                <label style="display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; user-select: none;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $banner->is_active ? '1' : '0') == '1' ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: var(--primary);">
                    <span style="font-size: 0.9rem; font-weight: 600; color: var(--text-main);">
                        {{ __('banners.active') }}
                    </span>
                </label>
            </div>
        </div>

        <!-- Submit & Cancel Actions -->
        <div style="display: flex; align-items: center; gap: 0.75rem; border-top: 1px solid var(--border-subtle); padding-top: 1.5rem;">
            <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.65rem 1.5rem; font-weight: 700; box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);">
                {{ __('banners.update_banner') }}
            </button>
            <a href="{{ route('admin.banners.index') }}" class="rd-btn rd-btn-outline" style="padding: 0.65rem 1.25rem;">
                {{ __('banners.cancel') }}
            </a>
        </div>
    </form>
</div>

<script>
function previewBannerImage(input) {
    const previewContainer = document.getElementById('imagePreviewContainer');
    const preview = document.getElementById('imagePreview');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        previewContainer.style.display = 'none';
        preview.src = '';
    }
}
</script>
@endsection
