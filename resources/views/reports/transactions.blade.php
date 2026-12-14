<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><title>Laporan Curug Bayan</title>
<style>body{font:10px DejaVu Sans,sans-serif;color:#24352e}h1{color:#164e3b}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:6px;border-bottom:1px solid #cbd9d2}th{background:#e5f1ea}tr{page-break-inside:avoid}</style>
</head>
<body>
<h1>{{ $sales ? 'Laporan penjualan' : 'Laporan transaksi' }} Curug Bayan</h1>
<p>Dibuat {{ now()->format('d/m/Y H:i') }} WIB · {{ $orders->count() }} transaksi · Pendapatan berhasil {{ \App\Support\Labels::rupiah($orders->where('status','success')->reject(fn ($order) => $order->isDemoPayment())->sum('total')) }}</p>
<table>
<thead><tr><th>Kode</th><th>Pengunjung</th><th>Dibuat</th><th>Kunjungan</th><th>Kategori</th><th>Jumlah</th><th>Total</th><th>Pembayaran</th><th>Status</th></tr></thead>
<tbody>
@forelse($orders as $order)
<tr><td>{{ $order->code }}</td><td>{{ $order->user->name }}</td><td>{{ $order->created_at->format('d/m/Y') }}</td><td>{{ $order->visit_date->format('d/m/Y') }}</td><td>{{ $order->details->pluck('category_name')->implode(', ') }}</td><td>{{ $order->quantity }}</td><td>{{ \App\Support\Labels::rupiah($order->total) }}</td><td>{{ \App\Support\Labels::PAYMENTS[$order->payment->method] }}</td><td>{{ \App\Support\Labels::ORDERS[$order->status] }}</td></tr>
@empty<tr><td colspan="9">Tidak ada transaksi pada filter ini.</td></tr>@endforelse
</tbody>
</table>
</body></html>
