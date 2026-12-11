@extends('layouts.dashboard')
@section('title', 'Tiket Saya')
@section('content')
<x-heading title="Tiket saya" description="Buka detail pesanan untuk melihat status, QR, atau bukti pengembalian dana.">
    <a class="btn btn-primary" href="{{ route('pengunjung.book') }}"><i data-lucide="ticket-plus" aria-hidden="true"></i> Beli tiket</a>
</x-heading>
<div class="surface">
    @if($orders->isEmpty())
        <x-empty message="Belum ada pesanan tiket untuk akun ini." icon="ticket" />
    @else
        <div class="table-responsive" tabindex="0" aria-label="Riwayat tiket">
        <table class="table">
            <thead><tr><th scope="col">Kode booking</th><th scope="col">Pengunjung</th><th scope="col">Kunjungan</th><th scope="col">Kategori</th><th scope="col">Jumlah</th><th scope="col">Total</th><th scope="col">Pembayaran</th><th scope="col">Status</th></tr></thead>
            <tbody>@foreach($orders as $order)
                <tr><td><a href="{{ route('pengunjung.tickets.show', $order) }}" class="text-link">{{ $order->code }}</a></td><td>{{ auth()->user()->name }}</td><td>{{ $order->visit_date->format('d/m/Y') }}</td><td>{{ $order->details->pluck('category_name')->implode(', ') }}</td><td>{{ $order->quantity }}</td><td>{{ \App\Support\Labels::rupiah($order->total) }}</td><td>{{ \App\Support\Labels::PAYMENTS[$order->payment->method] }}</td><td><x-status :value="$order->status" :label="\App\Support\Labels::ORDERS[$order->status]" /></td></tr>
            @endforeach</tbody>
        </table>
        </div>
        {{ $orders->links() }}
    @endif
</div>
@endsection
