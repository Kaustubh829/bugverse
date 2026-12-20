<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecentSearch extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'query', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
