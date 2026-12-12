<?php

namespace App\Http\Controllers;

use App\Models\RefundRequest;
use App\Models\TicketOrder;
use App\Support\Labels;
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

    public function request(Request $request, TicketOrder $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'reason' => 'required|string|min:10|max:1500',
            'method' => ['required', Rule::in(array_keys(Labels::REFUND_METHODS))],
            'destination' => 'required_if:method,transfer|exclude_unless:method,transfer|nullable|string|max:250',
        ]);
        DB::transaction(function () use ($ticket, $data) {
            $locked = TicketOrder::lockForUpdate()->findOrFail($ticket->id);
            abort_unless($locked->status === 'success' && ! $locked->redeemed_at && ! $locked->refund, 409);
            $locked->refund()->create($data + ['status' => 'pending']);
        });

        return back()->with('success', 'Pengajuan pengembalian dana diterima.');
    }

    public function index(Request $request)
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(Labels::REFUNDS))]])['status'] ?? null;

        return view('manajer.refunds', [
            'refunds' => RefundRequest::with(['order.user', 'proof'])->when($status, fn ($query) => $query->where('status', $status))->latest('id')->paginate(12)->withQueryString(),
            'transitions' => self::TRANSITIONS,
        ]);
    }

    public function update(Request $request, RefundRequest $refund)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Labels::REFUNDS))],
            'manager_note' => 'required_if:status,rejected|nullable|string|max:500',
            'reference' => 'required_if:status,completed|nullable|string|max:100',
            'proof' => 'required_if:status,completed|nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);
        $path = $data['status'] === 'completed' ? $request->file('proof')->store('refund-proofs', 'local') : null;
        abort_if($data['status'] === 'completed' && ! $path, 500);
        try {
            DB::transaction(function () use ($request, $refund, $data, $path) {
                $order = TicketOrder::lockForUpdate()->findOrFail($refund->ticket_order_id);
                $current = RefundRequest::lockForUpdate()->findOrFail($refund->id);
                abort_unless(in_array($data['status'], self::TRANSITIONS[$current->status] ?? [], true), 409);
                if ($data['status'] === 'completed') {
                    $current->proof()->create([
                        'user_id' => $request->user()->id, 'reference' => $data['reference'],
                        'path' => $path, 'amount' => $order->total,
                    ]);
                    $order->update(['status' => 'cancelled']);
                }

                $current->update(['status' => $data['status'], 'manager_note' => $data['manager_note'] ?? $current->manager_note]);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return back()->with('success', 'Status pengembalian dana diperbarui.');
    }

    public function download(Request $request, RefundRequest $refund)
    {
        abort_unless($request->user()->role === 'manajer' || $refund->order->user_id === $request->user()->id, 404);
        abort_unless($refund->status === 'completed' && $refund->proof?->path, 404);

        return Storage::disk('local')->download($refund->proof->path, 'Bukti-'.$refund->order->code.'.'.pathinfo($refund->proof->path, PATHINFO_EXTENSION));
    }
}
