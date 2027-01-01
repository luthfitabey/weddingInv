<?php

namespace App\Support;

use App\Models\Invitation;
use App\Services\AccessService;
use App\Services\TemplateVisualConfigurationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Guided Builder progress evaluator (Phase 3.4 — audit §14).
 *
 * Server-authoritative: task completion is always recomputed from stored
 * invitation data on each render. Nothing is persisted, no column is added and
 * the JavaScript layer never decides completion on its own.
 *
 * Scope and sources of truth (audit §14.2):
 * - invitation_contents rows (`data` payload per tab);
 * - invitation_events, invitation_stories, invitation_galleries,
 *   invitation_musics, gift_accounts rows;
 * - invitation columns (title, slug, event_type, guest_name);
 * - template_versions.components for dynamic templates;
 * - visual theme values compared with the configuration defaults;
 * - real file existence on the `public` disk for uploaded media;
 * - the owner's active gallery quota (via AccessService, `null` = unlimited).
 *
 * Relations are read from the model when already loaded (the editor controller
 * eager-loads all of them); the only extra query this evaluator may issue is
 * the active-subscription lookup for the gallery quota, and it only runs for
 * the static variant.
 */
class GuidedBuilderProgress
{
    /** Placeholder written by `UserInvitationController@create` for guest_name. */
    public const PLACEHOLDER_GUEST_NAME = 'Nama Tamu';

    /** Audio extensions accepted by the uploader/library validation. */
    private const AUDIO_EXTENSIONS = ['mp3', 'mpga', 'ogg', 'oga', 'wav', 'wave'];

    /** Canonical slug pattern, identical to InvitationTabRequest:38. */
    private const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** Hosts accepted by InvitationTabRequest:337-340. */
    private const YOUTUBE_HOSTS = [
        'youtu.be', 'www.youtu.be', 'youtube.com', 'www.youtube.com',
        'm.youtube.com', 'music.youtube.com',
    ];

    /**
     * Attach server-evaluated completion state to a manifest (additive).
     *
     * Adds, per task: `completed` (bool). Adds at the top level: `progress`
     * (summary of the required/recommended tasks) and `contentReady`.
     */
    public static function apply(Invitation $invitation, array $manifest, ?array $visualConfiguration = null): array
    {
        $tasks = is_array($manifest['tasks'] ?? null) ? $manifest['tasks'] : [];
        $completed = self::completedMap($invitation, $tasks, $visualConfiguration);

        foreach ($tasks as $index => $task) {
            $tasks[$index]['completed'] = $completed[$task['id']] ?? false;
        }

        $manifest['tasks'] = $tasks;
        $manifest['progress'] = self::summarize($tasks);
        $manifest['contentReady'] = self::contentReady($invitation, $completed);

        return $manifest;
    }

    /**
     * Evaluate the given task definitions against stored invitation data.
     *
     * @param  array<int, array<string, mixed>>  $tasks  manifest task records
     * @return array<string, bool> task id => completed
     */
    public static function completedMap(Invitation $invitation, array $tasks, ?array $visualConfiguration = null): array
    {
        $ids = array_values(array_filter(array_map(
            static fn (array $task): string => (string) ($task['id'] ?? ''),
            $tasks
        )));

        $context = self::context($invitation, $visualConfiguration, in_array('4.3', $ids, true));

        $completed = [];
        foreach ($ids as $id) {
            $completed[$id] = self::isCompleted($id, $context);
        }

        return $completed;
    }

