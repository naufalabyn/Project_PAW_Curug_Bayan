<?php

namespace App\Support;

use App\Models\TicketOrder;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\URL;

class TicketQr
{
    public static function image(TicketOrder $order): string
    {
        $link = URL::signedRoute('loket.scan', ['code' => $order->code]);
        $code = QrCode::create($link)->setSize(200)->setMargin(12);

        return (new PngWriter)->write($code)->getDataUri();
    }
}
