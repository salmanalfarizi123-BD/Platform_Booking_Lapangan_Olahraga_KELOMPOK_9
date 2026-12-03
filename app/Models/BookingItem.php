<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    protected $fillable = ['booking_id', 'court_id', 'slot_start', 'slot_end', 'price', 'active_slot'];

    protected function casts(): array
    {
        return ['slot_start' => 'datetime', 'slot_end' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
