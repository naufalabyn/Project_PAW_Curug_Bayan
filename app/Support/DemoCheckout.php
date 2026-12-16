<?php

namespace App\Support;

class DemoCheckout
{
    public const QRIS = 'qris_demo';

    public const WHATSAPP_NUMBER = '12025550147';

    public static function enabled(): bool
    {
        return app()->environment('local', 'testing') && (bool) config('demo.checkout');
    }
}
