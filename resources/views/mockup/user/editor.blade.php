@extends('layouts.user-dashboard')
@section('title', 'Editor Undangan - '.$invitation->title)
@php
    $profile = $editorData['profil-pasangan-pengundang'] ?? [];
    $couple = $profile['couple'] ?? [
        ['name' => '', 'nickname' => '', 'parents' => '', 'instagram' => '', 'photo' => null],
        ['name' => '', 'nickname' => '', 'parents' => '', 'instagram' => '', 'photo' => null],
    ];
    $detail = $editorData['detail-acara'] ?? [];
    $location = $editorData['lokasi'] ?? [];
    $rsvp = $editorData['rsvp'] ?? [];
    $wishes = $editorData['ucapan'] ?? [];
    $theme = $visualValues ?? $editorData['pengaturan-tampilan']['theme'] ?? [
        'primary' => '#b08d57',
        'secondary' => '#f4efe5',
        'font_heading' => 'Cormorant Garamond',
        'font_body' => 'Inter',
    ];
    $giftSettings = $editorData['amplop-digital'] ?? [];
    $giftAccounts = $invitation->giftAccounts;
    $music = $invitation->music->first();
    $musicSettings = $editorData['musik']['music'] ?? [];
    $musicSource = $musicSettings['source_type'] ?? 'upload';
    $musicPath = $musicSettings['path'] ?? $music?->path;
    $musicTitle = $musicSettings['title'] ?? $music?->title;
    $musicAutoplay = $musicSettings['autoplay'] ?? $music?->autoplay ?? true;
    $youtubeMusicUrl = $musicSettings['youtube_url'] ?? '';
    $events = $invitation->events;
    $stories = $invitation->stories;
    $gallery = $invitation->galleries;
    $coverImage = $editorData['foto-utama']['cover_image'] ?? null;
    $seo = $editorData['seo-url'] ?? [];
    $templateVersion = $invitation->templateVersion;
    $templateComponents = $templateVersion?->components ?? [];
    $customFieldValues = $editorData['custom-fields']['custom_fields'] ?? [];

    // Guided Builder tab index (Phase 3.2). Legacy tab id => sidebar button data.
    // The order matches the 16 canonical `data-editor-tab` buttons (0..15) and their
    // `editor-section-N` targets, so the existing editor script stays unchanged.
    $editorTabIndex = [];
    $tabPosition = 0;
    foreach ([
        'data-utama' => 'Data utama',
        'profil-pasangan-pengundang' => 'Profil pasangan',
        'foto-utama' => 'Foto utama',
        'detail-acara' => 'Detail acara',
        'lokasi' => 'Lokasi',
        'cerita-perjalanan' => 'Kisah cinta',
        'galeri-foto' => 'Galeri foto',
        'musik' => 'Musik latar',
        'susunan-acara' => 'Susunan acara',
        'rsvp' => 'RSVP',
        'ucapan' => 'Ucapan & doa',
        'amplop-digital' => 'Amplop digital',
        'pengaturan-tampilan' => 'Tampilan & tema',
        'quote' => 'Quote',
        'streaming' => 'Streaming',
        'seo-url' => 'SEO & URL',
    ] as $editorTabId => $editorTabLabel) {
        $editorTabIndex[$editorTabId] = [
            'index' => $tabPosition,
            'label' => $editorTabLabel,
            'section' => 'editor-section-'.$tabPosition,
        ];
        $tabPosition++;
    }
@endphp
@push('styles')
<link href="{{ asset('css/invitation-guide.css') }}" rel="stylesheet">
@endpush
@section('content')
<div class="editor-header">
    <div>
        <a href="{{ route('invitation.index') }}" class="editor-back"><i class="bi bi-arrow-left"></i> Undangan Saya</a>
        <h1>{{ $invitation->title }}</h1>
    </div>
    <div class="save-state" role="status" aria-live="polite"><i class="bi bi-cloud-check"></i><span id="saveState">Semua perubahan tersimpan</span></div>
    <div class="editor-actions">
        <button class="btn btn-dashboard-outline" id="saveInvitation" type="button">Simpan bagian ini</button>
        <a class="btn btn-dashboard-outline" href="{{ route('invitation.preview', $invitation) }}" target="_blank" rel="noopener noreferrer">Preview</a>
        @if($invitation->status->value === 'published')
            <a class="btn btn-dashboard-outline" href="{{ route('invitation.public', $invitation->slug) }}" target="_blank" rel="noopener noreferrer">Buka publik</a>
            <form method="POST" action="{{ route('invitation.unpublish', $invitation) }}">@csrf<button class="btn btn-dashboard-outline" type="submit">Jadikan draf</button></form>
            <div class="published-invitation-share" aria-label="Bagikan undangan">
                <input class="form-control" type="url" value="{{ route('invitation.public', $invitation->slug) }}" aria-label="Link undangan publik" readonly>
                <button class="btn btn-dashboard-outline" type="button" data-copy-link="{{ route('invitation.public', $invitation->slug) }}">Salin link</button>
                <a class="btn btn-dashboard-outline" href="https://wa.me/?text={{ rawurlencode('Lihat undangan kami: '.route('invitation.public', $invitation->slug)) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <span data-share-status role="status" aria-live="polite"></span>
            </div>
        @else
            <form method="POST" action="{{ route('invitation.publish', $invitation) }}" data-publish-form>
                @csrf
                <button class="btn btn-dashboard" type="submit">Publikasikan</button>
            </form>
        @endif
    </div>
</div>
@if($errors->any())
    <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="editor-tools" aria-label="Kelola undangan">
    <a class="btn btn-dashboard-outline btn-sm" href="{{ route('invitation.guests.index', $invitation) }}"><i class="bi bi-people"></i> Buku tamu & kirim WhatsApp</a>
    <a class="btn btn-dashboard-outline btn-sm" href="{{ route('invitation.rsvps.index', $invitation) }}"><i class="bi bi-calendar-check"></i> RSVP</a>
    <a class="btn btn-dashboard-outline btn-sm" href="{{ route('invitation.wishes.index', $invitation) }}"><i class="bi bi-chat-heart"></i> Ucapan & doa</a>
    <a class="btn btn-dashboard-outline btn-sm" href="{{ route('invitation.guests.index', $invitation) }}#check-in"><i class="bi bi-qr-code-scan"></i> Check-in</a>
</div>
{{-- Guided Builder root (Phase 3.2). Additive wrapper only: the editor forms,
     their ids/attributes and the existing editor script stay unchanged. --}}
<div class="guided-builder" id="guidedBuilder" data-guide-invitation-id="{{ $invitation->id }}" data-guide-manifest="{{ json_encode($guide, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
{{-- Tutorial controls (Phase 3.3). Launcher / mode switch only — every canonical tab button stays untouched. --}}
<div class="guide-controls" data-guide-controls role="group" aria-label="Mode panduan editor">
    <button type="button" class="btn btn-dashboard-outline" data-guide-launch aria-pressed="false"><i class="bi bi-compass" aria-hidden="true"></i><span data-guide-launch-label>Mulai Panduan</span></button>
    <button type="button" class="btn btn-dashboard-outline" data-guide-mode aria-pressed="false" hidden>Mode Bebas</button>
