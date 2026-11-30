<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Services\ContactService;
use App\Services\PublicCmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(PublicCmsService $cms): View
    {
        $settings = $cms->settings();
        $email = trim((string) ($settings['brand.contact_email'] ?? ''));
        $contactEmail = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
        $digits = preg_replace('/\D+/', '', (string) ($settings['brand.whatsapp'] ?? '')) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (preg_match('/^8\d{7,12}$/', $digits)) {
            $digits = '62'.$digits;
        }

        $whatsappNumber = preg_match('/^[1-9]\d{7,14}$/', $digits) ? $digits : null;

        return view('public.contact', [
            'contactEmail' => $contactEmail,
            'whatsappUrl' => $whatsappNumber ? 'https://wa.me/'.$whatsappNumber : null,
            'whatsappDisplay' => $whatsappNumber ? '+'.$whatsappNumber : null,
        ]);
    }

    public function store(ContactRequest $request, ContactService $service): RedirectResponse
    {
        $service->store($request->validated());

        return back()->with('success', 'Pesan Anda berhasil dikirim.');
    }
}
