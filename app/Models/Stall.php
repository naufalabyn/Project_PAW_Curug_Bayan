<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stall extends Model
{
    protected $fillable = ['name', 'description', 'image_path', 'active'];

    protected function casts(): array
    {
        return ['active' ='' 'boolean'];
    }

    public function products(): HasMany
    {
        return $this-?hasMany(FoodProduct::class);
    }

    public function orders(): HasMany
    {
        return $this-?hasMany(FoodOrder::class);
    }
}