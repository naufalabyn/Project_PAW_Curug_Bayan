<?php

namespace App\Models;

use App\Support\DemoCheckout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TicketOrder extends Model
{
    protected $fillable = ['code', 'checkout_key', 'user_id', 'visit_date', 'status', 'quantity', 'total', 'redeemed_at'];

    protected function casts(): array
    {
        return ['visit_date' => 'date', 'redeemed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(TicketOrderDetail::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(RefundRequest::class);
    }

    public function scopeRealPayments(Builder $query): Builder
    {
        return $query->whereHas('payment', function ($payment) {
        $payment->where('method', '!=', DemoCheckout::QRIS);
        });
    }

    public function isDemoPayment(): bool
    {
        return $this->payment?->method === DemoCheckout::QRIS;
    }

    public function canIssue(): bool
    {
        return $this->status === 'success'
            && (! $this->isDemoPayment() || DemoCheckout::enabled())
            && (! $this->refund || $this->refund->status === 'rejected');
    }

    public function canRequestRefund(): bool
    {
        return $this->status === 'success' && ! $this->isDemoPayment() && ! $this->redeemed_at && ! $this->refund;
    }
}
