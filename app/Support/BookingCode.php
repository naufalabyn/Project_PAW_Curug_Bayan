<?php

namespace App\Support;

use Illuminate\Support\Str;

class BookingCode
{
    public static function make(string $prefix): string
    {
        return $prefix.'-'.strtoupper(Str::random(16));
    }
}
