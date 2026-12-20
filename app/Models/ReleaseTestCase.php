<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReleaseTestCase extends Model
{
    protected $fillable = [
        'release_id', 'title', 'preconditions', 'steps', 'expected_result', 'actual_result',
        'priority', 'assigned_tester_id', 'status', 'linked_ticket_id', 'created_by',
    ];

    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    public function assignedTester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_tester_id');
    }

    public function linkedTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'linked_ticket_id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(ReleaseTestExecution::class, 'test_case_id')->orderByDesc('executed_at');
    }
}
