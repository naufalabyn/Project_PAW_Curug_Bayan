@extends('layouts.dashboard')
@section('title', 'Detail Transaksi')
@section('content')
@php
    $role = auth()->user()->role;
    $cash = $ticket->status === 'unpaid' && $ticket->payment->method === 'cash';
    $transfer = $ticket->status === 'review' && $ticket->payment->method === 'transfer';
@endphp
<x-heading title="Detail transaksi"><a class="btn btn-outline-primary" href="{{ route($role === 'loket' ? 'loket.recap' : 'manajer.reports') }}">Kembali ke transaksi</a></x-heading>
<div class="split-grid">
    <section class="surface stack"><h2>Pemesanan tiket</h2><x-order-details :ticket="$ticket" /></section>
    <section class="surface stack">
        <h2>Pembayaran dan tiket</h2>
        @if($ticket->payment->reference)<p>Referensi pembayaran: {{ $ticket->payment->reference }}</p>@endif
        @if($ticket->payment->proof_path)<div><a class="btn btn-outline-primary" href="{{ route($role.'.transactions.proof', $ticket) }}">Unduh bukti transfer</a></div>@endif
        @if($role === 'loket' && ($cash || $transfer))
            <form method="post" action="{{ route('loket.transactions.verify', $ticket) }}" >
                @csrf
<label class="consent-line"><input type="checkbox" name="action_consent" value="1" required> Saya memastikan pembayaran sudah diterima atau diperiksa.</label>
                <input type="hidden" name="decision" value="accept">
                <button type="submit" class="btn btn-primary">{{ $cash ? 'Catat pembayaran diterima' : 'Verifikasi pembayaran' }}</button>
            </form>
            @if($transfer)
                <details @if(old('decision') === 'reject') open @endif>
                    <summary>Tolak pembayaran</summary>
                    <form method="post" action="{{ route('loket.transactions.verify', $ticket) }}" class="stack mt-2">
                        @csrf
                        <label class="consent-line"><input type="checkbox" name="action_consent" value="1" required> Saya sudah memeriksa bukti pembayaran dan alasan penolakan.</label>
                        <input type="hidden" name="decision" value="reject">
                        <div><label class="form-label" for="reason">Alasan penolakan</label><textarea class="form-control" id="reason" name="note" rows="2" maxlength="500" required>{{ old('note') }}</textarea></div>
                        <div><button type="submit" class="btn btn-outline-danger">Kembalikan untuk perbaikan</button></div>
                    </form>
                </details>
            @endif
        @endif
        @if($role === 'loket' && $ticket->canIssue() && !$ticket->redeemed_at && $ticket->visit_date->isToday())
            <form method="post" action="{{ route('loket.transactions.redeem', $ticket) }}" >
                @csrf
                <label class="consent-line"><input type="checkbox" name="redeem_consent" value="1" required> Saya memastikan tiket ini benar-benar telah digunakan pengunjung.</label>
                <button class="btn btn-primary" type="submit">Tandai tiket digunakan</button>
            </form>
        @endif
        @if($ticket->refund)
            <p>Pengembalian dana <x-status :value="$ticket->refund->status" :label="\App\Support\Labels::REFUNDS[$ticket->refund->status]" /></p>
        @elseif($ticket->status === 'success' && !$ticket->visit_date->isToday() && !$ticket->redeemed_at)
            <p>Tiket hanya dapat digunakan pada tanggal kunjungan.</p>
        @endif
    </section>
</div>
@endsection
