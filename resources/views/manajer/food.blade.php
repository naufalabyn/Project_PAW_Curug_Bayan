@extends('layouts.dashboard')
@section('title', 'Pengelolaan Warung')
@section('content')
<x-heading title="Pengelolaan warung" description="Kelola daftar warung, foto, menu, dan ketersediaan produk.">
    <a class="btn btn-primary" href="{{ route('manajer.catalog.stall') }}"><i data-lucide="plus" aria-hidden="true"></i> Tambah warung</a>
</x-heading>
<section class="surface stack">
    <h2>Daftar warung</h2>
    @forelse($stalls as $stall)
        <a class="list-row" href="{{ route('manajer.catalog.stall', $stall) }}"><strong>{{ $stall->name }}</strong><x-status :value="$stall->active ? 'open' : 'closed'" :label="$stall->active ? 'Aktif' : 'Nonaktif'" /><span>Kelola warung</span></a>
    @empty
        <x-empty message="Belum ada warung terdaftar." icon="store" />
    @endforelse
    {{ $stalls->withQueryString()->links() }}
</section>
<section class="surface stack mt-4">
    <h2>Pesanan dari pengunjung</h2>
    <p>Konfirmasi dan pembayaran makanan dilakukan melalui warung.</p>
    @forelse($orders as $order)
        <details class="manage-item">
            <summary>{{ $order->code }} · {{ $order->stall->name }} · {{ \App\Support\Labels::rupiah($order->total) }}</summary>
            <p class="mt-2">{{ $order->user->name }} · {{ $order->created_at->format('d/m/Y H:i') }} WIB</p>
            @foreach($order->details as $item)<div class="list-row"><span>{{ $item->product_name }} × {{ $item->quantity }}</span><strong>{{ \App\Support\Labels::rupiah($item->quantity * $item->unit_price) }}</strong></div>@endforeach
        </details>
    @empty
        <x-empty message="Belum ada pesanan warung." icon="utensils" />
    @endforelse
    {{ $orders->withQueryString()->links() }}
</section>
@endsection