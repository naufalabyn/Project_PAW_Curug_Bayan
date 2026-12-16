<?php

namespace App\Http\Controllers;

use App\Models\TicketCategory;
use App\Models\TicketOrder;
use App\Models\WebsiteSetting;
use App\Support\BookingCode;
use App\Support\DemoCheckout;
use App\Support\TicketQr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TicketController extends Controller
{
    /**
     * Memastikan tiket hanya dapat diakses oleh pemiliknya.
     */
    private function authorizeOwner(Request $request, TicketOrder $ticket): void
    {
        abort_unless(
            (int) $ticket->user_id === (int) $request->user()->id,
            404
        );
    }

    /**
     * Menampilkan daftar tiket milik pengunjung.
     */
    public function index(Request $request)
    {
        return view('pengunjung.tickets', [
            'orders' => $request->user()
                ->ticketOrders()
                ->with(['details', 'payment', 'refund'])
                ->latest('id')
                ->paginate(12),
        ]);
    }

    /**
     * Menampilkan halaman pembelian tiket.
     */
    public function create()
    {
        return view('pengunjung.book', [
            'categories' => TicketCategory::where('active', true)
                ->orderBy('name')
                ->get(),

            'settings' => WebsiteSetting::current(),

            'checkoutKey' => (string) Str::uuid(),

            // Status Demo Checkout dikirim ke halaman Blade.
            'demoEnabled' => DemoCheckout::enabled(),
        ]);
    }

    /**
     * Menyimpan pesanan tiket.
     */
    public function store(Request $request)
    {
        $settings = WebsiteSetting::current();

        if ($settings->operating_status === 'closed') {
            throw ValidationException::withMessages([
                'visit_date' => 'Pemesanan ditutup sementara oleh pengelola.',
            ]);
        }

        // Metode pembayaran yang tersedia secara default.
        $allowedMethods = ['cash'];

        // Transfer hanya tersedia jika informasi rekening sudah diatur.
        if ($settings->bank_details) {
            $allowedMethods[] = 'transfer';
        }

        // QRIS Demo hanya boleh digunakan saat Demo Checkout aktif.
        if (DemoCheckout::enabled()) {
            $allowedMethods[] = DemoCheckout::QRIS;
        }

        $data = $request->validate([
            'visit_date' => 'required|date_format:Y-m-d|after_or_equal:today',

            'category' => 'required|integer',

            'quantity' => 'required|integer|min:1|max:50',

            'checkout_key' => 'required|uuid',

            'method' => [
                'required',
                Rule::in($allowedMethods),
            ],
        ]);

        $order = DB::transaction(function () use (
            $request,
            $data,
            $settings
        ) {
            $request->user()
                ->newQuery()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Mencegah pesanan ganda akibat pengiriman formulir berulang.
            $existing = $request->user()
                ->ticketOrders()
                ->where('checkout_key', $data['checkout_key'])
                ->first();

            if ($existing) {
                return $existing;
            }

            $category = TicketCategory::whereKey($data['category'])
                ->where('active', true)
                ->lockForUpdate()
                ->first();

            if (! $category) {
                throw ValidationException::withMessages([
                    'category' => 'Kategori tiket tidak tersedia.',
                ]);
            }

            $total = $category->price * $data['quantity'];

            $order = $request->user()->ticketOrders()->create([
                'code' => BookingCode::make('CB'),
                'visit_date' => $data['visit_date'],
                'checkout_key' => $data['checkout_key'],
                'status' => 'unpaid',
                'quantity' => $data['quantity'],
                'total' => $total,
            ]);

            $order->details()->create([
                'ticket_category_id' => $category->id,
                'category_name' => $category->name,
                'quantity' => $data['quantity'],
                'unit_price' => $category->price,
            ]);

            $order->payment()->create([
                'method' => $data['method'],
                'amount' => $total,
                'instructions' => $data['method'] === 'transfer'
                    ? $settings->bank_details
                    : null,
            ]);

            return $order;
        });

        return redirect()
            ->route('pengunjung.tickets.show', $order)
            ->with('success', 'Pesanan tiket dibuat.');
    }

    /**
     * Menyelesaikan simulasi pembayaran QRIS Demo.
     */
    public function completeDemoPayment(
        Request $request,
        TicketOrder $ticket
    ) {
        // Endpoint tidak dapat digunakan jika Demo Checkout dinonaktifkan.
        abort_unless(DemoCheckout::enabled(), 404);

        $this->authorizeOwner($request, $ticket);

        abort_unless(
            $ticket->payment?->method === DemoCheckout::QRIS,
            404
        );

        // Jika sudah berhasil, jangan memproses pembayaran ulang.
        if ($ticket->status === 'success') {
            return redirect()
                ->route('pengunjung.tickets.show', $ticket);
        }

        $request->validate([
            'qris_consent' => 'accepted',
        ]);

        DB::transaction(function () use ($ticket) {
            $order = TicketOrder::whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = $order->payment()
                ->lockForUpdate()
                ->first();

            abort_unless(
                $payment?->method === DemoCheckout::QRIS,
                404
            );

            if ($order->status === 'success') {
                return;
            }

            abort_unless($order->status === 'unpaid', 409);

            abort_if($order->redeemed_at, 409);

            $order->update([
                'status' => 'success',
            ]);
        });

        return redirect()
            ->route('pengunjung.tickets.show', $ticket)
            ->with(
                'success',
                'Pembayaran QRIS Demo berhasil disimulasikan.'
            );
    }

    /**
     * Menampilkan detail tiket dan QR.
     */
    public function show(Request $request, TicketOrder $ticket)
    {
        $this->authorizeOwner($request, $ticket);

        $ticket->load([
            'details',
            'user',
            'payment',
            'refund.proof',
        ]);

        // QR dapat ditampilkan untuk simulasi QRIS yang masih unpaid.
        $isDemoQris = DemoCheckout::enabled()
            && $ticket->status === 'unpaid'
            && $ticket->payment?->method === DemoCheckout::QRIS;

        $qr = ($ticket->canIssue() || $isDemoQris)
            ? TicketQr::image($ticket)
            : null;

        return view('pengunjung.ticket', [
            'ticket' => $ticket,
            'qr' => $qr,
            'settings' => WebsiteSetting::current(),
        ]);
    }

    /**
     * Mengunduh tiket dalam bentuk PDF.
     */
    public function pdf(Request $request, TicketOrder $ticket)
    {
        $this->authorizeOwner($request, $ticket);

        $ticket->load([
            'details',
            'user',
            'payment',
            'refund',
        ]);

        abort_unless($ticket->canIssue(), 403);

        return Pdf::loadView('reports.ticket', [
            'ticket' => $ticket,
            'qr' => TicketQr::image($ticket),
        ])->download($ticket->code . '.pdf');
    }

    /**
     * Mengunggah bukti pembayaran transfer.
     */
    public function proof(Request $request, TicketOrder $ticket)
    {
        $this->authorizeOwner($request, $ticket);

        abort_unless(
            $ticket->payment?->method === 'transfer',
            403
        );

        $data = $request->validate([
            'proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',

            'reference' => 'required|string|max:100',
        ]);

        $path = $request->file('proof')
            ->store('payment-proofs', 'local');

        abort_unless($path, 500);

        try {
            $previous = DB::transaction(function () use (
                $ticket,
                $data,
                $path
            ) {
                $order = TicketOrder::lockForUpdate()
                    ->findOrFail($ticket->id);

                abort_unless($order->status === 'unpaid', 409);

                $payment = $order->payment;

                $previousPath = $payment->proof_path;

                $payment->update([
                    'proof_path' => $path,
                    'reference' => $data['reference'],
                    'note' => null,
                ]);

                $order->update([
                    'status' => 'review',
                ]);

                return $previousPath;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with(
            'success',
            'Bukti pembayaran dikirim ke petugas loket.'
        );
    }

    /**
     * Membatalkan pesanan tiket yang belum dibayar.
     */
    public function cancel(Request $request, TicketOrder $ticket)
    {
        $request->validate([
            'cancel_consent' => 'accepted',
        ]);

        $this->authorizeOwner($request, $ticket);

        $updated = $ticket->newQuery()
            ->whereKey($ticket->id)
            ->where('status', 'unpaid')
            ->update([
                'status' => 'cancelled',
            ]);

        abort_unless($updated, 409);

        return back()->with(
            'success',
            'Pesanan dibatalkan.'
        );
    }
}
