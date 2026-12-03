<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'aq_payments';

    protected $fillable = [
        'order_id',
        'provider',
        'provider_reference',
        'method',
        'amount',
        'fee_merchant',
        'fee_customer',
        'total_fee',
        'amount_received',
        'status',
        'raw_payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'raw_payload' => 'array',
            'paid_at' => 'datetime',
            'amount' => 'integer',
            'fee_merchant' => 'integer',
            'fee_customer' => 'integer',
            'total_fee' => 'integer',
            'amount_received' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
