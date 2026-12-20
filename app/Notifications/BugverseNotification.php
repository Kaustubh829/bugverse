<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BugverseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public string $eventKey,
        public string $title,
        public string $message,
        public string $url,
        public array $meta = []
    ) {}

    public function via(object $notifiable): array
    {
        $channels = [];

        if (method_exists($notifiable, 'wantsNotification')) {
            if ($notifiable->wantsNotification('in_app', $this->eventKey)) {
                $channels[] = 'database';
            }
            if ($notifiable->wantsNotification('email', $this->eventKey)) {
                $channels[] = 'mail';
            }
        } else {
            $channels = ['database'];
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Bugverse] {$this->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message)
            ->action('View in Bugverse', url($this->url))
            ->line('You can adjust your notification preferences in Settings.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_key' => $this->eventKey,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'meta' => $this->meta,
        ];
    }
}
