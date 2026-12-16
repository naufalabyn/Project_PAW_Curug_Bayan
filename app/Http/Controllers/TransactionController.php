<?php

namespace App\Http\Controllers;

use App\Models\TicketOrder;
use App\Support\DemoCheckout;
use App\Support\Labels;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransactionController extends Controller
{
    /**
     * Membuat query transaksi berdasarkan halaman.
     */
    private function query(Request $request, string $page): Builder
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'date' => 'nullable|date_format:Y-m-d',
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'status' => [
                'nullable',
                Rule::in(array_keys(Labels::ORDERS)),
            ],
        ]);

        $query = TicketOrder::with([
            'user',
            'details',
            'payment',
        ])->latest('id');

        /*
         * Halaman penjualan manajer:
         * - Hanya transaksi berhasil.
         * - Tidak menampilkan transaksi QRIS Demo
         *   selama mode Demo sedang aktif.
         */
        if ($page === 'sales') {
            $query->where('status', 'success');

            if (DemoCheckout::enabled()) {
                $query->whereDoesntHave(
                    'payment',
                    fn ($payment) => $payment->where(
                        'method',
                        DemoCheckout::QRIS
                    )
                );
            }
        }

        /*
         * Halaman verifikasi loket:
         * - Pembayaran transfer yang menunggu verifikasi.
         * - Pembayaran tunai yang belum dibayar.
         */
        elseif ($page === 'verify') {
            $query->where(
                fn ($review) => $review
                    ->where('status', 'review')
                    ->orWhere(
                        fn ($cash) => $cash
                            ->where('status', 'unpaid')
                            ->whereHas(
                                'payment',
                                fn ($payment) => $payment->where(
                                    'method',
                                    'cash'
                                )
                            )
                    )
            );
        }

        return $query
            ->when(
                $data['q'] ?? null,
                fn ($builder, $search) => $builder->where(
                    fn ($match) => $match
                        ->where('code', 'like', "%{$search}%")
                        ->orWhereHas(
                            'user',
                            fn ($user) => $user->where(
                                'name',
                                'like',
                                "%{$search}%"
                            )
                        )
                )
            )
            ->when(
                $data['date'] ?? null,
                fn ($builder, $date) => $builder->whereDate(
                    'created_at',
                    $date
                )
            )
            ->when(
                $data['month'] ?? null,
                fn ($builder, $month) => $builder->whereMonth(
                    'created_at',
                    $month
                )
            )
            ->when(
                $data['year'] ?? null,
                fn ($builder, $year) => $builder->whereYear(
                    'created_at',
                    $year
                )
            )
            ->when(
                $data['status'] ?? null,
                fn ($builder, $status) => $builder->where(
                    'status',
                    $status
                )
            );
    }

    /**
     * Menampilkan daftar transaksi dan ringkasan penjualan.
     */
    public function listing(Request $request, string $page)
    {
        $query = $this->query($request, $page);

        $paid = (clone $query)
            ->reorder()
            ->where('status', 'success');

        return view('loket.transactions', [
            'orders' => $query
                ->paginate(15)
                ->withQueryString(),

            'page' => $page,

            'revenue' => (clone $paid)->sum('total'),

            'sold' => $paid->sum('quantity'),
        ]);
    }

    /**
     * Menampilkan detail transaksi.
     */
    public function detail(TicketOrder $ticket)
    {
        return view('loket.transaction', [
            'ticket' => $ticket->load([
                'user',
                'details',
                'payment',
                'refund',
            ]),
        ]);
    }

    /**
     * Mengunduh bukti pembayaran.
     */
    public function paymentProof(TicketOrder $ticket)
    {
        $path = $ticket->payment?->proof_path;

        abort_unless($path, 404);

        return Storage::disk('local')->download(
            $path,
            'Pembayaran-'.$ticket->code.'.'
                .pathinfo($path, PATHINFO_EXTENSION)
        );
    }

    /**
     * Memverifikasi pembayaran oleh petugas loket.
     */
    public function verify(Request $request, TicketOrder $ticket)
    {
        $data = $request->validate([
            'action_consent' => 'accepted',
            'decision' => 'required|in:accept,reject',
            'note' => 'required_if:decision,reject|nullable|string|max:500',
        ]);

        DB::transaction(function () use (
            $request,
            $ticket,
            $data
        ) {
            $order = TicketOrder::lockForUpdate()
                ->findOrFail($ticket->id);

            $payment = $order->payment;

            $transfer = $order->status === 'review'
                && $payment?->method === 'transfer'
                && $payment->proof_path;

            $cash = $order->status === 'unpaid'
                && $payment?->method === 'cash';

            abort_unless(
                $transfer || (
                    $cash
                    && $data['decision'] === 'accept'
                ),
                409
            );

            if ($data['decision'] === 'accept') {
                $payment->update([
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'note' => null,
                ]);

                $order->update([
                    'status' => 'success',
                ]);
            } else {
                $payment->update([
                    'note' => $data['note'],
                ]);

                $order->update([
                    'status' => 'unpaid',
                ]);
            }
        });

        return back()->with(
            'success',
            'Status pembayaran diperbarui.'
        );
    }

    /**
     * Membuka detail transaksi berdasarkan kode.
     */
    public function scan(string $code)
    {
        $ticket = TicketOrder::where('code', $code)
            ->firstOrFail();

        return redirect()->route(
            'loket.transactions.show',
            $ticket
        );
    }

    /**
     * Menandai tiket sudah digunakan.
     */
    public function redeem(Request $request, TicketOrder $ticket)
    {
        $request->validate([
            'redeem_consent' => 'accepted',
        ]);

        DB::transaction(function () use ($ticket) {
            $order = TicketOrder::lockForUpdate()
                ->findOrFail($ticket->id);

            abort_unless(
                $order->canIssue()
                && ! $order->redeemed_at
                && $order->visit_date->isToday(),
                409
            );

            $order->update([
                'redeemed_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Tiket ditandai sudah digunakan.'
        );
    }

    /**
     * Mengambil data transaksi untuk laporan.
     */
    private function rows(Request $request, string $page)
    {
        $query = $this->query($request, $page);

        abort_if(
            $query->count() > 5000,
            422,
            'Persempit filter laporan hingga maksimal 5.000 transaksi.'
        );

        return $query->get();
    }

    /**
     * Mengunduh laporan transaksi dalam bentuk PDF.
     */
    public function pdf(Request $request, string $page)
    {
        return Pdf::loadView(
            'reports.transactions',
            [
                'orders' => $this->rows($request, $page),
                'sales' => $page === 'sales',
            ]
        )
            ->setPaper('a4', 'landscape')
            ->download('laporan-curug-bayan.pdf');
    }

    /**
     * Mengunduh laporan transaksi dalam bentuk Excel.
     */
    public function excel(Request $request, string $page)
    {
        $orders = $this->rows($request, $page);

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();

        $sheet->fromArray([
            'Kode',
            'Pengunjung',
            'Dibuat',
            'Kunjungan',
            'Kategori',
            'Jumlah',
            'Total (Rp)',
            'Pembayaran',
            'Status',
        ]);

        $sheet->getStyle('A1:I1')
            ->getFont()
            ->setBold(true);

        $sheet->freezePane('A2');

        foreach ($orders as $index => $order) {
            $row = $index + 2;

            $values = [
                'A' => $order->code,
                'B' => $order->user->name,
                'C' => $order->created_at->format('Y-m-d'),
                'D' => $order->visit_date->format('Y-m-d'),
                'E' => $order->details
                    ->pluck('category_name')
                    ->implode(', '),
                'H' => Labels::PAYMENTS[$order->payment->method],
                'I' => Labels::ORDERS[$order->status],
            ];

            foreach ($values as $column => $value) {
                $sheet->setCellValueExplicit(
                    $column.$row,
                    $value,
                    DataType::TYPE_STRING
                );
            }

            $sheet->setCellValue(
                'F'.$row,
                $order->quantity
            );

            $sheet->setCellValue(
                'G'.$row,
                $order->total
            );
        }

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)
                ->setAutoSize(true);
        }

        return response()->streamDownload(
            function () use ($book) {
                (new Xlsx($book))->save('php://output');

                $book->disconnectWorksheets();
            },
            'laporan-curug-bayan.xlsx',
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }
}
