@extends('layouts.public')
@section('title', 'Daftar')
@section('content')
<div class="site-container auth-page">
    <div class="auth-photo"><img src="{{ asset('images/curug-bayan.jpg') }}" width="864" height="1152" alt="Kawasan Curug Bayan" fetchpriority="high"><strong>Curug Bayan<br><small>Ketenger, Baturraden</small></strong></div>
    <section class="surface auth-card">
        <h1>Daftar pengunjung</h1>
        <p>Buat akun untuk memesan tiket dan mengelola kunjungan.</p>
        <x-notice />
        <form method="post" action="{{ route('register.submit') }}" class="stack">@csrf
            <div><label class="form-label" for="name">Nama lengkap</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required></div>
            <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
            <div><label class="form-label" for="password">Kata sandi</label><input class="form-control" id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="password-hint" required><div class="form-text" id="password-hint">Minimal 10 karakter, mencakup huruf dan angka.</div></div>
            <div><label class="form-label" for="confirm">Ulangi kata sandi</label><input class="form-control" id="confirm" name="password_confirmation" type="password" autocomplete="new-password" required></div>
            <button class="btn btn-primary" type="submit">Buat akun</button>
        </form>
<<<<<<< HEAD
      <p class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
=======
      <p class="auth-alt">Sudah punya akun? <a href="#">Masuk</a></p>
>>>>>>> f468b954d896bd517fe78baf48ac61ff2c0bd357
    </section>
</div>
@endsection
