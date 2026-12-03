<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'code', 'user_id', 'venue_id', 'court_id', 'customer_name', 'customer_phone', 'play_date',
        'starts_at', 'ends_at', 'hours', 'subtotal', 'discount', 'total', 'platform_fee', 'voucher_id',
        'payment_option', 'payment_method', 'amount_due_now', 'paid_amount', 'status', 'is_manual', 'notes',
        'expires_at', 'paid_at', 'checked_in_at', 'cancelled_at', 'cancel_reason', 'rescheduled_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'play_date' => 'date',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_manual' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class)->withTrashed();
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class)->withTrashed();
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function getBalanceDueAttribute(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function getCustomerLabelAttribute(): string
    {
        return $this->user?->name ?? $this->customer_name ?? 'Tamu';
    }

    /** Jam tersisa sebelum main (negatif jika sudah lewat). */
    public function hoursUntilStart(): float
    {
        return (float) now()->diffInHours($this->starts_at, false);
    }

    public function refundPercent(): int
    {
        $hours = $this->hoursUntilStart();
        foreach (config('booking.refund_tiers') as [$minHours, $percent]) {
            if ($hours >= $minHours) {
                return $percent;
            }
        }

        return 0;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [BookingStatus::PendingPayment, BookingStatus::Paid], true)
            && $this->starts_at->isFuture();
    }

    public function canBeRescheduled(): bool
    {
        return $this->status === BookingStatus::Paid
            && $this->rescheduled_count < 1
            && $this->hoursUntilStart() >= config('booking.min_reschedule_hours');
    }

    public function canBeReviewed(): bool
    {
        return $this->user_id !== null
            && in_array($this->status, [BookingStatus::CheckedIn, BookingStatus::Completed], true)
            && ! $this->review;
    }
}
