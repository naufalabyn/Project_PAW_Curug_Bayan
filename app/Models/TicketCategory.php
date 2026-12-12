<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketCategory extends Model
{
    protected $fillable = ['name', 'price', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function details(): HasMany
    {
        return $this->hasMany(TicketOrderDetail::class);
    }
}
