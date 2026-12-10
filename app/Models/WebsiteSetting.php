<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $fillable = ['id', 'operating_status', 'hours', 'email', 'whatsapp_number', 'bank_details'];

    public static function current(): self
    {
        return static::find(1) ?? new static(['operating_status' => 'unknown']);
    }
}
