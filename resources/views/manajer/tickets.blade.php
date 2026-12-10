@extends('layouts.dashboard')
@section('title', 'Pengelolaan Tiket')
@section('content')
<x-heading title="Pengelolaan tiket" description="Atur kategori, harga, dan ketersediaan tiket. Harga transaksi lama tetap mengikuti harga saat pembelian." />
<form method="post" action="{{ route('manajer.catalog.tickets.save') }}" class="surface stack mb-4">
    @csrf
    <h2>Tambah kategori</h2>
    <div class="form-grid">
        <x-field name="name" label="Nama kategori" maxlength="100" required />
        <x-field name="price" label="Harga (rupiah)" type="number" min="1" max="100000000" required />
        <x-field name="active" label="Ketersediaan" type="select" :options="[1 => 'Aktif', 0 => 'Nonaktif']" :value="1" />
    </div>
    <div><button class="btn btn-primary" type="submit">Tambah kategori</button></div>
</form>
<section class="surface stack">
    <h2>Kategori tersimpan</h2>
    @forelse($categories as $category)
        <details class="manage-item">
            <summary>{{ $category->name }} · {{ \App\Support\Labels::rupiah($category->price) }} · {{ $category->active ? 'Aktif' : 'Nonaktif' }}</summary>
            <form class="stack mt-3" method="post" action="{{ route('manajer.catalog.tickets.save', $category) }}">
                @csrf
                <div class="form-grid">
                    <x-field name="name" label="Nama kategori" :id="'name-'.$category->id" :value="$category->name" :use-old="false" maxlength="100" required />
                    <x-field name="price" label="Harga (rupiah)" :id="'price-'.$category->id" :value="$category->price" :use-old="false" type="number" min="1" max="100000000" required />
                    <x-field name="active" label="Ketersediaan" :id="'active-'.$category->id" :value="(int) $category->active" :use-old="false" type="select" :options="[1 => 'Aktif', 0 => 'Nonaktif']" />
                </div>
                <div><button class="btn btn-primary" type="submit">Simpan kategori</button></div>
            </form>
        </details>
    @empty
        <x-empty message="Belum ada kategori tiket." icon="ticket" />
    @endforelse
    {{ $categories->links() }}
</section>
@endsection