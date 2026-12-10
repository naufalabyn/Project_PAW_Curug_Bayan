<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodOrderDetail extends Model
{
    protected $fillable = ['food_order_id', 'food_product_id', 'product_name', 'quantity', 'unit_price'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(FoodOrder::class, 'food_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(FoodProduct::class, 'food_product_id');
    }
}