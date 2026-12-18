@extends('layouts.base')
@section('body-class', 'dashboard-body')
@section('body')
@php
    $account = auth()->user();
    $role = $account->role;
    $roleNames = \App\Support\Labels::ROLES;

    $links = match ($role) {
        'pengunjung' => [
            ['house', 'Beranda', 'pengunjung.home'],
            ['ticket-plus', 'Beli Tiket', 'pengunjung.book'],
            ['ticket', 'Tiket Saya', 'pengunjung.tickets'],
            ['utensils', 'Makanan & Minuman', 'pengunjung.food'],
            ['waves', 'Kondisi Curug', 'conditions'],
            ['messages-square', 'Komentar', 'pengunjung.comments'],
        ],
        'loket' => [
            ['layout-dashboard', 'Dashboard', 'loket.home'],
            ['list-ordered', 'Rekap Transaksi', 'loket.recap'],
            ['ticket', 'Data Pemesanan Tiket', 'loket.bookings'],
            ['badge-check', 'Verifikasi Pembayaran', 'loket.verify'],
            ['users-round', 'Data Pengunjung', 'loket.visitors'],
        ],
        'manajer' => [
            ['layout-dashboard', 'Dashboard', 'manajer.home'],
            ['chart-no-axes-combined', 'Data Penjualan', 'manajer.sales'],
            ['clipboard-list', 'Laporan Transaksi', 'manajer.reports'],
            ['users-round', 'Data Pengunjung', 'manajer.visitors'],
            ['ticket', 'Pengelolaan Tiket', 'manajer.catalog.tickets'],
            ['store', 'Pengelolaan Warung', 'manajer.catalog.food'],
            ['waves', 'Informasi Kondisi Curug', 'manajer.conditions'],
            ['messages-square', 'Komentar Pengunjung', 'manajer.comments'],
            ['rotate-ccw', 'Pengembalian Dana', 'manajer.refunds'],
            ['settings', 'Pengaturan Website', 'manajer.settings'],
        ],
    };

    $links[] = [
        'user-round',
        $role === 'pengunjung' ? 'Akun' : 'Profil',
        'profile'
    ];
@endphp

<input
    class="sidebar-toggle"
    type="checkbox"
    id="dashboard-menu-toggle"
    aria-label="Buka atau tutup menu"
>

<div class="dash-shell">

    <label
        class="sidebar-backdrop"
        for="dashboard-menu-toggle"
        aria-label="Tutup menu"
    ></label>

    <aside class="sidebar" aria-labelledby="dashboard-menu-label">

        <div class="sidebar-brand">
            <x-brand />

            <label
                class="sidebar-close"
                for="dashboard-menu-toggle"
            >
                Tutup
            </label>
        </div>

        <span class="sidebar-label" id="dashboard-menu-label">
            {{ $roleNames[$role] }}
        </span>

        <nav aria-label="Menu akun">
            @foreach($links as [$icon, $text, $route])

                @php
                    $active = request()->routeIs(
                        $route,
                        $route . '.*'
                    ) || (
                        $route === 'manajer.catalog.food'
                        && request()->routeIs(
                            'manajer.catalog.stall',
                            'manajer.catalog.stall.*'
                        )
                    );
                @endphp

                <a
                    href="{{ route($route) }}"
                    @class([
                        'side-link',
                        'selected' => $active
                    ])
                    @if($active) aria-current="page" @endif
                >
                    <x-icon :name="$icon" size="18" />
                    <span>{{ $text }}</span>
                </a>

            @endforeach
        </nav>

        <form
            action="{{ route('logout') }}"
            method="post"
            class="sidebar-exit"
        >
            @csrf

            <button class="side-link" type="submit">
                <x-icon name="log-out" size="18" />
                <span>Keluar</span>
            </button>
        </form>

    </aside>

    <div class="dash-main">

        <header class="dash-top">

            <label
                class="btn btn-outline-primary dashboard-menu-button"
                for="dashboard-menu-toggle"
            >
                <x-icon name="menu" size="18" />
                Menu
            </label>

            <a class="dash-public" href="{{ route('landing') }}">
                <x-icon name="map-pin" size="18" />
                Situs wisata
            </a>

            <a class="account-chip" href="{{ route('profile') }}">
                <span aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}
                </span>

                <strong>{{ $account->name }}</strong>
            </a>

        </header>

        <main class="dash-content" id="main">
            <x-notice />
            @yield('content')
        </main>

    </div>

</div>
@endsection
