<?php

namespace App\Http\Requests;

use App\Models\Template;
use App\Services\DynamicTemplateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasAnyRole(['admin', 'super-admin'])
            && $user->can('templates.manage');
    }

    public function rules(): array
    {
        $template = $this->route('template');
        $isDynamic = $this->input('source_type', $template instanceof Template ? $template->source_type : 'registry') === 'dynamic';
        $needsSourceFile = $isDynamic
            && (! ($template instanceof Template)
                || $template->source_type !== 'dynamic'
                || ! $template->currentVersion()->exists());

        return [
            'category_id' => ['nullable', 'integer', 'exists:template_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('templates', 'slug')->ignore($this->route('template'))],
            'source_type' => ['required', Rule::in(['registry', 'dynamic'])],
            'registry_key' => [
                Rule::requiredIf(! $isDynamic),
                'nullable',
                'string',
                'max:150',
                Rule::in(array_keys(config('invitation_templates', []))),
            ],
            'event_type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'usage_quota' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_premium' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_popular' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'publication_status' => ['required', Rule::in(['draft', 'published', 'inactive'])],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'preview' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'source_blade' => [
                $needsSourceFile ? 'required' : 'nullable',
                'file',
                'max:512',
                function (string $attribute, mixed $file, \Closure $fail): void {
                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    if (! str_ends_with(strtolower($file->getClientOriginalName()), '.blade.php')) {
                        $fail('Source template harus memiliki ekstensi .blade.php.');

                        return;
                    }
                    if (! in_array($file->getMimeType(), ['text/plain', 'text/html', 'text/x-php', 'application/x-php', 'application/x-httpd-php'], true)) {
                        $fail('Tipe MIME source template harus berupa file teks.');

                        return;
                    }

                    $source = $file->get();
                    if (! is_string($source)) {
                        $fail('Source template tidak dapat dibaca.');

                        return;
                    }

                    try {
                        app(DynamicTemplateService::class)->inspectSource($source);
                    } catch (ValidationException $exception) {
                        $fail($exception->errors()['source_blade'][0] ?? 'Source template tidak valid.');
                    }
                },
            ],
            'components' => ['sometimes', 'array'],
            'components.*' => ['array'],
            'components.*.label' => ['sometimes', 'required', 'string', 'max:150'],
            'components.*.order' => ['sometimes', 'required', 'integer', 'min:0', 'max:10000'],
            'components.*.required' => ['sometimes', 'boolean'],
            'components.*.editable' => ['sometimes', 'boolean'],
            'components.*.active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $template = $this->route('template');
        $sourceType = $this->input('source_type', $template instanceof Template ? $template->source_type : 'registry');
        $defaultStatus = $sourceType === 'dynamic' && ! ($template instanceof Template)
            ? 'draft'
            : ($this->boolean('is_active', $template instanceof Template ? $template->is_active : true) ? 'published' : 'inactive');

        $this->merge([
            'source_type' => $sourceType,
            'publication_status' => $this->input('publication_status', $defaultStatus),
            'is_premium' => $this->boolean('is_premium'),
            'is_featured' => $this->boolean('is_featured'),
            'is_popular' => $this->boolean('is_popular'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
