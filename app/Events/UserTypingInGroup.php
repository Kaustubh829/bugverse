<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class UserTypingInGroup implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $groupId,
        public int $userId,
        public string $userName
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.group.'.$this->groupId)];
    }

    public function broadcastAs(): string
    {
        return 'user.typing';
    }
}
