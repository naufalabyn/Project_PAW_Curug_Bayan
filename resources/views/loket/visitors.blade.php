@extends('layouts.dashboard')
@section('title', 'Data Pengunjung')
@section('content')
<x-heading title="Data pengunjung" description="Daftar akun pengunjung yang terdaftar dan jumlah pemesanannya." />
<section class="surface stack">
    <form class="filter-grid" method="get">
        <div><label class="form-label" for="q">Nama atau email</label><input class="form-control" name="q" id="q" maxlength="100" value="{{ request('q') }}"></div>
        <div class="actions"><button class="btn btn-primary" type="submit">Cari pengunjung</button>@if(request('q'))<a href="{{ url()->current() }}" class="btn btn-text">Reset</a>@endif</div>
    </form>
    @if($users->isEmpty())
        <x-empty message="Tidak ada akun pengunjung yang cocok." icon="users-round" />
    @else
        <div class="table-responsive" tabindex="0" aria-label="Daftar akun pengunjung">
        <table class="table"><thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Terdaftar</th><th scope="col">Pemesanan</th></tr></thead>
        <tbody>@foreach($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->created_at->format('d/m/Y') }}</td><td>{{ $user->ticket_orders_count }}</td></tr>@endforeach</tbody></table>
        </div>
        {{ $users->links() }}
    @endif
</section>
@endsection