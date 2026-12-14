<?php

namespace App\Support;

class Labels
{
    public const ROLES = ['pengunjung' => 'Pengunjung', 'loket' => 'Petugas Loket', 'manajer' => 'Manajer Administrasi'];

    public const ORDERS = ['unpaid' => 'Menunggu Pembayaran', 'review' => 'Menunggu Verifikasi', 'success' => 'Berhasil', 'cancelled' => 'Dibatalkan'];

    public const PAYMENTS = ['cash' => 'Bayar di loket', 'transfer' => 'Transfer bank', DemoCheckout::QRIS => 'QRIS Demo'];

    public const REFUNDS = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'processing' => 'Diproses', 'completed' => 'Selesai'];

    public const REFUND_METHODS = ['transfer' => 'Transfer bank', 'cash' => 'Ambil di loket'];

    public const LEVELS = ['safe' => 'Aman', 'caution' => 'Waspada', 'danger' => 'Bahaya', 'unknown' => 'Belum tersedia'];

    public const OPERATING = ['open' => 'Buka', 'closed' => 'Tutup', 'unknown' => 'Belum dikonfirmasi'];

    public const COMMENTS = ['kritik' => 'Kritik', 'saran' => 'Saran', 'keluhan' => 'Keluhan', 'pengalaman' => 'Pengalaman Berkunjung'];

    public static function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
