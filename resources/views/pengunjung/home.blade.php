@extends('layouts.dashboard')
@section('title', 'Beranda Pengunjung')
@section('content')
<section class="dashboard-hero">
    <img src="{{ asset('images/curug-bayan.jpg') }}" width="864" height="1152" alt="Air terjun Curug Bayan" fetchpriority="high">
    <div>
        <p>Ketenger, Baturraden</p>
        <h1>Halo, {{ auth()->user()->name }}</h1>
        <p>Rencanakan kunjungan Anda ke Curug Bayan.</p>
        <x-status :value="$settings->operating_status" :label="\App\Support\Labels::OPERATING[$settings->operating_status]" />
        <a href="{{ route('pengunjung.book') }}" class="btn btn-light"><x-icon name="ticket" /> Pesan tiket</a>
    </div>
</section>
<div class="stat-grid mt-4">
    <x-stat icon="receipt-text" title="Pemesanan" :value="$count" />
    <x-stat icon="ticket-check" title="Tiket diterbitkan" :value="$issued" />
    <a href="{{ route('pengunjung.food') }}" class="surface dashboard-link"><x-icon name="utensils" /><strong>Menu warung</strong></a>
    <a href="{{ route('pengunjung.comments') }}" class="surface dashboard-link"><x-icon name="messages-square" /><strong>Kirim komentar</strong></a>
</div>
<section class="surface mt-4">
    <div class="section-line"><h2>Kondisi curug</h2><a class="text-link" href="{{ route('conditions') }}">Lihat detail</a></div>
    <x-conditions :water="$water" :density="$density" />
</section>
<section class="surface mt-4">
    <div class="section-line"><h2>Pemesanan terbaru</h2><a class="text-link" href="{{ route('pengunjung.tickets') }}">Tiket saya</a></div>
    @forelse($latest as $order)
<a class="list-row booking-row" href="{{ route('pengunjung.tickets.show', $order) }}">
            <strong class="booking-code">{{ $order->code }}</strong>
            <time class="booking-date" datetime="{{ $order->visit_date->format('Y-m-d') }}">{{ $order->visit_date->format('d/m/Y') }}</time>
            <span class="booking-status"><x-status :value="$order->status" :label="\App\Support\Labels::ORDERS[$order->status]" /></span>
        </a>
    @empty
        <x-empty message="Anda belum memiliki pesanan tiket." icon="ticket" />
    @endforelse
</section>
@endsection
