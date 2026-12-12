@extends('layouts.dashboard')
@section('title', 'Detail Pesanan Warung')
@section('content')
<x-heading :title="$order->code" :description="$order->stall->name"><a class="btn btn-outline-primary" href="{{ route('pengunjung.food') }}">Kembali ke warung</a></x-heading>
<section class="surface stack content-narrow">
    <h2>Rincian pesanan</h2>
    @foreach($order->details as $item)<div class="list-row"><span>{{ $item->product_name }} × {{ $item->quantity }}</span><strong>{{ \App\Support\Labels::rupiah($item->quantity * $item->unit_price) }}</strong></div>@endforeach
    <div class="summary-total"><span>Total</span><strong>{{ \App\Support\Labels::rupiah($order->total) }}</strong></div>
    <p>Kirim pesan ke warung untuk mengonfirmasi pesanan dan cara pembayaran.</p>
    <div><a class="btn btn-primary" href="{{ $whatsapp }}">Buka WhatsApp</a></div>
</section>
@endsection
