@extends('layouts.base')
@section('body-class', 'dashboard-body')
@section('body')
@php
    $account = auth()->user();
    $role = $account->role;
    $roleNames = \App\Support\Labels::ROLES;
    $links = match ($role) {
        'pengunjung' => [
            ['house', 'Beranda', 'pengunjung.home'], ['ticket-plus', 'Beli Tiket', 'pengunjung.book'],
            ['ticket', 'Tiket Saya', 'pengunjung.tickets'], ['utensils', 'Makanan & Minuman', 'pengunjung.food'],
            ['waves', 'Kondisi Curug', 'conditions'], ['messages-square', 'Komentar', 'pengunjung.comments'],
            ['waves', 'Kondisi Curug', 'pengunjung.conditions'], ['messages-square', 'Komentar', 'pengunjung.comments'],
        ],
        'loket' => [
            ['layout-dashboard', 'Dashboard', 'loket.home'], ['list-ordered', 'Rekap Transaksi', 'loket.recap'],
            ['ticket', 'Data Pemesanan Tiket', 'loket.bookings'], ['badge-check', 'Verifikasi Pembayaran', 'loket.verify'],
            ['users-round', 'Data Pengunjung', 'loket.visitors'],
        ],
        'manajer' => [
            ['layout-dashboard', 'Dashboard', 'manajer.home'], ['chart-no-axes-combined', 'Data Penjualan', 'manajer.sales'],
            ['clipboard-list', 'Laporan Transaksi', 'manajer.reports'], ['users-round', 'Data Pengunjung', 'manajer.visitors'],
            ['ticket', 'Pengelolaan Tiket', 'manajer.catalog.tickets'], ['store', 'Pengelolaan Warung', 'manajer.catalog.food'],
            ['waves', 'Informasi Kondisi Curug', 'manajer.conditions'], ['messages-square', 'Komentar Pengunjung', 'manajer.comments'],
            ['rotate-ccw', 'Pengembalian Dana', 'manajer.refunds'], ['settings', 'Pengaturan Website', 'manajer.settings'],
        ],
    };
    $links[] = ['user-round', $role === 'pengunjung' ? 'Akun' : 'Profil', 'profile'];
@endphp
<div class="dash-shell">
    <aside class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="dashboard-menu" aria-labelledby="dashboard-menu-label">
        <div class="sidebar-brand"><x-brand /><button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#dashboard-menu" aria-label="Tutup menu"></button></div>
        <span class="sidebar-label" id="dashboard-menu-label">{{ $roleNames[$role] }}</span>
        <nav aria-label="Menu akun">
            @foreach($links as [$icon, $text, $route])
                @php($active = request()->routeIs($route, $route . '.*') || ($route === 'manajer.catalog.food' && request()->routeIs('manajer.catalog.stall', 'manajer.catalog.stall.*')))
                <a href="{{ route($route) }}" @class(['side-link', 'selected' => $active]) @if($active) aria-current="page" @endif>
                    <i data-lucide="{{ $icon }}" aria-hidden="true"></i>{{ $text }}
                </a>
            @endforeach
        </nav>
        <form action="{{ route('logout') }}" method="post" class="sidebar-exit">@csrf
            <button class="side-link" type="submit"><i data-lucide="log-out" aria-hidden="true"></i> Keluar</button>
        </form>
    </aside>
    <div class="dash-main">
        <header class="dash-top">
            <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dashboard-menu" aria-controls="dashboard-menu"><i data-lucide="menu" aria-hidden="true"></i> Menu</button>
            <a class="dash-public" href="{{ route('landing') }}"><i data-lucide="move-up-right" aria-hidden="true"></i> Situs wisata</a>
            <a class="account-chip" href="{{ route('profile') }}"><span aria-hidden="true">{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</span><strong>{{ $account->name }}</strong></a>
        </header>
        <main class="dash-content" id="main">
            <x-notice />
            @yield('content')
        </main>
    </div>
</div>
@endsection
