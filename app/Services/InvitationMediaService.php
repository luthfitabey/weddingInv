<?php

namespace App\Services;

use App\Models\GiftAccount;
use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\InvitationGallery;
use App\Models\InvitationMusic;
use App\Models\InvitationStory;
use App\Models\MusicTrack;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class InvitationMediaService
{
    public function pathsForTab(Invitation $invitation, string $tab): array
    {
        $paths = match ($tab) {
            'cerita-perjalanan' => $invitation->stories()->pluck('image_path')->all(),
            'galeri-foto' => $invitation->galleries()->pluck('path')->all(),
            'musik' => $invitation->music()->pluck('path')->all(),
            'amplop-digital', 'daftar-rekening' => $invitation->giftAccounts()->pluck('qris_path')->all(),
            default => [],
        };
        $content = $invitation->contents()->where('tab', $tab)->value('data');

        return array_values(array_unique([
            ...array_filter($paths, 'is_string'),
            ...$this->findMediaPaths($content, $invitation->id),
        ]));
    }

    public function deleteUnused(Invitation $invitation, array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (! is_string($path) || ! $this->isInvitationMediaPath($path, $invitation->id) || $this->isReferenced($path)) {
                continue;
            }

            if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
                Log::warning('Unused invitation media could not be deleted.', ['path' => $path]);
            }
        }
    }

    private function findMediaPaths(mixed $value, int $invitationId): array
    {
        if (is_string($value)) {
            return $this->isInvitationMediaPath($value, $invitationId) ? [$value] : [];
        }
        if (! is_array($value)) {
            return [];
        }

        $paths = [];
        foreach ($value as $item) {
            array_push($paths, ...$this->findMediaPaths($item, $invitationId));
        }

        return $paths;
    }

    private function isInvitationMediaPath(string $path, int $invitationId): bool
    {
        return str_starts_with($path, 'invitations/'.$invitationId.'/media/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }

    private function isReferenced(string $path): bool
    {
        if (InvitationGallery::query()->where('path', $path)->exists()
            || InvitationStory::query()->where('image_path', $path)->exists()
            || InvitationMusic::query()->where('path', $path)->exists()
            || GiftAccount::query()->where('qris_path', $path)->exists()
            || MusicTrack::query()->where('audio_path', $path)->exists()) {
            return true;
        }

        $filename = basename($path);
        foreach (InvitationContent::query()
            ->where('data', 'like', '%'.$filename.'%')
            ->cursor() as $content) {
            if ($this->findPath($content->data, $path)) {
                return true;
            }
        }

        return false;
    }

    private function findPath(mixed $value, string $path): bool
    {
        if (is_string($value)) {
            return $value === $path;
        }
        if (! is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if ($this->findPath($item, $path)) {
                return true;
            }
        }

        return false;
    }
}
