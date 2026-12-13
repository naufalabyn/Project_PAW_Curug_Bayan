<<<<<<< HEAD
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
@endsection
=======
@props(['inverse' => false])

@php
    $titleColor = $inverse ? '#F8F7F4' : '#163827';
    $subColor = $inverse ? '#E0B35A' : '#B6822A';
    $borderColor = $inverse ? '#DCE4DC' : '#163827';
    $clipId = $inverse ? 'bayan-badge-clip-inv' : 'bayan-badge-clip';
@endphp

<a {{ $attributes->merge(['href' => route('landing'), 'class' => 'brand-link']) }} style="display: inline-flex; align-items: center; gap: 11px; text-decoration: none;">
    <!-- Ikon Emblem Air Terjun & Gunung Slamet -->
    <svg width="40" height="40" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink: 0;">
        <defs>
            <clipPath id="{{ $clipId }}">
                <rect x="3" y="3" width="58" height="58" rx="14" />
            </clipPath>
        </defs>

        <!-- Latar Langit Krem Hangat -->
        <rect x="3" y="3" width="58" height="58" rx="14" fill="#F4F2EC" />

        <g clip-path="url(#{{ $clipId }})">
            <!-- Siluet Gunung Slamet -->
            <path d="M12 31L32 13L52 31H12Z" fill="#9BB19E" />
            <path d="M32 13L38 22L33 20L29 23L26 20L32 13Z" fill="#DCE4DC" />

            <!-- Tebing Batu Kiri & Kanan -->
            <path d="M2 24C11 23 19 26 23 32L21 47H2V24Z" fill="#4D543E" />
            <path d="M62 24C53 23 45 26 41 32L43 47H62V24Z" fill="#4D543E" />
            <path d="M4 29C12 29 17 32 20 38L18 47H4V29Z" fill="#6B6247" />
            <path d="M60 29C52 29 47 32 44 38L46 47H60V29Z" fill="#6B6247" />

            <!-- Aliran Air Terjun -->
            <path d="M23 28H41L44 47H20L23 28Z" fill="#FFFFFF" />
            <path d="M27 28L25.5 47M32 28V47M37 28L38.5 47" stroke="#CBE0D8" stroke-width="1.4" stroke-linecap="round" />

            <!-- Kolam Air -->
            <rect x="2" y="45" width="60" height="17" fill="#8FB2A3" />
            <ellipse cx="32" cy="47.5" rx="13" ry="2.8" fill="#E9F3EF" />
            <path d="M16 52C22 50.5 28 53.5 34 52C40 50.5 45 53 50 52" stroke="#FFFFFF" stroke-width="1.5" stroke-linecap="round" />
            <path d="M21 56.5C27 55.5 35 57.5 43 56" stroke="#E9F3EF" stroke-width="1.4" stroke-linecap="round" />

            <!-- Bebatuan Depan -->
            <path d="M2 46C9 45 15 48 18 53L13 61H2V46Z" fill="#2A4735" />
            <path d="M62 46C55 45 49 48 46 53L51 61H62V46Z" fill="#2A4735" />

            <!-- Daun Pakis Atas -->
            <path d="M5 17C11 11 18 10 24 12" stroke="#163827" stroke-width="2" stroke-linecap="round" />
            <path d="M9 14L7 9M13 12L12 7M17 11L17 6M21 11L22 7" stroke="#163827" stroke-width="1.6" stroke-linecap="round" />
            <path d="M10 15L12 20M14 13L16 18M18 12L20 17" stroke="#163827" stroke-width="1.6" stroke-linecap="round" />

            <path d="M59 17C53 11 46 10 40 12" stroke="#163827" stroke-width="2" stroke-linecap="round" />
            <path d="M55 14L57 9M51 12L52 7M47 11L47 6M43 11L42 7" stroke="#163827" stroke-width="1.6" stroke-linecap="round" />
            <path d="M54 15L52 20M50 13L48 18M46 12L44 17" stroke="#163827" stroke-width="1.6" stroke-linecap="round" />

            <!-- Daun Pakis Bawah -->
            <path d="M4 35C10 34 15 36 18 40" stroke="#163827" stroke-width="1.8" stroke-linecap="round" />
            <path d="M8 34L7 30M12 35L12 31M15 37L16 33" stroke="#163827" stroke-width="1.5" stroke-linecap="round" />
            <path d="M60 35C54 34 49 36 46 40" stroke="#163827" stroke-width="1.8" stroke-linecap="round" />
            <path d="M56 34L57 30M52 35L52 31M49 37L48 33" stroke="#163827" stroke-width="1.5" stroke-linecap="round" />
        </g>

        <!-- Bingkai Luar -->
        <rect x="3" y="3" width="58" height="58" rx="14" stroke="{{ $borderColor }}" stroke-width="3.2" />
    </svg>

    <!-- Teks Brand -->
    <span style="display: flex; flex-direction: column; line-height: 1.08;">
        <span style="font-family: 'Newsreader', 'Playfair Display', Georgia, serif; font-size: 20px; font-weight: 700; color: {{ $titleColor }}; letter-spacing: -0.02em; white-space: nowrap;">
            Curug Bayan
        </span>
        <span style="font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 9px; font-weight: 700; color: {{ $subColor }}; letter-spacing: 0.2em; text-transform: uppercase; margin-top: 3px; white-space: nowrap;">
            &bull; BATURRADEN &bull;
        </span>
    </span>
</a>
>>>>>>> a757131b308caf665cde148d8cf5f370d364dee8
