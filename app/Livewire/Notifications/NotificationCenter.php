<?php

namespace App\Livewire\Notifications;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Activity & Notifications'])]
class NotificationCenter extends Component
{
    use WithPagination;

    public string $category = 'all';
    public bool $onlyUnread = false;

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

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

        if ($this->onlyUnread) {
            $query->whereNull('read_at');
        }

        match ($this->category) {
            'requires_action' => $query->whereNull('read_at')->whereIn('data->event_key', ['approval_pending', 'ticket_resolved', 'ticket_invalid', 'ticket_reopened']),
            'mentions' => $query->where('data->event_key', 'group_mention'),
            'assignments' => $query->whereIn('data->event_key', ['ticket_assigned', 'ticket_raised']),
            'approvals' => $query->where('data->event_key', 'approval_pending'),
            'releases' => $query->where('data->event_key', 'release_published'),
            'discussions' => $query->whereIn('data->event_key', ['group_message', 'group_mention']),
            'system' => $query->whereIn('data->event_key', ['ticket_valid', 'ticket_invalid', 'ticket_resolved', 'ticket_reopened']),
            default => null,
        };

        return view('livewire.notifications.notification-center', [
            'notifications' => $query->paginate(20),
            'unreadTotal' => auth()->user()->unreadNotifications()->count(),
        ]);
    }
}