    /**
     * Progress summary over the required + recommended tasks (audit §14.3).
     *
     * Optional tasks never contribute to the percentage. A zero denominator
     * yields 100% (documented fallback; it cannot happen with the current task
     * lists because both variants define required tasks).
     *
     * @param  array<int, array<string, mixed>>  $tasks
     * @return array<string, int>
     */
    public static function summarize(array $tasks): array
    {
        $required = 0;
        $requiredCompleted = 0;
        $recommended = 0;
        $recommendedCompleted = 0;

        foreach ($tasks as $task) {
            $level = $task['status'] ?? null;
            $done = ($task['completed'] ?? false) === true;

            if ($level === GuidedBuilderManifest::TASK_REQUIRED) {
                $required++;
                $requiredCompleted += $done ? 1 : 0;
            } elseif ($level === GuidedBuilderManifest::TASK_RECOMMENDED) {
                $recommended++;
                $recommendedCompleted += $done ? 1 : 0;
            }
        }

        $total = $required + $recommended;
        $completed = $requiredCompleted + $recommendedCompleted;

        return [
            'required' => $required,
            'requiredCompleted' => $requiredCompleted,
            'recommended' => $recommended,
            'recommendedCompleted' => $recommendedCompleted,
            'completed' => $completed,
            'total' => $total,
            'percent' => $total === 0 ? 100 : (int) round($completed / $total * 100),
        ];
    }

    /**
     * Content readiness: only the required tasks define it (audit §14.3).
     *
     * It never means "published" or "allowed to publish" — authorization,
     * template entitlement and `validatePublishContent()` stay authoritative.
     *
     * @param  array<string, bool>  $completed
     */
    public static function contentReady(Invitation $invitation, array $completed): bool
    {
        $requiredIds = GuidedBuilderManifest::isDynamic($invitation) ? ['B.1'] : ['2.1', '3.1'];

        foreach ($requiredIds as $id) {
            if (($completed[$id] ?? false) !== true) {
                return false;
            }
        }

        return true;
    }

    /** Collect the stored data every rule reads, without writing anything. */
    private static function context(Invitation $invitation, ?array $visualConfiguration, bool $withGalleryQuota): array
    {
        $version = $invitation->relationLoaded('templateVersion')
            ? $invitation->templateVersion
            : $invitation->templateVersion()->first();

        return [
            'invitation' => $invitation,
            'contents' => [
                'pengaturan-tampilan' => self::contentData($invitation, 'pengaturan-tampilan'),
                'profil-pasangan-pengundang' => self::contentData($invitation, 'profil-pasangan-pengundang'),
                'foto-utama' => self::contentData($invitation, 'foto-utama'),
                'quote' => self::contentData($invitation, 'quote'),
                'detail-acara' => self::contentData($invitation, 'detail-acara'),
                'lokasi' => self::contentData($invitation, 'lokasi'),
                'musik' => self::contentData($invitation, 'musik'),
                'rsvp' => self::contentData($invitation, 'rsvp'),
                'ucapan' => self::contentData($invitation, 'ucapan'),
                'amplop-digital' => self::contentData($invitation, 'amplop-digital'),
                'streaming' => self::contentData($invitation, 'streaming'),
                'seo-url' => self::contentData($invitation, 'seo-url'),
                'custom-fields' => self::contentData($invitation, 'custom-fields'),
            ],
            'events' => self::related($invitation, 'events'),
            'stories' => self::related($invitation, 'stories'),
            'galleries' => self::related($invitation, 'galleries'),
            'music' => self::related($invitation, 'music'),
            'giftAccounts' => self::related($invitation, 'giftAccounts'),
            'components' => is_array($version?->components) ? $version->components : [],
            'visualConfiguration' => $visualConfiguration,
            'galleryQuota' => $withGalleryQuota ? app(AccessService::class)->activeGalleryQuota($invitation) : null,
        ];
    }

    /** Stored `data` payload of one tab (empty array when never saved). */
    private static function contentData(Invitation $invitation, string $tab): array
    {
        $content = $invitation->relationLoaded('contents')
            ? $invitation->contents->firstWhere('tab', $tab)
            : $invitation->contents()->where('tab', $tab)->first();

        $data = $content?->data;

        return is_array($data) ? $data : [];
    }

