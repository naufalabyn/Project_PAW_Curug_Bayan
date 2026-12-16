@extends('layouts.dashboard')
@php
    $titles = [
        'recap' => 'Rekap transaksi',
        'bookings' => 'Data pemesanan tiket',
        'verify' => 'Verifikasi pembayaran',
        'sales' => 'Data penjualan',
        'reports' => 'Laporan transaksi',
    ];

    $pageKey = is_string($page ?? null) ? $page : 'recap';

    $pageTitle = $titles[$pageKey] ?? 'Rekap transaksi';

    $role = auth()->user()->role;

    $canExport = in_array(
        $pageKey,
        ['recap', 'sales', 'reports'],
        true
    );

    $route = $role . '.' . $pageKey;

    $filters = request()->only(
        'q',
        'date',
        'month',
        'year',
        'status'
    );
@endphp
@section('title', $pageTitle)
@section('content')

<x-heading :title="$pageTitle">
    @if($canExport)
        <a class="btn btn-outline-primary"
           href="{{ route($route . '.pdf', $filters) }}">
            <x-icon name="file-text" /> Ekspor PDF
        </a>

        @if($role === 'manajer')
            <a class="btn btn-outline-primary"
               href="{{ route($route . '.excel', $filters) }}">
                <x-icon name="sheet" /> Ekspor Excel
            </a>
        @endif
    @endif
</x-heading>
@if($page === 'sales')
<div class="stat-grid mb-4">
    <x-stat icon="wallet" title="Pendapatan sesuai filter" :value="\App\Support\Labels::rupiah($revenue)" />
    <x-stat icon="ticket-check" title="Tiket terjual sesuai filter" :value="$sold" />
    <x-stat icon="receipt-text" title="Transaksi berhasil" :value="$orders->total()" />
</div>
@endif
<section class="surface stack">
    <form method="get" action="{{ route($route) }}" class="filter-grid">
        <div><label class="form-label" for="q">Kode atau nama</label><input class="form-control" id="q" name="q" value="{{ request('q') }}" maxlength="100"></div>
        <div><label class="form-label" for="date">Tgl. transaksi</label><input class="form-control" id="date" name="date" type="date" value="{{ request('date') }}"></div>
        @if($role === 'manajer')
            <div><label class="form-label" for="month">Bulan</label><select class="form-select" id="month" name="month"><option value="">Semua bulan</option>@for($month = 1; $month <= 12; $month++)<option value="{{ $month }}" @selected(request('month') == $month)>{{ \Illuminate\Support\Carbon::create(2026, $month, 1)->translatedFormat('F') }}</option>@endfor</select></div>
            <div><label class="form-label" for="year">Tahun</label><input class="form-control" id="year" name="year" type="number" min="2000" max="2100" value="{{ request('year') }}"></div>
        @endif
        @if(!in_array($page, ['sales', 'verify'], true))
            <div><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option>@foreach(\App\Support\Labels::ORDERS as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
        @endif
        <div class="actions"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-text" href="{{ route($route) }}">Reset</a></div>
    </form>
    <x-transactions-table :orders="$orders" />
    {{ $orders->links() }}
</section>
@endsection
