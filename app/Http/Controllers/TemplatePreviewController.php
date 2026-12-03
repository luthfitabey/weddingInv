<?php

namespace App\Http\Controllers;

use App\Models\Template;
use App\Services\InvitationRenderer;
use App\Services\TemplateVisualConfigurationService;
use Database\Factories\InvitationPreviewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TemplatePreviewController extends Controller
{
    public function __construct(private readonly InvitationRenderer $renderer) {}

    public function publicPreview(
        Request $request,
        string $slug,
        TemplateVisualConfigurationService $visualConfigurations
    ): View {
        $invitation = InvitationPreviewFactory::make($slug, $request->query('to'));
        $template = Template::query()
            ->where('registry_key', $slug)
            ->where('source_type', 'registry')
            ->where('is_active', true)
            ->first();
        $visualSchema = $template
            ? $visualConfigurations->configurationForTemplate($template)
            : $visualConfigurations->configurationForRegistry($slug);
        $invitation['theme'] = $visualConfigurations->defaultValues($visualSchema);
        $invitation['visual_config'] = $visualSchema;

        return $this->renderer->render($slug, $invitation);
    }
}
