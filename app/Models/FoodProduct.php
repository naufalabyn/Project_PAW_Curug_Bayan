<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodProduct extends Model
{
    protected $fillable = ['stall_id', 'food_category_id', 'name', 'description', 'image_path', 'price', 'active', 'stock'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'stock' => 'integer'];
    }

    public function stall(): BelongsTo
    {
        return $this->belongsTo(Stall::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }
}