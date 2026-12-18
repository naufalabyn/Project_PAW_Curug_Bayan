@extends('layouts.base')

@section('body')

<header class="site-header">
    <nav class="navbar site-container" aria-label="Navigasi utama">

        {{-- LOGO CURUG BAYAN --}}
        <div class="public-brand">
            <x-brand />
        </div>

        {{-- MENU NAVIGASI --}}
        <div class="public-menu">

            <a
                class="nav-link {{ request()->routeIs('landing') ? 'active' : '' }}"
                href="{{ route('landing') }}"
            >
                Beranda
            </a>

            <a
                class="nav-link"
                href="{{ route('landing') }}#tentang"
            >
                Tentang Wisata
            </a>

            <a
                class="nav-link"
                href="{{ route('landing') }}#fasilitas"
            >
                Fasilitas
            </a>

            <a
                class="nav-link {{ request()->routeIs('conditions') ? 'active' : '' }}"
                href="{{ route('conditions') }}"
            >
                Informasi Curug
            </a>

            <a
                class="nav-link {{ request()->routeIs('menu') ? 'active' : '' }}"
                href="{{ route('menu') }}"
            >
                Makanan &amp; Minuman
            </a>

        </div>

        {{-- TOMBOL LOGIN DAN REGISTER --}}
        <div class="nav-actions">

            @auth

                <a
                    class="btn btn-primary"
                    href="{{ route('dashboard') }}"
                >
                    Dashboard
                </a>

            @else

                <a
                    class="btn btn-text"
                    href="{{ route('login') }}"
                >
                    Masuk
                </a>

                <a
                    class="btn btn-primary"
                    href="{{ route('register') }}"
                >
                    Daftar
                </a>

            @endauth

        </div>

    </nav>
</header>

{{-- KONTEN HALAMAN --}}
<main id="main">
    @yield('content')
</main>

{{-- PENGATURAN FOOTER --}}
@php
    $footerSettings = \App\Models\WebsiteSetting::current();
@endphp

{{-- FOOTER --}}
<footer class="site-footer">

    <div class="site-container footer-grid">

        {{-- IDENTITAS WISATA --}}
        <div>
            <x-brand inverse />

            <p>
                Desa Ketenger, Kecamatan Baturraden<br>
                Kabupaten Banyumas, Jawa Tengah
            </p>
        </div>

        {{-- NAVIGASI FOOTER --}}
        <div>
            <strong>Kunjungan</strong>

            <a href="{{ route('landing') }}#tentang">
                Tentang wisata
            </a>

            <a href="{{ route('conditions') }}">
                Kondisi curug
            </a>

            <a href="{{ route('menu') }}">
                Menu warung
            </a>
        </div>

        {{-- KONTAK --}}
        <div>
            <strong>Kontak &amp; lokasi</strong>

            @if($footerSettings->email)
                <a href="mailto:{{ $footerSettings->email }}">
                    {{ $footerSettings->email }}
                </a>
            @endif

            @if($footerSettings->whatsapp_number)
                <a href="https://wa.me/{{ $footerSettings->whatsapp_number }}">
                    WhatsApp pengelola
                </a>
            @endif

            <a
                href="https://www.google.com/maps/search/?api=1&amp;query=Curug+Bayan+Ketenger+Baturraden"
                target="_blank"
                rel="noopener noreferrer"
            >
                Lihat di Google Maps
            </a>
        </div>

        {{-- COPYRIGHT --}}
        <div class="footer-end">
            © {{ now()->year }} Curug Bayan
        </div>

    </div>

</footer>

@endsection
