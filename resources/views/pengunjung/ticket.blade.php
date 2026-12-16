@extends('layouts.dashboard')
@section('title', 'Detail Tiket')
@section('content')

<x-heading title="Detail tiket">
    <a href="{{ route('pengunjung.tickets') }}" class="btn btn-outline-primary">
        Kembali ke tiket saya
    </a>
</x-heading>

<div class="split-grid">

    {{-- RINCIAN PEMESANAN --}}
    <section class="surface stack">

        <h2>Rincian pemesanan</h2>

        <x-order-details :ticket="$ticket" />

        @if($ticket->status === 'unpaid')

            {{-- PEMBAYARAN QRIS DEMO --}}
            @if(
                $ticket->payment &&
                $ticket->payment->method === \App\Support\DemoCheckout::QRIS
            )

                @if(\App\Support\DemoCheckout::enabled())

                    <div class="alert alert-info">
                        <strong>Mode QRIS Demo</strong>

                        <p class="mb-0">
                            Ini merupakan simulasi pembayaran untuk
                            pengujian sistem. Tidak ada uang yang
                            benar-benar ditransfer.
                        </p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('pengunjung.tickets.qris-demo', $ticket) }}"
                        class="stack"
                    >
                        @csrf

                        <label class="consent-line">
                            <input
                                type="checkbox"
                                name="qris_consent"
                                value="1"
                                required
                            >

                            Saya menyetujui penyelesaian pembayaran
                            dalam mode simulasi.
                        </label>

                        <button type="submit" class="btn btn-primary">
                            Simulasikan pembayaran
                        </button>
                    </form>

                @else

                    <div class="alert alert-warning">
                        Fitur QRIS Demo sedang tidak tersedia.
                        Silakan hubungi pengelola.
                    </div>

                @endif

            {{-- PEMBAYARAN TRANSFER --}}
            @elseif(
                $ticket->payment &&
                $ticket->payment->method === 'transfer'
            )

                @if($ticket->payment->note)
                    <div class="alert alert-warning">
                        Catatan petugas:
                        {{ $ticket->payment->note }}
                    </div>
                @endif

                <p class="preline">
                    {{ $ticket->payment->instructions ?: $settings->bank_details ?: 'Rincian rekening belum tersedia. Hubungi pengelola sebelum transfer.' }}
                </p>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{ route('pengunjung.tickets.proof', $ticket) }}"
                    class="stack"
                >
                    @csrf

                    <div>
                        <label class="form-label" for="reference">
                            Nomor referensi transfer
                        </label>

                        <input
                            class="form-control"
                            id="reference"
                            name="reference"
                            maxlength="100"
                            value="{{ old('reference') }}"
                            required
                        >
                    </div>

                    <div>
                        <label class="form-label" for="proof">
                            Bukti transfer (JPG, PNG, atau PDF, maks. 5 MB)
                        </label>

                        <input
                            class="form-control"
                            id="proof"
                            name="proof"
                            type="file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            required
                        >
                    </div>

                    <div>
                        <button class="btn btn-primary" type="submit">
                            Kirim bukti transfer
                        </button>
                    </div>
                </form>

            {{-- PEMBAYARAN TUNAI --}}
            @else

                <p>
                    Tunjukkan kode booking kepada petugas dan
                    selesaikan pembayaran di loket.
                </p>

            @endif

            {{-- PEMBATALAN TIKET --}}
            <div class="divider"></div>

            <form
                method="POST"
                action="{{ route('pengunjung.tickets.cancel', $ticket) }}"
                class="stack"
            >
                @csrf

                <label class="consent-line">
                    <input
                        type="checkbox"
                        name="cancel_consent"
                        value="1"
                        required
                    >

                    Saya yakin ingin membatalkan pesanan tiket ini.
                </label>

                <button
                    type="submit"
                    class="btn btn-outline-danger"
                >
                    Setujui pembatalan tiket
                </button>
            </form>

        @endif

    </section>

    {{-- QR TIKET --}}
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

        <div>
            <x-status
                :value="$ticketState"
                :label="$ticketLabel"
            />
        </div>

        @if($qr)

            @if($ticket->isDemoPayment())
                <div class="alert alert-info">
                    <strong>Tiket simulasi</strong>

                    <p class="mb-0">
                        QR ini ditampilkan untuk keperluan demonstrasi
                        pembayaran QRIS.
                    </p>
                </div>
            @elseif(!$ticket->canIssue())
                <div class="alert alert-info">
                    QR pembayaran ditampilkan untuk proses simulasi.
                </div>
            @endif

            <img
                class="ticket-qr"
                width="200"
                height="200"
                src="{{ $qr }}"
                alt="Kode QR tiket {{ $ticket->code }}"
            >

            <p>
                {{ $ticket->redeemed_at
                    ? 'Tiket telah digunakan.'
                    : ($ticket->canIssue()
                        ? 'Tunjukkan kode QR ini kepada petugas saat tiba.'
                        : 'Selesaikan simulasi pembayaran terlebih dahulu untuk menerbitkan tiket.')
                }}
            </p>

            {{-- PDF HANYA SETELAH TIKET DITERBITKAN --}}
            @if($ticket->canIssue())

                <a
                    class="btn btn-primary"
                    href="{{ route('pengunjung.tickets.pdf', $ticket) }}"
                >
                    <span class="icon-symbol" aria-hidden="true">↓</span>
                    Unduh tiket PDF
                </a>

            @endif

        @else

            <p>
                {{ $ticket->refund && $ticket->refund->status !== 'rejected'
                    ? 'QR ditahan selama proses pengembalian dana atau setelah dana dikembalikan.'
                    : ($ticket->status === 'cancelled'
                        ? 'Pesanan ini telah dibatalkan.'
                        : 'Tiket diterbitkan setelah pembayaran diverifikasi.')
                }}
            </p>

        @endif

    </aside>

