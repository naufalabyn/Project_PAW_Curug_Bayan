@extends('layouts.dashboard')
@section('title', 'Makanan & Minuman')
@section('content')
<x-heading title="Makanan & Minuman" description="Pilih warung, pilih menu yang anda suka, lalu konfirmasi melalui WhatsApp." />
<section class="menu-grid">
    @forelse($stalls as $stall)
        <article class="surface stack">
            @if($stall->image_path)<img class="catalog-cover" src="{{ asset('storage/'.$stall->image_path) }}" width="480" height="240" loading="lazy" alt="{{ $stall->name }}">@endif
            <div><h2>{{ $stall->name }}</h2><p>{{ $stall->description }}</p></div>
            <div><a class="btn btn-primary" href="{{ route('pengunjung.food.stall', $stall) }}">Pilih menu</a></div>
        </article>
    @empty
        <div class="surface"><x-empty message="Belum ada warung yang aktif." icon="store" /></div>
    @endforelse
</section>
<section class="surface mt-4">
    <h2>Riwayat pesanan warung</h2>
    @forelse($orders as $order)
        <a href="{{ route('pengunjung.food.show', $order) }}" class="list-row"><strong>{{ $order->code }}</strong><span>{{ $order->stall->name }}</span><span>{{ \App\Support\Labels::rupiah($order->total) }}</span></a>
    @empty
        <x-empty message="Anda belum memiliki pesanan warung." icon="utensils" />
    @endforelse
    <div class="mt-3">{{ $orders->links() }}</div>
</section>
@endsection