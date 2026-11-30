<?php

namespace App\Http\Controllers;

use App\Services\InvitationRenderer;
use Database\Factories\InvitationPreviewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TemplatePreviewController extends Controller
{
    public function __construct(private readonly InvitationRenderer $renderer) {}

    public function publicPreview(Request $request, string $slug): View
    {
        $invitation = InvitationPreviewFactory::make($slug, $request->query('to'));

        return $this->renderer->render($slug, $invitation);
    }
}