</div>
{{-- Server-evaluated progress (Phase 3.4, audit §14.3). Markup is rendered from the authoritative manifest; the tutorial engine only refreshes these nodes from the same data. --}}
@php
    $guideProgress = is_array($guide['progress'] ?? null) ? $guide['progress'] : null;
    $guideReady = (bool) ($guide['contentReady'] ?? false);
    $guidePercent = (int) ($guideProgress['percent'] ?? 0);
    $guideCompleted = (int) ($guideProgress['completed'] ?? 0);
    $guideTotal = (int) ($guideProgress['total'] ?? 0);
@endphp
@if($guideProgress)
<div class="guide-progress" data-guide-progress role="group" aria-label="Progres kelengkapan konten undangan">
    <p class="guide-progress-head">
        <span class="guide-progress-title">Progres konten</span>
        <span class="guide-progress-percent" data-guide-progress-percent>{{ $guidePercent }}%</span>
    </p>
    <div class="guide-progress-track" data-guide-progress-bar role="progressbar" aria-label="Persentase kelengkapan konten" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $guidePercent }}" aria-valuetext="{{ $guideCompleted }} dari {{ $guideTotal }} tugas inti selesai">
        <span class="guide-progress-fill" data-guide-progress-fill style="width: {{ $guidePercent }}%"></span>
    </div>
    <p class="guide-progress-counts" data-guide-progress-counts>{{ $guideCompleted }}/{{ $guideTotal }} tugas inti selesai</p>
    <p class="guide-progress-ready{{ $guideReady ? ' is-ready' : '' }}" data-guide-readiness data-guide-ready="{{ $guideReady ? '1' : '0' }}">
        @if($guideReady)
            <span aria-hidden="true">&#10003;</span> Konten wajib sudah lengkap. Publikasi tetap diperiksa server.
        @else
            <span aria-hidden="true">&#9675;</span> Konten wajib belum lengkap ({{ (int) ($guideProgress['requiredCompleted'] ?? 0) }}/{{ (int) ($guideProgress['required'] ?? 0) }}).
        @endif
    </p>
</div>
@endif
@if($templateVersion)
    @include('mockup.user.dynamic-editor-fields', [
        'components' => $templateComponents,
        'values' => $customFieldValues,
        'version' => $templateVersion,
    ])
