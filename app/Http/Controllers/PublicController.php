<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Template;
use App\Models\UserPackageSubscription;
use App\Services\AccessService;
use App\Services\DynamicTemplateRenderer;
use App\Services\DynamicTemplateService;
use App\Services\PublicCmsService;
use App\Services\TemplateVisualConfigurationService;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(private readonly PublicCmsService $cms) {}

    public function home(): View
    {
        $data = $this->cms->home();

        return view('public.home-managed', $data);
    }

    public function catalog(): View
    {
        $templates = $this->cms->catalog(request()->only(['search', 'category', 'price', 'event_type', 'sort']));

        return view('public.catalog', [
            'templates' => $templates,
            'categories' => $this->cms->categories(),
        ]);
    }

    public function template(string $slug, AccessService $access): View
    {
        $template = $this->cms->template($slug);
        abort_if($template === null, 404);

        $similar = Template::query()
            ->with('category')
            ->where('is_active', true)
            ->where('id', '!=', $template->id)
            ->when($template->category_id, fn ($query) => $query->where('category_id', $template->category_id))
            ->limit(4)
            ->get();

        return view('public.template-detail', [
            'template' => $template,
            'similar' => $similar,
            'packages' => $this->cms->packages(),
            'hasTemplateAccess' => auth()->check() && $access->hasTemplateAccess((int) auth()->id(), $template),
            'canUseTemplate' => auth()->check() && $access->canUseTemplate((int) auth()->id(), $template),
        ]);
    }

    public function templatePreview(
        string $slug,
        DynamicTemplateService $dynamicTemplates,
        DynamicTemplateRenderer $renderer,
        TemplateVisualConfigurationService $visualConfigurations
    ): View {
        $template = Template::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('source_type', 'dynamic')
            ->with('currentVersion')
            ->firstOrFail();
        $version = $template->currentVersion;
        abort_unless($version, 404);

        return $renderer->render(
            $version,
            [
                'title' => $template->name,
                'description' => $template->short_description,
                'theme' => $visualConfigurations->defaultValues($visualConfigurations->configurationForTemplate($template)),
                'visual_config' => $visualConfigurations->configurationForTemplate($template),
            ],
            $dynamicTemplates->defaultValues($version->components),
            0
        );
    }

    public function pricing(): View
    {
        $activeSubscription = auth()->check()
            ? UserPackageSubscription::query()->active()->with('package')
                ->with('order.items')
                ->where('user_id', auth()->id())->latest('started_at')->first()
            : null;

        return view('public.pricing', [
            'packages' => $this->cms->packages(),
            'faqs' => $this->cms->faqs(),
            'activeSubscription' => $activeSubscription,
        ]);
    }

    public function portfolio(): View
    {
        return view('public.portfolio', ['portfolios' => $this->cms->portfolios()]);
    }

    public function faq(): View
    {
        return view('public.faq', ['faqs' => $this->cms->faqs()]);
    }

    public function page(string $slug): View
    {
        $legalSlug = in_array($slug, ['terms', 'privacy'], true);
        $page = $this->cms->page($slug, $legalSlug);
        abort_if($page === null && ! $legalSlug, 404);

        $legalTitles = [
            'terms' => 'Syarat dan Ketentuan',
            'privacy' => 'Kebijakan Privasi',
        ];
        $isPublished = (bool) $page?->is_published
            && ! ($legalSlug && trim((string) $page?->content) === Page::LEGAL_DRAFT_PLACEHOLDER);

        return view('public.page', [
            'page' => $page,
            'isPublished' => $isPublished,
            'isPreview' => false,
            'legalTitle' => $legalTitles[$slug] ?? null,
        ]);
    }
}
