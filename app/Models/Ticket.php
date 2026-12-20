<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_OPEN = 'open';
    public const STATUS_PICKED = 'picked';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_INVALID = 'invalid';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_REVERIFICATION = 'reverification';
    public const STATUS_REOPENED = 'reopened';
    public const STATUS_CLOSED = 'closed';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PENDING_APPROVAL => 'Pending Approval',
        self::STATUS_OPEN => 'Open',
        self::STATUS_PICKED => 'Picked',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_INVALID => 'Invalid',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_REVERIFICATION => 'Reverification',
        self::STATUS_REOPENED => 'Reopened',
        self::STATUS_CLOSED => 'Closed',
    ];

    protected $fillable = [
        'project_id',
        'ticket_no',
        'title',
        'description',
        'steps_to_reproduce',
        'expected_result',
        'actual_result',
        'module_id',
        'environment_id',
        'build_version',
        'fix_build_version',
        'severity',
        'priority',
        'status',
        'release_id',
        'parent_id',
        'template_id',
        'raised_by',
        'current_assignee_id',
        'reopen_count',
        'raised_at',
        'picked_at',
        'validated_at',
        'resolved_at',
        'closed_at',
        'sla_due_at',
        'resolution_note',
        'invalid_reason',
        'custom_fields',
        'workflow_version_id',
    ];

    protected function casts(): array
    {
        return [
            'raised_at' => 'datetime',
            'picked_at' => 'datetime',
            'validated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'custom_fields' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ProjectModule::class, 'module_id');
    }

    public function environment(): BelongsTo
    {
        return $this->belongsTo(ProjectEnvironment::class, 'environment_id');
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    public function linkedReleases(): BelongsToMany
    {
        return $this->belongsToMany(Release::class, 'release_tickets')->withPivot('created_at');
    }

    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_assignee_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)->orderByDesc('assigned_at');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderByDesc('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function validations(): HasMany
    {
        return $this->hasMany(TicketValidation::class)->orderByDesc('decided_at');
    }

    public function approvalRequests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class)->orderByDesc('created_at');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Ticket::class, 'parent_id');
    }

    public function relationships(): HasMany
    {
        return $this->hasMany(TicketRelationship::class, 'ticket_id');
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_watchers')->withPivot('created_at');
    }

    public function bookmarkers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_bookmarks')->withPivot('created_at');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'ticket_tags');
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isSlaBreached(): bool
    {
        return $this->sla_due_at !== null
            && $this->status !== self::STATUS_CLOSED
            && now()->greaterThan($this->sla_due_at);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
