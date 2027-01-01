<?php

namespace App\Support;

use App\Models\Invitation;

/**
 * Guided Builder manifest foundation (Phase 3.2).
 *
 * Single source of truth for the guided layout (audit §11, §12, §17.3):
 * - template variant (static / dynamic);
 * - ordered stage list with task membership;
 * - task metadata (id, step, destination tab, label, requirement level);
 * - canonical legacy tab id => stage id mapping.
 *
 * Phase 3.2 scope is structural only ("kerangka manifest"):
 * - no task completion result, no progress percentage, no rule evaluator;
 * - no invitation content (no guest data, tokens, titles, credentials);
 * - no persistence (nothing is written to the database or to localStorage).
 *
 * Rule evaluation belongs to Phase 3.4 and the tutorial state machine to
 * Phase 3.3. Building a manifest runs no query: it only reads the
 * `template_version_id` attribute of the already loaded Invitation model.
 */
class GuidedBuilderManifest
{
    /** Static/registry template variant (no `template_version_id`). */
    public const VARIANT_STATIC = 'static';

    /** Dynamic template variant (`template_version_id` filled). */
    public const VARIANT_DYNAMIC = 'dynamic';

    /** Requirement levels, audit §11.3: W = required, R = recommended, O = optional. */
    public const TASK_REQUIRED = 'required';

    public const TASK_RECOMMENDED = 'recommended';

    public const TASK_OPTIONAL = 'optional';

    /**
     * Canonical legacy tab id => stage id map (audit §12 contract).
     *
     * All 18 legacy tab ids appear exactly once: the 16 static editor tabs,
     * the dynamic `custom-fields` tab and the backend-only `daftar-rekening`
     * alias (accepted by saveTab, never rendered as a tab button).
     * Insertion order defines the tab order inside each stage.
     */
    public const TAB_STAGE = [
        'pengaturan-tampilan' => 'step-1',
        'data-utama' => 'step-2',
        'profil-pasangan-pengundang' => 'step-2',
        'foto-utama' => 'step-2',
        'quote' => 'step-2',
        'susunan-acara' => 'step-3',
        'detail-acara' => 'step-3',
        'lokasi' => 'step-3',
        'cerita-perjalanan' => 'step-4',
        'galeri-foto' => 'step-4',
        'musik' => 'step-5',
        'rsvp' => 'step-5',
        'ucapan' => 'step-5',
        'amplop-digital' => 'step-5',
        'streaming' => 'step-5',
        'seo-url' => 'step-6',
        'custom-fields' => 'step-b2',
        'daftar-rekening' => 'step-5',
    ];

    /** Legacy tab ids that exist only on the server and must never render a tab button. */
    public const BACKEND_ONLY_TABS = ['daftar-rekening'];

    /** The 16 legacy editor tabs rendered for static templates (audit §7.1), in sidebar order. */
    public const STATIC_TABS = [
        'data-utama', 'profil-pasangan-pengundang', 'foto-utama', 'detail-acara',
        'lokasi', 'cerita-perjalanan', 'galeri-foto', 'musik', 'susunan-acara',
        'rsvp', 'ucapan', 'amplop-digital', 'pengaturan-tampilan', 'quote',
        'streaming', 'seo-url',
    ];

    /**
     * Build the manifest for one invitation.
     *
     * The variant is derived from `template_version_id` — the same source the
     * Blade branch uses (editor.blade.php) — never from `template.source_type`
     * (audit risk R12).
     *
     * Phase 3.4 attaches the server-evaluated completion state, the progress
     * summary and `contentReady` (see GuidedBuilderProgress). `$visualConfiguration`
     * lets the caller pass the visual schema it already resolved, so the
     * evaluator does not recompute it.
     */
    public static function for(Invitation $invitation, ?array $visualConfiguration = null): array
    {
        $manifest = self::isDynamic($invitation)
            ? self::dynamicManifest()
            : self::staticManifest();

        return GuidedBuilderProgress::apply($invitation, $manifest, $visualConfiguration);
    }

    /** Dynamic templates fill `template_version_id` when the invitation is created. */
    public static function isDynamic(Invitation $invitation): bool
    {
        return $invitation->template_version_id !== null;
    }

