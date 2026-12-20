<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->canAccessProject($project->id)
            && $user->hasScopedPermission('project.view', $project->id);
    }

    public function create(User $user): bool
    {
        return $user->hasScopedPermission('project.create');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->canAccessProject($project->id)
            && $user->hasScopedPermission('project.edit', $project->id);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $user->canAccessProject($project->id)
            && $user->hasScopedPermission('project.manage_members', $project->id);
    }

    public function manageSettings(User $user, Project $project): bool
    {
        return $user->canAccessProject($project->id)
            && $user->hasScopedPermission('project.manage_settings', $project->id);
    }
}
