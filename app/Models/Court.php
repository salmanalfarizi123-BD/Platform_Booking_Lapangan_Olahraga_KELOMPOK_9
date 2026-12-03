<?php

namespace App\Models;

use App\Enums\Sport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Court extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'venue_id', 'name', 'sport', 'surface', 'price_regular', 'price_weekend',
        'price_prime', 'prime_start', 'prime_end', 'is_active',
    ];

    protected static function booted(): void
    {
        static::saving(function (Court $court) {
            if (! $court->price_prime) {
                $court->price_prime = $court->prime_start = $court->prime_end = null;
            }
            if (! $court->price_weekend) {
                $court->price_weekend = null;
            }
        });
    }

    protected function casts(): array
    {
        return ['sport' => Sport::class, 'is_active' => 'boolean'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function blockedSlots(): HasMany
    {
        return $this->hasMany(BlockedSlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
