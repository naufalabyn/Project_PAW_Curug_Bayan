@extends('layouts.dashboard')
@section('title', 'Beli Tiket')
@section('content')

<x-heading
    title="Beli tiket"
    description="Pilih tanggal kunjungan, kategori, dan metode pembayaran."
/>

@if($settings->operating_status === 'closed')

    <div class="surface">
        <x-empty
            message="Pemesanan ditutup sementara oleh pengelola."
            icon="calendar-x"
        />
    </div>

@elseif($categories->isEmpty())

    <div class="surface">
        <x-empty
            message="Belum ada kategori tiket yang tersedia."
            icon="ticket"
        />
    </div>

@else

    <form
        method="POST"
        action="{{ route('pengunjung.book.store') }}"
        class="split-grid"
    >
        @csrf

        <input
            type="hidden"
            name="checkout_key"
            value="{{ old('checkout_key', $checkoutKey) }}"
        >

        <section class="surface stack">

            <h2>Rincian kunjungan</h2>

            <div>
                <label class="form-label" for="visit-date">
                    Tanggal kunjungan
                </label>

                <input
                    class="form-control"
                    type="date"
                    id="visit-date"
                    name="visit_date"
                    min="{{ today()->toDateString() }}"
                    value="{{ old('visit_date', today()->toDateString()) }}"
                    required
                >
            </div>

            <div>
                <label class="form-label" for="category">
                    Kategori tiket
                </label>

                <select
                    class="form-select"
                    id="category"
                    name="category"
                    required
                >
                    @foreach($categories as $category)
                        <option
                            value="{{ $category->id }}"
                            @selected(old('category') == $category->id)
                        >
                            {{ $category->name }}
                            ·
                            {{ \App\Support\Labels::rupiah($category->price) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="quantity">
                    Jumlah tiket
                </label>

                <input
                    class="form-control"
                    type="number"
                    id="quantity"
                    name="quantity"
                    min="1"
                    max="50"
                    value="{{ old('quantity', 1) }}"
                    required
                >
            </div>

            <div>
                <label class="form-label" for="method">
                    Metode pembayaran
                </label>

                <select
                    class="form-select"
                    id="method"
                    name="method"
                    required
                >

                    <option
                        value="cash"
                        @selected(old('method', 'cash') === 'cash')
                    >
                        Bayar di loket
                    </option>

                    @if($settings->bank_details)
                        <option
                            value="transfer"
                            @selected(old('method') === 'transfer')
                        >
                            Transfer bank
                        </option>
                    @endif

                    {{-- QRIS Demo hanya muncul jika Demo Checkout aktif. --}}
                    @if($demoEnabled)
                        <option
                            value="{{ \App\Support\DemoCheckout::QRIS }}"
                            @selected(
                                old('method') === \App\Support\DemoCheckout::QRIS
                            )
                        >
                            QRIS Demo (Simulasi)
                        </option>
                    @endif

                </select>
            </div>

            @if($demoEnabled)
                <div class="small text-muted">
                    QRIS Demo merupakan metode simulasi untuk pengujian.
                    Pembayaran ini tidak memproses transaksi uang sungguhan.
                </div>
            @endif

        </section>

        <aside class="surface stack order-summary">

            <span class="icon-tile">
                <span class="icon-symbol" aria-hidden="true">✦</span>
            </span>

            <h2>Ringkasan pesanan</h2>

            <p>
                Tiket diterbitkan setelah pembayaran dikonfirmasi
                oleh petugas.
            </p>

            <p class="small text-muted">
                Total pembayaran dihitung otomatis oleh server
                berdasarkan kategori dan jumlah tiket yang Anda pilih.
                Rincian total ditampilkan pada halaman detail pesanan.
            </p>

            <button type="submit" class="btn btn-primary">
                Buat pesanan tiket
            </button>

        </aside>

    </form>

@endif

@endsection
