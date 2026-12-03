<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['booking_id', 'order_id', 'gross_amount', 'method', 'status', 'snap_token', 'payload', 'paid_at'];

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'payload' => 'array', 'paid_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
