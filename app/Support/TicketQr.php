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
        return self::png(URL::signedRoute('loket.scan', ['code' => $order->code]));
    }

    public static function demoPayment(TicketOrder $order): string
    {
        $total = Labels::rupiah($order->total);

        return self::png("SIMULASI QRIS CURUG BAYAN\nPesanan {$order->code}\nNominal demo {$total}");
    }

    private static function png(string $contents): string
    {
        $code = QrCode::create($contents)->setSize(200)->setMargin(12);

        return (new PngWriter)->write($code)->getDataUri();
    }
}
