@props(['orders'])
@if($orders->isEmpty())
    <x-empty message="Tidak ada transaksi untuk ditampilkan." icon="receipt-text" />
@else
    <div class="table-responsive" tabindex="0" aria-label="Tabel transaksi">
    <table class="table">
        <thead><tr><th scope="col">Kode transaksi</th><th scope="col">Pengunjung</th><th scope="col">Tgl. kunjungan</th><th scope="col">Kategori</th><th scope="col">Jumlah</th><th scope="col">Total</th><th scope="col">Pembayaran</th><th scope="col">Status</th></tr></thead>
        <tbody>@foreach($orders as $order)
            <tr><td><a href="{{ route(auth()->user()->role . '.transactions.show', $order) }}" class="text-link">{{ $order->code }}</a></td>
            <td>{{ $order->user->name }}</td><td>{{ $order->visit_date->format('d/m/Y') }}</td><td>{{ $order->details->pluck('category_name')->implode(', ') }}</td><td>{{ $order->quantity }}</td><td>{{ \App\Support\Labels::rupiah($order->total) }}</td><td>{{ \App\Support\Labels::PAYMENTS[$order->payment->method] }}</td><td><x-status :value="$order->status" :label="\App\Support\Labels::ORDERS[$order->status]" /></td></tr>
        @endforeach</tbody>
    </table></div>
@endif