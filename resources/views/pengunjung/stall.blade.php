@extends('layouts.dashboard')
@section('title', $stall->name)
@section('content')
<x-heading
    :title="$stall->name"
    :description="$stall->description"
>
    <a
        class="btn btn-outline-primary"
        href="{{ route('pengunjung.food') }}"
    >
        Kembali ke daftar warung
    </a>
</x-heading>

@if($stall->image_path)
    <img
        class="catalog-cover mb-4"
        src="{{ asset('storage/'.$stall->image_path) }}"
        width="900"
        height="350"
        alt="{{ $stall->name }}"
    >
@endif

@php
    $saved = $stall->products->filter(
        fn ($product) => $product->active
            && isset($cart[$product->id])
    );
@endphp

<div class="split-grid">

    {{-- KATALOG MENU --}}
    <form
        class="surface stack"
        action="{{ route('pengunjung.food.cart', $stall) }}"
        method="post"
    >
        @csrf

        @forelse(
            $stall->products->groupBy(
                fn ($product) => $product->category->name
            ) as $category => $products
        )
            <h2>{{ $category }}</h2>

            <div class="menu-grid">
                @foreach($products as $product)
                    <x-product :product="$product">
                         <p class="text-muted">
                            Stok: {{ $product->stock ?? 0 }}
                        </p>
                        @if($product->active)
                            <div class="mt-2">
                                <label
                                    class="form-label"
                                    for="menu-{{ $product->id }}"
                                >
                                    Jumlah {{ $product->name }}
                                </label>

                                <input
                                    type="number"
                                    class="form-control"
                                    name="quantities[{{ $product->id }}]"
                                    id="menu-{{ $product->id }}"
                                    min="0"
                                    max="50"
                                    value="{{ old('quantities.'.$product->id, $cart[$product->id] ?? 0) }}"
                                    required
                                >
                            </div>
                        @endif
                    </x-product>
                @endforeach
            </div>
        @empty
            <x-empty
                message="Warung ini belum memiliki menu."
                icon="utensils"
            />
        @endforelse

        @if($stall->products->contains('active', true))
            <div class="summary-total">
                <span>Total keranjang tersimpan</span>

                <strong>
                    {{ \App\Support\Labels::rupiah(
                        $saved->sum(
                            fn ($product) => $product->price
                                * $cart[$product->id]
                        )
                    ) }}
                </strong>
            </div>

            <div>
                <button
                    type="submit"
                    class="btn btn-outline-primary"
                >
                    Simpan keranjang
                </button>
            </div>
        @endif
    </form>

    {{-- RINGKASAN KERANJANG --}}
    <aside class="surface stack order-summary">

        <h2>Keranjang tersimpan</h2>

        @forelse($saved as $product)
            <div class="list-row">
                <span>
                    {{ $product->name }} × {{ $cart[$product->id] }}
                </span>

                <strong>
                    {{ \App\Support\Labels::rupiah(
                        $product->price * $cart[$product->id]
                    ) }}
                </strong>
            </div>
        @empty
            <p>
                Atur jumlah item, lalu simpan keranjang.
                Isi 0 untuk menghapus item.
            </p>
        @endforelse

        @if(count($cart) !== $saved->count())
            <p class="alert alert-warning">
                Sebagian menu berubah. Simpan ulang keranjang Anda.
            </p>
        @endif

        <hr>

        <h3>Konfirmasi pesanan</h3>

        @if(!$whatsapp)
            <p>
                Nomor WhatsApp belum ditetapkan oleh pengelola.
            </p>

        @else
            <div class="stack">
                <p class="mb-0">
                    Pesanan akan dikonfirmasi melalui WhatsApp:
                </p>

                <strong>{{ $whatsapp }}</strong>

                @if($isDemoOrder)
                    <p class="alert alert-info">
                        Pesanan akan diarahkan
                        ke halaman pratinjau.
                    </p>
                @else
                    <p>
                        Setelah menyetujui pesanan, Anda akan
                        diarahkan ke WhatsApp pengelola.
                    </p>
                @endif
            </div>

            @if($saved->isNotEmpty() && count($cart) === $saved->count())
                <form
                    method="post"
                    action="{{ route('pengunjung.food.checkout', $stall) }}"
                    class="stack"
                >
                    @csrf

                    <label class="consent-line">
                        <input
                            type="checkbox"
                            name="whatsapp_consent"
                            value="1"
                            required
                        >

                        Saya setuju menyimpan pesanan dan
                        melanjutkan konfirmasi melalui WhatsApp.
                    </label>

                    <button
                        class="btn btn-primary"
                        type="submit"
                    >
                        Setuju dan lanjut ke WhatsApp
                    </button>
                </form>
            @endif
        @endif

    </aside>
</div>
@endsection