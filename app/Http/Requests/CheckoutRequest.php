<?php

namespace App\Http\Requests;

use App\Models\Template;
use App\Services\AccessService;
use App\Services\PaymentMethodService;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'template_slug' => ['nullable', 'string', 'exists:templates,slug'],
            'package_slug' => ['nullable', 'string', 'exists:packages,slug'],
            'voucher' => ['nullable', 'string', 'max:50'],
            'method' => ['required', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $enabledMethods = app(PaymentMethodService::class)->enabledMethods();
                if (! in_array($this->input('method'), $enabledMethods, true)) {
                    $validator->errors()->add('method', 'Metode pembayaran ini sedang tidak tersedia.');
                }
                if ($this->filled('template_slug') === $this->filled('package_slug')) {
                    $validator->errors()->add('product', 'Pilih tepat satu produk untuk checkout.');
                }
                if ($this->filled('template_slug')) {
                    $template = Template::query()
                        ->where('slug', $this->input('template_slug'))
                        ->where('is_active', true)
                        ->first();
                    if ($template && (! $template->is_premium || (int) $template->price === 0)) {
                        $validator->errors()->add('template_slug', 'Template gratis tidak memerlukan checkout.');
                    } elseif ($template && app(AccessService::class)->canUseTemplate((int) $this->user()->id, $template)) {
                        $validator->errors()->add('template_slug', 'Anda sudah memiliki akses untuk menggunakan template ini.');
                    }
                }
            },
        ];
    }
}
