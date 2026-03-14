<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'midtrans_order_id',
        'snap_token',
        'payment_url',
        'method',
        'status',
        'amount',
        'paid_at',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'paid_at'      => 'datetime',
            'raw_response' => 'array',
        ];
    }

    // Relations
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
