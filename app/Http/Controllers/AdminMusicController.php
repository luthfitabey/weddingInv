<?php

namespace App\Http\Controllers;

use App\Http\Requests\MusicTrackRequest;
use App\Models\MusicTrack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminMusicController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'edit' => ['nullable', 'integer'],
        ]);
        $query = MusicTrack::query();

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(fn ($builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhere('artist', 'like', "%{$search}%"));
        }
        if (filled($filters['category'] ?? null)) {
            $query->where('category', $filters['category']);
        }
        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true);
        } elseif (($filters['status'] ?? null) === 'inactive') {
            $query->where('is_active', false);
        }

        return view('admin.music.index', [
            'tracks' => $query->withCount('invitationMusics')->orderBy('sort_order')->orderBy('title')->paginate(20)->withQueryString(),
            'categories' => MusicTrack::query()->select('category')->distinct()->orderBy('category')->pluck('category'),
            'editing' => isset($filters['edit']) ? MusicTrack::query()->findOrFail($filters['edit']) : null,
            'filters' => $filters,
        ]);
    }

    public function store(MusicTrackRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['audio_path'] = $request->file('audio')->store('music/library', 'public');
        $attributes['cover_path'] = $request->file('cover')?->store('music/covers', 'public');
        unset($attributes['audio'], $attributes['cover']);

        $track = MusicTrack::query()->create($attributes);

        return redirect()->route('admin.music.index')->with('success', "Musik {$track->title} berhasil ditambahkan.");
    }

    public function update(MusicTrackRequest $request, MusicTrack $track): RedirectResponse
    {
        $attributes = $request->validated();
        $oldAudioPath = $track->audio_path;
        $oldCoverPath = $track->cover_path;
        if ($request->hasFile('audio')) {
            $attributes['audio_path'] = $request->file('audio')->store('music/library', 'public');
        }
        if ($request->hasFile('cover')) {
            $attributes['cover_path'] = $request->file('cover')->store('music/covers', 'public');
        }
        unset($attributes['audio'], $attributes['cover']);

        $track->update($attributes);

        if ($request->hasFile('audio') && ! $track->invitationMusics()->exists()) {
            Storage::disk('public')->delete($oldAudioPath);
        }
        if ($request->hasFile('cover') && $oldCoverPath) {
            Storage::disk('public')->delete($oldCoverPath);
        }

        return redirect()->route('admin.music.index', ['edit' => $track->id])->with('success', 'Musik berhasil diperbarui.');
    }

    public function destroy(MusicTrack $track): RedirectResponse
    {
        $paths = DB::transaction(function () use ($track): array {
            $lockedTrack = MusicTrack::query()->whereKey($track->id)->lockForUpdate()->firstOrFail();
            if ($lockedTrack->invitationMusics()->exists()) {
                throw ValidationException::withMessages([
                    'track' => 'Musik ini masih digunakan pada undangan. Nonaktifkan musik untuk menyembunyikannya dari pilihan baru.',
                ]);
            }

            $paths = array_filter([$lockedTrack->audio_path, $lockedTrack->cover_path]);
            $lockedTrack->delete();

            return $paths;
        });
        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.music.index')->with('success', 'Musik berhasil dihapus.');
    }
}
