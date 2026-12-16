@extends('layouts.dashboard')
@section('title', 'Detail Tiket')
@section('content')
<x-heading title="Detail tiket">
    <a href="{{ route('pengunjung.tickets') }}" class="btn btn-outline-primary">Kembali ke tiket saya</a>
</x-heading>
<div class="split-grid">
    <section class="surface stack">
        <h2>Rincian pemesanan</h2>
        <x-order-details :ticket="$ticket" />
        @if($ticket->status === 'unpaid')
            @if($ticket->payment->method === 'transfer')
                @if($ticket->payment->note)<div class="alert alert-warning">Catatan petugas: {{ $ticket->payment->note }}</div>@endif
                <p class="preline">{{ $ticket->payment->instructions ?: $settings->bank_details ?: 'Rincian rekening belum tersedia. Hubungi pengelola sebelum transfer.' }}</p>
                <form method="post" enctype="multipart/form-data" action="{{ route('pengunjung.tickets.proof', $ticket) }}" class="stack">
                    @csrf
                    <div><label class="form-label" for="reference">Nomor referensi transfer</label><input class="form-control" id="reference" name="reference" maxlength="100" value="{{ old('reference') }}" required></div>
                    <div><label class="form-label" for="proof">Bukti transfer (JPG, PNG, atau PDF, maks. 5 MB)</label><input class="form-control" id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required></div>
                    <div><button class="btn btn-primary" type="submit">Kirim bukti transfer</button></div>
                </form>
            @elseif($ticket->isDemoPayment())
                @if($demoPaymentQr)
                    <section class="demo-payment stack" aria-labelledby="demo-payment-title">
                        <h3 id="demo-payment-title">Pembayaran QRIS Demo</h3>
                        <p>Pindai dengan kamera untuk melihat isi kode contoh, lalu klik tombol di bawah untuk menyelesaikan simulasi.</p>
                        <img class="ticket-qr" width="200" height="200" src="{{ $demoPaymentQr }}" alt="Kode QR pembayaran simulasi untuk {{ $ticket->code }}">
                        <strong>Nominal simulasi {{ \App\Support\Labels::rupiah($ticket->total) }}</strong>
                        <form method="post" action="{{ route('pengunjung.tickets.qris-demo', $ticket) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Simulasikan pembayaran</button>
                        </form>
                    </section>
                @else
                    <p>Pembayaran QRIS Demo sedang dinonaktifkan.</p>
                @endif
            @else
                <p>Tunjukkan kode booking kepada petugas dan selesaikan pembayaran di loket.</p>
            @endif
            <form method="post" action="{{ route('pengunjung.tickets.cancel', $ticket) }}" data-confirm="Batalkan pesanan tiket ini?">@csrf<button type="submit" class="btn btn-outline-danger">Batalkan pesanan</button></form>
        @endif
    </section>
    <aside class="surface stack order-summary">
        <h2>QR tiket</h2>
        @php
            [$ticketState, $ticketLabel] = match (true) {
                (bool) $ticket->redeemed_at => ['success', 'Sudah digunakan'],
                $ticket->status === 'cancelled' => ['cancelled', 'Tidak berlaku'],
                $ticket->canIssue() => ['success', 'Diterbitkan'],
                $ticket->refund && $ticket->refund->status !== 'rejected' => ['pending', 'Ditahan'],
                default => ['unpaid', 'Belum diterbitkan'],
            };
        @endphp
        <div><x-status :value="$ticketState" :label="$ticketLabel" /></div>
        @if($qr)
            @if($ticket->isDemoPayment())<p>Tiket simulasi untuk demonstrasi.</p>@endif
            <img class="ticket-qr" width="200" height="200" src="{{ $qr }}" alt="Kode QR tiket {{ $ticket->code }}">
            <p>{{ $ticket->redeemed_at ? 'Tiket telah digunakan.' : 'Tunjukkan kode QR ini kepada petugas saat tiba.' }}</p>
            <a class="btn btn-primary" href="{{ route('pengunjung.tickets.pdf', $ticket) }}"><i data-lucide="download" aria-hidden="true"></i> Unduh tiket PDF</a>
        @else
            <p>{{ $ticket->refund && $ticket->refund->status !== 'rejected' ? 'QR ditahan selama proses pengembalian dana atau setelah dana dikembalikan.' : ($ticket->status === 'cancelled' ? 'Pesanan ini telah dibatalkan.' : 'Tiket diterbitkan setelah pembayaran diverifikasi.') }}</p>
        @endif
    </aside>
</div>
@if($ticket->refund)
    <section class="surface stack mt-4">
        <h2>Pengembalian dana</h2>
        <div><x-status :value="$ticket->refund->status" :label="\App\Support\Labels::REFUNDS[$ticket->refund->status]" /></div>
        <p>{{ \App\Support\Labels::REFUND_METHODS[$ticket->refund->method] }} · {{ $ticket->refund->reason }}</p>
        @if($ticket->refund->manager_note)<p>Catatan pengelola: {{ $ticket->refund->manager_note }}</p>@endif
        @if($ticket->refund->proof)
            <p>Nomor referensi {{ $ticket->refund->proof->reference }} · {{ \App\Support\Labels::rupiah($ticket->refund->proof->amount) }}</p>
            <div><a class="btn btn-outline-primary" href="{{ route('refund.proof', $ticket->refund) }}">Unduh bukti pengembalian</a></div>
        @endif
    </section>
@elseif($ticket->canRequestRefund())
    <section class="surface mt-4">
        <details @if(old('reason')) open @endif>
            <summary>Ajukan pengembalian dana</summary>
            <form method="post" action="{{ route('pengunjung.tickets.refund', $ticket) }}" class="stack mt-3" data-confirm="Kirim pengajuan dan nonaktifkan QR sementara?" data-refund-request>
                @csrf
                <div><label class="form-label" for="reason">Alasan pengembalian</label><textarea class="form-control" id="reason" name="reason" rows="3" minlength="10" maxlength="1500" required>{{ old('reason') }}</textarea></div>
                <div><label class="form-label" for="refund-method">Metode pengembalian</label><select class="form-select" id="refund-method" name="method">@foreach(\App\Support\Labels::REFUND_METHODS as $value => $label)<option value="{{ $value }}" @selected(old('method', 'cash') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div data-refund-bank><label class="form-label" for="destination">Rekening tujuan (wajib untuk transfer)</label><input class="form-control" id="destination" name="destination" value="{{ old('destination') }}" maxlength="250" placeholder="Bank, nomor rekening, dan nama pemilik"></div>
                <div><button type="submit" class="btn btn-primary">Kirim pengajuan</button></div>
            </form>
        </details>
    </section>
@endif
@endsection
