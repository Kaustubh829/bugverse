<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReleaseSignoff extends Model
{
    public $timestamps = false;

    protected $fillable = ['release_id', 'signer_id', 'decision', 'comment', 'signed_at'];

    protected function casts(): array
    {
        return ['signed_at' => 'datetime'];
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_id');
    }
}
