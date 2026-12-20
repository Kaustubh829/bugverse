<?php

use App\Models\ChatGroup;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat.group.{groupId}', function (User $user, int $groupId) {
    $group = ChatGroup::find($groupId);
    if (! $group || ! $user->canAccessProject($group->project_id)) {
        return false;
    }

    return $group->activeMembers()->where('user_id', $user->id)->exists()
        ? ['id' => $user->id, 'name' => $user->name]
        : false;
});
