<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemNotification;
use App\Services\Notification\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Display staff notification center.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = $user->notifications();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->get('filter') === 'unread') {
            $query->where('is_read', false);
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $user->unreadNotificationsCount();

        return view('admin.notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a single notification as read and redirect to target action.
     */
    public function markAsRead(SystemNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to notification.');
        }

        $this->notificationService->markAsRead($notification);

        if ($notification->action_url) {
            $parsed = parse_url($notification->action_url);
            $host = $parsed['host'] ?? null;
            if (! $host || $host === request()->getHost()) {
                return redirect()->to($notification->action_url);
            }
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read for current user.
     */
    public function markAllAsRead(): RedirectResponse
    {
        $this->notificationService->markAllAsRead(Auth::user());

        return back()->with('success', 'All notifications marked as read.');
    }
}
