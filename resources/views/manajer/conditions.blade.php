@extends('layouts.dashboard')
@section('title', 'Informasi Kondisi Curug')
@section('content')
<x-heading title="Informasi kondisi curug" description="Terbitkan catatan dari pengamatan di lokasi. Kosongkan nilai yang belum terukur.">
    <a class="btn btn-outline-primary" href="{{ route('conditions') }}">Lihat halaman publik</a>
</x-heading>
<form method="post" action="{{ route('manajer.conditions.update') }}" class="stack">
    @csrf
    <div class="form-grid">
        <section class="surface stack">
            <h2>Debit air dan cuaca</h2>
            <x-field name="water_level" label="Status debit air" type="select" :options="\App\Support\Labels::LEVELS" :value="$water?->level ?? 'unknown'" />
            <x-field name="flow" label="Debit air (m³/detik)" type="number" min="0" max="99999999.99" step="0.01" :value="$water?->flow" />
            <x-field name="weather" label="Cuaca saat pencatatan" :value="$water?->weather" maxlength="100" />
            <x-field name="water_note" label="Keterangan debit air" :value="$water?->note" type="textarea" rows="3" maxlength="1000" />
            @if($water)<small>Terakhir diperbarui {{ $water->created_at->format('d/m/Y H:i') }} WIB</small>@endif
        </section>
        <section class="surface stack">
            <h2>Kepadatan pengunjung</h2>
            <x-field name="density_level" label="Status kepadatan" type="select" :options="\App\Support\Labels::LEVELS" :value="$density?->level ?? 'unknown'" />
            <x-field name="visitors" label="Jumlah pengunjung" type="number" min="0" max="1000000" :value="$density?->visitors" />
            <x-field name="capacity" label="Kapasitas kawasan" type="number" min="1" max="1000000" :value="$density?->capacity" />
            <x-field name="density_note" label="Keterangan kepadatan" :value="$density?->note" type="textarea" rows="3" maxlength="1000" />
            @if($density)<small>Terakhir diperbarui {{ $density->created_at->format('d/m/Y H:i') }} WIB</small>@endif
        </section>
    </div>
    <div><button class="btn btn-primary" type="submit">Publikasikan kondisi</button></div>
</form>
@endsection