<?php

namespace App\Services;

class PermissionCatalog
{
    public static function modules(): array
    {
        return [
            'Tickets' => [
                'ticket.view' => 'View tickets & details',
                'ticket.create' => 'Raise new bug tickets',
                'ticket.edit' => 'Edit open/draft ticket details',
                'ticket.pick' => 'Pick (self-assign) open tickets',
                'ticket.assign' => 'Reassign picked tickets to other developers',
                'ticket.mark_valid' => 'Mark ticket as Valid / In Progress',
                'ticket.mark_invalid' => 'Mark ticket as Invalid (with reason)',
                'ticket.invalid_decision' => 'QA Head decision on invalid tickets',
                'ticket.resolve' => 'Resolve fixed tickets',
                'ticket.reverify' => 'Reverify resolved tickets (Pass/Fail)',
                'ticket.reopen' => 'Reopen failed reverification tickets',
                'ticket.reopen_closed' => 'Reopen permanently closed tickets',
                'ticket.close' => 'Close tickets',
                'ticket.comment' => 'Comment & mention users on tickets',
                'ticket.delete' => 'Soft-delete tickets',
            ],
            'Projects' => [
                'project.view' => 'View assigned projects',
                'project.create' => 'Create new projects',
                'project.edit' => 'Edit project metadata',
                'project.manage_members' => 'Add/remove project members & project roles',
                'project.manage_settings' => 'Configure project modules, environments, severities',
                'project.manage_all' => 'Access & manage all projects globally',
            ],
            'Approvals & Workflows' => [
                'approval.view' => 'View approvals inbox',
                'approval.act' => 'Approve, reject, or send back approval requests',
                'approval.delegate' => 'Delegate approvals while on leave',
                'workflow.manage' => 'Build & version dynamic approval workflows',
            ],
            'Discussions (Chat)' => [
                'group.view' => 'View & participate in assigned discussion groups',
                'group.create' => 'Create project discussion groups',
                'group.add_member' => 'Add members to discussion groups',
                'group.remove_member' => 'Remove members from discussion groups',
                'group.moderate' => 'Delete messages & configure group history',
            ],
            'Releases' => [
                'release.view' => 'View developer release notes & test guides',
                'release.create' => 'Create draft release notes',
                'release.edit' => 'Edit release notes & revision history',
                'release.publish' => 'Publish release notes & notify QA team',
            ],
            'Analytics & Exports' => [
                'dashboard.view' => 'View analytics dashboards',
                'dashboard.view_all' => 'View organization-wide analytics across all users',
                'dashboard.export' => 'Export reports to CSV, Excel, and PDF',
            ],
            'Administration' => [
                'user.manage' => 'Create, edit, deactivate users & assign roles',
                'role.manage' => 'Create, edit, clone, delete roles & permission matrix',
                'admin.settings' => 'Manage attachment, SLA & notification settings',
                'audit.view' => 'View immutable system & login audit logs',
            ],
        ];
    }

    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::modules() as $module => $perms) {
            foreach ($perms as $key => $label) {
                $keys[] = ['name' => $key, 'module' => $module, 'label' => $label];
            }
        }

        return $keys;
    }

    public static function defaultRolePermissions(): array
    {
        $all = array_column(self::allKeys(), 'name');

        return [
            'Super Admin' => [
                'description' => 'Full system configuration, roles, permissions, workflows, and cross-project oversight.',
                'is_system' => true,
                'permissions' => $all,
            ],
            'QA Head' => [
                'description' => 'Leads QA team; reviews invalid tickets, approves workflows, manages groups and QA analytics.',
                'is_system' => false,
                'permissions' => [
                    'ticket.view', 'ticket.create', 'ticket.edit', 'ticket.invalid_decision',
                    'ticket.reverify', 'ticket.reopen', 'ticket.reopen_closed', 'ticket.close', 'ticket.comment',
                    'project.view', 'project.manage_members',
                    'approval.view', 'approval.act', 'approval.delegate',
                    'group.view', 'group.create', 'group.add_member', 'group.remove_member', 'group.moderate',
                    'release.view',
                    'dashboard.view', 'dashboard.view_all', 'dashboard.export',
                ],
            ],
            'QA Tester' => [
                'description' => 'Raises bug tickets from testing or release notes and reverifies resolved fixes.',
                'is_system' => false,
                'permissions' => [
                    'ticket.view', 'ticket.create', 'ticket.edit', 'ticket.reverify', 'ticket.reopen', 'ticket.close', 'ticket.comment',
                    'project.view',
                    'group.view',
                    'release.view',
                    'dashboard.view',
                ],
            ],
            'Developer' => [
                'description' => 'Picks and assigns tickets, validates bugs, resolves fixes, and publishes release notes.',
                'is_system' => false,
                'permissions' => [
                    'ticket.view', 'ticket.pick', 'ticket.assign', 'ticket.mark_valid', 'ticket.mark_invalid', 'ticket.resolve', 'ticket.comment',
                    'project.view',
                    'approval.view',
                    'group.view',
                    'release.view', 'release.create', 'release.edit', 'release.publish',
                    'dashboard.view',
                ],
            ],
            'Project Manager' => [
                'description' => 'Read-only visibility into project progress, release notes, and analytics reports.',
                'is_system' => false,
                'permissions' => [
                    'ticket.view', 'ticket.comment',
                    'project.view',
                    'approval.view',
                    'group.view',
                    'release.view',
                    'dashboard.view', 'dashboard.view_all', 'dashboard.export',
                ],
            ],
        ];
    }
}
