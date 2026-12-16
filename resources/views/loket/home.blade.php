@extends('layouts.dashboard')
@section('title', 'Dashboard')
@section('content')
@php($manager = auth()->user()->role === 'manajer')
<x-heading :title="$manager ? 'Dashboard manajer' : 'Dashboard loket'" :description="'Ringkasan pemesanan Curug Bayan · ' . now()->translatedFormat('d F Y')">
    <a class="btn btn-primary" href="{{ route($manager ? 'manajer.sales' : 'loket.verify') }}">{{ $manager ? 'Lihat data penjualan' : 'Verifikasi pembayaran' }}</a>
</x-heading>
<div class="stat-grid">
    <x-stat icon="wallet" title="Pendapatan berhasil" :value="\App\Support\Labels::rupiah($revenue)" />
    <x-stat icon="ticket-check" title="Tiket terjual" :value="$sold" />
    <x-stat icon="receipt-text" title="Total transaksi" :value="$count" />
    @if($manager)<x-stat icon="users-round" title="Pengunjung terdaftar" :value="$visitors" />@else<x-stat icon="calendar-days" title="Transaksi hari ini" :value="$today" />@endif
</div>
<div class="chart-grid mt-4">
    @foreach($manager ? ['transactions' => 'Transaksi', 'revenue' => 'Pendapatan'] : ['transactions' => 'Transaksi'] as $metric => $title)
        <section class="surface">
            <div class="section-line"><div><h2>{{ $title }}</h2><p>7 hari terakhir berdasarkan tanggal pemesanan</p></div></div>
            @php($chartMaximum = max($chart[$metric] ?: [1]))
            <div class="chart-bars" role="img" aria-label="{{ $title }} selama 7 hari terakhir">
                @foreach($chart['labels'] as $i => $label)
                    @php($chartValue = $chart[$metric][$i] ?? 0)
                    <div class="chart-row">
                        <span class="chart-label">{{ $label }}</span>
                        <span class="chart-track"><span style="width: {{ $chartMaximum > 0 ? ($chartValue / $chartMaximum) * 100 : 0 }}%"></span></span>
                        <strong>{{ $metric === 'revenue' ? \App\Support\Labels::rupiah($chartValue) : $chartValue }}</strong>
                    </div>
                @endforeach
            </div>
            <details class="mt-3"><summary>Lihat angka grafik</summary><dl class="detail-list mt-2">@foreach($chart['labels'] as $i => $label)<div><dt>{{ $label }}</dt><dd>{{ $metric === 'revenue' ? \App\Support\Labels::rupiah($chart[$metric][$i]) : $chart[$metric][$i] }}</dd></div>@endforeach</dl></details>
        </section>
    @endforeach
</div>
<section class="surface mt-4">
    <div class="section-line"><h2>Aktivitas terbaru</h2><a href="{{ route($manager ? 'manajer.reports' : 'loket.recap') }}" class="text-link">Semua transaksi</a></div>
    <x-transactions-table :orders="$latest" />
</section>
@endsection
