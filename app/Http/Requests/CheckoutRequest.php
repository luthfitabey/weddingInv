<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'template_slug' => ['required', 'string', 'exists:templates,slug'],
            'voucher' => ['nullable', 'string', 'max:50'],
            'method' => ['required', Rule::in(['qris', 'va', 'ewallet', 'manual'])],
        ];
    }
}