    /** Manifest variant of the invitation: `static` or `dynamic`. */
    public static function variant(Invitation $invitation): string
    {
        return self::isDynamic($invitation) ? self::VARIANT_DYNAMIC : self::VARIANT_STATIC;
    }

    /** Varian A — six stages for static/registry templates (audit §11.2). */
    public static function staticManifest(): array
    {
        return [
            'variant' => self::VARIANT_STATIC,
            'steps' => [
                ['id' => 'step-1', 'title' => 'Desain & Tampilan', 'tasks' => ['1.1', '1.2']],
                ['id' => 'step-2', 'title' => 'Informasi Pasangan', 'tasks' => ['2.1', '2.2', '2.3', '2.4', '2.5', '2.6']],
                ['id' => 'step-3', 'title' => 'Detail Acara', 'tasks' => ['3.1', '3.2', '3.3', '3.4']],
                ['id' => 'step-4', 'title' => 'Cerita & Galeri', 'tasks' => ['4.1', '4.2', '4.3', '4.4']],
                ['id' => 'step-5', 'title' => 'Fitur Undangan', 'tasks' => ['5.1', '5.2', '5.3', '5.4', '5.5']],
                ['id' => 'step-6', 'title' => 'Periksa & Publikasikan', 'tasks' => ['6.1', '6.2']],
            ],
            'tasks' => self::staticTasks(),
            'tabs' => self::TAB_STAGE,
            'backendOnlyTabs' => self::BACKEND_ONLY_TABS,
        ];
    }

    /** Varian B — three stages for dynamic templates (audit §11.2 / §12). */
    public static function dynamicManifest(): array
    {
        return [
            'variant' => self::VARIANT_DYNAMIC,
            'steps' => [
                ['id' => 'step-b1', 'title' => 'Desain & Tampilan', 'hint' => 'Tema mengikuti template yang dipilih.', 'tasks' => []],
                ['id' => 'step-b2', 'title' => 'Konten Undangan', 'tasks' => ['B.1', 'B.2']],
                ['id' => 'step-b3', 'title' => 'Periksa & Publikasikan', 'tasks' => ['B.3']],
            ],
            'tasks' => self::dynamicTasks(),
            'tabs' => self::TAB_STAGE,
            'backendOnlyTabs' => self::BACKEND_ONLY_TABS,
        ];
    }