</div>

{{-- PENGEMBALIAN DANA --}}
@if($ticket->refund)

    <section class="surface stack mt-4">

        <h2>Pengembalian dana</h2>

        <div>
            <x-status
                :value="$ticket->refund->status"
                :label="\App\Support\Labels::REFUNDS[$ticket->refund->status]"
            />
        </div>

        <p>
            {{ \App\Support\Labels::REFUND_METHODS[$ticket->refund->method] }}
            ·
            {{ $ticket->refund->reason }}
        </p>

        @if($ticket->refund->manager_note)
            <p>
                Catatan pengelola:
                {{ $ticket->refund->manager_note }}
            </p>
        @endif

        @if($ticket->refund->proof)

            <p>
                Nomor referensi
                {{ $ticket->refund->proof->reference }}
                ·
                {{ \App\Support\Labels::rupiah($ticket->refund->proof->amount) }}
            </p>

            <div>
                <a
                    class="btn btn-outline-primary"
                    href="{{ route('refund.proof', $ticket->refund) }}"
                >
                    Unduh bukti pengembalian
                </a>
            </div>

        @endif

    </section>

@elseif($ticket->canRequestRefund())

    <section class="surface mt-4">

        <details @if(old('reason')) open @endif>

            <summary>
                Ajukan pengembalian dana
            </summary>

            <form
                method="POST"
                action="{{ route('pengunjung.tickets.refund', $ticket) }}"
                class="stack mt-3"
            >
                @csrf

                <div>
                    <label class="form-label" for="reason">
                        Alasan pengembalian
                    </label>

                    <textarea
                        class="form-control"
                        id="reason"
                        name="reason"
                        rows="3"
                        minlength="10"
                        maxlength="1500"
                        required
                    >{{ old('reason') }}</textarea>
                </div>

                <div>
                    <label class="form-label" for="refund-method">
                        Metode pengembalian
                    </label>

                    <select
                        class="form-select"
                        id="refund-method"
                        name="method"
                    >
                        @foreach(\App\Support\Labels::REFUND_METHODS as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(old('method', 'cash') === $value)
                            >
                                {{ $label }}
                            </option>

                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="destination">
                        Rekening tujuan (wajib untuk transfer)
                    </label>

                    <input
                        class="form-control"
                        id="destination"
                        name="destination"
                        value="{{ old('destination') }}"
                        maxlength="250"
                        placeholder="Bank, nomor rekening, dan nama pemilik"
                    >
                </div>

                <label class="consent-line">
                    <input
                        type="checkbox"
                        name="refund_consent"
                        value="1"
                        required
                    >

                    Saya memahami bahwa pengajuan ini akan
                    menonaktifkan QR tiket sementara selama
                    proses pemeriksaan.
                </label>

                <div>
                    <button type="submit" class="btn btn-primary">
                        Kirim pengajuan
                    </button>
                </div>

            </form>

        </details>

    </section>

@endif

@endsection
