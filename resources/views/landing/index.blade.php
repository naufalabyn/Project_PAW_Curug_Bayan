@extends('layouts.public')
@section('title', 'Jelajahi Keindahan Curug Bayan')
@section('content')
@php
    $operating = \App\Support\Labels::OPERATING;
    $visitor = auth()->user()?->role === 'pengunjung';
    $book = $visitor ? route('pengunjung.book') : (auth()->check() ? route('dashboard') : route('login'));
@endphp
<div class="site-container">
    <section class="landing-hero" id="beranda" aria-labelledby="hero-title">
        <img src="{{ asset('images/curug-bayan.jpg') }}" width="864" height="1152" alt="Air terjun Curug Bayan mengalir ke kolam berbatu di Ketenger" fetchpriority="high">
        <div class="hero-content">
            <p class="hero-location"><i data-lucide="map-pin" aria-hidden="true"></i> Ketenger, Baturraden</p>
            <h1 id="hero-title">Jelajahi Keindahan<br><em>Curug Bayan</em></h1>
            <p class="hero-text">Singgah di air terjun di lereng Gunung Slamet. Lihat kondisi curug dan rencanakan kunjungan Anda ke Ketenger.</p>
            <div class="hero-actions">
                <a href="{{ $book }}" class="btn btn-light"><i data-lucide="ticket" aria-hidden="true"></i> Pesan Tiket</a>
                <a href="#tentang" class="btn btn-hero">Jelajahi Wisata <i data-lucide="arrow-down" aria-hidden="true"></i></a>
            </div>
            <div class="hero-status"><span>Operasional</span><x-status :value="$settings->operating_status" :label="$operating[$settings->operating_status]" />@if($settings->hours)<span>{{ $settings->hours }}</span>@endif</div>
        </div>
        <span class="hero-caption"><i data-lucide="image" aria-hidden="true"></i> Curug Bayan, Banyumas</span>
    </section>

    <section class="snapshot" aria-labelledby="snapshot-title">
        <div class="section-line" data-reveal><div><h2 id="snapshot-title">Kondisi Curug Bayan</h2><p>Pembaruan dari pengelola wisata</p></div><a href="{{ route('conditions') }}" class="text-link">Lihat detail <i data-lucide="arrow-right" aria-hidden="true"></i></a></div>
        <div data-reveal><x-conditions :water="$water" :density="$density" /></div>
    </section>

    <section class="about" id="tentang" aria-labelledby="about-title">
        <figure data-reveal>
            <img src="{{ asset('images/kawasan-bayan.jpg') }}" width="840" height="1120" alt="Air terjun dan tebing berbatu di Curug Bayan" loading="lazy">
            <figcaption><a href="https://commons.wikimedia.org/wiki/File:Curug_Bayan_(2026)_03.jpg">Foto oleh Medelam</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a></figcaption>
        </figure>
        <div data-reveal>
            <p class="section-kicker">DESA KETENGER · BANYUMAS</p>
            <h2 id="about-title">Air terjun di lereng<br>Gunung Slamet</h2>
            <p>Curug Bayan berada di Desa Ketenger, Kecamatan Baturraden. Air dari mata air Gunung Slamet jatuh dari ketinggian sekitar tujuh meter ke kolam berbatu di bawahnya.</p>
            <a class="text-link" href="https://www.google.com/maps/search/?api=1&amp;query=Curug+Bayan+Ketenger+Baturraden"><i data-lucide="map-pin" aria-hidden="true"></i> Buka petunjuk arah</a>
            <div class="facilities" id="fasilitas">
                <h3>Fasilitas wisata</h3>
                <ul><li><i data-lucide="parking-square" aria-hidden="true"></i> Area parkir</li><li><i data-lucide="bath" aria-hidden="true"></i> Toilet</li><li><i data-lucide="utensils" aria-hidden="true"></i> Warung makan</li></ul>
            </div>
        </div>
    </section>
    <section class="services" aria-labelledby="services-title">
        <div class="section-line" data-reveal><div><p class="section-kicker">RENCANAKAN KUNJUNGAN</p><h2 id="services-title">Layanan pengunjung</h2></div></div>
        <div class="service-grid" data-reveal>
            <a href="{{ $book }}"><i data-lucide="ticket" aria-hidden="true"></i><strong>Pemesanan tiket</strong><span>Pilih tanggal dan kategori.</span></a>
            <a href="{{ route('menu') }}"><i data-lucide="utensils" aria-hidden="true"></i><strong>Makanan &amp; minuman</strong><span>Lihat menu warung.</span></a>
            <a href="{{ route('conditions') }}"><i data-lucide="waves" aria-hidden="true"></i><strong>Kondisi curug</strong><span>Cek catatan pengelola.</span></a>
            <a href="{{ $visitor ? route('pengunjung.comments') : (auth()->check() ? route('dashboard') : route('login')) }}"><i data-lucide="message-square" aria-hidden="true"></i><strong>Komentar pengunjung</strong><span>Kirim saran atau keluhan.</span></a>
        </div>
    </section>
</div>
@endsection
