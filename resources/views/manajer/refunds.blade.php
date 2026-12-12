@extends('layouts.dashboard')
@section('title', 'Pengembalian Dana')
@section('content')
<x-heading title="Pengembalian dana" description="Tinjau pengajuan dan unggah bukti setelah dana dikembalikan kepada pengunjung." />
<section class="surface stack">
    <form class="filter-grid" method="get" action="{{ route('manajer.refunds') }}">
        <x-field name="status" label="Status pengajuan" type="select" :options="['' => 'Semua status'] + \App\Support\Labels::REFUNDS" :value="request('status')" />
        <div class="actions"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-text" href="{{ route('manajer.refunds') }}">Reset</a></div>
    </form>
    @forelse($refunds as $refund)
        <article class="thread">
            <div class="section-line">
                <div><h2><a class="text-link" href="{{ route('manajer.transactions.show', $refund->order) }}">{{ $refund->order->code }}</a></h2>
                <p>{{ $refund->order->user->name }} · {{ \App\Support\Labels::rupiah($refund->order->total) }}</p></div>
                <x-status :value="$refund->status" :label="\App\Support\Labels::REFUNDS[$refund->status]" />
            </div>
            <dl class="detail-list">
                <div><dt>Alasan</dt><dd>{{ $refund->reason }}</dd></div>
                <div><dt>Metode pengembalian</dt><dd>{{ \App\Support\Labels::REFUND_METHODS[$refund->method] }}</dd></div>
                @if($refund->destination)<div><dt>Rekening tujuan</dt><dd>{{ $refund->destination }}</dd></div>@endif
                @if($refund->manager_note)<div><dt>Catatan pengelola</dt><dd>{{ $refund->manager_note }}</dd></div>@endif
            </dl>
            @if($refund->proof)
                <div class="mt-3"><a class="btn btn-outline-primary" href="{{ route('refund.proof', $refund) }}">Unduh bukti {{ $refund->proof->reference }}</a></div>
            @endif
            @if(isset($transitions[$refund->status]))
                <details class="mt-3">
                    <summary>Proses pengajuan</summary>
                    <form class="stack mt-3" enctype="multipart/form-data" method="post" action="{{ route('manajer.refunds.update', $refund) }}" data-confirm="Simpan perubahan status pengembalian dana?">
                        @csrf @method('PATCH')
                        <x-field name="status" label="Status berikutnya" :id="'status-'.$refund->id" type="select" :options="array_intersect_key(\App\Support\Labels::REFUNDS, array_flip($transitions[$refund->status]))" :use-old="false" />
                        <x-field name="manager_note" label="Catatan (wajib jika ditolak)" :id="'note-'.$refund->id" type="textarea" rows="2" maxlength="500" :use-old="false" />
                        @if($refund->status === 'processing')
                            <x-field name="reference" label="Nomor referensi pengembalian" :id="'reference-'.$refund->id" maxlength="100" required />
                            <x-field name="proof" label="Bukti pengembalian (JPG, PNG, atau PDF, maks. 5 MB)" :id="'proof-'.$refund->id" type="file" accept=".jpg,.jpeg,.png,.pdf" required />
                        @endif
                        <div><button class="btn btn-primary" type="submit">Simpan status</button></div>
                    </form>
                </details>
            @endif
        </article>
    @empty
        <x-empty message="Tidak ada pengajuan pada filter ini." icon="rotate-ccw" />
    @endforelse
    {{ $refunds->links() }}
</section>
@endsection
