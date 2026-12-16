@props(['ticket'])
<dl class="detail-list">
    <div><dt>Kode booking</dt><dd>{{ $ticket->code }}</dd></div>
    <div><dt>Nama pengunjung</dt><dd>{{ $ticket->user->name }}</dd></div>
    <div><dt>Tanggal kunjungan</dt><dd>{{ $ticket->visit_date->format('d/m/Y') }}</dd></div>
    <div><dt>Kategori dan jumlah</dt><dd>@foreach($ticket->details as $item){{ $item->category_name }} × {{ $item->quantity }}@if(!$loop->last)<br>@endif @endforeach</dd></div>
    <div><dt>Pembayaran</dt><dd>{{ $ticket->payment->method === \App\Support\DemoCheckout::QRIS ? 'QRIS' : \App\Support\Labels::PAYMENTS[$ticket->payment->method] }}</dd></div>
    <div><dt>Total</dt><dd>{{ \App\Support\Labels::rupiah($ticket->total) }}</dd></div>
    <div><dt>Status transaksi</dt><dd><x-status :value="$ticket->status" :label="\App\Support\Labels::ORDERS[$ticket->status]" /></dd></div>
    @if($ticket->payment->verified_at)<div><dt>{{ $ticket->isDemoPayment() ? 'Pembayaran selesai' : 'Diverifikasi' }}</dt><dd>{{ $ticket->payment->verified_at->format('d/m/Y H:i') }} WIB</dd></div>@endif
    @if($ticket->redeemed_at)<div><dt>Tiket digunakan</dt><dd>{{ $ticket->redeemed_at->format('d/m/Y H:i') }} WIB</dd></div>@endif
</dl>
