<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('mockup.user.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'whatsapp' => ['required', 'string', 'max:30', 'regex:/^(?=.*\d)[0-9+\s().-]+$/'],
        ]);

        $emailChanged = $user->email !== $attributes['email'];
        $user->fill($attributes);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')
                ->with('status', 'Email diperbarui. Verifikasi ulang telah dikirim ke alamat baru.');
        }

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $oldPath = $user->profile_photo_path;
        $path = $request->file('photo')->store('profile-photos', 'public');

        if ($path === false) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        $user->forceFill(['profile_photo_path' => $path])->save();

        if ($oldPath && Str::startsWith($oldPath, 'profile-photos/')) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->forceFill(['password' => $attributes['password']])->save();

        return back()->with('status', 'Kata sandi berhasil diubah.');
    }
}
