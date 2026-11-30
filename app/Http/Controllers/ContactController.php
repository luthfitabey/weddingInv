<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Services\ContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('public.contact');
    }

    public function store(ContactRequest $request, ContactService $service): RedirectResponse
    {
        $service->store($request->validated());

        return back()->with('success', 'Pesan Anda berhasil dikirim.');
    }
}
