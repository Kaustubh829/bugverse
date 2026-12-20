<?php

namespace App\Policies;

use App\Models\Release;
use App\Models\User;

class ReleasePolicy
{
    public function view(User $user, Release $release): bool
    {
        return $user->canAccessProject($release->project_id)
            && $user->hasScopedPermission('release.view', $release->project_id);
    }

    public function create(User $user, ?int $projectId = null): bool
    {
        if ($projectId !== null && ! $user->canAccessProject($projectId)) {
            return false;
        }

        return $user->hasScopedPermission('release.create', $projectId);
    }

    public function update(User $user, Release $release): bool
    {
        return $user->canAccessProject($release->project_id)
            && $user->hasScopedPermission('release.edit', $release->project_id);
    }

    public function publish(User $user, Release $release): bool
    {
        return $user->canAccessProject($release->project_id)
            && $user->hasScopedPermission('release.publish', $release->project_id);
    }
}
