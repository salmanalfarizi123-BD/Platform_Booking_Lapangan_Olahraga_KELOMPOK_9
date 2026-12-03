<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hours' => ['required', 'array', 'min:1', 'max:'.config('booking.max_hours')],
            'hours.*' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):00$/'],
            'voucher' => ['nullable', 'string', 'max:40'],
            'payment_option' => ['required', 'in:full,dp'],
        ];
    }

    public function attributes(): array
    {
        return ['court_id' => 'lapangan', 'date' => 'tanggal', 'hours' => 'jam', 'voucher' => 'voucher'];
    }
}
