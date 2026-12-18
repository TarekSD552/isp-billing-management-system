<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlatformNotificationController extends Controller
{
    /**
     * Display all Platform Owner notifications (paginated, newest first).
     */
    public function index(Request $request): View
    {
        $platformUser = Auth::guard('platform')->user();

        $notifications = PlatformNotification::where('platform_user_id', $platformUser->id)
            ->latest('id')
            ->paginate(20);

        $unreadCount = PlatformNotification::where('platform_user_id', $platformUser->id)
            ->where('is_read', false)
            ->count();

        return view('platform.notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(PlatformNotification $notification): RedirectResponse
    {
        $platformUser = Auth::guard('platform')->user();

        if ((int) $notification->platform_user_id === (int) $platformUser->id) {
            $notification->markAsRead();
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead(): RedirectResponse
    {
        $platformUser = Auth::guard('platform')->user();

        PlatformNotification::where('platform_user_id', $platformUser->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Delete a single notification.
     */
    public function destroy(PlatformNotification $notification): RedirectResponse
    {
        $platformUser = Auth::guard('platform')->user();

        if ((int) $notification->platform_user_id === (int) $platformUser->id) {
            $notification->delete();
        }

        return back()->with('success', 'Notification deleted.');
    }

    /**
     * JSON endpoint for the unread notification count (used in header badge).
     */
    public function unreadCount(): JsonResponse
    {
        $platformUser = Auth::guard('platform')->user();

        $count = PlatformNotification::where('platform_user_id', $platformUser->id)
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }
}