    /** Loaded relation, or a single query when the caller did not eager-load it. */
    private static function related(Invitation $invitation, string $relation): Collection
    {
        $value = $invitation->relationLoaded($relation)
            ? $invitation->{$relation}
            : $invitation->{$relation}()->get();

        return $value instanceof Collection ? $value : collect($value);
    }

    /** Single dispatch point: task id => rule (audit §14.2 matrix). */
    private static function isCompleted(string $taskId, array $context): bool
    {
        return match ($taskId) {
            '1.1' => self::themeCustomized($context),
            '1.2' => self::sectionsCustomized($context),
            '2.1' => self::coupleNamesComplete($context),
            '2.2' => self::anyCoupleParents($context),
            '2.3' => self::anyCouplePhoto($context),
            '2.4' => self::coverImage($context),
            '2.5' => self::basicInformation($context),
            '2.6' => self::nonBlank($context['contents']['quote']['quote'] ?? null),
            '3.1' => self::eventScheduled($context),
            '3.2' => self::anyHttpsMapUrl($context),
            '3.3' => self::narrative($context),
            '3.4' => self::locationFallback($context),
            '4.1' => self::storyComplete($context),
            '4.2' => self::storyPhoto($context),
            '4.3' => self::galleryCount($context),
            '4.4' => self::anyGalleryCaption($context),
            '5.1' => self::musicDecided($context),
            '5.2' => self::rsvpDecided($context),
            '5.3' => self::wishesDecided($context),
            '5.4' => self::giftDecided($context),
            '5.5' => self::isHttpsUrl($context['contents']['streaming']['streaming_url'] ?? null),
            '6.1', 'B.3' => self::slugValid($context),
            '6.2' => self::seoFilled($context),
            'B.1' => self::dynamicRequiredComplete($context),
            'B.2' => self::dynamicOptionalFilled($context),
            default => false,
        };
    }

    // ---- stage 1: design --------------------------------------------------

