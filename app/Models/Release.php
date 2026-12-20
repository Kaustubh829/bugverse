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

    public function testCases(): HasMany
    {
        return $this->hasMany(ReleaseTestCase::class)->orderBy('id');
    }

    public function signoffs(): HasMany
    {
        return $this->hasMany(ReleaseSignoff::class)->orderByDesc('signed_at');
    }

    public function readinessSummary(): array
    {
        $cases = $this->testCases()->get(['id', 'status']);
        $total = $cases->count();
        $passed = $cases->where('status', 'passed')->count();
        $failed = $cases->where('status', 'failed')->count();
        $blocked = $cases->where('status', 'blocked')->count();
        $untested = $cases->whereIn('status', ['untested', 'in_progress'])->count();
        $openCriticalBugs = $this->raisedTickets()
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->whereIn('severity', ['critical', 'high'])
            ->count();

        $passRate = $total > 0 ? round(($passed / $total) * 100, 1) : 0.0;
        $isReady = $total > 0 && $failed === 0 && $blocked === 0 && $untested === 0 && $openCriticalBugs === 0;

        return [
            'total_cases' => $total,
            'passed' => $passed,
            'failed' => $failed,
            'blocked' => $blocked,
            'untested' => $untested,
            'pass_rate' => $passRate,
            'open_critical_or_high_bugs' => $openCriticalBugs,
            'is_ready' => $isReady,
        ];
    }
}