    /** Task metadata for Varian A (audit §11.3). No completion state is attached. */
    public static function staticTasks(): array
    {
        return [
            self::task('1.1', 'step-1', 'pengaturan-tampilan', 'Warna & font dipilih', self::TASK_RECOMMENDED, 'Pilih warna dan font yang mewakili suasana undangan kalian.'),
            self::task('1.2', 'step-1', 'pengaturan-tampilan', 'Bagian undangan & urutannya', self::TASK_OPTIONAL, 'Tentukan bagian undangan yang ditampilkan beserta urutannya.'),
            self::task('2.1', 'step-2', 'profil-pasangan-pengundang', 'Nama & nama panggilan 2 mempelai', self::TASK_REQUIRED, 'Lengkapi nama lengkap dan nama panggilan kedua mempelai.'),
            self::task('2.2', 'step-2', 'profil-pasangan-pengundang', 'Nama orang tua / pengundang', self::TASK_RECOMMENDED, 'Tulis nama orang tua atau pengundang bila ingin ditampilkan.'),
            self::task('2.3', 'step-2', 'profil-pasangan-pengundang', 'Foto kedua mempelai', self::TASK_OPTIONAL, 'Unggah foto kedua mempelai untuk profil undangan.'),
            self::task('2.4', 'step-2', 'foto-utama', 'Foto sampul', self::TASK_RECOMMENDED, 'Unggah foto sampul yang tampil di halaman pembuka undangan.'),
            self::task('2.5', 'step-2', 'data-utama', 'Judul & nama tamu contoh', self::TASK_RECOMMENDED, 'Isi judul undangan, jenis acara, dan nama tamu contoh.'),
            self::task('2.6', 'step-2', 'quote', 'Kutipan', self::TASK_OPTIONAL, 'Tambahkan kutipan pendek yang memperkuat nuansa undangan.'),
            self::task('3.1', 'step-3', 'susunan-acara', 'Acara utama: tanggal, waktu, tempat', self::TASK_REQUIRED, 'Tambahkan acara utama beserta tanggal, waktu, dan tempatnya.'),
            self::task('3.2', 'step-3', 'susunan-acara', 'Tautan Google Maps', self::TASK_RECOMMENDED, 'Sertakan tautan Google Maps agar tamu mudah menemukan lokasi.'),
            self::task('3.3', 'step-3', 'detail-acara', 'Narasi pembuka & penutup', self::TASK_OPTIONAL, 'Tulis narasi pembuka dan penutup yang menyapa tamu.'),
            self::task('3.4', 'step-3', 'lokasi', 'Lokasi ringkas (fallback)', self::TASK_RECOMMENDED, 'Isi lokasi ringkas sebagai cadangan bila acara belum punya lokasi sendiri.'),
            self::task('4.1', 'step-4', 'cerita-perjalanan', 'Minimal 1 momen kisah cinta', self::TASK_RECOMMENDED, 'Ceritakan minimal satu momen penting perjalanan kalian.'),
            self::task('4.2', 'step-4', 'cerita-perjalanan', 'Foto momen', self::TASK_OPTIONAL, 'Tambahkan foto pada momen kisah cinta yang dipilih.'),
            self::task('4.3', 'step-4', 'galeri-foto', 'Minimal 1 foto galeri', self::TASK_RECOMMENDED, 'Unggah minimal satu foto ke galeri undangan.'),
            self::task('4.4', 'step-4', 'galeri-foto', 'Caption galeri', self::TASK_OPTIONAL, 'Beri keterangan singkat untuk foto galeri.'),
            self::task('5.1', 'step-5', 'musik', 'Musik latar', self::TASK_OPTIONAL, 'Pilih sumber musik latar, atau pilih tidak menggunakan musik.'),
            self::task('5.2', 'step-5', 'rsvp', 'RSVP', self::TASK_OPTIONAL, 'Aktifkan atau nonaktifkan formulir konfirmasi kehadiran.'),
            self::task('5.3', 'step-5', 'ucapan', 'Ucapan & doa', self::TASK_OPTIONAL, 'Atur apakah tamu dapat mengirim ucapan dan doa.'),
            self::task('5.4', 'step-5', 'amplop-digital', 'Amplop digital', self::TASK_OPTIONAL, 'Atur amplop digital dan rekening yang ditampilkan.'),
            self::task('5.5', 'step-5', 'streaming', 'Live streaming', self::TASK_OPTIONAL, 'Tambahkan tautan streaming HTTPS bila acara disiarkan langsung.'),
            self::task('6.1', 'step-6', 'seo-url', 'URL undangan (slug)', self::TASK_RECOMMENDED, 'Periksa slug URL undangan sebelum dipublikasikan.'),
            self::task('6.2', 'step-6', 'seo-url', 'Judul & deskripsi SEO', self::TASK_OPTIONAL, 'Isi judul dan deskripsi SEO agar tautan mudah dibagikan.'),
        ];
    }

    /**
     * Task metadata for Varian B (audit §11.3).
     *
     * B.3 has no destination tab: the dynamic editor renders no slug UI, so the
     * task stays a checklist item on the "Periksa & Publikasikan" stage.
     */
    public static function dynamicTasks(): array
    {
        return [
            self::task('B.1', 'step-b2', 'custom-fields', 'Semua komponen wajib terisi', self::TASK_REQUIRED, 'Lengkapi semua komponen wajib yang dideklarasikan template.'),
            self::task('B.2', 'step-b2', 'custom-fields', 'Komponen opsional terisi', self::TASK_OPTIONAL, 'Isi komponen opsional bila ingin menambah konten.'),
            self::task('B.3', 'step-b3', null, 'URL undangan', self::TASK_RECOMMENDED, 'Periksa slug undangan; editor template dinamis tidak menyediakan kolom slug.'),
        ];
    }

    /**
     * Single task record.
     *
     * Phase 3.3 adds `message` (static UI instruction text from §17.3). The record
     * still carries no rule, no completion flag and no progress value — those
     * belong to Phase 3.4.
     */
    private static function task(string $id, string $step, ?string $tab, string $label, string $status, string $message): array
    {
        return [
            'id' => $id,
            'step' => $step,
            'tab' => $tab,
            'label' => $label,
            'status' => $status,
            'message' => $message,
        ];
    }
}