    /** 1.1 — at least one visual setting differs from the template default. */
    private static function themeCustomized(array $context): bool
    {
        $configuration = self::visualConfiguration($context);
        if ($configuration['settings'] === []) {
            return false;
        }

        $service = app(TemplateVisualConfigurationService::class);
        $values = $service->editorValues($context['invitation'], $configuration);
        $defaults = $service->defaultValues($configuration);

        foreach (array_keys($configuration['settings']) as $key) {
            if (($values[$key] ?? null) !== ($defaults[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /** 1.2 — sections or their order differ from the template default. */
    private static function sectionsCustomized(array $context): bool
    {
        $configuration = self::visualConfiguration($context);
        if ($configuration['sections'] === [] && $configuration['section_order'] === []) {
            return false;
        }

        $service = app(TemplateVisualConfigurationService::class);
        $values = $service->editorValues($context['invitation'], $configuration);
        $defaults = $service->defaultValues($configuration);

        if (($values['sections'] ?? []) !== ($defaults['sections'] ?? [])) {
            return true;
        }

        return array_values($values['section_order'] ?? []) !== array_values($defaults['section_order'] ?? []);
    }

    // ---- stage 2: couple information ---------------------------------------

    /** 2.1 — mirrors `validatePublishContent()` (UserInvitationController:399-403). */
    private static function coupleNamesComplete(array $context): bool
    {
        $couple = $context['contents']['profil-pasangan-pengundang']['couple'] ?? null;
        if (! is_array($couple) || count($couple) !== 2) {
            return false;
        }

        return self::nonBlank($couple[0]['name'] ?? null)
            && self::nonBlank($couple[0]['nickname'] ?? null)
            && self::nonBlank($couple[1]['name'] ?? null)
            && self::nonBlank($couple[1]['nickname'] ?? null);
    }

    /** 2.2 — at least one `parents` field filled. */
    private static function anyCoupleParents(array $context): bool
    {
        foreach (self::coupleEntries($context) as $person) {
            if (self::nonBlank($person['parents'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /** 2.3 — at least one couple photo stored on the public disk. */
    private static function anyCouplePhoto(array $context): bool
    {
        foreach (self::coupleEntries($context) as $person) {
            if (self::storedMedia($person['photo'] ?? null, $context)) {
                return true;
            }
        }

        return false;
    }

    /** 2.4 — cover image stored on the public disk. */
    private static function coverImage(array $context): bool
    {
        return self::storedMedia($context['contents']['foto-utama']['cover_image'] ?? null, $context);
    }

    /**
     * 2.5 — title, event type and guest name filled.
     *
     * `slug` is deliberately not evaluated here (it belongs to task 6.1).
     * The create() placeholder `Nama Tamu` is not user input, so a fresh
     * invitation never completes this task by accident.
     */
    private static function basicInformation(array $context): bool
    {
        $invitation = $context['invitation'];
        $guestName = is_string($invitation->guest_name) ? trim($invitation->guest_name) : '';

        return self::nonBlank($invitation->title)
            && self::nonBlank($invitation->event_type)
            && $guestName !== ''
            && $guestName !== self::PLACEHOLDER_GUEST_NAME;
    }

    // ---- stage 3: event details --------------------------------------------

    /** 3.1 — at least one event with a date and a venue or address (audit §14.2). */
    private static function eventScheduled(array $context): bool
    {
        foreach ($context['events'] as $event) {
            if ($event->starts_at && (self::nonBlank($event->venue_name) || self::nonBlank($event->address))) {
                return true;
            }
        }

        return false;
    }

    /** 3.2 — a valid HTTPS map link on an event or on the `lokasi` tab. */
    private static function anyHttpsMapUrl(array $context): bool
    {
        foreach ($context['events'] as $event) {
            if (self::isHttpsUrl($event->maps_url)) {
                return true;
            }
        }

        return self::isHttpsUrl($context['contents']['lokasi']['maps_url'] ?? null);
    }

    /**
     * 3.3 — the manifest label is "Narasi pembuka & penutup", so both fields
     * must be filled (audit §14.2, D3).
     */
    private static function narrative(array $context): bool
    {
        $detail = $context['contents']['detail-acara'];

        return self::nonBlank($detail['message_opening'] ?? null)
            && self::nonBlank($detail['message_closing'] ?? null);
    }

    /** 3.4 — compact location fallback: name or address on the `lokasi` tab. */
    private static function locationFallback(array $context): bool
    {
        $location = $context['contents']['lokasi'];

        return self::nonBlank($location['location_name'] ?? null)
            || self::nonBlank($location['address'] ?? null);
    }

    // ---- stage 4: story & gallery ------------------------------------------

    /** 4.1 — at least one story with both title and body. */
    private static function storyComplete(array $context): bool
    {
        foreach ($context['stories'] as $story) {
            if (self::nonBlank($story->title) && self::nonBlank($story->body)) {
                return true;
            }
        }

        return false;
    }

    /** 4.2 — at least one story photo actually stored on the public disk. */
    private static function storyPhoto(array $context): bool
    {
        foreach ($context['stories'] as $story) {
            if (self::storedMedia($story->image_path, $context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 4.3 — `1 <= count <= quota`.
     *
     * `galleryQuota === null` means no active subscription or an unlimited
     * package, so only the lower bound applies (audit §14.2, D2).
     */
    private static function galleryCount(array $context): bool
    {
        $count = $context['galleries']->count();
        if ($count < 1) {
            return false;
        }

        $quota = $context['galleryQuota'];

        return $quota === null || $count <= $quota;
    }

    /** 4.4 — at least one gallery caption filled. */
    private static function anyGalleryCaption(array $context): bool
    {
        foreach ($context['galleries'] as $photo) {
            if (self::nonBlank($photo->caption)) {
                return true;
            }
        }

        return false;
    }

    // ---- stage 5: invitation features ---------------------------------------

    /**
     * 5.1 — a real music decision, not merely a non-empty path.
     *
     * - `none` is a valid decision;
     * - `youtube` requires a valid YouTube URL (mirror of youtubeUrlRule);
     * - `upload` requires the persisted invitation_musics row with that own
     *   media path and the file present on the public disk;
     * - `library` requires the persisted row to reference a music track.
     */
    private static function musicDecided(array $context): bool
    {
        $music = $context['contents']['musik']['music'] ?? null;
        if (! is_array($music)) {
            return false;
        }

        $source = $music['source_type'] ?? null;

        if ($source === 'none') {
            return true;
        }

        if ($source === 'youtube') {
            return self::isYoutubeUrl($music['youtube_url'] ?? null);
        }

        if (! in_array($source, ['upload', 'library'], true)) {
            return false;
        }

        $path = $music['path'] ?? null;
        if (! is_string($path) || $path === '') {
            return false;
        }

        $row = $context['music']->first(
            static fn ($item): bool => is_string($item->path) && $item->path === $path
        );
        if ($row === null) {
            return false;
        }

        if ($source === 'upload' && ! self::isOwnMediaPath($path, $context, self::AUDIO_EXTENSIONS)) {
            return false;
        }

        if ($source === 'library' && $row->music_track_id === null) {
            return false;
        }

        return Storage::disk('public')->exists($path);
    }

    /**
     * 5.2 / 5.3 — the RSVP and wishes toggles have database defaults, so a
     * stored tab payload is the only signal that the user actually decided.
     * The `rsvp` / `ucapan` content row exists only after a successful save.
     */
    private static function rsvpDecided(array $context): bool
    {
        return $context['contents']['rsvp'] !== [];
    }

    private static function wishesDecided(array $context): bool
    {
        return $context['contents']['ucapan'] !== [];
    }

    /**
     * 5.4 — gift accounts: disabled is a decision, enabled needs at least one
     * complete account (all fields required by InvitationTabRequest:125-129).
     */
    private static function giftDecided(array $context): bool
    {
        $content = $context['contents']['amplop-digital'];
        if ($content === []) {
            return false;
        }

        if (($content['gift_enabled'] ?? null) === false) {
            return true;
        }

        $accounts = $context['giftAccounts'];
        if ($accounts->isEmpty()) {
            return false;
        }

        foreach ($accounts as $account) {
            if (! in_array($account->type, ['bank', 'qris'], true)
                || ! self::nonBlank($account->provider_name)
                || ! self::nonBlank($account->account_number)
                || ! self::nonBlank($account->account_name)) {
                return false;
            }
        }

        return true;
    }

    // ---- stage 6: review & publish -----------------------------------------

    /**
     * 6.1 / B.3 — canonical slug pattern (InvitationTabRequest:38).
     *
     * Uniqueness is a database invariant (`invitations.slug` is a unique index)
     * and the save path re-validates it, so the evaluator does not query other
     * invitations: that would be a second source of truth and would leak
     * whether another user owns a slug.
     */
    private static function slugValid(array $context): bool
    {
        $slug = $context['invitation']->slug;

        return is_string($slug) && $slug !== '' && preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    /** 6.2 — SEO title or description filled. */
    private static function seoFilled(array $context): bool
    {
        $seo = $context['contents']['seo-url'];

        return self::nonBlank($seo['seo_title'] ?? null) || self::nonBlank($seo['seo_description'] ?? null);
    }

    // ---- variant B: dynamic template components ----------------------------

    /**
     * B.1 — mirrors `validatePublishContent()` for dynamic templates
     * (UserInvitationController:376-382): every `active && required` component
     * must have a non-blank `saved ?? default` value.
     */
    private static function dynamicRequiredComplete(array $context): bool
    {
        $required = array_filter(
            $context['components'],
            static fn (array $component): bool => ($component['active'] ?? false) && ($component['required'] ?? false)
        );

        foreach ($required as $component) {
            if (! self::nonBlank(self::componentValue($component, $context))) {
                return false;
            }
        }

        return $required !== [];
    }

    /** B.2 — at least one `active && !required` component filled. */
    private static function dynamicOptionalFilled(array $context): bool
    {
        foreach ($context['components'] as $component) {
            if (($component['active'] ?? false) && ! ($component['required'] ?? false)
                && self::nonBlank(self::componentValue($component, $context))) {
                return true;
            }
        }

        return false;
    }

    /** Saved value wins over the component default (audit §14.2, same as publish). */
    private static function componentValue(array $component, array $context): mixed
    {
        $key = $component['key'] ?? null;
        if (! is_string($key)) {
            return null;
        }

        $saved = $context['contents']['custom-fields']['custom_fields'] ?? [];

        return is_array($saved) ? ($saved[$key] ?? $component['default'] ?? null) : ($component['default'] ?? null);
    }

    // ---- helpers (mirror the existing validation rules) ---------------------

    /** `blank()`-equivalent used with explicit, non-magical semantics. */
    private static function nonBlank(mixed $value): bool
    {
        if (is_string($value)) {
            return trim($value) !== '';
        }

        if (is_array($value)) {
            return $value !== [];
        }

        return $value !== null && $value !== false;
    }

    /** Couple rows of the `profil-pasangan-pengundang` tab. */
    private static function coupleEntries(array $context): array
    {
        $couple = $context['contents']['profil-pasangan-pengundang']['couple'] ?? null;

        if (! is_array($couple)) {
            return [];
        }

        return array_values(array_filter($couple, 'is_array'));
    }

    /** Effective visual configuration (given by the controller, or resolved once). */
    private static function visualConfiguration(array $context): array
    {
        if (is_array($context['visualConfiguration'])) {
            return $context['visualConfiguration'];
        }

        return app(TemplateVisualConfigurationService::class)
            ->configurationForInvitation($context['invitation']);
    }

    /** Media path that belongs to this invitation (`invitations/{id}/media/...`). */
    private static function isOwnMediaPath(mixed $path, array $context, ?array $extensions = null): bool
    {
        if (! is_string($path) || $path === '' || str_contains($path, '..')) {
            return false;
        }

        $pattern = '/\Ainvitations\/'.preg_quote((string) $context['invitation']->id, '/')
            .'\/media\/[A-Za-z0-9][A-Za-z0-9._-]{0,255}\z/D';
        if (preg_match($pattern, $path) !== 1) {
            return false;
        }

        if ($extensions !== null
            && ! in_array(strtolower((string) pathinfo($path, PATHINFO_EXTENSION)), $extensions, true)) {
            return false;
        }

        return true;
    }

    /**
     * A media path counts as complete only when the file really exists on the
     * public disk — a non-empty database path is not proof of a stored file.
     */
    private static function storedMedia(mixed $path, array $context): bool
    {
        return self::isOwnMediaPath($path, $context)
            && Storage::disk('public')->exists((string) $path);
    }

    /** HTTPS + valid URL, mirroring the `url` rule plus `httpsUrlRule`. */
    private static function isHttpsUrl(mixed $url): bool
    {
        return is_string($url)
            && $url !== ''
            && str_starts_with(strtolower($url), 'https://')
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /** Mirror of `InvitationTabRequest::youtubeUrlRule()` (host + video id). */
    private static function isYoutubeUrl(mixed $url): bool
    {
        if (! self::isHttpsUrl($url)) {
            return false;
        }

        $parts = parse_url((string) $url);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        if (! in_array($host, self::YOUTUBE_HOSTS, true)) {
            return false;
        }

        $path = trim($parts['path'] ?? '', '/');
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $videoId = explode('/', $path)[0] ?? null;
        } elseif (($parts['path'] ?? '') === '/watch') {
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;
        } elseif (str_starts_with($path, 'embed/')) {
            $videoId = substr($path, 6);
        } elseif (str_starts_with($path, 'shorts/')) {
            $videoId = substr($path, 7);
        } else {
            $videoId = null;
        }

        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1;
    }
}
