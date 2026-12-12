<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterCondition extends Model
{
    protected $fillable = ['user_id', 'level', 'flow', 'weather', 'note'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}