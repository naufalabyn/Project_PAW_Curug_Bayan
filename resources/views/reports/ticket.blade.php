<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><title>Tiket {{ $ticket->code }}</title>
<style>body{font:13px DejaVu Sans,sans-serif;color:#24352e}main{margin:28px;padding:24px;border:2px solid #164e3b}h1,h2{color:#164e3b}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px;border-bottom:1px solid #d9e7df}p{line-height:1.6}</style>
</head>
<body><main>
    <p>CURUG BAYAN · DESA KETENGER, BATURRADEN</p>
    <h1>{{ $ticket->isDemoPayment() ? 'Tiket simulasi' : 'Tiket kunjungan' }}</h1>
    <table>
        <tr><th>Kode booking</th><td>{{ $ticket->code }}</td></tr>
        <tr><th>Pengunjung</th><td>{{ $ticket->user->name }}</td></tr>
        <tr><th>Tanggal kunjungan</th><td>{{ $ticket->visit_date->format('d/m/Y') }}</td></tr>
        @foreach($ticket->details as $item)<tr><th>{{ $item->category_name }}</th><td>{{ $item->quantity }} tiket</td></tr>@endforeach
        <tr><th>Total pembayaran</th><td>{{ \App\Support\Labels::rupiah($ticket->total) }}</td></tr>
        <tr><th>Metode</th><td>{{ \App\Support\Labels::PAYMENTS[$ticket->payment->method] }}</td></tr>
    </table>
    <p>{{ $ticket->redeemed_at ? 'Tiket telah digunakan.' : 'Tunjukkan QR kepada petugas pada tanggal kunjungan.' }}</p>
    <img width="160" height="160" src="{{ $qr }}" alt="QR booking {{ $ticket->code }}">
</main></body></html>
