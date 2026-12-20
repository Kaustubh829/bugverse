<?php

namespace App\Policies;

use App\Models\ChatGroup;
use App\Models\User;

class ChatGroupPolicy
{
    public function view(User $user, ChatGroup $group): bool
    {
        if (! $user->canAccessProject($group->project_id)) {
            return false;
        }

        if ($user->hasScopedPermission('project.manage_all')) {
            return true;
        }

        $member = $group->members()->where('user_id', $user->id)->first();
        if (! $member) {
            return false;
        }

        return $member->removed_at === null || $group->allow_removed_history;
    }

    public function send(User $user, ChatGroup $group): bool
    {
        if (! $user->canAccessProject($group->project_id)) {
            return false;
        }

        return $group->activeMembers()->where('user_id', $user->id)->exists();
    }

    public function manageMembers(User $user, ChatGroup $group): bool
    {
        if (! $user->canAccessProject($group->project_id)) {
            return false;
        }

        $isGroupAdmin = $group->activeMembers()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();

        return $isGroupAdmin
            || $user->hasScopedPermission('group.add_member', $group->project_id)
            || $user->hasScopedPermission('group.remove_member', $group->project_id);
    }
}
