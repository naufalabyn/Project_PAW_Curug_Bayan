@extends('layouts.dashboard')
@section('title', 'Pengaturan Website')
@section('content')
<x-heading title="Pengaturan website" description="Perbarui operasional, kontak, dan instruksi pembayaran yang ditampilkan kepada pengunjung." />
<form class="surface stack content-narrow" method="post" action="{{ route('manajer.settings.update') }}">
    @csrf @method('PATCH')
    <div class="form-grid">
        <x-field name="operating_status" label="Status operasional" type="select" :options="\App\Support\Labels::OPERATING" :value="$settings->operating_status" />
        <x-field name="hours" label="Jam operasional (opsional)" :value="$settings->hours" maxlength="120" />
        <x-field name="email" label="Email kontak (opsional)" type="email" :value="$settings->email" maxlength="254" />
        <x-field name="whatsapp_number" label="Nomor WhatsApp (opsional)" type="tel" :value="$settings->whatsapp_number" maxlength="15" pattern="[1-9][0-9]{7,14}" aria-describedby="wa-hint" placeholder="6281234567890" />
    </div>
    <p class="form-text" id="wa-hint">Gunakan kode negara tanpa tanda + atau spasi. Nomor ini menerima konfirmasi pesanan warung.</p>
    <x-field name="bank_details" label="Instruksi transfer bank (opsional)" type="textarea" :value="$settings->bank_details" rows="4" maxlength="500" aria-describedby="bank-hint" />
    <p class="form-text" id="bank-hint">Isi bank, nomor rekening, dan nama pemilik untuk membuka pilihan transfer saat pembelian tiket.</p>
    <div><button class="btn btn-primary" type="submit">Simpan pengaturan</button></div>
</form>
@endsection