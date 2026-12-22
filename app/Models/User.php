<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** @var array<string, bool> */
    protected array $scopedPermissionCache = [];

    protected ?\Illuminate\Support\Collection $cachedMemberships = null;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'reporting_manager_id',
        'job_title',
        'avatar_color',
        'two_factor_secret',
        'two_factor_enabled',
        'notification_preferences',
        'preferences',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'notification_preferences' => 'array',
            'preferences' => 'array',
            'last_login_at' => 'datetime',
        ];
    }

    public function pref(string $key, mixed $default = null): mixed
    {
        return data_get($this->preferences ?? [], $key, $default);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(User::class, 'reporting_manager_id');
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    public function raisedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'raised_by');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'current_assignee_id');
    }

    public function loginAudits(): HasMany
    {
        return $this->hasMany(LoginAudit::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $second = strtoupper(substr($parts[1] ?? '', 0, 1));

        return $first.$second;
    }

    /**
     * Check permission globally (team 0) or scoped to a specific project.
     * If a user has a project-level role in project_members, that role governs
     * their permissions in that project unless they hold global system-wide access.
     */
    public function hasScopedPermission(string $permission, ?int $projectId = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $cacheKey = $permission.':'.($projectId ?? 'global');
        if (array_key_exists($cacheKey, $this->scopedPermissionCache)) {
            return $this->scopedPermissionCache[$cacheKey];
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId(0);
            $this->unsetRelation('roles')->unsetRelation('permissions');

            if ($projectId !== null) {
                $this->cachedMemberships ??= $this->projectMemberships()->with('role.permissions')->get()->keyBy('project_id');
                $membership = $this->cachedMemberships->get($projectId);

                if ($membership && $membership->role_id) {
                    $role = $membership->role;
                    if ($role && $role->hasPermissionTo($permission)) {
                        return $this->scopedPermissionCache[$cacheKey] = true;
                    }

                    return $this->scopedPermissionCache[$cacheKey] = ($this->hasPermissionTo('project.manage_all') && $this->hasPermissionTo($permission));
                }

                $registrar->setPermissionsTeamId($projectId);
                $this->unsetRelation('roles')->unsetRelation('permissions');
                if ($this->hasPermissionTo($permission)) {
                    return $this->scopedPermissionCache[$cacheKey] = true;
                }

                $registrar->setPermissionsTeamId(0);
                $this->unsetRelation('roles')->unsetRelation('permissions');
                if (! $membership && ! $this->hasPermissionTo('project.manage_all')) {
                    return $this->scopedPermissionCache[$cacheKey] = false;
                }
            }

            return $this->scopedPermissionCache[$cacheKey] = $this->hasPermissionTo($permission);
        } catch (\Throwable) {
            return $this->scopedPermissionCache[$cacheKey] = false;
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    public function canAccessProject(int $projectId): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasScopedPermission('project.manage_all')) {
            return true;
        }

        return $this->projectMemberships()->where('project_id', $projectId)->exists();
    }

    public function wantsNotification(string $channel, string $eventKey): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return (bool) data_get($prefs, "{$channel}.{$eventKey}", true);
    }
}
