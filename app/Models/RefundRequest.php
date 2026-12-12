<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RefundRequest extends Model
{
    protected $fillable = ['ticket_order_id', 'reason', 'method', 'destination', 'status', 'manager_note'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(TicketOrder::class, 'ticket_order_id');
    }

    public function proof(): HasOne
    {
        return $this->hasOne(RefundProof::class);
    }
}
