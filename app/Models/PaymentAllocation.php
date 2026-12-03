<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAllocation extends Model
{
    protected $fillable = [
        'payment_id',
        'bill_id',
        'nominal'
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }
    public function payment(): BelongsTo
    {
        return $this->belongsTo(TransaksiPembayaran::class, 'payment_id');
    }
}
