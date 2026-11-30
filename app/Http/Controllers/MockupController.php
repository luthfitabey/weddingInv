<?php

namespace App\Http\Controllers;

use App\Support\MockupData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MockupController extends Controller
{
    public function index(): View
    {
        return view('mockup.index', [
            'groups' => MockupData::mockupPages(),
        ]);
    }

    public function placeholder(Request $request, string $view, array $data = []): View
    {
        return view('mockup.placeholder', array_merge([
            'title' => str($view)->headline()->toString(),
            'viewName' => $view,
        ], $data));
    }

    public function routePlaceholder(string $title): View
    {
        return view('mockup.placeholder', [
            'title' => str($title)->headline()->toString(),
            'viewName' => $title,
        ]);
    }

    public function invitation(string $template): View
    {
        abort_unless(in_array($template, array_column(MockupData::templates(), 'slug'), true), 404);

        if (! view()->exists('templates.'.$template.'.index')) {
            return view('mockup.placeholder', [
                'title' => str($template)->headline().' - Template Undangan',
                'viewName' => 'template undangan',
            ]);
        }

        return view('templates.'.$template.'.index', [
            'invitation' => MockupData::invitation(),
        ]);
    }
}
