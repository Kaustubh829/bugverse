<?php

namespace App\Livewire;

use Livewire\Component;

class NotificationBell extends Component
{
    public function markAsRead(string $id): void
    {
        $notification = auth()->user()?->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllRead(): void
    {
        auth()->user()?->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();
        $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
        $recent = $user ? $user->notifications()->latest()->limit(6)->get() : collect();

        return view('livewire.notification-bell', [
            'unreadCount' => $unreadCount,
            'recent' => $recent,
        ]);
    }
}
