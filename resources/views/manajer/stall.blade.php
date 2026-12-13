@extends('layouts.dashboard')
@section('title', 'Kelola Warung')
@section('content')
<x-heading :title="$stall ? $stall->name : 'Tambah warung'"><a class="btn btn-outline-primary" href="{{ route('manajer.catalog.food') }}">Kembali ke daftar warung</a></x-heading>
<form method="post" action="{{ route('manajer.catalog.stall.save', ['stall' => $stall]) }}" enctype="multipart/form-data" class="surface stack mb-4">
    @csrf
    <h2>Informasi warung</h2>
    <div class="form-grid">
        <x-field name="name" label="Nama warung" id="stall-name" :value="$stall?->name" maxlength="100" required />
        <x-field name="active" label="Visibilitas" id="stall-active" type="select" :options="[1 => 'Aktif', 0 => 'Nonaktif']" :value="$stall ? (int) $stall->active : 1" />
    </div>
    <x-field name="description" label="Deskripsi (opsional)" id="stall-description" type="textarea" rows="3" maxlength="1000" :value="$stall?->description" />
    <x-field name="image" label="Foto warung (maks. 4 MB)" id="stall-photo" type="file" accept=".jpg,.jpeg,.png,.webp" />
    @if($stall?->image_path)<img class="manage-thumbnail" src="{{ asset('storage/'.$stall->image_path) }}" width="120" height="85" alt="{{ $stall->name }}">@endif
    <div><button class="btn btn-primary" type="submit">Simpan warung</button></div>
</form>
@if($stall)
    <div class="split-grid">
        <section class="surface stack">
            <h2>Tambah menu</h2><x-product-form :stall="$stall" :categories="$categories" />
        </section>
        <section class="surface stack">
            <h2>Menu tersimpan</h2>
            @forelse($stall->products as $product)
                <details class="manage-item"><summary>{{ $product->name }} · {{ \App\Support\Labels::rupiah($product->price) }}</summary>
                <div class="mt-3"><x-product-form :stall="$stall" :categories="$categories" :product="$product" /></div></details>
            @empty
                <x-empty message="Belum ada menu untuk warung ini." icon="utensils" />
            @endforelse
        </section>
    </div>
@endif
@endsection