@else
<div class="editor-layout">
    {{-- Stage/task sidebar: wraps the 16 canonical tab buttons (same data-editor-tab / aria-controls). --}}
    @include('mockup.user.partials.guided-steps', [
        'guide' => $guide,
        'tabIndex' => $editorTabIndex,
    ])
    <div class="editor-form-panel guided-builder-content">
        <section class="editor-tab-content active" id="editor-section-0" data-editor-content="0">
            <form data-editor-form data-tab="data-utama" data-save-url="{{ route('invitation.tab.save', [$invitation, 'data-utama']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Data utama</h2><p>Informasi dasar dan nama tamu contoh untuk pratinjau undangan.</p>
                <label>Judul undangan<input class="form-control" name="title" value="{{ $invitation->title }}" maxlength="150" required></label>
                <label>Jenis acara<input class="form-control" name="event_type" value="{{ $invitation->event_type }}" maxlength="50" required></label>
                <label>Nama tamu contoh<input class="form-control" name="guest_name" value="{{ $invitation->guest_name }}" maxlength="150" required></label>
                <label>URL undangan<div class="url-field"><span>{{ url('/invitation') }}/</span><input class="form-control" name="slug" value="{{ $invitation->slug }}" maxlength="150" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required></div></label>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-1" data-editor-content="1">
            <form data-editor-form data-tab="profil-pasangan-pengundang" data-save-url="{{ route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Profil pasangan</h2><p>Informasi mempelai yang ditampilkan pada undangan publik.</p>
                @foreach($couple as $index => $person)
                    <fieldset class="editor-fieldset"><legend>{{ $index === 0 ? 'Mempelai pria' : 'Mempelai wanita' }}</legend>
                        <label>Nama lengkap<input class="form-control" name="couple[{{ $index }}][name]" value="{{ $person['name'] ?? '' }}" maxlength="150" required></label>
                        <label>Nama panggilan<input class="form-control" name="couple[{{ $index }}][nickname]" value="{{ $person['nickname'] ?? '' }}" maxlength="80" required></label>
                        <label>Nama orang tua<textarea class="form-control" name="couple[{{ $index }}][parents]" rows="2" maxlength="300">{{ $person['parents'] ?? '' }}</textarea></label>
                        <label>Instagram / profil sosial<input class="form-control" name="couple[{{ $index }}][instagram]" value="{{ $person['instagram'] ?? '' }}" maxlength="255" placeholder="@nama"></label>
                        <label>Foto pasangan<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="couple-{{ $index }}-photo"><input type="hidden" id="couple-{{ $index }}-photo" name="couple[{{ $index }}][photo]" value="{{ $person['photo'] ?? '' }}"></label>
                        @if(!empty($person['photo']))<img class="editor-media-preview" data-media-preview="couple-{{ $index }}-photo" src="{{ asset('storage/'.$person['photo']) }}" alt="Foto {{ $person['nickname'] ?? 'pasangan' }}">@else<img class="editor-media-preview d-none" data-media-preview="couple-{{ $index }}-photo" alt="Pratinjau foto pasangan">@endif
                    </fieldset>
                @endforeach
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-2" data-editor-content="2">
            <form data-editor-form data-tab="foto-utama" data-save-url="{{ route('invitation.tab.save', [$invitation, 'foto-utama']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Foto utama</h2><p>Unggah gambar yang digunakan sebagai foto sampul undangan.</p>
                <label>Pilih foto sampul<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="cover-image-path"></label>
                <input type="hidden" id="cover-image-path" name="cover_image" value="{{ $coverImage }}">
                @if($coverImage)<img class="editor-media-preview" data-media-preview="cover-image-path" src="{{ asset('storage/'.$coverImage) }}" alt="Foto sampul undangan">@else<img class="editor-media-preview d-none" data-media-preview="cover-image-path" alt="Pratinjau foto sampul">@endif
                <button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-clear-media="cover-image-path">Hapus foto sampul</button>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-3" data-editor-content="3">
            <form data-editor-form data-tab="detail-acara" data-save-url="{{ route('invitation.tab.save', [$invitation, 'detail-acara']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Detail acara</h2><p>Atur narasi pembuka, pengantar rangkaian acara dan pesan penutup.</p>
                <label>Judul pembuka<input class="form-control" name="intro_title" value="{{ $detail['intro_title'] ?? 'Kami Mengundang Anda' }}" maxlength="150"></label>
                <label>Pesan pembuka<textarea class="form-control" name="message_opening" rows="4" maxlength="2000">{{ $detail['message_opening'] ?? '' }}</textarea></label>
                <label>Judul rangkaian acara<input class="form-control" name="schedule_title" value="{{ $detail['schedule_title'] ?? 'Rangkaian Acara' }}" maxlength="150"></label>
                <label>Informasi tambahan<textarea class="form-control" name="additional_information" rows="3" maxlength="2000">{{ $detail['additional_information'] ?? '' }}</textarea></label>
                <label>Pesan penutup<textarea class="form-control" name="message_closing" rows="4" maxlength="2000">{{ $detail['message_closing'] ?? '' }}</textarea></label>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-4" data-editor-content="4">
            <form data-editor-form data-tab="lokasi" data-save-url="{{ route('invitation.tab.save', [$invitation, 'lokasi']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Lokasi acara</h2><p>Informasi tempat dan tautan peta ditampilkan di detail acara.</p>
                <label>Nama lokasi<input class="form-control" name="location_name" value="{{ $location['location_name'] ?? $events->first()?->venue_name }}" maxlength="150"></label>
                <label>Alamat<textarea class="form-control" name="address" rows="3" maxlength="500">{{ $location['address'] ?? $events->first()?->address }}</textarea></label>
                <label>Link Google Maps<input class="form-control" type="url" name="maps_url" value="{{ $location['maps_url'] ?? $events->first()?->maps_url }}" maxlength="500" placeholder="https://maps.google.com/..."></label>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-5" data-editor-content="5">
            <form data-editor-form data-tab="cerita-perjalanan" data-save-url="{{ route('invitation.tab.save', [$invitation, 'cerita-perjalanan']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Kisah cinta</h2><p>Tambahkan momen penting perjalanan kalian. Maksimal 30 bagian.</p>
                <div data-row-list="stories" data-next-index="{{ $stories->count() }}">
                    @foreach($stories as $index => $story)
                        <fieldset class="editor-fieldset editor-repeat-row"><legend>Momen {{ $index + 1 }}</legend><div class="editor-row-actions"><button type="button" data-move-row="up" aria-label="Pindahkan momen ke atas"><i class="bi bi-arrow-up" aria-hidden="true"></i></button><button type="button" data-move-row="down" aria-label="Pindahkan momen ke bawah"><i class="bi bi-arrow-down" aria-hidden="true"></i></button><button class="editor-remove-row" type="button" data-remove-row aria-label="Hapus momen">Hapus</button></div>
                            <label>Judul<input class="form-control" name="stories[{{ $index }}][title]" value="{{ $story->title }}" maxlength="150" required></label>
                            <label>Tanggal / periode<input class="form-control" name="stories[{{ $index }}][date_label]" value="{{ $story->date_label }}" maxlength="100" placeholder="Contoh: Januari 2024"></label>
                            <label>Cerita<textarea class="form-control" name="stories[{{ $index }}][body]" rows="3" maxlength="3000" required>{{ $story->body }}</textarea></label>
                            <label>Foto momen<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="story-{{ $index }}-image"></label>
                            <input type="hidden" id="story-{{ $index }}-image" name="stories[{{ $index }}][image_path]" value="{{ $story->image_path }}">
                            @if($story->image_path)<img class="editor-media-preview" data-media-preview="story-{{ $index }}-image" src="{{ asset('storage/'.$story->image_path) }}" alt="Foto momen {{ $index + 1 }}">@else<img class="editor-media-preview d-none" data-media-preview="story-{{ $index }}-image" alt="Pratinjau foto momen">@endif
                        </fieldset>
                    @endforeach
                </div>
                <button class="btn btn-dashboard-outline mt-3" type="button" data-add-row="stories">Tambah momen</button>
                <template data-row-template="stories"><fieldset class="editor-fieldset editor-repeat-row"><legend>Momen baru</legend><div class="editor-row-actions"><button type="button" data-move-row="up" aria-label="Pindahkan momen ke atas"><i class="bi bi-arrow-up" aria-hidden="true"></i></button><button type="button" data-move-row="down" aria-label="Pindahkan momen ke bawah"><i class="bi bi-arrow-down" aria-hidden="true"></i></button><button class="editor-remove-row" type="button" data-remove-row>Hapus</button></div>
                    <label>Judul<input class="form-control" name="stories[__INDEX__][title]" maxlength="150" required></label>
                    <label>Tanggal / periode<input class="form-control" name="stories[__INDEX__][date_label]" maxlength="100"></label>
                    <label>Cerita<textarea class="form-control" name="stories[__INDEX__][body]" rows="3" maxlength="3000" required></textarea></label>
                    <label>Foto momen<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="story-__INDEX__-image"></label>
                    <input type="hidden" id="story-__INDEX__-image" name="stories[__INDEX__][image_path]">
                    <img class="editor-media-preview d-none" data-media-preview="story-__INDEX__-image" alt="Pratinjau foto momen">
                </fieldset></template>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-6" data-editor-content="6">
            <form data-editor-form data-tab="galeri-foto" data-save-url="{{ route('invitation.tab.save', [$invitation, 'galeri-foto']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Galeri foto</h2><p>Unggah foto ke galeri. Batas foto mengikuti paket aktif. Foto berkas yang dipublikasikan dapat dilihat pengunjung undangan.</p>
                <div data-row-list="gallery" data-next-index="{{ $gallery->count() }}">
                    @foreach($gallery as $index => $photo)
                        <fieldset class="editor-fieldset editor-repeat-row"><legend>Foto {{ $index + 1 }}</legend><div class="editor-row-actions"><button type="button" data-move-row="up" aria-label="Pindahkan foto ke atas"><i class="bi bi-arrow-up" aria-hidden="true"></i></button><button type="button" data-move-row="down" aria-label="Pindahkan foto ke bawah"><i class="bi bi-arrow-down" aria-hidden="true"></i></button><button class="editor-remove-row" type="button" data-remove-row aria-label="Hapus foto">Hapus</button></div>
                            <label>Foto<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="gallery-{{ $index }}-path"></label>
                            <input type="hidden" id="gallery-{{ $index }}-path" name="gallery[{{ $index }}][path]" value="{{ $photo->path }}">
                            <img class="editor-media-preview" data-media-preview="gallery-{{ $index }}-path" src="{{ asset('storage/'.$photo->path) }}" alt="{{ $photo->caption ?: 'Foto galeri' }}">
                            <label>Caption<input class="form-control" name="gallery[{{ $index }}][caption]" value="{{ $photo->caption }}" maxlength="150"></label>
                        </fieldset>
                    @endforeach
                </div>
                <button class="btn btn-dashboard-outline mt-3" type="button" data-add-row="gallery">Tambah foto</button>
                <template data-row-template="gallery"><fieldset class="editor-fieldset editor-repeat-row"><legend>Foto baru</legend><div class="editor-row-actions"><button type="button" data-move-row="up" aria-label="Pindahkan foto ke atas"><i class="bi bi-arrow-up" aria-hidden="true"></i></button><button type="button" data-move-row="down" aria-label="Pindahkan foto ke bawah"><i class="bi bi-arrow-down" aria-hidden="true"></i></button><button class="editor-remove-row" type="button" data-remove-row>Hapus</button></div>
                    <label>Foto<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="gallery-__INDEX__-path"></label>
                    <input type="hidden" id="gallery-__INDEX__-path" name="gallery[__INDEX__][path]">
                    <img class="editor-media-preview d-none" data-media-preview="gallery-__INDEX__-path" alt="Pratinjau foto galeri">
                    <label>Caption<input class="form-control" name="gallery[__INDEX__][caption]" maxlength="150"></label>
                </fieldset></template>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-7" data-editor-content="7">
            <form data-editor-form data-tab="musik" data-save-url="{{ route('invitation.tab.save', [$invitation, 'musik']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Musik latar</h2><p>Pilih audio dari perpustakaan musik Anda, sematkan pemutar YouTube, atau unggah file sendiri (maksimal 15 MB).</p>
                <label>Sumber musik
                    <select class="form-select" name="music[source_type]" data-music-source data-previous-source="{{ $musicSource }}">
                        <option value="none" @selected($musicSource === 'none')>Tidak menggunakan musik</option>
                        <option value="upload" @selected($musicSource === 'upload')>Unggah file sendiri</option>
                        <option value="library" @selected($musicSource === 'library')>Perpustakaan musik saya</option>
                        <option value="youtube" @selected($musicSource === 'youtube')>Sematkan dari YouTube</option>
                    </select>
                </label>
                <label>Judul musik<input class="form-control" name="music[title]" value="{{ $musicTitle }}" maxlength="150"></label>
                <div data-music-source-panel="upload">
                    <label>File audio (MP3, OGG, WAV)<input class="form-control" type="file" accept="audio/mpeg,audio/ogg,audio/wav" data-upload-kind="audio" data-upload-target="music-path"></label>
                </div>
                <div data-music-source-panel="library">
                    <label>Pilih audio yang pernah diunggah
                        <select class="form-select" data-music-library-select>
                            <option value="">Pilih musik dari perpustakaan</option>
                            @foreach($musicLibrary as $track)
                                <option value="{{ $track['path'] }}" data-preview-url="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($track['path']) }}" @selected($musicPath === $track['path'])>{{ $track['title'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if(count($musicLibrary) === 0)
                        <p class="text-muted small">Perpustakaan masih kosong. Unggah file audio untuk menambah pilihan.</p>
                    @endif
                </div>
                <div data-music-source-panel="youtube">
                    <label>Tautan video YouTube<input class="form-control" type="url" name="music[youtube_url]" value="{{ $youtubeMusicUrl }}" placeholder="https://youtu.be/..."></label>
                    <p class="text-muted small">YouTube diputar melalui pemutar resminya, bukan diunduh atau dikonversi menjadi MP3. Putar otomatis hanya dapat dimulai setelah tamu membuka undangan dan dapat dibatasi oleh browser.</p>
                </div>
                <input type="hidden" id="music-path" name="music[path]" value="{{ $musicPath }}">
                <label class="editor-check"><input type="checkbox" name="music[autoplay]" value="1" data-boolean @checked($musicAutoplay)> Putar otomatis setelah tamu membuka undangan</label>
                @if($musicPath && $musicSource !== 'youtube' && $musicSource !== 'none')
                    <audio class="w-100 mt-3" controls preload="none" data-music-preview src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($musicPath) }}">Browser tidak mendukung pemutar audio.</audio>
                @else
                    <audio class="w-100 mt-3 d-none" controls preload="none" data-music-preview></audio>
                @endif
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-8" data-editor-content="8">
            <form data-editor-form data-tab="susunan-acara" data-save-url="{{ route('invitation.tab.save', [$invitation, 'susunan-acara']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Susunan acara</h2><p>Tambahkan jadwal satu per satu. Data tanggal, waktu, tempat dan peta dipublikasikan di undangan.</p>
                <div data-row-list="events" data-next-index="{{ $events->count() }}">
                    @foreach($events as $index => $event)
                        <fieldset class="editor-fieldset editor-repeat-row"><legend>Acara {{ $index + 1 }}</legend><button class="editor-remove-row" type="button" data-remove-row>Hapus</button>
                            <label>Jenis acara<input class="form-control" name="events[{{ $index }}][type]" value="{{ $event->type }}" maxlength="50" required></label>
                            <label>Nama acara<input class="form-control" name="events[{{ $index }}][name]" value="{{ $event->name }}" maxlength="150" required></label>
                            <label>Tanggal dan waktu<input class="form-control" type="datetime-local" name="events[{{ $index }}][starts_at]" value="{{ $event->starts_at?->format('Y-m-d\TH:i') }}"></label>
                            <label>Tempat<input class="form-control" name="events[{{ $index }}][venue_name]" value="{{ $event->venue_name }}" maxlength="150"></label>
                            <label>Alamat<textarea class="form-control" name="events[{{ $index }}][address]" rows="2" maxlength="500">{{ $event->address }}</textarea></label>
                            <label>Link peta<input class="form-control" type="url" name="events[{{ $index }}][maps_url]" value="{{ $event->maps_url }}" maxlength="500"></label>
                        </fieldset>
                    @endforeach
                </div>
                <button class="btn btn-dashboard-outline mt-3" type="button" data-add-row="events">Tambah acara</button>
                <template data-row-template="events"><fieldset class="editor-fieldset editor-repeat-row"><legend>Acara baru</legend><button class="editor-remove-row" type="button" data-remove-row>Hapus</button>
                    <label>Jenis acara<input class="form-control" name="events[__INDEX__][type]" maxlength="50" value="Akad" required></label>
                    <label>Nama acara<input class="form-control" name="events[__INDEX__][name]" maxlength="150" required></label>
                    <label>Tanggal dan waktu<input class="form-control" type="datetime-local" name="events[__INDEX__][starts_at]"></label>
                    <label>Tempat<input class="form-control" name="events[__INDEX__][venue_name]" maxlength="150"></label>
                    <label>Alamat<textarea class="form-control" name="events[__INDEX__][address]" rows="2" maxlength="500"></textarea></label>
                    <label>Link peta<input class="form-control" type="url" name="events[__INDEX__][maps_url]" maxlength="500"></label>
                </fieldset></template>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-9" data-editor-content="9">
            <form data-editor-form data-tab="rsvp" data-save-url="{{ route('invitation.tab.save', [$invitation, 'rsvp']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>RSVP</h2><p>Pengaturan ini dipakai di undangan publik dan endpoint konfirmasi kehadiran.</p>
                <label class="editor-check"><input type="checkbox" name="rsvp_enabled" value="1" data-boolean @checked($invitation->rsvp_enabled)> Aktifkan konfirmasi kehadiran</label>
                <label class="editor-check"><input type="checkbox" name="rsvp_maybe_enabled" value="1" data-boolean @checked($invitation->rsvp_maybe_enabled)> Izinkan jawaban “Masih ragu”</label>
                <label>Pesan jika hadir<textarea class="form-control" name="attending_message" rows="3" maxlength="500">{{ $rsvp['attending_message'] ?? 'Terima kasih telah memberikan konfirmasi.' }}</textarea></label>
                <label>Pesan jika tidak hadir<textarea class="form-control" name="not_attending_message" rows="3" maxlength="500">{{ $rsvp['not_attending_message'] ?? 'Terima kasih atas doa dan perhatian Anda.' }}</textarea></label>
                <a class="btn btn-dashboard-outline mt-3" href="{{ route('invitation.rsvps.index', $invitation) }}">Lihat rekap RSVP</a>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-10" data-editor-content="10">
            <form data-editor-form data-tab="ucapan" data-save-url="{{ route('invitation.tab.save', [$invitation, 'ucapan']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Ucapan & doa</h2><p>Tamu dapat mengirim ucapan. Ucapan baru menunggu moderasi sebelum tampil di halaman publik.</p>
                <label class="editor-check"><input type="checkbox" name="wishes_enabled" value="1" data-boolean @checked($invitation->wishes_enabled)> Tampilkan formulir ucapan pada undangan</label>
                <label>Pengantar bagian ucapan<textarea class="form-control" name="wishes_intro" rows="3" maxlength="500">{{ $wishes['wishes_intro'] ?? '' }}</textarea></label>
                <a class="btn btn-dashboard-outline mt-3" href="{{ route('invitation.wishes.index', $invitation) }}">Kelola dan moderasi ucapan</a>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-11" data-editor-content="11">
            <form data-editor-form data-tab="amplop-digital" data-save-url="{{ route('invitation.tab.save', [$invitation, 'amplop-digital']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Amplop digital</h2><p>Kelola rekening dan QRIS yang ditampilkan kepada tamu.</p>
                <label class="editor-check"><input type="checkbox" name="gift_enabled" value="1" data-boolean @checked($giftSettings['gift_enabled'] ?? true)> Tampilkan bagian hadiah digital</label>
                <div data-row-list="gift_accounts" data-next-index="{{ $giftAccounts->count() }}">
                    @foreach($giftAccounts as $index => $account)
                        <fieldset class="editor-fieldset editor-repeat-row"><legend>Rekening {{ $index + 1 }}</legend><button class="editor-remove-row" type="button" data-remove-row>Hapus</button>
                            <label>Jenis<select class="form-select" name="gift_accounts[{{ $index }}][type]"><option value="bank" @selected($account->type === 'bank')>Bank / e-wallet</option><option value="qris" @selected($account->type === 'qris')>QRIS</option></select></label>
                            <label>Nama bank / provider<input class="form-control" name="gift_accounts[{{ $index }}][provider_name]" value="{{ $account->provider_name }}" maxlength="100" required></label>
                            <label>Nomor rekening<input class="form-control" name="gift_accounts[{{ $index }}][account_number]" value="{{ $account->account_number }}" maxlength="100" required></label>
                            <label>Nama pemilik rekening<input class="form-control" name="gift_accounts[{{ $index }}][account_name]" value="{{ $account->account_name }}" maxlength="150" required></label>
                            <label>Gambar QRIS (opsional)<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="gift-{{ $index }}-qris"></label>
                            <input type="hidden" id="gift-{{ $index }}-qris" name="gift_accounts[{{ $index }}][qris_path]" value="{{ $account->qris_path }}">
                            @if($account->qris_path)<img class="editor-media-preview" data-media-preview="gift-{{ $index }}-qris" src="{{ asset('storage/'.$account->qris_path) }}" alt="QRIS {{ $account->provider_name }}">@else<img class="editor-media-preview d-none" data-media-preview="gift-{{ $index }}-qris" alt="Pratinjau QRIS">@endif
                        </fieldset>
                    @endforeach
                </div>
                <button class="btn btn-dashboard-outline mt-3" type="button" data-add-row="gift_accounts">Tambah rekening</button>
                <template data-row-template="gift_accounts"><fieldset class="editor-fieldset editor-repeat-row"><legend>Rekening baru</legend><button class="editor-remove-row" type="button" data-remove-row>Hapus</button>
                    <label>Jenis<select class="form-select" name="gift_accounts[__INDEX__][type]"><option value="bank">Bank / e-wallet</option><option value="qris">QRIS</option></select></label>
                    <label>Nama bank / provider<input class="form-control" name="gift_accounts[__INDEX__][provider_name]" maxlength="100" required></label>
                    <label>Nomor rekening<input class="form-control" name="gift_accounts[__INDEX__][account_number]" maxlength="100" required></label>
                    <label>Nama pemilik rekening<input class="form-control" name="gift_accounts[__INDEX__][account_name]" maxlength="150" required></label>
                    <label>Gambar QRIS (opsional)<input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="gift-__INDEX__-qris"></label>
                    <input type="hidden" id="gift-__INDEX__-qris" name="gift_accounts[__INDEX__][qris_path]">
                    <img class="editor-media-preview d-none" data-media-preview="gift-__INDEX__-qris" alt="Pratinjau QRIS">
                </fieldset></template>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-12" data-editor-content="12">
            <form data-editor-form data-tab="pengaturan-tampilan" data-save-url="{{ route('invitation.tab.save', [$invitation, 'pengaturan-tampilan']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Tampilan & tema</h2><p>Opsi disediakan oleh konfigurasi visual template ini. Perubahan terlihat langsung pada preview.</p>
                @foreach($visualConfig['settings'] as $key => $setting)
                    @continue(!$setting['active'])
                    @if($setting['editable'])
                        @if($setting['type'] === 'color')
                            <fieldset class="editor-fieldset visual-color-fieldset"><legend>{{ $setting['label'] }}</legend>
                                <span class="visual-color-options">
                                    @foreach($setting['options'] as $option)
                                        <label class="visual-color-option" style="--visual-swatch:{{ $option }}" title="{{ $option }}">
                                            <input type="radio" name="theme[{{ $key }}]" value="{{ $option }}" @checked(($theme[$key] ?? null) === $option) data-live-theme="{{ $key }}" data-default="{{ $setting['default'] }}">
                                            <span class="visual-color-swatch"></span>
                                            <small>{{ $option }}</small>
                                        </label>
                                    @endforeach
                                </span>
                            </fieldset>
                        @elseif($setting['type'] === 'toggle')
                            <label>{{ $setting['label'] }}
                                <input type="hidden" name="theme[{{ $key }}]" value="0">
                                <input type="checkbox" name="theme[{{ $key }}]" value="1" data-boolean data-live-theme="{{ $key }}" data-default="{{ $setting['default'] ? '1' : '0' }}" @checked($theme[$key])>
                            </label>
                        @else
                            <label>{{ $setting['label'] }}
                                <select class="form-select" name="theme[{{ $key }}]" data-live-theme="{{ $key }}" data-default="{{ $setting['default'] }}">
                                    @foreach($setting['options'] as $option)
                                        <option value="{{ $option }}" @if($setting['type'] === 'font')style="font-family:'{{ $option }}',serif"@endif @selected(($theme[$key] ?? null) === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                    @else
                        <p class="text-muted">{{ $setting['label'] }}: {{ is_bool($theme[$key]) ? ($theme[$key] ? 'Aktif' : 'Nonaktif') : $theme[$key] }} <small>(diatur template)</small></p>
                    @endif
                @endforeach
                @if($visualConfig['sections'] !== [])
                    <fieldset class="editor-fieldset"><legend>Bagian undangan</legend>
                        @foreach($visualConfig['sections'] as $key => $section)
                            @continue(!$section['active'])
                            <label class="editor-check">
                                @if($section['editable'] && !$section['required'])<input type="hidden" name="theme[sections][{{ $key }}]" value="0">@endif
                                <input type="checkbox" @if($section['editable'] && !$section['required'])name="theme[sections][{{ $key }}]" value="1" data-boolean @endif data-live-section="{{ $key }}" data-default="{{ $section['default'] ? '1' : '0' }}" @checked($theme['sections'][$key] ?? $section['default']) @disabled($section['required'] || !$section['editable'])>
                                {{ $section['label'] }} @if($section['required'])<small>(wajib)</small>@elseif(!$section['editable'])<small>(diatur template)</small>@endif
                            </label>
                        @endforeach
                    </fieldset>
                @endif
                @if($visualConfig['section_order'] !== [])
                    <fieldset class="editor-fieldset"><legend>Urutan bagian</legend>
                        <div data-section-order-list>
                            <input type="hidden" name="theme[section_order]" data-json-array data-section-order-value value="{{ json_encode($visualConfig['section_order']) }}">
                            @foreach($visualConfig['section_order'] as $sectionKey)
                                <div class="editor-repeat-row" data-section-order-item data-section-key="{{ $sectionKey }}" data-default-order="{{ $loop->index }}">
                                    <span>{{ $visualConfig['sections'][$sectionKey]['label'] }}</span>
                                    <button class="editor-move-row" type="button" data-move-section="up" aria-label="Pindahkan {{ $visualConfig['sections'][$sectionKey]['label'] }} ke atas">Naik</button>
                                    <button class="editor-move-row" type="button" data-move-section="down" aria-label="Pindahkan {{ $visualConfig['sections'][$sectionKey]['label'] }} ke bawah">Turun</button>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
                <button class="btn btn-dashboard-outline mt-3" type="button" data-reset-visual>Atur ulang ke tema template</button>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-13" data-editor-content="13">
            <form data-editor-form data-tab="quote" data-save-url="{{ route('invitation.tab.save', [$invitation, 'quote']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Quote</h2><p>Tambahkan kutipan pendek untuk ditampilkan pada undangan.</p>
                <label>Kutipan<textarea class="form-control" name="quote" rows="5" maxlength="1000">{{ $editorData['quote']['quote'] ?? '' }}</textarea></label>
                <label>Sumber / penulis<input class="form-control" name="quote_author" value="{{ $editorData['quote']['quote_author'] ?? '' }}" maxlength="150"></label>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-14" data-editor-content="14">
            <form data-editor-form data-tab="streaming" data-save-url="{{ route('invitation.tab.save', [$invitation, 'streaming']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Streaming</h2><p>Tambahkan tautan streaming aman (HTTPS) untuk tamu yang mengikuti acara jarak jauh.</p>
                <label>URL streaming<input class="form-control" type="url" name="streaming_url" value="{{ $editorData['streaming']['streaming_url'] ?? '' }}" maxlength="500" placeholder="https://..."></label>
                <label>Teks tombol<input class="form-control" name="streaming_label" value="{{ $editorData['streaming']['streaming_label'] ?? 'Tonton siaran langsung' }}" maxlength="100"></label>
            </form>
        </section>

        <section class="editor-tab-content" id="editor-section-15" data-editor-content="15">
            <form data-editor-form data-tab="seo-url" data-save-url="{{ route('invitation.tab.save', [$invitation, 'seo-url']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>SEO & URL</h2><p>Ubah slug URL serta metadata yang dibaca mesin pencari dan aplikasi berbagi tautan.</p>
                <label>Slug URL<div class="url-field"><span>{{ url('/invitation') }}/</span><input class="form-control" name="slug" value="{{ $invitation->slug }}" maxlength="150" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required></div></label>
                <label>Judul SEO<input class="form-control" name="seo_title" value="{{ $seo['seo_title'] ?? $invitation->title }}" maxlength="150"></label>
                <label>Deskripsi SEO<textarea class="form-control" name="seo_description" rows="3" maxlength="300">{{ $seo['seo_description'] ?? '' }}</textarea></label>
            </form>
        </section>
    </div>
    <aside class="editor-preview-panel">
        <div class="preview-toolbar">
            <div class="device-toggle" aria-label="Ukuran preview">
                <button class="active" type="button" data-preview-device="mobile" aria-label="Preview ponsel"><i class="bi bi-phone"></i></button>
                <button type="button" data-preview-device="desktop" aria-label="Preview desktop"><i class="bi bi-display"></i></button>
            </div>
            <span id="previewScale">Ponsel</span>
            <button class="btn btn-sm btn-dashboard-outline" type="button" id="refreshPreview">Muat ulang preview</button>
        </div>
        <div class="live-preview-frame mobile"><iframe id="livePreview" title="Pratinjau undangan" src="{{ route('invitation.preview', $invitation) }}"></iframe></div>
    </aside>
</div>
@endif
</div>
@push('scripts')
<script>
(() => {
    const saveButton = document.getElementById('saveInvitation');
    const saveState = document.getElementById('saveState');
    const preview = document.getElementById('livePreview');
    const previewFrame = document.querySelector('.live-preview-frame');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('[data-editor-form] input[name="_token"]')?.value;
    const dirtyForms = new Set();
    const formStates = new WeakMap();
    let activeSaveCount = 0;
    let publishing = false;
    let saveSequence = 0;

    function stateFor(form) {
        if (!formStates.has(form)) formStates.set(form, { revision: 0, saving: false, timer: null, error: null, pendingSave: null });
        return formStates.get(form);
    }

    function updateMusicSource(form, clearChangedSource = false) {
        const source = form.querySelector('[data-music-source]');
        if (!source) return;

        form.querySelectorAll('[data-music-source-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.musicSourcePanel !== source.value;
        });
        if (!clearChangedSource) return;

        const path = form.querySelector('[name="music[path]"]');
        const previousSource = source.dataset.previousSource;
        if (source.value === 'youtube' || source.value === 'none') {
            path.value = '';
        } else if (source.value === 'library') {
            path.value = form.querySelector('[data-music-library-select]').value;
        } else if (previousSource !== 'upload') {
            path.value = '';
        }
        const previewAudio = form.querySelector('[data-music-preview]');
        if (previewAudio && (source.value === 'youtube' || source.value === 'none')) {
            previewAudio.pause();
            previewAudio.removeAttribute('src');
            previewAudio.classList.add('d-none');
            previewAudio.load();
        }
        source.dataset.previousSource = source.value;
    }

    function reindexRows(list) {
        const label = {
            stories: 'Momen',
            gallery: 'Foto',
            events: 'Acara',
            gift_accounts: 'Rekening',
        }[list.dataset.rowList] || 'Bagian';
        Array.from(list.querySelectorAll(':scope > .editor-repeat-row')).forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
            });
            row.querySelectorAll('[id], [data-upload-target], [data-media-preview]').forEach((element) => {
                ['id', 'data-upload-target', 'data-media-preview'].forEach((attribute) => {
                    if (element.hasAttribute(attribute)) {
                        element.setAttribute(attribute, element.getAttribute(attribute).replace(/-\d+-/g, `-${index}-`));
                    }
                });
            });
            row.querySelector('legend').textContent = `${label} ${index + 1}`;
        });
        list.dataset.nextIndex = String(list.querySelectorAll(':scope > .editor-repeat-row').length);
    }

    function markDirty(form) {
        const state = stateFor(form);
        state.revision += 1;
        state.error = null;
        dirtyForms.add(form);
        saveState.textContent = 'Perubahan akan disimpan otomatis…';
        clearTimeout(state.timer);
        state.timer = setTimeout(() => saveForm(form), 800);
    }

    function reloadPreview() {
        let scrollPosition = 0;
        try {
            scrollPosition = preview.contentWindow.scrollY;
        } catch {
            scrollPosition = 0;
        }
        preview.dataset.restoreScroll = String(scrollPosition);
        const url = new URL(preview.src, window.location.href);
        url.searchParams.set('refresh', String(Date.now()));
        preview.src = url.toString();
    }

    function updateLiveVisualPreview() {
        const form = document.querySelector('[data-editor-form][data-tab="pengaturan-tampilan"]');
        if (!form || !preview.contentDocument?.body) return;

        const body = preview.contentDocument.body;
        form.querySelectorAll('[data-live-theme]').forEach((input) => {
            if (input.type === 'radio' && !input.checked) return;
            const key = input.dataset.liveTheme;
            const value = input.type === 'checkbox' ? input.checked : input.value;
            if (['primary', 'secondary', 'accent'].includes(key)) body.style.setProperty(`--theme-${key}`, value);
            if (key === 'font_heading' || key === 'font_body') body.style.setProperty(`--${key.replace('_', '-')}`, `'${value}'`);
            if (key === 'cover_layout') {
                Array.from(body.classList).filter((className) => className.startsWith('cover-layout-')).forEach((className) => body.classList.remove(className));
                body.classList.add(`cover-layout-${value}`);
            }
            if (key === 'decorations') body.classList.toggle('decorations-disabled', !value);
        });

        const sections = Object.fromEntries(Array.from(form.querySelectorAll('[data-live-section]')).map((input) => [input.dataset.liveSection, input.checked]));
        Object.entries(sections).forEach(([key, enabled]) => {
            const element = body.querySelector(`[data-visual-section="${key}"]`);
            if (element) element.hidden = !enabled;
            if (key === 'countdown') {
                const countdown = body.querySelector('[data-visual-countdown]');
                if (countdown) countdown.hidden = !enabled;
            }
        });

        const order = Array.from(form.querySelectorAll('[data-section-order-item]')).map((item) => item.dataset.sectionKey);
        const sectionElements = Object.fromEntries(order.map((key) => [key, body.querySelector(`[data-visual-section="${key}"]`)]).filter((entry) => entry[1]));
        const slots = Object.values(sectionElements).sort((first, second) => (
            first.compareDocumentPosition(second) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1
        ));
        const anchors = slots.map((element) => {
            const anchor = preview.contentDocument.createComment('visual section order');
            element.replaceWith(anchor);
            return anchor;
        });
        order.filter((key) => sectionElements[key]).forEach((key, index) => {
            if (anchors[index]) anchors[index].replaceWith(sectionElements[key]);
        });
    }

    function updateSaveStatus() {
        if (activeSaveCount > 0) {
            saveState.textContent = 'Menyimpan…';
        } else if (Array.from(dirtyForms).some((form) => stateFor(form).error)) {
            saveState.textContent = Array.from(dirtyForms).map((form) => stateFor(form).error).find(Boolean);
        } else if (dirtyForms.size > 0) {
            saveState.textContent = 'Ada perubahan belum tersimpan';
        } else {
            saveState.textContent = 'Semua perubahan tersimpan';
        }
    }

    document.querySelectorAll('[data-editor-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('[data-editor-tab]').forEach((item) => item.classList.toggle('active', item === tab));
            document.querySelectorAll('[data-editor-content]').forEach((content) => {
                content.classList.toggle('active', content.dataset.editorContent === tab.dataset.editorTab);
            });
        });
    });

    function appendPath(target, path, value) {
        const parts = path.match(/[^[\]]+/g);
        let current = target;
        parts.forEach((part, index) => {
            if (index === parts.length - 1) {
                current[part] = value;
                return;
            }
            const nextIsIndex = /^\d+$/.test(parts[index + 1]);
            current[part] ??= nextIsIndex ? [] : {};
            current = current[part];
        });
    }

    function formDataToObject(form) {
        const data = {};
        const arrayInputs = Array.from(form.querySelectorAll('[data-json-array]'));
        const arrayInputNames = new Set(arrayInputs.map((input) => input.name));
        new FormData(form).forEach((value, key) => {
            if (key !== '_token' && !(value instanceof File) && !arrayInputNames.has(key)) {
                appendPath(data, key, value);
            }
        });
        arrayInputs.forEach((input) => {
            let value;
            try {
                value = JSON.parse(input.value || '[]');
            } catch {
                throw new Error('Daftar galeri harus berupa JSON array yang valid.');
            }
            if (!Array.isArray(value)) throw new Error('Daftar galeri harus berupa JSON array.');
            appendPath(data, input.name, value);
        });
        form.querySelectorAll('[data-boolean]').forEach((input) => {
            appendPath(data, input.name, input.checked);
        });
        return data;
    }

    document.addEventListener('input', (event) => {
        const form = event.target.closest('[data-editor-form]');
        if (form) {
            markDirty(form);
            if (form.dataset.tab === 'pengaturan-tampilan') updateLiveVisualPreview();
        }
    });
    document.addEventListener('change', (event) => {
        const form = event.target.closest('[data-editor-form]');
        if (!form || event.target.matches('[data-upload-kind]')) return;
        if (event.target.matches('[data-music-source]')) updateMusicSource(form, true);
        if (event.target.matches('[data-music-library-select]')) {
            form.querySelector('[name="music[path]"]').value = event.target.value;
            const previewAudio = form.querySelector('[data-music-preview]');
            const previewUrl = event.target.selectedOptions[0]?.dataset.previewUrl;
            if (previewUrl) {
                previewAudio.src = previewUrl;
                previewAudio.classList.remove('d-none');
            } else {
                previewAudio.removeAttribute('src');
                previewAudio.classList.add('d-none');
            }
            previewAudio.load();
        }
        markDirty(form);
        if (form.dataset.tab === 'pengaturan-tampilan') updateLiveVisualPreview();
    });

    document.addEventListener('click', (event) => {
        const moveButton = event.target.closest('[data-move-row]');
        if (moveButton) {
            const row = moveButton.closest('.editor-repeat-row');
            const list = row.parentElement;
            const sibling = moveButton.dataset.moveRow === 'up' ? row.previousElementSibling : row.nextElementSibling;
            if (sibling) {
                list.insertBefore(row, moveButton.dataset.moveRow === 'up' ? sibling : sibling.nextElementSibling);
                reindexRows(list);
                markDirty(moveButton.closest('[data-editor-form]'));
            }
        }

        const moveSectionButton = event.target.closest('[data-move-section]');
        if (moveSectionButton) {
            const row = moveSectionButton.closest('[data-section-order-item]');
            const list = row.parentElement;
            const sibling = moveSectionButton.dataset.moveSection === 'up' ? row.previousElementSibling : row.nextElementSibling;
            if (sibling) {
                list.insertBefore(row, moveSectionButton.dataset.moveSection === 'up' ? sibling : sibling.nextElementSibling);
                const form = moveSectionButton.closest('[data-editor-form]');
                form.querySelector('[data-section-order-value]').value = JSON.stringify(
                    Array.from(list.querySelectorAll('[data-section-order-item]')).map((item) => item.dataset.sectionKey)
                );
                markDirty(moveSectionButton.closest('[data-editor-form]'));
                updateLiveVisualPreview();
            }
        }

        const resetVisualButton = event.target.closest('[data-reset-visual]');
        if (resetVisualButton) {
            const form = resetVisualButton.closest('[data-editor-form]');
            form.querySelectorAll('[data-live-theme]').forEach((input) => {
                const defaultValue = input.dataset.default;
                if (input.type === 'radio') input.checked = input.value === defaultValue;
                else if (input.type === 'checkbox') input.checked = defaultValue === '1';
                else input.value = defaultValue;
            });
            form.querySelectorAll('[data-live-section]').forEach((input) => {
                input.checked = input.dataset.default === '1';
            });
            const orderList = form.querySelector('[data-section-order-list]');
            if (orderList) {
                Array.from(orderList.querySelectorAll('[data-section-order-item]'))
                    .sort((first, second) => Number(first.dataset.defaultOrder) - Number(second.dataset.defaultOrder))
                    .forEach((item) => orderList.appendChild(item));
                form.querySelector('[data-section-order-value]').value = JSON.stringify(
                    Array.from(orderList.querySelectorAll('[data-section-order-item]')).map((item) => item.dataset.sectionKey)
                );
            }
            markDirty(form);
            updateLiveVisualPreview();
        }

        const addButton = event.target.closest('[data-add-row]');
        if (addButton) {
            const form = addButton.closest('[data-editor-form]');
            const template = form.querySelector(`[data-row-template="${addButton.dataset.addRow}"]`);
            const list = form.querySelector(`[data-row-list="${addButton.dataset.addRow}"]`);
            const index = Number(list.dataset.nextIndex || list.children.length);
            const row = template.content.cloneNode(true);
            row.querySelectorAll('[name], [id], [data-upload-target], [data-media-preview]').forEach((element) => {
                ['name', 'id', 'data-upload-target', 'data-media-preview'].forEach((attribute) => {
                    if (element.hasAttribute(attribute)) element.setAttribute(attribute, element.getAttribute(attribute).replaceAll('__INDEX__', String(index)));
                });
            });
            list.appendChild(row);
            reindexRows(list);
            markDirty(form);
        }

        const removeButton = event.target.closest('[data-remove-row]');
        if (removeButton) {
            const form = removeButton.closest('[data-editor-form]');
            const list = removeButton.closest('[data-row-list]');
            removeButton.closest('.editor-repeat-row').remove();
            reindexRows(list);
            markDirty(form);
        }

        const clearButton = event.target.closest('[data-clear-media]');
        if (clearButton) {
            const input = document.getElementById(clearButton.dataset.clearMedia);
            input.value = '';
            document.querySelector(`[data-media-preview="${clearButton.dataset.clearMedia}"]`).classList.add('d-none');
            markDirty(clearButton.closest('[data-editor-form]'));
        }
    });

    document.querySelectorAll('[data-editor-form]').forEach((form) => updateMusicSource(form));
    preview.addEventListener('load', () => {
        const scrollPosition = Number(preview.dataset.restoreScroll || 0);
        if (scrollPosition > 0) preview.contentWindow.scrollTo(0, scrollPosition);
        updateLiveVisualPreview();
    });

    document.addEventListener('change', async (event) => {
        const fileInput = event.target.closest('[data-upload-kind]');
        if (!fileInput || !fileInput.files.length) return;

        const form = fileInput.closest('[data-editor-form]');
        if (fileInput.dataset.uploadKind === 'audio') {
            const source = form.querySelector('[data-music-source]');
            source.value = 'upload';
            updateMusicSource(form, true);
        }
        const upload = new FormData();
        upload.append('_token', csrf);
        upload.append('kind', fileInput.dataset.uploadKind);
        upload.append('file', fileInput.files[0]);
        saveState.textContent = 'Mengunggah file…';
        fileInput.disabled = true;
        try {
            const response = await fetch(form.dataset.uploadUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: upload,
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || 'File gagal diunggah.');

            document.getElementById(fileInput.dataset.uploadTarget).value = result.path;
            const image = document.querySelector(`[data-media-preview="${fileInput.dataset.uploadTarget}"]`);
            if (image) {
                image.src = result.url;
                image.classList.remove('d-none');
            }
            markDirty(form);
        } catch (error) {
            saveState.textContent = error instanceof Error ? error.message : 'File gagal diunggah.';
        } finally {
            fileInput.disabled = false;
        }
    });

    async function saveForm(form) {
        const state = stateFor(form);
        if (state.saving) return state.pendingSave;

        const savedRevision = state.revision;
        const mySequence = ++saveSequence;
        state.saving = true;
        activeSaveCount += 1;
        saveButton.disabled = true;
        updateSaveStatus();
        state.pendingSave = (async () => {
            try {
                const response = await fetch(form.dataset.saveUrl, {
                    method: 'PUT',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(formDataToObject(form)),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || 'Perubahan gagal disimpan.');

                state.error = null;
                if (state.revision === savedRevision) dirtyForms.delete(form);
                const title = form.querySelector('[name="title"]');
                if (title) document.querySelector('.editor-header h1').textContent = title.value;
                reloadPreview();
                // Guided Builder hook (Phase 3.3 + B1): one additive event, emitted only after the
                // save response has been accepted. Carries save metadata plus server-evaluated
                // progress so the tutorial engine can refresh the checklist without a reload.
                document.dispatchEvent(new CustomEvent('editor:saved', {
                    detail: {
                        tab: form.dataset.tab,
                        revision: savedRevision,
                        saved: true,
                        sequence: mySequence,
                        progress: result.progress ?? null,
                        contentReady: result.contentReady ?? null,
                        taskCompletion: result.taskCompletion ?? null,
                    },
                }));
                return true;
            } catch (error) {
                state.error = error instanceof Error ? error.message : 'Perubahan gagal disimpan.';
                saveState.textContent = state.error;
                return false;
            } finally {
                state.saving = false;
                activeSaveCount -= 1;
                saveButton.disabled = activeSaveCount > 0;
                if (state.revision !== savedRevision && dirtyForms.has(form)) {
                    state.timer = setTimeout(() => saveForm(form), 150);
                } else {
                    updateSaveStatus();
                }
            }
        })();
        return state.pendingSave;
    }

    saveButton.addEventListener('click', () => {
        const active = document.querySelector('[data-editor-content].active');
        const form = active?.querySelector('[data-editor-form]');
        if (form) {
            clearTimeout(stateFor(form).timer);
            saveForm(form);
        }
    });

    document.querySelectorAll('[data-preview-device]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-preview-device]').forEach((item) => item.classList.toggle('active', item === button));
            previewFrame.classList.toggle('mobile', button.dataset.previewDevice === 'mobile');
            previewFrame.classList.toggle('desktop', button.dataset.previewDevice === 'desktop');
            document.getElementById('previewScale').textContent = button.dataset.previewDevice === 'mobile' ? 'Ponsel' : 'Desktop';
        });
    });
    document.getElementById('refreshPreview').addEventListener('click', () => {
        reloadPreview();
    });
    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            const status = document.querySelector('[data-share-status]');
            try {
                await navigator.clipboard.writeText(button.dataset.copyLink);
                status.textContent = 'Link berhasil disalin.';
            } catch {
                status.textContent = 'Link tidak dapat disalin. Salin URL pada kolom di samping.';
            }
        });
    });
    document.querySelector('[data-publish-form]')?.addEventListener('submit', async (event) => {
        if (publishing) return;
        event.preventDefault();
        const form = event.currentTarget;
        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        let allSaved = true;
        for (let attempt = 0; dirtyForms.size > 0 && attempt < 5; attempt += 1) {
            const forms = Array.from(dirtyForms);
            const results = await Promise.all(forms.map((dirtyForm) => {
                clearTimeout(stateFor(dirtyForm).timer);
                return saveForm(dirtyForm);
            }));
            if (results.some((saved) => !saved)) {
                allSaved = false;
                break;
            }
        }
        if (allSaved && dirtyForms.size === 0 && activeSaveCount === 0) {
            publishing = true;
            form.submit();
        } else {
            saveState.textContent = 'Simpan gagal atau masih berjalan. Perbaiki kesalahan sebelum mempublikasikan.';
            submitButton.disabled = false;
        }
    });
    window.addEventListener('beforeunload', (event) => {
        if (dirtyForms.size > 0) event.preventDefault();
    });
})();
</script>
@endpush
@push('scripts')
{{-- Guided Builder tutorial engine (Phase 3.3): static file, no bundler, runs after the editor script. --}}
<script src="{{ asset('js/invitation-guide.js') }}" defer></script>
@endpush
@endsection
