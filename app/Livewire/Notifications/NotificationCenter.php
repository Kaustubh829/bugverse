<?php

namespace App\Livewire\Notifications;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Notifications'])]
class NotificationCenter extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function markRead(string $id): void
    {
        auth()->user()->notifications()->where('id', $id)->first()?->markAsRead();
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->dispatch('toast', message: 'All notifications marked as read.');
    }

    public function render()
    {
        $query = auth()->user()->notifications()->latest();
        if ($this->filter === 'unread') {
            $query->whereNull('read_at');
        }

        return view('livewire.notifications.notification-center', [
            'notifications' => $query->paginate(20),
        ]);
    }
}
