@extends('layouts.base')
@section('body')
<header class="site-header">
    <nav class="navbar navbar-expand-xl site-container" aria-label="Navigasi utama">
        <x-brand />
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-menu" aria-controls="public-menu" aria-expanded="false"><i data-lucide="menu" aria-hidden="true"></i> Menu</button>
        <div class="collapse navbar-collapse" id="public-menu">
            <div class="navbar-nav mx-auto">
                <a class="nav-link {{ request()->routeIs('landing') ? 'active' : '' }}" href="{{ route('landing') }}">Beranda</a>
                <a class="nav-link" href="{{ route('landing') }}#tentang">Tentang Wisata</a>
                <a class="nav-link" href="{{ route('landing') }}#fasilitas">Fasilitas</a>
                <a class="nav-link {{ request()->routeIs('conditions') ? 'active' : '' }}" href="{{ route('conditions') }}">Informasi Curug</a>
                <a class="nav-link {{ request()->routeIs('menu') ? 'active' : '' }}" href="{{ route('menu') }}">Makanan &amp; Minuman</a>
            </div>
            <div class="nav-actions">
                @auth
                    <a class="btn btn-primary" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="btn btn-text" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-primary" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </div>
    </nav>
</header>
<main id="main">@yield('content')</main>
@php($footerSettings = \App\Models\WebsiteSetting::current())
<footer class="site-footer">
    <div class="site-container footer-grid">
        <div><x-brand inverse /><p>Desa Ketenger, Kecamatan Baturraden<br>Kabupaten Banyumas, Jawa Tengah</p></div>
        <div><strong>Kunjungan</strong><a href="{{ route('landing') }}#tentang">Tentang wisata</a><a href="{{ route('conditions') }}">Kondisi curug</a><a href="{{ route('menu') }}">Menu warung</a></div>
        <div><strong>Kontak &amp; lokasi</strong>
            @if($footerSettings->email)<a href="mailto:{{ $footerSettings->email }}">{{ $footerSettings->email }}</a>@endif
            @if($footerSettings->whatsapp_number)<a href="https://wa.me/{{ $footerSettings->whatsapp_number }}">WhatsApp pengelola</a>@endif
            <a href="https://www.google.com/maps/search/?api=1&amp;query=Curug+Bayan+Ketenger+Baturraden">Lihat di Google Maps</a>
        </div>
        <div class="footer-end">© {{ now()->year }} Curug Bayan</div>
    </div>
</footer>
<<<<<<< HEAD
@endsection
=======
@endsection
>>>>>>> 8b359962c1ab8934471a05b68d81c2206ec043bf
