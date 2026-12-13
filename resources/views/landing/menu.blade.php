@extends('layouts.public')
@section('title', 'Makanan & Minuman')
@section('content')
<div class="site-container public-page">
    <x-heading title="Makanan &amp; Minuman" description="Lihat warung dan menu yang tersedia di kawasan Curug Bayan." />
    @forelse($stalls as $stall)
        <section class="surface stack">
            @if($stall->image_path)<img class="catalog-cover" src="{{ asset('storage/'.$stall->image_path) }}" width="900" height="350" loading="lazy" alt="{{ $stall->name }}">@endif
            <div class="section-line">
                <div><h2>{{ $stall->name }}</h2>@if($stall->description)<p>{{ $stall->description }}</p>@endif</div>
                @if(auth()->user()?->role === 'pengunjung')
                    <a class="btn btn-primary" href="{{ route('pengunjung.food.stall', $stall) }}">Pesan dari warung</a>
                @elseif(!auth()->check())
                    <a class="btn btn-primary" href="{{ route('login') }}">Masuk untuk memesan</a>
                @endif
            </div>
            @forelse($stall->products->groupBy(fn ($product) => $product->category->name) as $category => $products)
                <h3>{{ $category }}</h3>
                <div class="menu-grid">
                    @foreach($products as $product)<x-product :product="$product" />@endforeach
                </div>
            @empty
                <x-empty message="Warung ini belum memiliki menu." />
            @endforelse
        </section>
    @empty
        <div class="surface"><x-empty message="Belum ada warung yang aktif." icon="store" /></div>
    @endforelse
</div>
@endsection