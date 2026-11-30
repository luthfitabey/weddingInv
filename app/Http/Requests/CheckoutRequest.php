<?php

namespace App\Http\Requests;

use App\Models\Setting;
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

    public function after(): array
    {
        return [
            function ($validator): void {
                $configured = Setting::query()->where('key', 'payment.enabled_methods')->value('value');
                if ($configured === null) {
                    return;
                }

                $methods = json_decode($configured, true);
                if (! is_array($methods) || ! in_array($this->input('method'), $methods, true)) {
                    $validator->errors()->add('method', 'Metode pembayaran ini sedang tidak tersedia.');
                }
            },
        ];
    }
}
