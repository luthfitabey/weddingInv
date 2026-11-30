<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvitationSettingsController extends Controller
{
    public function update(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $attributes = $request->validate([
            'rsvp_enabled' => ['required', 'boolean'],
            'rsvp_maybe_enabled' => ['required', 'boolean'],
            'wishes_enabled' => ['required', 'boolean'],
        ]);
        if (! $request->boolean('rsvp_enabled')) {
            $attributes['rsvp_maybe_enabled'] = false;
        }

        $invitation->forceFill($attributes)->save();

        return back()->with('success', 'Pengaturan RSVP dan ucapan berhasil disimpan.');
    }
}
