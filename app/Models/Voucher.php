<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code', 'description', 'type', 'value', 'max_discount', 'min_amount',
        'quota', 'used', 'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function getLabelAttribute(): string
    {
        return $this->type === 'percent' ? $this->value.'%' : rupiah($this->value);
    }
}
