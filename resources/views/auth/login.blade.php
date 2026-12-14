@extends('layouts.public')
@section('title', 'Masuk')
@section('content')
<div class="site-container auth-page">
    <div class="auth-photo"><img src="{{ asset('images/curug-bayan.jpg') }}" width="864" height="1152" alt="Air terjun Curug Bayan" fetchpriority="high"><strong>Curug Bayan<br><small>Ketenger, Baturraden</small></strong></div>
    <section class="surface auth-card">
        <h1>Masuk</h1>
        <p>Masuk untuk membuka dashboard akun Anda.</p>
        <x-notice />
        <form action="{{ route('login.submit') }}" method="post" class="stack">@csrf
            <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></div>
            <div><label class="form-label" for="password">Kata sandi</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div>
            <button class="btn btn-primary" type="submit">Masuk</button>
        </form>
        <p class="auth-alt">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pengunjung</a></p>
    </section>
</div>
@endsection
