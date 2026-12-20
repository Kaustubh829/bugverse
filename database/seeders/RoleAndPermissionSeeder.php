<?php

namespace Database\Seeders;

use App\Models\ProjectPriority;
use App\Models\ProjectSeverity;
use App\Models\SystemSetting;
use App\Services\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(0);

        foreach (PermissionCatalog::allKeys() as $item) {
            Permission::updateOrCreate(
                ['name' => $item['name'], 'guard_name' => 'web'],
                ['module' => $item['module'], 'label' => $item['label']]
            );
        }

        foreach (PermissionCatalog::defaultRolePermissions() as $roleName => $config) {
            $role = Role::updateOrCreate(
                ['name' => $roleName, 'guard_name' => 'web', 'project_id' => 0],
                ['description' => $config['description'], 'is_system' => $config['is_system']]
            );
            $role->syncPermissions($config['permissions']);
        }

        // Default global severities & priorities
        $severities = [
            ['name' => 'Critical', 'slug' => 'critical', 'color' => '#DC2626', 'sort_order' => 1, 'sla_hours' => 4],
            ['name' => 'High', 'slug' => 'high', 'color' => '#EA580C', 'sort_order' => 2, 'sla_hours' => 12],
            ['name' => 'Medium', 'slug' => 'medium', 'color' => '#D97706', 'sort_order' => 3, 'sla_hours' => 24],
            ['name' => 'Low', 'slug' => 'low', 'color' => '#4F46E5', 'sort_order' => 4, 'sla_hours' => 72],
        ];
        foreach ($severities as $sev) {
            ProjectSeverity::firstOrCreate(['project_id' => null, 'slug' => $sev['slug']], $sev);
        }

        $priorities = [
            ['name' => 'P0 - Blocker', 'slug' => 'p0', 'color' => '#DC2626', 'sort_order' => 1],
            ['name' => 'P1 - Urgent', 'slug' => 'p1', 'color' => '#EA580C', 'sort_order' => 2],
            ['name' => 'P2 - Normal', 'slug' => 'p2', 'color' => '#2563EB', 'sort_order' => 3],
            ['name' => 'P3 - Low', 'slug' => 'p3', 'color' => '#64748B', 'sort_order' => 4],
        ];
        foreach ($priorities as $pri) {
            ProjectPriority::firstOrCreate(['project_id' => null, 'slug' => $pri['slug']], $pri);
        }

        // Default system settings
        SystemSetting::setValue('attachments.max_files_per_ticket', 5, 'attachments');
        SystemSetting::setValue('attachments.max_size_mb', 20, 'attachments');
        SystemSetting::setValue('attachments.allowed_extensions', ['png', 'jpg', 'jpeg', 'gif', 'webp', 'mp4', 'webm', 'pdf', 'log', 'txt', 'csv', 'json', 'zip'], 'attachments');
        SystemSetting::setValue('chat.max_size_mb', 15, 'chat');
        SystemSetting::setValue('chat.allowed_extensions', ['png', 'jpg', 'jpeg', 'gif', 'webp', 'mp4', 'webm', 'pdf', 'txt', 'log', 'doc', 'docx', 'xlsx', 'csv'], 'chat');
        SystemSetting::setValue('security.session_timeout_minutes', 120, 'security');
    }
}
