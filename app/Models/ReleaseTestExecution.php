<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReleaseTestExecution extends Model
{
    public $timestamps = false;

    protected $fillable = ['test_case_id', 'executor_id', 'status', 'actual_result', 'notes', 'executed_at'];

    protected function casts(): array
    {
        return ['executed_at' => 'datetime'];
    }

    public function testCase(): BelongsTo
    {
        return $this->belongsTo(ReleaseTestCase::class, 'test_case_id');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executor_id');
    }
}
