@extends('layouts.dashboard')
@section('title', 'Profil')
@section('content')
<x-heading title="Profil akun" description="Perbarui nama, email, atau kata sandi akun Anda." />
<form method="post" action="{{ route('profile.update') }}" class="surface stack content-narrow">
    @csrf @method('PATCH')
    <div class="form-grid">
        <div><label class="form-label" for="name">Nama lengkap</label><input class="form-control" id="name" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="100" autocomplete="name" required></div>
        <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" required></div>
        <div><label class="form-label" for="password">Kata sandi baru (opsional)</label><input class="form-control" id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password"></div>
        <div><label class="form-label" for="confirm">Ulangi kata sandi baru</label><input class="form-control" id="confirm" name="password_confirmation" type="password" autocomplete="new-password"></div>
    </div>
    <div><label class="form-label" for="current">Kata sandi saat ini</label><input class="form-control" id="current" name="current_password" type="password" autocomplete="current-password" required></div>
    <div><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
</form>
@endsectiongit pull origin main
