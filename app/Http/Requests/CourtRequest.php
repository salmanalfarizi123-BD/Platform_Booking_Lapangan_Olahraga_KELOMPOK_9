<?php

namespace App\Http\Requests;

use App\Enums\Sport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'sport' => ['required', Rule::enum(Sport::class)],
            'surface' => ['nullable', 'string', 'max:60'],
            'price_regular' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'price_weekend' => ['nullable', 'integer', 'min:1000', 'max:10000000'],
            'price_prime' => ['nullable', 'integer', 'min:1000', 'max:10000000'],
            'prime_start' => ['nullable', 'required_with:price_prime', 'date_format:H:i'],
            'prime_end' => ['nullable', 'required_with:price_prime', 'date_format:H:i', 'after:prime_start'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
