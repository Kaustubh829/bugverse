<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketValidation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'developer_id',
        'result',
        'reason',
        'qa_head_decision',
        'qa_head_id',
        'qa_head_comment',
        'decided_at',
        'qa_head_decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'qa_head_decided_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'developer_id');
    }

    public function qaHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'qa_head_id');
    }
}
