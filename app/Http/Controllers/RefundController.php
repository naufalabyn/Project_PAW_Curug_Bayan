<?php

namespace App\Http\Controllers;

use App\Models\RefundRequest;
use App\Models\TicketOrder;
use App\Support\DemoCheckout;
use App\Support\Labels;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class RefundController extends Controller
{
    public const TRANSITIONS = [
        'pending' => ['approved', 'rejected'],
        'approved' => ['processing'],
        'processing' => ['completed'],
    ];

    /**
     * Pengunjung mengajukan pengembalian dana.
     */
    public function request(Request $request, TicketOrder $ticket)
    {
        // Pastikan tiket merupakan milik pengunjung yang login.
        abort_unless(
            $ticket->user_id === $request->user()->id,
            404
        );

        // Tiket QRIS Demo tidak dapat diajukan pengembalian dana.
        // Pemeriksaan dilakukan sebelum validasi agar menghasilkan 409.
        abort_if(
            DemoCheckout::enabled()
            && $ticket->payment?->method === DemoCheckout::QRIS,
            409
        );

        // Validasi data pengajuan refund.
        $data = $request->validate([
            'refund_consent' => 'accepted',
            'reason' => 'required|string|min:10|max:1500',
            'method' => [
                'required',
                Rule::in(array_keys(Labels::REFUND_METHODS)),
            ],
            'destination' => [
                'required_if:method,transfer',
                'exclude_unless:method,transfer',
                'nullable',
                'string',
                'max:250',
            ],
        ]);

        // Proses pengajuan dengan penguncian data tiket.
        DB::transaction(function () use ($ticket, $data) {
            $locked = TicketOrder::lockForUpdate()
                ->findOrFail($ticket->id);

            // Periksa kembali status QRIS Demo.
            abort_if(
                DemoCheckout::enabled()
                && $locked->payment?->method === DemoCheckout::QRIS,
                409
            );

            // Pastikan tiket memenuhi syarat pengajuan refund.
            abort_unless(
                $locked->status === 'success'
                && ! $locked->redeemed_at
                && ! $locked->refund,
                409
            );

            // Simpan pengajuan refund.
            $locked->refund()->create(
                $data + [
                    'status' => 'pending',
                ]
            );
        });

        return back()->with(
            'success',
            'Pengajuan pengembalian dana diterima.'
        );
    }

    /**
     * Menampilkan daftar pengajuan pengembalian dana.
     */
    public function index(Request $request)
    {
        $status = $request->validate([
            'status' => [
                'nullable',
                Rule::in(array_keys(Labels::REFUNDS)),
            ],
        ])['status'] ?? null;

        return view('manajer.refunds', [
            'refunds' => RefundRequest::with([
                'order.user',
                'proof',
            ])
                ->when(
                    $status,
                    fn ($query) => $query->where(
                        'status',
                        $status
                    )
                )
                ->latest('id')
                ->paginate(12)
                ->withQueryString(),

            'transitions' => self::TRANSITIONS,
        ]);
    }

    /**
     * Memperbarui status pengembalian dana oleh manajer.
     */
    public function update(Request $request, RefundRequest $refund)
    {
        // Validasi status tujuan.
        $status = $request->validate([
            'status' => [
                'required',
                Rule::in(array_keys(Labels::REFUNDS)),
            ],
        ])['status'];

        $path = null;

        try {
            DB::transaction(function () use (
                $request,
                $refund,
                $status,
                &$path
            ) {
                // Mengunci data tiket.
                $order = TicketOrder::lockForUpdate()
                    ->findOrFail($refund->ticket_order_id);

                // Mengunci data refund.
                $current = RefundRequest::lockForUpdate()
                    ->findOrFail($refund->id);

                // Memastikan transisi status diperbolehkan.
                abort_unless(
                    in_array(
                        $status,
                        self::TRANSITIONS[$current->status] ?? [],
                        true
                    ),
                    409
                );

                // Validasi data tambahan sesuai status tujuan.
                $data = $request->validate([
                    'manager_note' => [
                        'required_if:status,rejected',
                        'nullable',
                        'string',
                        'max:500',
                    ],
                    'reference' => [
                        'required_if:status,completed',
                        'nullable',
                        'string',
                        'max:100',
                    ],
                    'proof' => [
                        'required_if:status,completed',
                        'nullable',
                        'file',
                        'mimes:jpg,jpeg,png,pdf',
                        'max:5120',
                    ],
                ]);

                // Jika pengembalian dana selesai.
                if ($status === 'completed') {
                    $path = $request->file('proof')
                        ->store('refund-proofs', 'local');

                    abort_if(! $path, 500);

                    // Simpan bukti pengembalian dana.
                    $current->proof()->create([
                        'user_id' => $request->user()->id,
                        'reference' => $data['reference'],
                        'path' => $path,
                        'amount' => $order->total,
                    ]);

                    // Batalkan tiket setelah refund selesai.
                    $order->update([
                        'status' => 'cancelled',
                    ]);
                }

                // Simpan perubahan status refund.
                $current->update([
                    'status' => $status,
                    'manager_note' => $data['manager_note']
                        ?? $current->manager_note,
                ]);
            });
        } catch (Throwable $exception) {
            // Hapus file jika transaksi database gagal.
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return back()->with(
            'success',
            'Status pengembalian dana diperbarui.'
        );
    }

    /**
     * Mengunduh bukti pengembalian dana.
     */
    public function download(Request $request, RefundRequest $refund)
    {
        // Hanya manajer atau pemilik tiket yang dapat mengunduh.
        abort_unless(
            $request->user()->role === 'manajer'
            || $refund->order->user_id === $request->user()->id,
            404
        );

        // Pastikan refund sudah selesai dan memiliki bukti.
        abort_unless(
            $refund->status === 'completed'
            && $refund->proof?->path,
            404
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download(
            $refund->proof->path,
            'Bukti-' . $refund->order->code . '.'
                . pathinfo($refund->proof->path, PATHINFO_EXTENSION)
        );
    }
}
