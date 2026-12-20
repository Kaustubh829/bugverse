<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Release extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'developer_id',
        'version',
        'build_number',
        'title',
        'release_date',
        'change_log',
        'test_guide',
        'test_data',
        'expected_results',
        'known_limitations',
        'status',
        'published_at',
        'revision_number',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'developer_id');
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(ProjectModule::class, 'release_modules', 'release_id', 'module_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReleaseAttachment::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ReleaseRevision::class)->orderByDesc('revision_number');
    }

    public function fixedTickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'release_tickets')->withPivot('created_at');
    }

    public function raisedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'release_id');
    }
}
