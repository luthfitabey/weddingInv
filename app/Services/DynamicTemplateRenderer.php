<?php

namespace App\Services;

use App\Models\TemplateVersion;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DynamicTemplateRenderer
{
    public function __construct(private readonly DynamicTemplateService $templates) {}

    public function render(TemplateVersion $version, array $invitation, array $fields, int $invitationId): View
    {
        if (! Storage::disk('local')->exists($version->source_path)) {
            abort(500, 'Source versi template tidak ditemukan.');
        }

        $source = Storage::disk('local')->get($version->source_path);
        $markup = $this->templates->renderMarkup($source, $version->components, $fields, $invitationId);

        return view('templates.dynamic', [
            'title' => $invitation['title'] ?? 'Undangan Digital',
            'description' => $invitation['description'] ?? null,
            'renderedMarkup' => $markup,
            'previewMode' => (bool) ($invitation['preview_mode'] ?? false),
        ]);
    }
}
