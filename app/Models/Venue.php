<?php

namespace App\Models;

use App\Enums\VenueStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Venue extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'owner_id', 'name', 'slug', 'description', 'address', 'city', 'latitude', 'longitude',
        'phone', 'open_time', 'close_time', 'cover_image', 'status', 'rejection_note',
        'source', 'external_id', 'sports_hint',
    ];

    protected function casts(): array
    {
        return ['status' => VenueStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(function (Venue $venue) {
            if (! $venue->slug) {
                $base = Str::slug($venue->name);
                $slug = $base;
                $i = 2;
                while (static::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $venue->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', VenueStatus::Approved->value);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VenuePhoto::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites');
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    public function getOpenLabelAttribute(): string
    {
        return substr($this->open_time, 0, 5).' – '.(substr($this->close_time, 0, 5) === '00:00' ? '24:00' : substr($this->close_time, 0, 5));
    }

    /** Venue hasil impor direktori yang belum punya lapangan/harga terdaftar. */
    public function isListingOnly(): bool
    {
        return $this->source !== null && $this->courts->isEmpty();
    }

    /** Daftar olahraga yang tersedia di venue (unik). */
    public function sports(): array
    {
        $fromCourts = $this->courts->pluck('sport')->unique()->values()->all();

        return $fromCourts ?: array_values(array_filter(explode(',', (string) $this->sports_hint)));
    }
}
