<?php

namespace App\Services\Notification;

use App\Models\SystemNotification;
use App\Models\User;

class NotificationService
{
    /**
     * Dispatch an in-app system notification.
     */
    public function send(
        User|int $user,
        string $title,
        string $message,
        string $type = 'general',
        ?string $actionUrl = null
    ): SystemNotification {
        $userId = $user instanceof User ? $user->id : $user;

        return SystemNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'action_url' => $actionUrl,
            'is_read' => false,
        ]);
    }

    /**
     * Notify all administrators.
     */
    public function notifyAdmins(string $title, string $message, string $type = 'general', ?string $actionUrl = null): int
    {
        $admins = User::whereIn('user_type', ['super_admin', 'admin'])->get();
        $count = 0;

        foreach ($admins as $admin) {
            $this->send($admin, $title, $message, $type, $actionUrl);
            $count++;
        }

        return $count;
    }

    /**
     * Notify staff members holding a specific permission or super administrators.
     */
    public function notifyStaffWithPermission(string $permissionSlug, string $title, string $message, string $type = 'general', ?string $actionUrl = null): int
    {
        $recipients = User::where('user_type', 'super_admin')
            ->orWhereHas('roles.permissions', function ($q) use ($permissionSlug) {
                $q->where('slug', $permissionSlug);
            })
            ->get();

        $count = 0;
        foreach ($recipients as $recipient) {
            $this->send($recipient, $title, $message, $type, $actionUrl);
            $count++;
        }

        return $count;
    }

    /**
     * Notify a specific customer user.
     */
    public function notifyCustomer(int|User $user, string $title, string $message, string $type = 'customer', ?string $actionUrl = null): ?SystemNotification
    {
        return $this->send($user, $title, $message, $type, $actionUrl);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(SystemNotification $notification): bool
    {
        return $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(int|User $user): int
    {
        $userId = $user instanceof User ? $user->id : $user;

        return SystemNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }
}
