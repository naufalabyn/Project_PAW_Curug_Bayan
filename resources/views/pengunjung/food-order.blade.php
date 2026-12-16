@extends('layouts.dashboard')

@section('title', 'Detail Pesanan Warung')

@section('content')

<x-heading
    :title="$order->code"
    :description="$order->stall->name"
>
    <a
        class="btn btn-outline-primary"
        href="{{ route('pengunjung.food') }}"
    >
        Kembali ke warung
    </a>
</x-heading>

<section class="surface stack content-narrow">

    <h2>Rincian pesanan</h2>

    @foreach($order->details as $item)
        <div class="list-row">
            <span>
                {{ $item->product_name }} × {{ $item->quantity }}
            </span>

            <strong>
                {{ \App\Support\Labels::rupiah($item->quantity * $item->unit_price) }}
            </strong>
        </div>
    @endforeach

    <div class="summary-total">
        <span>Total pembayaran</span>

        <strong>
            {{ \App\Support\Labels::rupiah($order->total) }}
        </strong>
    </div>

    <div class="divider"></div>

    @if($demo)

        <div class="alert alert-info">
            <strong>Simulasi WhatsApp</strong>

            <p class="mb-0">
                Pesanan berhasil dibuat dalam mode demonstrasi.
                Tidak ada pesan yang benar-benar dikirim ke WhatsApp.
            </p>
        </div>

        <h3>Pratinjau pesan</h3>

        <p>
            Berikut adalah pesan yang akan dikirimkan kepada pihak warung
            apabila menggunakan WhatsApp sebenarnya.
        </p>

        <div class="surface preline">
            {{ $message }}
        </div>

        <p class="text-muted">
            Ini hanya pratinjau pesan untuk keperluan pengujian sistem.
        </p>

    @else

        <div class="alert alert-success">
            Pesanan berhasil dibuat. Lanjutkan konfirmasi pesanan
            dan pembayaran melalui WhatsApp.
        </div>

        @if($whatsapp)
            <a
                class="btn btn-primary"
                href="{{ $whatsapp }}"
                target="_blank"
                rel="noopener noreferrer"
            >
                Buka WhatsApp
            </a>
        @else
            <div class="alert alert-warning">
                Nomor WhatsApp warung belum tersedia.
                Silakan hubungi pengelola.
            </div>
        @endif

    @endif

</section>

@endsection
