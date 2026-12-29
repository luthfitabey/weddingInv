# PHASE 3.1 — User Invitation Editor UX Audit & Guided Invitation Builder Design

- **Project:** Elea's Invitation (`A:\project\Wedding\weddingInv`)
- **Framework:** Laravel 13 (PHP 8.5.10), Blade + CSS/JS klasik (tanpa bundler untuk editor)
- **Phase:** 3.1
- **Mode:** Deep Audit + UX Design + Documentation **ONLY**
- **Tanggal audit:** 2026-12-29
- **Status:** AUDIT SELESAI — **tidak ada perubahan source code, database, migration, konfigurasi, dependency, atau UI**
- **Koreksi:** dokumen ini telah diperbarui dengan **PHASE 3.1 — FINAL CORRECTION REGISTER** (2026-12-30, dokumentasi saja; source code & database tidak diubah). Koreksi diterapkan pada §11–§23 (A1–A4, B1–B3, C1–C5, D1–D6, E1–E2, F1–F6, G, H, I1–I5, J, K, L).

> **Catatan kejujuran laporan:** seluruh temuan diverifikasi langsung dari source code (path + nomor baris disertakan).
> Tidak ada hasil test otomatis yang diklaim, karena shell terintegrasi memutus perintah berjalan panjang (§20.3).
> Tidak ada file database yang diubah dan tidak ada perintah destruktif dijalankan.

---

## 1. Executive Summary

Editor undangan saat ini adalah **editor tab datar 16 bagian**
(`resources/views/mockup/user/editor.blade.php:80-441`) untuk template registry/statis, dan
**editor 1 tab ("Komponen template")** (`resources/views/mockup/user/dynamic-editor-fields.blade.php:1-81`)
untuk template dinamis (`invitations.template_version_id` terisi).

Temuan utama:

1. **Tidak ada pemandu, tidak ada progres, tidak ada urutan kerja.** Sidebar hanya daftar 16 tombol berurutan
   (`editor.blade.php:82-90`) tanpa status selesai/belum. Tidak ada kode tutorial/wizard/progress/localStorage apa pun
   (grep `app/**`, `resources/views/**`, `public/js/**`, `resources/js/**` → hanya 1 false-positive di
   `public/css/accounting-mockup.css`).
2. **Aturan "siap publikasi" sudah ada di backend tetapi tidak pernah tampil di UI.**
   `UserInvitationController::validatePublishContent()` (`app/Http/Controllers/UserInvitationController.php:358-412`)
   memvalidasi dua aturan berbeda (template dinamis vs statis). Pengguna hanya melihat kegagalannya **setelah** menekan
   "Publikasikan", berupa daftar error di atas editor (`editor.blade.php:64-66`) tanpa tahu tab mana yang harus dibuka.
3. **Pekerjaan disimpan dengan autosave per tab.** `markDirty()` debounce 800 ms (`editor.blade.php:513-521`) →
   `saveForm()` PUT ke `invitation.tab.save` (`editor.blade.php:802-843`) → respons
   `{"saved":true,"status":"Tersimpan"}` (`UserInvitationController.php:340`). Setiap simpan sukses me-reload iframe
   preview (`editor.blade.php:825` → `523-534`).
4. **Dua bentuk editor harus ditangani Guided Builder.** Bila `template_version_id` tidak null, seluruh 16 tab statis
   **tidak dirender sama sekali** (`editor.blade.php:73-79`). Dampaknya: undangan template dinamis tidak punya UI untuk
   `pengaturan-tampilan`, `seo-url`, `ucapan`, `rsvp`, `amplop-digital`, galeri, cerita, maupun musik — hanya field yang
   dideklarasikan template (`dynamic-editor-fields.blade.php:14-66`). **Dicatat, tidak diperbaiki di fase ini.**
5. **Duplikasi konsep yang membingungkan:**
   - Slug URL ada di dua tab: "Data utama" (`editor.blade.php:105`) **dan** "SEO & URL" (`editor.blade.php:424`);
     backend menulis `invitations.slug` dari dua tab berbeda (`UserInvitationController.php:243-245` dan `263-265`).
   - Lokasi ada di dua tempat: tab "Lokasi" (`editor.blade.php:149-157`) dan field venue/address/maps per acara
     (`editor.blade.php:260-267`). Saat render, `lokasi` hanya menjadi **fallback**
     (`PublicInvitationController.php:87-90`).
6. **Tab `daftar-rekening` adalah alias backend tanpa UI.** Diterima di controller
   (`UserInvitationController.php:247-252`), `InvitationTabRequest.php:122-130`, dan `InvitationMediaService.php:23`,
   tetapi tidak ada di Blade.
7. **Dead code kecil:** cabang `if ($tab === 'rsvp')` di dalam blok array tab
   (`UserInvitationController.php:300-305`) tidak pernah tereksekusi karena `'rsvp'` tidak ada dalam daftar
   (`UserInvitationController.php:247-252`); `rsvp` ditangani `elseif` di `325-330`. Tanpa dampak fungsional.
8. **Semua payload & kontrak API editor layak dipertahankan.** 17 tab id, nama field, validasi, batas ukuran upload, dan
   aturan otorisasi sudah stabil serta diuji (`tests/Feature/InvitationEditorTest.php`).

**Rancangan yang direkomendasikan:** Guided Invitation Builder sebagai **lapisan UI (overlay) di atas editor yang ada**,
6 tahap, pemetaan 1:1 ke tab lama, progres **dihitung dari data tersimpan**, Mode Panduan + Mode Bebas, **tanpa
perubahan backend wajib**.

**Final readiness:** **CONDITIONAL GO** — lanjut Phase 3.2 setelah seluruh syarat pada §23 diselesaikan (keputusan produk, persetujuan rumus/definisi, baseline PHPUnit dijalankan, dan koreksi kritis dokumen diterapkan).

---

## 2. Git Status dan Baseline

| Perintah | Hasil |
|---|---|
| `git rev-parse --abbrev-ref HEAD` | `master` |
| `git log -1 --format='%H %ad %s' --date=iso` | `5315466021e308d8194b975d3d497447cdfedeaa` · `2026-12-26 20:46:02 +0700` · subject `phase` |
| `git status --porcelain=v1 -b` | `## master...origin/master [ahead 2]` — **tidak ada perubahan lokal, tidak ada untracked** |
| `git log --oneline -3` | `5315466 phase`, `ae91c42 arch`, `eb9e58b MCP` |
| `git -C A:\project\Wedding rev-parse --show-toplevel` | `fatal: not a git repository` → repo root = `A:\project\Wedding\weddingInv` |

- **Working tree bersih** sebelum dan sesudah audit.
- **Catatan:** root repo berisi file scratch yang sudah ter-track dari sesi sebelumnya
  (`__assets_list.txt`, `__audit1__.txt`, `__build__.txt`, `__config_list__.txt`, `__diff_stat.txt`,
  `__git_status__.txt`, `__imgdir.txt`, `__listing__.txt`, `__log__.txt`, `__phpunit__.txt`, `__shell_probe.txt`,
  `__videos__.txt`). File tersebut **bukan dibuat Phase 3.1** dan **tidak disentuh**.
- **Perintah terlarang yang TIDAK dijalankan:** `git reset`, `git clean`, `git stash`, destructive checkout,
  `php artisan migrate:fresh`, `php artisan db:wipe`, `schema:drop`, commit, push.
- **Runtime:** `php -v` → PHP 8.5.10 (cli) ZTS + OPcache. `composer.json` memakai PHPUnit 12; **tidak ada**
  Laravel Dusk / Pest / Playwright.

---

## 3. Existing Editor Architecture

### 3.1 Alur halaman

```
public.templates (katalog) → public.template (detail)
      └─ POST invitation.create {template_id}            routes/web.php:107
           └─ UserInvitationController::create()          UserInvitationController.php:48-118
                ├─ claimTemplate(user, template)           :75   (entitlement + kuota template)
                ├─ cek invitation_quota                    :83-88
                ├─ generate slug unik                      :90-95
                ├─ Invitation::create(status=draft,        :97-106
                │        template_version_id = dynamic ?)
                ├─ InvitationContent 'pengaturan-tampilan' :107-114
                │     { theme: defaultValues(schema), visual_schema: schema }
                └─ redirect → invitation.editor            :116

GET /dashboard/invitations/{invitation}/editor            routes/web.php:108
      └─ UserInvitationController::editor()               :120-139
           ├─ Gate::authorize('view', $invitation)        :125
           ├─ load template, contents, events, stories,
           │       galleries, music, giftAccounts,
           │       templateVersion                        :126-129
           ├─ visualConfig = configurationForInvitation() :130
           └─ view('mockup.user.editor', [
                  invitation, editorData, musicLibrary,
                  visualConfig, visualValues ])           :132-138
```

`editorData` = `contents->keyBy('tab')->map(fn ($c) => $c->data)` (`UserInvitationController.php:134`).
Artinya **isi tiap tab disimpan sebagai satu baris JSON** di `invitation_contents.data`
(migration `2026_11_30_000003_create_invitations_tables.php:25-32`, unique `(invitation_id, tab)`), kecuali data yang
punya tabel sendiri.

### 3.2 Peta penyimpanan per jenis data

| Data | Tabel | Kolom penting | Bukti |
|---|---|---|---|
| Identitas undangan | `invitations` | `title`, `slug`, `event_type`, `guest_name`, `status`, `published_at`, `rsvp_enabled`, `rsvp_maybe_enabled`, `wishes_enabled`, `template_version_id` | `2026_11_30_000003...:11-23`, `2026_11_30_090000...:11-15`, `2026_12_02_034000...:33-38` |
| Isi tab (JSON) | `invitation_contents` | `tab`, `data` (json) | `2026_11_30_000003...:25-32` |
| Susunan acara | `invitation_events` | `type`,`name`,`starts_at`,`venue_name`,`address`,`maps_url`,`sort_order` | `...:34-45` |
| Kisah cinta | `invitation_stories` | `title`,`date_label`,`body`,`image_path`,`sort_order` | `...:47-56` |
| Galeri | `invitation_galleries` | `path`,`caption`,`sort_order` | `...:58-65` |
| Musik | `invitation_musics` | `title`,`path`,`autoplay`,`music_track_id` | `...:67-74`, `2026_12_02_033246...`, `InvitationMusic.php:9` |
| Amplop digital | `gift_accounts` | `type`,`provider_name`,`account_number`,`account_name`,`qris_path` | `...:76-85` |
| Field dinamis | `invitation_contents` tab `custom-fields` | `data.custom_fields{key}` | `UserInvitationController.php:253-261` |
| Snapshot skema visual | `invitation_contents` tab `pengaturan-tampilan` | `data.visual_schema` | `TemplateVisualConfigurationService.php:60-84` |

### 3.3 Dua bentuk editor (cabang Blade)

`resources/views/mockup/user/editor.blade.php:73-79`:

```blade
@if($templateVersion)
    @include('mockup.user.dynamic-editor-fields', [...])      // 1 tab: "Komponen template"
@else
    <div class="editor-layout"> … 16 tab statis … </div>      // 80-441
@endif
```

- `$templateVersion = $invitation->templateVersion` (`editor.blade.php:33`).
- `template_version_id` diisi hanya bila `template->source_type === 'dynamic'` (`UserInvitationController.php:62-64`).
- **Konsekuensi rancangan:** Guided Builder wajib punya dua varian struktur langkah (lihat §11.2).

### 3.4 State & interaksi frontend (satu `<script>` inline)

Skrip editor **tidak** memakai Vite (`resources/js/app.js` hanya `//`, `vite.config.js:8-10`). Semua perilaku editor ada
di `editor.blade.php:443-907` dalam `@push('scripts')`; CSS di `public/css/user-dashboard.css` (dimuat
`layouts/user-dashboard.blade.php:12`).

| Mekanisme | Lokasi | Ringkasan |
|---|---|---|
| Registry form | `editor.blade.php:99` dll. | `<form data-editor-form data-tab="<tab-id>" data-save-url data-upload-url>` |
| State per form | `457-460` | WeakMap `{revision, saving, timer, error, pendingSave}` |
| Dirty tracking | `513-521` | `markDirty()` → `dirtyForms.add(form)` + debounce **800 ms** → `saveForm()` |
| Simpan manual | `845-852` | `#saveInvitation` ("Simpan bagian ini") menyimpan form tab aktif saja |
| Serialisasi | `600-637` | `formDataToObject()`: bracket-path → nested; `data-boolean` → boolean; `data-json-array` → JSON array |
| Simpan | `802-843` | `fetch(PUT data-save-url)` JSON; sukses → hapus dari `dirtyForms`, update `<h1>`, `reloadPreview()` |
| Indikator simpan | `579-589` | 4 status: "Menyimpan…" / error / "Ada perubahan belum tersimpan" / "Semua perubahan tersimpan" |
| Preview | `523-534`, `757-761` | iframe `#livePreview` src `invitation.preview`; reload `?refresh=<ts>` + restore scroll |
| Live visual | `536-577` | menulis CSS var & `data-visual-section` ke `preview.contentDocument` |
| Upload | `763-800` | `fetch(POST data-upload-url)` multipart → `{path,url}` → hidden input + `<img data-media-preview>` |
| Baris berulang | `667-754` | `data-add-row` + `<template>` + `data-move-row` + `data-remove-row`; `reindexRows()` (490-511) |
| Switch tab | `591-598` | toggle `.active` pada `[data-editor-tab]` / `[data-editor-content]` — **semua form tetap di DOM** |
| Publish intercept | `876-901` | submit ditahan → simpan semua form dirty (maks 5 putaran) → `form.submit()` |
| Guard keluar | `902-904` | `beforeunload` bila `dirtyForms.size > 0` |
| Device preview | `854-861` | toggle `.mobile` / `.desktop` pada `.live-preview-frame` |

### 3.5 CSS editor (ringkas)

`public/css/user-dashboard.css` (satu file, baris panjang):

- `:12` `.editor-layout{height:calc(100vh - 185px);min-height:620px;grid-template-columns:220px minmax(280px,390px) minmax(350px,1fr)}`,
  `.editor-tabs`, `.editor-form-panel{overflow-y:auto}`, `.editor-tab-content{display:none}` / `.active{display:block}`,
  `.editor-preview-panel`, `.live-preview-frame.mobile{280×520}`, `.live-preview-frame.desktop{min(620px,100%-20px)×420}`.
- `:16` (`max-width:1100px`) grid → `190px 320px minmax(320px,1fr)`.
- `:17` (`max-width:900px`) grid → `170px 1fr`; `.editor-preview-panel{grid-column:1/-1;min-height:560px}`.
- `:18` (`max-width:575px`) `.editor-layout{display:block}`; `.editor-tabs{max-height:230px;overflow-y:auto}`;
  `.editor-form-panel{min-height:430px}`; `.live-preview-frame.mobile{width:250px}`.
- `:20-44` utilitas: `.editor-tools`, `.editor-fieldset`, `.editor-repeat-row`, `.editor-remove-row`,
  `.editor-row-actions`, `.editor-check`, `.editor-media-preview`, `.published-invitation-share`,
  `.visual-color-options`, `.editor-move-row`.

**Tidak ada** class CSS untuk langkah, progres, tutorial, spotlight, atau popover. Lapisan Guided Builder harus
**menambah** CSS baru (aditif) tanpa menghapus class lama.

---

## 4. Route Inventory (editor-related)

Semua route editor berada di grup `middleware(['auth','active','verified'])`
(`routes/web.php:105`) — **tanpa** `role:` sehingga semua user terautentikasi + terverifikasi + aktif boleh mencoba,
dan pembatasan kepemilikan terjadi di controller/policy.

| # | Route name | Method | URL | Controller@method | Middleware | Authorization |
|---|---|---|---|---|---|---|
| 1 | `invitation.index` | GET | `/dashboard/invitations` | `UserInvitationController@index` (`:36-46`) | auth, active, verified | query `where('user_id', auth()->id())` |
| 2 | `invitation.create` | POST | `/dashboard/invitations` | `@create` (`:48-118`) | auth, active, verified | `Template` aktif + `access->claimTemplate()`; `abort_unless($template, 403)` (`:61`) |
| 3 | `invitation.editor` | GET | `/dashboard/invitations/{invitation}/editor` | `@editor` (`:120-139`) | auth, active, verified | `Gate::authorize('view', $invitation)` (`:125`) → `InvitationPolicy::view` (`InvitationPolicy.php:11-14`) |
| 4 | `invitation.preview` | GET | `/dashboard/invitations/{invitation}/preview` | `PublicInvitationController@preview` (`:35-45`) | auth, active, verified | `Gate::authorize('view', $invitation)` (`:42`) |
| 5 | `invitation.media.upload` | POST | `/dashboard/invitations/{invitation}/media` | `@uploadMedia` (`:180-226`) | auth, active, verified | `Gate::authorize('update', $invitation)` (`:182`) |
| 6 | `invitation.tab.save` | PUT | `/dashboard/invitations/{invitation}/tabs/{tab}` | `@saveTab` (`:228-341`) | auth, active, verified | `InvitationTabRequest::authorize()` (`InvitationTabRequest.php:17-24`) **dan** `Gate::authorize('update')` (`:236`) |
| 7 | `invitation.publish` | POST | `/dashboard/invitations/{invitation}/publish` | `@publish` (`:348-356`) | auth, active, verified | `Gate::authorize('publish')` (`:350`) → owner **+** `AccessService::hasTemplateAccess` (`InvitationPolicy.php:26-30`) |
| 8 | `invitation.unpublish` | POST | `/dashboard/invitations/{invitation}/unpublish` | `@unpublish` (`:414-421`) | auth, active, verified | `Gate::authorize('update')` (`:416`) |
| 9 | `invitation.destroy` | DELETE | `/dashboard/invitations/{invitation}` | `@destroy` (`:423-431`) | auth, active, verified | `Gate::authorize('delete')` (`:425`) |
| 10 | `invitation.public` | GET | `/invitation/{slug}` | `PublicInvitationController@show` (`:19-33`) | publik | hanya `status = published` (`:29`), draft → 404 |
| 11 | `invitation.rsvp` | POST | `/invitation/{slug}/rsvp` | `InvitationEngagementController@submitRsvp` | throttle:5,1 | publik, token tamu |
| 12 | `invitation.wishes` | POST | `/invitation/{slug}/wishes` | `InvitationEngagementController@submitWish` | throttle:5,1 | publik, moderasi |

Route pendukung yang tertaut dari editor (`editor.blade.php:67-72`, `91-95`, `290`, `300`):

| Route name | Method | URL | Bukti |
|---|---|---|---|
| `invitation.guests.index` | GET | `/dashboard/invitations/{invitation}/guests` | `routes/web.php:116` |
| `invitation.rsvps.index` | GET | `.../rsvps` | `routes/web.php:133` |
| `invitation.wishes.index` | GET | `.../wishes` | `routes/web.php:135` |
| `invitation.engagement-settings` | PATCH | `.../engagement-settings` | `routes/web.php:138` |

**Catatan penting:**

- **Tidak ada route "pilih/ganti template" untuk undangan yang sudah dibuat.** Template dipilih sebelum editor
  (`invitation.create`, `routes/web.php:107`; tombol di `resources/views/public/template-detail.blade.php:7`,`:10`,
  `mockup/user/dashboard.blade.php:57`, `mockup/user/invitations.blade.php:6`). Ini berdampak pada desain
  "STEP 1 — PILIH DESAIN" (§11.1).
- **Tidak ada endpoint progres/checklist.** Progres harus dihitung dari data yang sudah dimuat `editor()` atau
  ditambahkan endpoint baru (opsional, §17.6).

---

## 5. Blade Inventory

| File | Baris | Peran di editor |
|---|---|---|
| `resources/views/mockup/user/editor.blade.php` | 908 | **Editor utama.** Preamble `@php` (3-36), header + aksi (38-63), error (64-66), toolbar tools (67-72), cabang dinamis/statis (73-79), sidebar 16 tab (81-96), panel form 16 seksi (97-429), panel preview (430-440), seluruh JS (443-907) |
| `resources/views/mockup/user/dynamic-editor-fields.blade.php` | 81 | **Editor template dinamis** (partial). Sidebar 1 tab (2-7), form `custom-fields` (10-67), panel preview (70-80) |
| `resources/views/layouts/user-dashboard.blade.php` | 53 | Layout: sidebar dashboard (16-32), topbar (34-42), `@yield('content')` (43), Bootstrap JS (46), `@stack('scripts')` (51) |
| `resources/views/mockup/user/invitations.blade.php` | 35 | Daftar undangan + tombol "Buat Undangan" (6) dan link Editor/Tamu/RSVP/Ucapan (20-26) |
| `resources/views/mockup/user/dashboard.blade.php` | 65 | Dashboard user: kartu template + "Gunakan Template" (57) |
| `resources/views/components/brand-logo.blade.php` | – | Logo di sidebar layout (17) |
| `resources/views/templates/{minimalist-elegant,floral-romantic,classic-luxury,traditional-javanese,modern-contemporary}/index.blade.php` | – | View undangan statis yang dirender preview/publik lewat `InvitationRenderer` (`InvitationRenderer.php:16-26`, `config/invitation_templates.php:60,86,108,130,152`) |
| `resources/views/templates/_shared/document.blade.php` | – | Kerangka dokumen undangan (dipakai template statis) |
| `resources/views/templates/dynamic.blade.php` | – | View undangan dinamis (`DynamicTemplateRenderer.php:32-38`) |

**Tidak ada Blade partial editor lain** (tidak ada `partials/editor*`, tidak ada komponen `<x-editor-*>`).
Semua markup 16 tab berada dalam satu file `editor.blade.php` (97-429).

---

## 6. JavaScript / CSS Inventory

| Asset | Lokasi | Dipakai editor? | Keterangan |
|---|---|---|---|
| Skrip editor (inline) | `resources/views/mockup/user/editor.blade.php:443-907` | ✅ | satu IIFE `(() => { … })()`, ~465 baris, tanpa namespace; semua handler lewat delegasi event `document` |
| `public/css/user-dashboard.css` | 19.326 byte | ✅ | dimuat `layouts/user-dashboard.blade.php:12`; seluruh style editor ada di sini |
| Bootstrap 5.3.8 CSS/JS | CDN (`layouts/user-dashboard.blade.php:10`,`46`) | ✅ | grid, form, toast |
| Bootstrap Icons 1.13.1 | CDN (`:11`) | ✅ | ikon `bi-*` |
| Google Fonts (Cormorant Garamond, Inter) | CDN (`:9`) | ✅ | font editor + undangan |
| `public/js/home.js` | 3.558 byte | ❌ | landing page publik saja |
| Vite bundle `public/build/*` | manifest + `app-*.css/js` | ❌ | `resources/js/app.js` = `//`, tidak dipakai editor |
| `public/css/invitation.css`, `public/css/site.css` | – | ❌ | style halaman undangan |

**Ketiadaan yang perlu dicatat:**

- Tidak ada `localStorage` / `sessionStorage` di seluruh aplikasi (hasil grep) → tidak ada state UI editor yang persisten.
- Tidak ada library tour (Shepherd/Intro.js/Driver.js); `package.json:9-15` hanya Tailwind/Vite.
- Tidak ada mekanisme "step"/"wizard"/"progress" di CSS maupun JS.

**Konsekuensi:** seluruh lapisan Guided Builder harus ditulis sebagai **script klasik baru**
(mis. `public/js/invitation-guide.js`) + **CSS aditif** (mis. `public/css/invitation-guide.css`), karena halaman editor
tidak memakai bundler. Tidak perlu mengubah `vite.config.js`.

---

## 7. Complete Tab & Feature Inventory

### 7.1 Tab yang benar-benar tampil kepada user

Sumber tunggal: daftar label di `editor.blade.php:82-86` (16 item) → `data-editor-tab` index `0..15`
(`:87-89`) → `<section data-editor-content="{index}">`
(`:98,109,126,137,149,159,187,211,254,282,294,304,335,402,411,420`).
Template dinamis: 1 tombol "Komponen template" (`dynamic-editor-fields.blade.php:3-5`).

| Index | Label sidebar | `data-tab` (payload) | Section |
|---|---|---|---|
| 0 | Data utama | `data-utama` | `editor.blade.php:98-107` |
| 1 | Profil pasangan | `profil-pasangan-pengundang` | `109-124` |
| 2 | Foto utama | `foto-utama` | `126-135` |
| 3 | Detail acara | `detail-acara` | `137-147` |
| 4 | Lokasi | `lokasi` | `149-157` |
| 5 | Kisah cinta | `cerita-perjalanan` | `159-185` |
| 6 | Galeri foto | `galeri-foto` | `187-209` |
| 7 | Musik latar | `musik` | `211-252` |
| 8 | Susunan acara | `susunan-acara` | `254-280` |
| 9 | RSVP | `rsvp` | `282-292` |
| 10 | Ucapan & doa | `ucapan` | `294-302` |
| 11 | Amplop digital | `amplop-digital` | `304-333` |
| 12 | Tampilan & tema | `pengaturan-tampilan` | `335-400` |
| 13 | Quote | `quote` | `402-409` |
| 14 | Streaming | `streaming` | `411-418` |
| 15 | SEO & URL | `seo-url` | `420-428` |
| – | Komponen template (hanya dinamis) | `custom-fields` | `dynamic-editor-fields.blade.php:9-68` |

Tab `daftar-rekening` **tidak** ada di Blade tetapi diterima backend (`UserInvitationController.php:247-252`,
`InvitationTabRequest.php:122-130`).

### 7.2 Tabel inventaris field/fitur

Status: `AKTIF` = tampil + tersimpan + dirender; `AKTIF-SEBAGIAN` = ada catatan; `BACKEND-ONLY`; `MATI`.

#### Tab 0 — `data-utama` (Data utama)

| Field | Blade | JS | Route/Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `title` | `:102` | `formDataToObject` `600-637`, PUT `813` | `saveTab` `242-246` | `sometimes,string,max:150` (`InvitationTabRequest.php:33`) | `invitations.title` | AKTIF |
| `event_type` | `:103` | – | `242-246` | `sometimes,string,max:50` (`:41`) | `invitations.event_type` | AKTIF |
| `guest_name` | `:104` | – | `242-246` | `sometimes,string,max:150` (`:42`) | `invitations.guest_name` | AKTIF |
| `slug` | `:105` | – | `242-246` | `regex ^[a-z0-9]+(-[a-z0-9]+)*$`, `unique` ignore self (`:34-40`) | `invitations.slug` | AKTIF (duplikat tab 15) |

#### Tab 1 — `profil-pasangan-pengundang` (Profil pasangan)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `couple[0..1][name]` | `:115` | – | `247-252`,`324` | `required,string,max:150` (`:51`) | `invitation_contents(tab).data.couple[*].name` | AKTIF |
| `couple[*][nickname]` | `:116` | – | idem | `required,max:80` (`:52`) | JSON | AKTIF |
| `couple[*][parents]` | `:117` | – | idem | `nullable,max:300` (`:53`) | JSON | AKTIF |
| `couple[*][instagram]` | `:118` | – | idem | `nullable,max:255` (`:54`) | JSON | AKTIF |
| `couple[*][photo]` | `:119-120` | upload `763-800` | + `mediaPathRule` (`:259-267`) | `nullable,max:255`, path wajib `invitations/{id}/media/…` (`:55`) | JSON + `public` disk | AKTIF |

#### Tab 2 — `foto-utama`

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `cover_image` | `:130-132` | upload + `data-clear-media` `747-753` | `247-252` | `nullable,max:255` + `mediaPathRule` (`:58`) | JSON | AKTIF |

#### Tab 3 — `detail-acara`

| Field | Blade | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|
| `intro_title` | `:141` | `247-252` | `nullable,max:150` (`:61`) | JSON | AKTIF |
| `message_opening` | `:142` | idem | `nullable,max:2000` (`:62`) | JSON | AKTIF |
| `schedule_title` | `:143` | idem | `nullable,max:150` (`:63`) | JSON | AKTIF |
| `additional_information` | `:144` | idem | `nullable,max:2000` (`:65`) | JSON | AKTIF |
| `message_closing` | `:145` | idem | `nullable,max:2000` (`:64`) | JSON | AKTIF |

#### Tab 4 — `lokasi`

| Field | Blade | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|
| `location_name` | `:153` (fallback `$events->first()?->venue_name`) | `247-252` | `nullable,max:150` (`:68`) | JSON | AKTIF |
| `address` | `:154` (fallback event) | idem | `nullable,max:500` (`:69`) | JSON | AKTIF |
| `maps_url` | `:155` (fallback event) | idem | `nullable,url,max:500` + `httpsUrlRule` (`:70`, `269-276`) | JSON | AKTIF |

#### Tab 5 — `cerita-perjalanan` (Kisah cinta)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `stories[*][title]` | `:166` (template `:177`) | add/move/remove `667-754`; `reindexRows` `490-511` | `saveTab` `267-272` (delete + recreate, `sort_order=index`) | `required,max:150` (`:74`) | `invitation_stories.title` | AKTIF |
| `stories[*][date_label]` | `:167` (`:178`) | idem | idem | `nullable,max:100` (`:75`) | `invitation_stories.date_label` | AKTIF |
| `stories[*][body]` | `:168` (`:179`) | idem | idem | `required,max:3000` (`:76`) | `invitation_stories.body` | AKTIF |
| `stories[*][image_path]` | `:169-171` (`:180-182`) | upload | idem | `nullable,max:255` + `mediaPathRule` (`:77`) | `invitation_stories.image_path` | AKTIF |
| Batas jumlah | `:162` teks "Maksimal 30" | – | – | `stories: array,max:30` (`:73`) | – | AKTIF |

#### Tab 6 — `galeri-foto` (Galeri foto)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `gallery[*][path]` | `:194-196` (`:203-205`) | add/move/remove | `saveTab` `273-281` + **`assertGalleryQuota`** (`:276`) | `required,max:255` + `mediaPathRule` (`:82`) | `invitation_galleries.path` | AKTIF |
| `gallery[*][caption]` | `:197` (`:206`) | idem | idem | `nullable,max:150` (`:81`) | `invitation_galleries.caption` | AKTIF |
| Kuota galeri | `:190` teks "Batas foto mengikuti paket aktif" | – | `AccessService::assertGalleryQuota` (`AccessService.php:405-423`) | `gallery_quota` dari `UserPackageSubscription::quota()` | – | AKTIF |
| Batas jumlah | – | – | – | `gallery: array,max:50` (`:80`) | – | AKTIF |

#### Tab 7 — `musik` (Musik latar)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `music[source_type]` | `:216-221` | `updateMusicSource` `462-488` | `saveTab` `282-293` | `required, in:upload,library,youtube,none` (`:97`) | JSON `musik.music.source_type` | AKTIF |
| `music[title]` | `:223` | – | idem | `nullable,max:150` (`:98`) | `invitation_musics.title` | AKTIF |
| `music[path]` (upload) | `:225`, hidden `:244` | upload `763-800` (audio → paksa `source_type=upload`, `768-772`) | idem | `nullable,max:255` + `musicPathRule` (`:99`, `278-321`) | `invitation_musics.path` + `music_track_id` (`288-290`) | AKTIF |
| `music[path]` (library) | `:227-239` | pilih → isi hidden + `<audio>` `650-662` | idem | `musicPathRule`: hanya track aktif / milik user (`:292-320`) | idem | AKTIF |
| `music[youtube_url]` | `:240-243` | – | idem | `youtubeUrlRule` (`:323-366`): https + host YouTube + video id 11 char | JSON saja (tidak membuat `invitation_musics`) | AKTIF |
| `music[autoplay]` | `:245` | `data-boolean` | idem | `required,boolean` (`:101`) | `invitation_musics.autoplay` | AKTIF |
| Aturan silang | – | – | – | closure `:85-102`: youtube → url wajib; upload/library → path wajib | – | AKTIF |
| Batas upload | `:214` "maksimal 15 MB" | – | `uploadMedia` `:185-187` | `max:15360`; mimetypes/ext mp3,mpga,ogg,oga,wav,wave | – | AKTIF |
| Perpustakaan musik | – | – | `musicLibrary()` `141-178` | gabungan `InvitationMusic` milik user + file audio di folder media + `MusicTrack` aktif | – | AKTIF |

#### Tab 8 — `susunan-acara` (Susunan acara)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `events[*][type]` | `:261` (`:272`) | add/remove `721-745` | `saveTab` `294-299` | `required,max:50` (`:105`) | `invitation_events.type` | AKTIF |
| `events[*][name]` | `:262` (`:273`) | idem | idem | `required,max:150` (`:106`) | `invitation_events.name` | AKTIF |
| `events[*][starts_at]` | `:263` (`:274`) `datetime-local` | idem | idem | `nullable,date` (`:107`) | `invitation_events.starts_at` | AKTIF |
| `events[*][venue_name]` | `:264` (`:275`) | idem | idem | `nullable,max:150` (`:108`) | `invitation_events.venue_name` | AKTIF |
| `events[*][address]` | `:265` (`:276`) | idem | idem | `nullable,max:500` (`:109`) | `invitation_events.address` | AKTIF |
| `events[*][maps_url]` | `:266` (`:277`) | idem | idem | `nullable,url,max:500` + `httpsUrlRule` (`:110`) | `invitation_events.maps_url` | AKTIF |
| Batas jumlah | – | – | – | `events: array,max:20` (`:104`) | – | AKTIF |

#### Tab 9 — `rsvp`

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `rsvp_enabled` | `:286` | `data-boolean` | `saveTab` `elseif` `325-330` | `required,boolean` (`:113`) | `invitations.rsvp_enabled` | AKTIF |
| `rsvp_maybe_enabled` | `:287` | `data-boolean` | idem (`:303` dipaksa false bila `rsvp_enabled` false) | `required,boolean` (`:114`) | `invitations.rsvp_maybe_enabled` | AKTIF |
| `attending_message` | `:288` | – | `saveContent` `330` | `nullable,max:500` (`:115`) | JSON `rsvp` | AKTIF |
| `not_attending_message` | `:289` | – | idem | `nullable,max:500` (`:116`) | JSON `rsvp` | AKTIF |
| Cabang mati | – | – | `if ($tab === 'rsvp')` di dalam blok array (`300-305`) | – | – | **MATI** |

#### Tab 10 — `ucapan` (Ucapan & doa)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `wishes_enabled` | `:298` | `data-boolean` | `saveTab` `306-308` | `required,boolean` (`:119`) | `invitations.wishes_enabled` | AKTIF |
| `wishes_intro` | `:299` | – | `saveContent` `324` | `nullable,max:500` (`:120`) | JSON `ucapan` | AKTIF |

#### Tab 11 — `amplop-digital` (Amplop digital)

| Field | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| `gift_enabled` | `:308` | `data-boolean` | `saveTab` `309-314` | `required,boolean` (`:123`) | JSON `amplop-digital` | AKTIF |
| `gift_accounts[*][type]` | `:312` (`:324`) | add/remove | idem | `required, in:bank,qris` (`:125`) | `gift_accounts.type` | AKTIF |
| `gift_accounts[*][provider_name]` | `:313` (`:325`) | idem | idem | `required,max:100` (`:126`) | `gift_accounts.provider_name` | AKTIF |
| `gift_accounts[*][account_number]` | `:314` (`:326`) | idem | idem | `required,max:100` (`:127`) | `gift_accounts.account_number` | AKTIF |
| `gift_accounts[*][account_name]` | `:315` (`:327`) | idem | idem | `required,max:150` (`:128`) | `gift_accounts.account_name` | AKTIF |
| `gift_accounts[*][qris_path]` | `:316-318` (`:328-330`) | upload | idem | `nullable,max:255` + `mediaPathRule` (`:129`) | `gift_accounts.qris_path` | AKTIF |
| Batas jumlah | – | – | – | `gift_accounts: array,max:20` (`:124`) | – | AKTIF |
| Alias `daftar-rekening` | – | – | `saveTab` `309-314` | `InvitationTabRequest.php:122-130` | sama dengan `amplop-digital` | **BACKEND-ONLY** |

#### Tab 12 — `pengaturan-tampilan` (Tampilan & tema)

| Field/Fitur | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| Warna (`primary`,`secondary`,`accent`) | `:342-353` radio + swatch | `updateLiveVisualPreview` `536-577` | `saveTab` `315-323` | `theme` array + closure `InvitationTabRequest.php:131-152` → `validateUserSubmission` (`TemplateVisualConfigurationService.php:207-286`) | JSON `theme.{key}` | AKTIF (hanya `editable && active`) |
| Font (`font_heading`,`font_body`) | `:359-367` select | idem | idem | harus salah satu `FONT_OPTIONS` (`:12-15`) | JSON | AKTIF |
| `cover_layout` | `:359-367` | idem (`547-550`) | idem | salah satu `COVER_LAYOUTS` (`:17`) | JSON | AKTIF |
| `decorations` toggle | `:354-358` | `551` | idem | boolean | JSON | AKTIF |
| Bagian undangan `theme[sections][*]` | `:372-383` | `554-562` | idem | hanya `SECTION_KEYS` (`:19-21`) yang `editable`; `required` tak bisa dimatikan (`:258-267`) | JSON `theme.sections` | AKTIF |
| Urutan bagian `theme[section_order]` | `:384-397` (hidden `data-json-array`) | `680-694`, `708-716` | idem | harus permutasi persis `section_order` (`:270-283`) | JSON `theme.section_order` | AKTIF |
| "Atur ulang ke tema template" | `:398` | `696-719` | – | – | – | AKTIF (reset form, bukan reset server) |
| Setting non-editable | `:368-370` | – | – | ditolak bila dikirim (`:227-231`) | – | AKTIF (read-only) |
| `visual_schema` snapshot | – | – | `create()` `107-114`; `saveTab` `316-322` | `validateDefinition` (`:110-177`) | JSON `visual_schema` | AKTIF |
| Kelompok `category` setting | tidak dirender sebagai grup | – | – | ada di definisi (`:20`,`:340`) | – | **TIDAK DIPAKAI UI** |

#### Tab 13 — `quote`

| Field | Blade | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|
| `quote` | `:406` | `saveTab` `247-252` | `nullable,max:1000` (`:160`) | JSON `quote` | AKTIF |
| `quote_author` | `:407` | idem | `nullable,max:150` (`:161`) | JSON `quote` | AKTIF |

#### Tab 14 — `streaming`

| Field | Blade | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|
| `streaming_url` | `:415` | `247-252` | `nullable,url,max:500` + `httpsUrlRule` (`:164`) | JSON `streaming` | AKTIF (render disaring `safeHttpsUrl`, `PublicInvitationController.php:76`,`207-218`) |
| `streaming_label` | `:416` | idem | `nullable,max:100` (`:165`) | JSON `streaming` | AKTIF |

#### Tab 15 — `seo-url`

| Field | Blade | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|
| `slug` | `:424` | `saveTab` `263-265` (`forceFill`) | sama dengan `base.slug` (`:155`) | `invitations.slug` | AKTIF (duplikat tab 0) |
| `seo_title` | `:425` | `saveContent` `324` | `nullable,max:150` (`:156`) | JSON `seo-url` | AKTIF |
| `seo_description` | `:426` | idem | `nullable,max:300` (`:157`) | JSON `seo-url` | AKTIF |

#### Tab dinamis — `custom-fields` (Komponen template)

| Field/Fitur | Blade | JS | Backend | Validasi | Penyimpanan | Status |
|---|---|---|---|---|---|---|
| Komponen `text`/`textarea`/`rich_text`/`love_story`/`guest_wishes`/`location`/`bank_account`/`gift` | `dynamic-editor-fields.blade.php:56-63` | form sama (`data-editor-form`) | `saveTab` `253-261` | `dynamicComponentRules` (`InvitationTabRequest.php:172-257`) | JSON `custom-fields.custom_fields{key}` | AKTIF |
| Komponen `image` | `:33-38` (upload + preview) | upload `763-800` | idem | `string|max:255` + `mediaPathRule` (`:219-223`) | JSON | AKTIF |
| Komponen `gallery` | `:39-43` **textarea JSON array** | `data-json-array` (`623-632`) | idem | array max 50, tiap item path valid (`:224-227`) | JSON | AKTIF-SEBAGIAN (input JSON manual, bukan uploader) |
| Komponen `music_library` | `:44-52` select | – | idem | track harus aktif atau sudah tersimpan (`:228-243`) | JSON | AKTIF |
| Komponen `rsvp` | `:53-55` checkbox | `data-boolean` | idem | `boolean` (`:200-202`) | JSON | AKTIF |
| `date`/`countdown`/`time`/`datetime` | `:60-63` | – | idem | `Y-m-d` / `H:i` / `date` (`:203-212`) | JSON | AKTIF |
| `google_maps`/`video` | `:60-63` url | – | idem | `url` + https (`:213-218`) | JSON | AKTIF |
| Komponen non-editable | `:30-32` input `disabled` + teks "Terkunci oleh admin." | – | – | `prohibited` bila dikirim (`:191-195`) | default versi template | AKTIF |
| Versi template | `:6` teks "Desain versi {{ $version->version }}" | – | `create()` `62-64` | `template_version_id` restrictOnDelete | `invitations.template_version_id` | AKTIF |
| Merge nilai default | – | – | `saveTab` `256-260` | – | JSON | AKTIF |
| Tema / pengaturan tampilan | **tidak ada UI** | – | endpoint `pengaturan-tampilan` masih ada | – | JSON default `dynamicDefault()` | **KOSONG (gap)** |

### 7.3 Pemeriksaan fitur khusus (checklist yang diminta)

| Fitur yang diperiksa | Ditemukan? | Wujud sebenarnya | Bukti |
|---|---|---|---|
| Data utama | ✅ | Tab 0 `data-utama` (title, event_type, guest_name, slug) | `editor.blade.php:98-107` |
| Profil pasangan dan pengundang | ✅ | Tab 1 `profil-pasangan-pengundang`; field `couple[*].parents` = baris "Nama orang tua" — **tidak ada field terpisah untuk pengundang/`mempelai wanita`/`mempelai pria` sebagai entitas** | `editor.blade.php:113-122` |
| Foto utama | ✅ | Tab 2 `foto-utama` (`cover_image`) | `:126-135` |
| Detail acara | ✅ | Tab 3 `detail-acara` (5 field naratif; **tidak** menyimpan tanggal/lokasi) | `:137-147` |
| Lokasi dan Google Maps | ✅ | Tab 4 `lokasi` (`location_name`,`address`,`maps_url`) + field peta per acara di Tab 8 | `:149-157`, `:266` |
| Cerita perjalanan | ✅ | Tab 5 `cerita-perjalanan` (repeatable, maks 30, foto per momen) | `:159-185` |
| Galeri foto | ✅ | Tab 6 `galeri-foto` (repeatable, maks 50 + kuota paket) | `:187-209` |
| Musik | ✅ | Tab 7 `musik` — 4 sumber: `none`,`upload`,`library`,`youtube` | `:211-252` |
| Susunan acara | ✅ | Tab 8 `susunan-acara` (repeatable, maks 20) | `:254-280` |
| Ucapan | ✅ | Tab 10 `ucapan` (`wishes_enabled`, `wishes_intro`) + halaman moderasi terpisah | `:294-302`, `routes/web.php:135-137` |
| Amplop digital | ✅ | Tab 11 `amplop-digital` (`gift_enabled` + `gift_accounts` bank/qris) | `:304-333` |
| Daftar rekening | ⚠️ | **Bukan tab terpisah.** Rekening ada di dalam Tab 11. Tab id `daftar-rekening` hanya diterima backend (`BACKEND-ONLY`) | `UserInvitationController.php:247-252`, `InvitationTabRequest.php:122-130` |
| Pengaturan tampilan | ✅ | Tab 12 `pengaturan-tampilan` (warna, font, cover_layout, decorations, sections, section_order) | `:335-400` |
| SEO dan URL | ✅ | Tab 15 `seo-url` (slug, seo_title, seo_description) | `:420-428` |
| Quote | ✅ | Tab 13 `quote` | `:402-409` |
| Streaming | ✅ | Tab 14 `streaming` (https only) | `:411-418` |
| Custom fields | ✅ | Tab dinamis `custom-fields` (hanya bila `template_version_id` ada) | `dynamic-editor-fields.blade.php:1-81` |
| RSVP | ✅ | Tab 9 `rsvp` (2 toggle + 2 pesan) | `:282-292` |

**Kesimpulan §7:** 16 tab statis + 1 tab dinamis + 1 alias backend-only. Tidak ada fitur yang "hilang"; yang ada adalah
**duplikasi** (slug, lokasi) dan **satu gap** (tema untuk template dinamis).

---

## 8. Existing Save & Upload Workflows

### 8.1 Alur simpan (`invitation.tab.save`)

```
[UI] input/change dalam <form data-editor-form>              editor.blade.php:639-665
  └─ markDirty(form)                                         513-521
       ├─ state.revision++ ; dirtyForms.add(form)
       ├─ status → "Perubahan akan disimpan otomatis…"
       └─ setTimeout(800ms) → saveForm(form)

[UI] klik #saveInvitation                                    845-852
  └─ clearTimeout ; saveForm(form tab AKTIF saja)

saveForm(form)                                               802-843
  ├─ body = JSON.stringify(formDataToObject(form))            600-637
  ├─ fetch(PUT form.dataset.saveUrl, Accept: json, X-CSRF-TOKEN)
  ├─ 2xx → error=null ; dirtyForms.delete (bila revision sama)
  │        update .editor-header h1 (bila ada input name=title)
  │        reloadPreview()                                    825
  └─ non-2xx → state.error = errors pertama ; status = pesan   827-830

[SERVER] PUT /dashboard/invitations/{invitation}/tabs/{tab}
  ├─ InvitationTabRequest::authorize() → Gate::allows('update')  InvitationTabRequest.php:17-24
  ├─ rules() per tab                                             26-170
  ├─ Gate::authorize('update')                                   UserInvitationController.php:236
  ├─ previousSlug, previousMediaPaths                            :237-239
  ├─ DB::transaction                                             :241-334
  │    ├─ data-utama → fill title,slug,event_type,guest_name     :242-246
  │    ├─ 16 tab array → efek samping per tab                    :247-323
  │    ├─ rsvp → forceFill rsvp_enabled/rsvp_maybe_enabled       :325-330
  │    └─ saveContent() updateOrCreate(tab, data)                :343-346
  ├─ InvitationMediaService::deleteUnused()                      :336
  ├─ Cache::forget('invitation.public.'.$slug) ×2                :337-338
  └─ 200 { "saved": true, "status": "Tersimpan" }                :340
```

**Efek samping destruktif yang WAJIB diketahui Guided Builder** (setiap simpan mengganti seluruh koleksi):

| Tab | Efek | Baris |
|---|---|---|
| `cerita-perjalanan` | `stories()->delete()` lalu `create` ulang semua | `267-272` |
| `galeri-foto` | `galleries()->delete()` lalu `create` ulang + lock user + `assertGalleryQuota` | `273-281` |
| `susunan-acara` | `events()->delete()` lalu `create` ulang | `294-299` |
| `amplop-digital` / `daftar-rekening` | `giftAccounts()->delete()` lalu `create` ulang | `309-314` |
| `musik` | `music()->delete()` lalu `create` bila bukan youtube/none | `282-293` |
| `data-utama`, `seo-url` | menulis `invitations.slug` langsung | `242-246`, `263-265` |

**Konsekuensi:** menghapus baris terakhir benar-benar menghapus data (tidak ada `softDeletes`). Progress **tidak boleh**
bertahan setelah penghapusan — §14 mengaturnya.

### 8.2 Alur upload media (`invitation.media.upload`)

```
[UI] change pada [data-upload-kind]                            editor.blade.php:763-800
  ├─ kind=audio → paksa [data-music-source] = upload            768-772
  ├─ FormData: _token, kind, file
  ├─ status → "Mengunggah file…" ; input.disabled = true
  └─ fetch POST form.dataset.uploadUrl

[SERVER] UserInvitationController::uploadMedia()               :180-226
  ├─ Gate::authorize('update')                                 :182
  ├─ rules: kind in [image,audio]                              :194-197
  │    audio → mimetypes audio/mpeg,ogg,wav,x-wav ;
  │            extensions mp3,mpga,ogg,oga,wav,wave ; max:15360 KB
  │    image → image + mimes/extensions jpg,jpeg,png,webp ; max:5120 KB
  ├─ InvitationImageOptimizer::optimize($file) (≤2400px)        :199
  ├─ store('invitations/{id}/media','public')                   :200
  ├─ timpa versi teroptimasi + rollback bila gagal                204-220
  └─ 201 { "path": "...", "url": "..." }                        222-225

[UI] hasil → getElementById(uploadTarget).value = path
     img[data-media-preview=target].src = url ; markDirty(form)  788-794
```

Validasi yang **tidak boleh dilonggarkan**:

| Jenis | Aturan | Sumber |
|---|---|---|
| Image | jpg/jpeg/png/webp, maks 5 MB (5120 KB), harus `image` | `UserInvitationController.php:189-192` |
| Audio | mp3/mpga/ogg/oga/wav/wave, maks 15 MB (15360 KB), mimetypes audio | `:185-187` |
| Lokasi file | wajib `invitations/{invitation_id}/media/<nama>` (regex + tolak `..`) | `InvitationTabRequest.php:259-267` |
| Musik | hanya track aktif (library) atau file milik user; `upload` harus milik undangan ini | `InvitationTabRequest.php:278-321` |
| Pembersihan | file lama dihapus hanya bila tidak direferensikan tabel/JSON lain | `InvitationMediaService.php:34-91` |

### 8.3 Autosave: benar-benar ada

- Debounce 800 ms (`editor.blade.php:520`); antrean per form via `state.pendingSave` (`804`, `811-841`).
- Perubahan baru saat request berjalan → dijadwalkan ulang 150 ms (`835-836`).
- `beforeunload` mencegah keluar saat dirty (`902-904`).
- **Tidak ada retry otomatis** dan **tidak ada penyimpanan draft lokal** bila jaringan gagal.

---

## 9. Existing Preview & Publishing Workflow

### 9.1 Preview

| Aspek | Implementasi | Bukti |
|---|---|---|
| Route | `GET /dashboard/invitations/{invitation}/preview` | `routes/web.php:109` |
| Controller | `PublicInvitationController@preview` | `PublicInvitationController.php:35-45` |
| Otorisasi | `Gate::authorize('view', $invitation)` | `:42` |
| Render | `renderInvitation(..., previewMode=true)` | `:47-190` |
| Flag preview | `preview_mode` diteruskan ke view | `:169`, `InvitationRenderer.php:46` |
| Panel editor | iframe `#livePreview` dalam `.editor-preview-panel` | `editor.blade.php:430-440` |
| Sinkronisasi | reload iframe tiap simpan sukses + tombol "Muat ulang preview" | `:825` → `523-534`; `:862-864` |
| Live tanpa reload | hanya tab `pengaturan-tampilan` | `:536-577` |
| Device toggle | mobile 280×520 / desktop min(620px,100%-20px)×420 | `user-dashboard.css:12` |
| Fallback data | couple default, lokasi fallback dari event, `gift_enabled` default true | `:94-97`, `:87-90`, `:164` |
| Musik | `renderMusic()`: `none` → kosong; `youtube` → embed `youtube-nocookie.com/embed/{id}?playsinline=1&rel=0`; lainnya file storage | `:225-257` |
| Template dinamis | `DynamicTemplateRenderer::render()` | `PublicInvitationController.php:177-187`, `DynamicTemplateRenderer.php:16-39` |
| Template statis | `InvitationRenderer::render($template->registry_key, …)` | `:189`, `InvitationRenderer.php:16-26` |

### 9.2 Publikasi

```
[UI] form POST invitation.publish (hanya bila status != published)   editor.blade.php:57-60
  └─ [data-publish-form] intercept                                   876-901
       ├─ tahan submit ; tombol disabled
       ├─ loop maks 5× : saveForm(semua dirtyForms)                  883-893
       ├─ semua sukses & dirtyForms kosong & activeSaveCount 0 → form.submit()
       └─ gagal → status "Simpan gagal atau masih berjalan…"          898

[SERVER] UserInvitationController::publish()                          :348-356
  ├─ Gate::authorize('publish') → owner + hasTemplateAccess            InvitationPolicy.php:26-30
  ├─ validatePublishContent($invitation)                              :358-412
  │    ├─ BILA template_version_id ada (DINAMIS)                      :360-389
  │    │     semua komponen active+required harus non-blank
  │    │     (nilai tersimpan ?? default) → else ValidationException 'publish'
  │    └─ ELSE (STATIS)                                               :391-411
  │          couple tepat 2 orang, masing-masing name & nickname terisi
  │          minimal 1 event: starts_at DAN (venue_name ATAU address)
  ├─ update(status=Published, published_at=now())                     :352
  ├─ Cache::forget('invitation.public.'.$slug)                        :353
  └─ back()->with('success','Undangan berhasil dipublikasikan.')      :355
```

**Aturan yang TIDAK diminta publish (karena itu = "recommended", bukan "required"):**
foto utama, lokasi, galeri, cerita, musik, quote, streaming, ucapan, amplop digital, tema, SEO.
**Unpublish:** `Gate::authorize('update')` → `status = draft` (`:414-421`).
**Delete:** `Gate::authorize('delete')` → hapus + forget cache (`:423-431`).

---

## 10. UX Problems with Source Evidence

| # | Masalah | Bukti source | Dampak ke user | Prioritas |
|---|---|---|---|---|
| P1 | **Tidak ada titik mulai.** 16 tab bernomor tanpa urutan kerja; tab pertama "Data utama" nilainya sudah terisi otomatis saat pembuatan. | `editor.blade.php:82-90`; `UserInvitationController.php:97-106` | User bingung harus mulai dari mana | Kritis |
| P2 | **Tidak ada indikator kelengkapan** per bagian. | tidak ada kode terkait (grep) | User tidak tahu apa yang kurang | Kritis |
| P3 | **Kegagalan publish datang terlambat & tanpa lokasi.** Pesan hanya daftar teks di atas editor; tidak ada tautan ke tab. | `editor.blade.php:64-66`; `UserInvitationController.php:407-411` | User harus menebak tab yang salah | Kritis |
| P4 | **Error validasi simpan hanya 1 pesan di baris status**, bukan di dekat field. | `editor.blade.php:786`,`819`,`827-830` | Field salah tidak ditandai | Tinggi |
| P5 | **Slug URL muncul dua kali** dan keduanya menulis kolom yang sama. | `editor.blade.php:105` vs `:424`; `UserInvitationController.php:243-245` vs `263-265` | Risiko konflik & kebingungan | Tinggi |
| P6 | **Lokasi vs venue per acara tumpang tindih.** Tab "Lokasi" hanya fallback. | `editor.blade.php:149-157` vs `:264-266`; `PublicInvitationController.php:87-90` | Data yang diisi tidak tampil | Tinggi |
| P7 | **Semua form ada di DOM tetapi hanya 1 terlihat**, tanpa petunjuk bagian lain. | `editor.blade.php:591-598`; `user-dashboard.css:12` | Pengguna tidak sadar ada 16 bagian | Sedang |
| P8 | **Ganti template tidak mungkin** setelah undangan dibuat. | tidak ada route (`routes/web.php:105-139`) | Salah pilih = buat undangan baru | Sedang (di luar scope UI) |
| P9 | **Preview di-reload penuh setiap autosave.** | `editor.blade.php:825`, `523-534` | Kedip + beban request; berat di mobile | Sedang |
| P10 | **Sidebar 16 item pada mobile** dibatasi `max-height:230px` scroll internal. | `user-dashboard.css:18` | Navigasi tersembunyi | Sedang |
| P11 | **Label tab & isi tidak selalu cocok.** "Detail acara" tidak memuat tanggal/lokasi. | `editor.blade.php:137-147` vs `:254-280` | Ekspektasi meleset | Sedang |
| P12 | **Template dinamis hanya 1 tab** → tidak ada akses tema/SEO/ucapan/amplop. | `editor.blade.php:73-79`; `dynamic-editor-fields.blade.php:1-81` | Fitur undangan statis tidak tersedia | Tinggi (dicatat, tidak diperbaiki) |
| P13 | **Status simpan tidak menyebut bagian mana** yang tersimpan. | `editor.blade.php:579-589` | Ilusi "semua sudah aman" | Rendah |
| P14 | **"Simpan bagian ini" menyimpan tab aktif saja** tanpa label tab. | `editor.blade.php:845-852` | User mengira seluruh undangan tersimpan | Rendah |
| P15 | **Tidak ada penanda wajib/opsional field** dan konsekuensinya ke publish. | `editor.blade.php:102-104` vs `:115-116` | Tidak tahu mana yang menghambat publish | Sedang |

---

## 11. Guided Builder Proposed Structure

### 11.1 Pertahankan enam tahap statis dan tiga tahap dinamis

Struktur tahap yang telah dirancang tetap digunakan (A1).

Template statis:
1. Desain & Tampilan
2. Informasi Pasangan
3. Detail Acara
4. Cerita & Galeri
5. Fitur Undangan
6. Periksa & Publikasikan

Template dinamis:
1. Desain & Tampilan
2. Konten Undangan
3. Periksa & Publikasikan

Tidak ada perubahan backend untuk mendukung penggantian template maupun tema template dinamis pada fase ini.

Evaluasi hipotesis 6 tahap terhadap implementasi nyata:

| Hipotesis awal | Hasil evaluasi | Keputusan rancangan |
|---|---|---|
| **STEP 1 — PILIH DESAIN** | **Tidak dapat dilakukan di dalam editor.** Tidak ada route/method untuk mengganti template undangan yang sudah ada (`routes/web.php:105-139`); template ditetapkan saat `invitation.create` (`UserInvitationController.php:57-64`,`97-106`). | **Diubah menjadi "STEP 1 — DESAIN & TAMPILAN".** Isi: kartu identitas template terpilih (read-only) + tautan pratinjau + **tab `pengaturan-tampilan` yang sudah ada**. Tombol "Ganti template" hanya *disabled + tooltip*; perubahan template masuk rekomendasi backend (§17.6). |
| **STEP 2 — INFORMASI PASANGAN** | Cocok. | `profil-pasangan-pengundang` + `foto-utama` + `quote` + identitas `data-utama`. Tanpa field baru. |
| **STEP 3 — DETAIL ACARA** | Cocok, tetapi tanggal/waktu/lokasi ada di `susunan-acara`, bukan `detail-acara`. | `susunan-acara` (utama) + `detail-acara` (narasi) + `lokasi` (fallback). |
| **STEP 4 — CERITA DAN GALERI** | Cocok. | `cerita-perjalanan` + `galeri-foto`. |
| **STEP 5 — FITUR UNDANGAN** | Cocok; `streaming` lebih tepat di sini. | `musik` + `rsvp` + `ucapan` + `amplop-digital` + `streaming`. |
| **STEP 6 — PERIKSA DAN PUBLIKASIKAN** | Cocok. | Checklist + `seo-url` + preview + tombol Publikasikan (form lama). |
| (tidak ada) | **Template dinamis berbeda bentuk**: hanya `custom-fields`. | **Varian B**: 3 tahap. |

### 11.2 Dua varian struktur tahap

**Varian A — template statis/registry (`template_version_id` null): 6 tahap**

| Tahap | Judul | Sumber tab |
|---|---|---|
| 1 | Desain & Tampilan | `pengaturan-tampilan` |
| 2 | Informasi Pasangan | `data-utama`, `profil-pasangan-pengundang`, `foto-utama`, `quote` |
| 3 | Detail Acara | `susunan-acara`, `detail-acara`, `lokasi` |
| 4 | Cerita & Galeri | `cerita-perjalanan`, `galeri-foto` |
| 5 | Fitur Undangan | `musik`, `rsvp`, `ucapan`, `amplop-digital`, `streaming` |
| 6 | Periksa & Publikasikan | `seo-url` + checklist + preview + publish |

**Varian B — template dinamis (`template_version_id` ada): 3 tahap**

| Tahap | Judul | Sumber tab |
|---|---|---|
| 1 | Desain & Tampilan | *belum ada UI* → tampilkan info "tema mengikuti template" (gap P12) |
| 2 | Konten Undangan | `custom-fields` |
| 3 | Periksa & Publikasikan | checklist komponen wajib + preview + publish |

**Aturan:** struktur tahap **tidak boleh di-hardcode di JS saja**; harus berasal dari satu manifest PHP (§17.3). Untuk template dinamis, kesiapan konten diturunkan dari `contentReady = completed(B.1)`.

### 11.3 Daftar tugas (Varian A)

`W` = Required for publishing · `R` = Recommended · `O` = Optional

Task wajib hanya terdiri dari `2.1` dan `3.1` (A2). Task `6.3` tidak ada sebagai task terpisah karena hanya merupakan gabungan dari `2.1` dan `3.1` (indikator kesiapan konten, bukan persyaratan independen).

| ID | Tahap | Tugas | Status | Tab | Kondisi selesai (detail §14) |
|---|---|---|---|---|---|
| 1.1 | Desain & Tampilan | Warna & font dipilih | R | `pengaturan-tampilan` | theme tersimpan berbeda dari default template |
| 1.2 | Desain & Tampilan | Bagian undangan & urutannya | O | `pengaturan-tampilan` | `theme.sections`/`section_order` tersimpan valid |
| 2.1 | Informasi Pasangan | Nama & nama panggilan 2 mempelai | **W** | `profil-pasangan-pengundang` | `couple` tepat 2 item, `name` & `nickname` non-blank |
| 2.2 | Informasi Pasangan | Nama orang tua / pengundang | R | `profil-pasangan-pengundang` | ≥1 `couple[*].parents` non-blank |
| 2.3 | Informasi Pasangan | Foto kedua mempelai | O | `profil-pasangan-pengundang` | ≥1 `couple[*].photo` non-blank |
| 2.4 | Informasi Pasangan | Foto sampul | R | `foto-utama` | `cover_image` non-blank |
| 2.5 | Informasi Pasangan | Judul & nama tamu contoh | R | `data-utama` | `title`, `event_type`, `guest_name` non-blank (slug tidak diperiksa di sini; slug hanya diedit melalui `6.1`) |
| 2.6 | Informasi Pasangan | Kutipan | O | `quote` | `quote` non-blank |
| 3.1 | Detail Acara | Acara utama: tanggal, waktu, tempat | **W** | `susunan-acara` | ≥1 event dengan `starts_at` DAN (`venue_name` ATAU `address`) |
| 3.2 | Detail Acara | Tautan Google Maps | R | `susunan-acara`/`lokasi` | ada `maps_url` https valid |
| 3.3 | Detail Acara | Narasi pembuka & penutup | O | `detail-acara` | lihat §14.2 (D3): label dan rule harus memeriksa data yang sama |
| 3.4 | Detail Acara | Lokasi ringkas (fallback) | R | `lokasi` | `location_name` ATAU `address` non-blank |
| 4.1 | Cerita & Galeri | Minimal 1 momen kisah cinta | R | `cerita-perjalanan` | `invitation_stories` ≥1 dengan `title` & `body` |
| 4.2 | Cerita & Galeri | Foto momen | O | `cerita-perjalanan` | ≥1 story dengan `image_path` |
| 4.3 | Cerita & Galeri | Minimal 1 foto galeri | R | `galeri-foto` | `invitation_galleries` ≥1 dan ≤ `gallery_quota` |
| 4.4 | Cerita & Galeri | Caption galeri | O | `galeri-foto` | ≥1 caption non-blank |
| 5.1 | Fitur Undangan | Musik latar | O | `musik` | `source_type=none` (keputusan sah) ATAU sumber valid tersimpan |
| 5.2 | Fitur Undangan | RSVP | O | `rsvp` | `invitations.rsvp_enabled` terbaca |
| 5.3 | Fitur Undangan | Ucapan & doa | O | `ucapan` | `invitations.wishes_enabled` terbaca |
| 5.4 | Fitur Undangan | Amplop digital | O | `amplop-digital` | `gift_enabled=true` → ≥1 rekening lengkap; atau `gift_enabled=false` |
| 5.5 | Fitur Undangan | Live streaming | O | `streaming` | `streaming_url` https valid; URL kosong berarti belum dikonfigurasi, bukan selesai |
| 6.1 | Periksa & Publikasikan | URL undangan (slug) | R | `seo-url` | `invitations.slug` valid & unik |
| 6.2 | Periksa & Publikasikan | Judul & deskripsi SEO | O | `seo-url` | `seo_title` atau `seo_description` non-blank |

**Varian B (dinamis):**

| ID | Tahap | Tugas | Status | Kondisi selesai |
|---|---|---|---|---|
| B.1 | Konten Undangan | Semua komponen wajib terisi | **W** | setiap komponen `active && required`: `saved ?? default` non-blank (mirror `UserInvitationController.php:374-386`) |
| B.2 | Konten Undangan | Komponen opsional terisi | O | ≥1 komponen `active && !required` terisi |
| B.3 | Periksa & Publikasikan | URL undangan | R | `invitations.slug` valid |

**Definisi kesiapan konten (A2):**
- Template statis: `contentReady = completed(2.1) AND completed(3.1)`.
- Template dinamis: `contentReady = completed(B.1)`.

**Task fitur opsional (A4):** untuk fitur yang dapat diaktifkan atau dinonaktifkan, status harus menggambarkan keadaan sebenarnya.
- Musik `none` merupakan keputusan yang sah.
- RSVP nonaktif merupakan keadaan yang sah.
- Ucapan nonaktif merupakan keadaan yang sah.
- Amplop digital nonaktif merupakan keadaan yang sah.
- Streaming tanpa URL berarti belum dikonfigurasi, bukan otomatis dianggap selesai.
Apabila sistem tidak dapat membedakan nilai default dengan keputusan eksplisit pengguna, UI tidak boleh mengklaim bahwa pengguna telah melakukan konfigurasi secara sadar.

### 11.4 Fitur yang tidak masuk tahap mana pun (keputusan eksplisit)

| Fitur | Keputusan |
|---|---|
| Ganti template | **Tidak ada** di Guided Builder; butuh backend. Ditampilkan sebagai kartu read-only. |
| `daftar-rekening` | Tidak dibuat tab/tahap baru. Tetap didukung backend; UI hanya `amplop-digital`. |
| Halaman tamu/RSVP/ucapan | Tetap di luar editor; tautan dipertahankan (`editor.blade.php:67-72`,`91-95`). |
| Tema untuk template dinamis | Tidak dibuat UI di 3.2–3.5; dicatat sebagai rekomendasi (§17.6). |

---

## 12. Old Tab → New Step Mapping

**Tidak boleh ada tab lama yang hilang.** Tabel ini adalah kontrak: setiap tab id muncul tepat satu kali.

| # | Tab lama (label) | `data-tab` | Tahap baru | Tugas | Catatan |
|---|---|---|---|---|---|
| 0 | Data utama | `data-utama` | 2 — Informasi Pasangan | 2.5 | Input `slug` disembunyikan di sini (dipindah ke 6.1) — kontrak payload tetap menerima `slug` |
| 1 | Profil pasangan | `profil-pasangan-pengundang` | 2 — Informasi Pasangan | 2.1, 2.2, 2.3 | satu-satunya sumber nama mempelai (wajib publish) |
| 2 | Foto utama | `foto-utama` | 2 — Informasi Pasangan | 2.4 | |
| 3 | Detail acara | `detail-acara` | 3 — Detail Acara | 3.3 | narasi saja |
| 4 | Lokasi | `lokasi` | 3 — Detail Acara | 3.4, 3.2 | diberi label "Lokasi utama (fallback)" agar tidak bentrok dengan venue per acara |
| 5 | Kisah cinta | `cerita-perjalanan` | 4 — Cerita & Galeri | 4.1, 4.2 | |
| 6 | Galeri foto | `galeri-foto` | 4 — Cerita & Galeri | 4.3, 4.4 | |
| 7 | Musik latar | `musik` | 5 — Fitur Undangan | 5.1 | |
| 8 | Susunan acara | `susunan-acara` | 3 — Detail Acara | 3.1, 3.2 | **wajib publish** |
| 9 | RSVP | `rsvp` | 5 — Fitur Undangan | 5.2 | |
| 10 | Ucapan & doa | `ucapan` | 5 — Fitur Undangan | 5.3 | |
| 11 | Amplop digital | `amplop-digital` | 5 — Fitur Undangan | 5.4 | sekaligus menampung "daftar rekening" |
| 12 | Tampilan & tema | `pengaturan-tampilan` | 1 — Desain & Tampilan | 1.1, 1.2 | |
| 13 | Quote | `quote` | 2 — Informasi Pasangan | 2.6 | |
| 14 | Streaming | `streaming` | 5 — Fitur Undangan | 5.5 | |
| 15 | SEO & URL | `seo-url` | 6 — Periksa & Publikasikan | 6.1, 6.2 | **satu-satunya** tempat input slug |
| – | Komponen template (dinamis) | `custom-fields` | B-2 — Konten Undangan | B.1, B.2 | |
| – | Daftar rekening (backend-only) | `daftar-rekening` | 5 — Fitur Undangan | 5.4 | tidak dibuat UI; tetap lolos validasi |

**Jumlah:** 16 tab statis + 1 tab dinamis + 1 alias backend = 18 id; semuanya terpetakan.

Penyesuaian kecil yang direkomendasikan (tanpa backend):

1. `data-utama`: hapus `<input name="slug">` (baris `editor.blade.php:105`) — tetap divalidasi & diterima bila dikirim.
2. `lokasi`: ganti judul section menjadi "Lokasi utama (dipakai bila acara belum punya lokasi sendiri)".
3. `seo-url`: pindahkan penjelasan URL ke sini + tampilkan URL publik hasil gabungan (`url('/invitation') . '/' . slug`).

**B2. Konsistensi slug:** input slug hanya ditampilkan di `seo-url` (baris 15). Input slug di `data-utama` dihilangkan dari tampilan (baris 0). Kontrak penyimpanan `slug` tetap dipertahankan dan tidak boleh ada dua input aktif yang menulis kolom slug. Perubahan slug tetap melalui endpoint penyimpanan lama (`invitation.tab.save`).

**B3. Perjelas navigasi:** gunakan satu mekanisme navigasi kanonis. Tombol tab lama tetap menjadi target navigasi dan tetap menjalankan handler lama. Guided Builder hanya mengelompokkan tombol tersebut berdasarkan tahap. Jangan membuat sistem navigasi kedua yang memiliki state, event handler, atau mekanisme aktivasi form yang berbeda.

---

## 13. Interactive Tutorial Design

Tutorial **tidak boleh** menjadi simulasi/form tiruan. Semua isian memakai `<form data-editor-form>` yang sudah ada,
dan tombol "Lanjut" hanya aktif setelah server menyatakan simpan sukses.

### 13.1 Alur utama (10 langkah)

| # | Langkah | Implementasi yang disarankan |
|---|---|---|
| 1 | User menekan "Mulai Panduan" | tombol di header editor (`[data-guide-start]`), atau banner di Step 1 |
| 2 | Editor membuka tahap pertama yang belum selesai | cari task pertama berstatus `belum && status ≠ O`; aktifkan tab target via `data-editor-tab`/`data-editor-content` yang sudah ada (`editor.blade.php:591-598`) |
| 3 | Sistem menampilkan instruksi singkat | `Instruction popover` (maks 2–3 kalimat + 1 tautan "kenapa ini penting") |
| 4 | Area yang dipelajari diberi highlight/spotlight | tambah class `.guide-target` pada `fieldset.editor-fieldset` / wrapper field, plus scrim `rgba(0,0,0,.35)` dengan **potongan berlubang** (CSS `clip-path`/4 div), bukan overlay yang menutupi input |
| 5 | User mengisi formulir asli | tidak ada input baru; fokus otomatis ke field pertama (`focus()` + `scrollIntoView({block:'center'})`) |
| 6 | User menyimpan data | autosave 800 ms yang sudah ada, atau tekan "Simpan bagian ini" |
| 7 | Sistem memeriksa hasil penyimpanan | setelah `saveForm()` resolve `true` → evaluasi ulang task terkait dari payload yang baru saja diterima server (§14.6) |
| 8 | Jika valid, tutorial menawarkan langkah berikutnya | popover berubah: tombol "Lanjut ke …" aktif; bila belum valid, tampilkan apa yang kurang |
| 9 | Progress diperbarui | progress ring + checklist sidebar diperbarui saat itu juga |
| 10 | User dapat melanjutkan kapan saja | posisi tutorial (`activeTaskId`) disimpan di `localStorage`; saat kembali, tombol berubah "Lanjutkan Panduan" |

### 13.2 Komponen UX yang harus ada

| Komponen | Perilaku | Catatan teknis |
|---|---|---|
| **Tutorial launcher** | Tombol header: "Mulai Panduan" (belum pernah) / "Lanjutkan Panduan" (ada posisi tersimpan) / "Panduan selesai ✓" | `data-guide-launch`; di mobile jadi ikon kompas + label pendek |
| **Tutorial progress** | Ring/batang di header: `x/y tugas wajib` + persen | dihitung dari data (§14) |
| **Step indicator** | "Langkah 3 dari 6" di atas form + titik-titik tahap | tidak menampilkan item opsional yang belum relevan |
| **Spotlight/highlight** | outline emas 2px + `box-shadow` pada elemen target, scrim tidak memblokir pointer (`pointer-events:none`) | `aria-live` tidak diperlukan; target diberi `tabindex="-1"` sementara |
| **Instruction popover** | Kartu melayang di bawah/atas target; judul + 2 kalimat + tombol aksi; `role="dialog"` `aria-modal="false"` | posisi `fixed`; menghitung `getBoundingClientRect()`; flip otomatis bila ruang kurang |
| **Tombol Kembali** | ke task sebelumnya pada tahap yang sama, atau tahap sebelumnya | tidak pernah mencegah perpindahan keluar |
| **Tombol Lanjut** | aktif hanya bila syarat terpenuhi (§13.3) | label menyebut tujuan: "Lanjut: Foto sampul" |
| **Tombol Lewati** | lewati task ini saja | menyimpan `skipped[taskId]=true` di `localStorage` (UI state, **bukan** data undangan) |
| **Tombol Akhiri Tutorial** | keluar dari Mode Panduan → Mode Bebas; posisi tutorial dipertahankan agar bisa dilanjutkan | tidak menghapus data apa pun |
| **Indikator penyimpanan** | memakai `#saveState` yang sudah ada + badge per task ("Tersimpan" / "Menyimpan…" / "Gagal") | jangan buat sistem simpan kedua |
| **Status selesai/belum** | ikon per task: ✓ selesai, ○ belum, — opsional dilewati | `aria-label` deskriptif |
| **Checklist kelengkapan** | daftar semua task pada tahap aktif + ringkasan di Step 6 | sumber data sama dengan progress |
| **Mode Panduan** | popover + spotlight + urutan langkah | default untuk user yang belum pernah menyelesaikan |
| **Mode Bebas** | sidebar menampilkan 6 grup tahap dengan semua tugas dapat diklik bebas; tanpa popover/spotlight | wajib tetap menampilkan 16 tab lama (bisa dilipat per grup) |

### 13.3 Aturan tombol "Lanjut" (C1)

Tombol "Lanjut" hanya boleh aktif jika salah satu dari:
- task saat ini selesai berdasarkan status yang tersedia; atau
- task berstatus Recommended/Optional dan pengguna memilih melanjutkan tanpa menyelesaikannya.

Task wajib yang dilewati **tidak boleh** dianggap selesai. Namun, melewati task wajib juga **tidak boleh** mengubah data undangan maupun status publikasi secara permanen. Kesiapan publikasi selalu dihitung dari data undangan yang sebenarnya.

### 13.4 Aturan "Lewati" (C2)

- Task Recommended/Optional boleh dilewati.
- Task Required boleh dilewati untuk keperluan navigasi.
- Melewati task Required **tidak membuat task selesai**.
- Melewati task Required **tidak mengubah** `contentReady`.
- Melewati task Required **tidak menggantikan** validasi server.

### 13.5 Bedakan "Akhiri Tutorial" dan "Panduan Selesai" (C3)

Dua keadaan berikut tidak boleh disamakan:

| | Akhiri Tutorial | Panduan Selesai |
|---|---|---|
| Arti | Mengubah mode menjadi Free. | Semua task relevan telah selesai atau tidak lagi berlaku. |
| Posisi | Posisi terakhir tutorial tetap disimpan. | — |
| Resume | Pengguna dapat melanjutkan panduan di lain waktu. | — |
| Launcher | — | Launcher dapat menampilkan status selesai. |
| Penyebab | Tindakan pengguna menekan tombol Akhiri Tutorial. | **Tidak disebabkan hanya oleh** tindakan menekan tombol Akhiri Tutorial. |

### 13.6 State localStorage (C4)

Struktur yang direkomendasikan:

```json
{
  "version": 1,
  "mode": "guided",
  "activeTaskId": "2.1",
  "skipped": [],
  "seen": true
}
```

`completedFlow` tidak diperlukan apabila status penyelesaian panduan dapat diturunkan dari task yang relevan.

Nilai localStorage harus:
- divalidasi sebelum digunakan;
- hanya menerima task ID yang dikenal;
- menangani data versi lama;
- menangani localStorage yang tidak tersedia atau gagal diakses;
- **tidak** menyimpan isi undangan, token, atau status penyelesaian task.

### 13.7 Aksesibilitas tutorial (C5)

Popover harus:
- memiliki judul dan deskripsi yang terhubung secara semantik;
- mengembalikan fokus ke elemen sebelumnya ketika ditutup;
- mendukung keyboard navigation;
- tidak menjebak fokus secara tidak sengaja;
- dapat ditutup dengan Escape;
- tidak menutupi atau memblokir field yang sedang digunakan.

Jangan menggunakan `role="tablist"` kecuali seluruh interaksi dan struktur ARIA mengikuti pola tab yang benar. Untuk navigasi tahap, gunakan struktur navigasi yang sesuai.

### 13.8 Aturan "preview tidak boleh terkunci"

Preview (`editor.blade.php:46` dan iframe `:439`) **selalu dapat dibuka kapan pun**, walau tugas wajib belum selesai.
Tidak ada gating preview. Yang di-gating hanya **tombol Publikasikan** (sudah di-gating server-side oleh
`validatePublishContent()`), dan UI harus menjelaskan alasannya sebelum klik.

---

## 14. Progress Calculation Specification

### 14.1 Prinsip

1. Progress **tidak** menghitung jumlah tab yang dibuka, tombol yang diklik, atau langkah tutorial yang dilewati.
2. Progress **hanya** berasal dari data undangan yang tersimpan. PHP otoritatif saat render; mirror client hanya sementara dan tidak boleh diklaim sebagai verifikasi database (§14.6).
3. Status tugas **tidak pernah disimpan permanen** — selalu dihitung ulang; menghapus data menurunkan progress.
4. Satu sumber aturan: manifest PHP `App\Support\GuidedBuilderManifest` (§17.3) → JSON
   `{steps, tasks[{id, step, tab, status, rule}], progress}`.
5. Setiap `rule` adalah deklarator yang bisa dievaluasi di PHP (otoritatif) **dan** di JS (mirror), mis.
   `{type:'non_blank', path:'content.profil-pasangan-pengundang.couple[0].name'}`.

### 14.2 Spesifikasi per tugas

`Upload?` = dapat diselesaikan tanpa upload · `VB` = memerlukan validasi backend.

| ID | Source of truth | Field/model | Selesai jika | Belum jika | Jenis | Upload? | VB | Bukti aturan |
|---|---|---|---|---|---|---|---|---|
| 1.1 | `invitation_contents` + `visual_schema` | `pengaturan-tampilan.data.theme` vs `visual_schema.settings[*].default` | ≥1 setting ≠ default | semua = default | R | ya | tidak | `TemplateVisualConfigurationService.php:179-195`, `:131-153` |
| 1.2 | idem | `theme.sections`, `theme.section_order` | ada & berbeda dari default | sama dengan default | O | ya | tidak | `:288-327` |
| 2.1 | `invitation_contents` | `profil-pasangan-pengundang.data.couple` | `count===2` ∧ `[0].name`,`[0].nickname`,`[1].name`,`[1].nickname` non-blank | salah satu blank / count ≠ 2 | **W** | ya | ya (mirror publish) | `UserInvitationController.php:397-401`; `InvitationTabRequest.php:49-56` |
| 2.2 | idem | `couple[0..1].parents` | ≥1 non-blank | keduanya blank | R | ya | tidak | `InvitationTabRequest.php:53` |
| 2.3 | idem | `couple[*].photo` | ≥1 non-blank & file ada di disk `public` | tidak ada | O | tidak | ya | `:55`, `:259-267` |
| 2.4 | `invitation_contents` | `foto-utama.data.cover_image` | non-blank & file ada | blank | R | tidak | ya | `:57-59` |
| 2.5 | `invitations` | `title`,`event_type`,`guest_name` | semua non-blank, bukan placeholder | ada yang blank | R | ya | ya | `:32-43` |
| 2.6 | `invitation_contents` | `quote.data.quote` | non-blank | blank | O | ya | tidak | `:159-162` |
| 3.1 | `invitation_events` | `starts_at`,`venue_name`,`address` | ≥1 baris: `starts_at != null` ∧ (`venue_name != ''` ∨ `address != ''`) | tidak ada | **W** | ya | ya (mirror publish) | `UserInvitationController.php:402-405` |
| 3.2 | `invitation_events` ∨ `invitation_contents` | `events[*].maps_url` ∨ `lokasi.data.maps_url` | ≥1 URL https valid | tidak ada | R | ya | ya | `InvitationTabRequest.php:70`,`110`,`269-276` |
| 3.3 | `invitation_contents` | `detail-acara.data.message_opening` (+ `message_closing` bila label "Narasi pembuka & penutup") | non-blank (kedua field bila label gabungan) | blank | O | ya | tidak | `:60-66` |
| 3.4 | `invitation_contents` | `lokasi.data.location_name` ∨ `address` | ≥1 non-blank | keduanya blank | R | ya | tidak | `:67-71` |
| 4.1 | `invitation_stories` | `title`,`body` | `count ≥ 1`, keduanya non-blank | 0 baris | R | ya | ya | `:72-78` |
| 4.2 | idem | `image_path` | ≥1 baris non-blank | tidak ada | O | tidak | ya | `:77` |
| 4.3 | `invitation_galleries` + kuota | `count`, `gallery_quota` | `1 ≤ count ≤ quota` | 0 atau melebihi kuota | R | tidak | ya | `AccessService.php:405-423`; `UserInvitationController.php:273-281` |
| 4.4 | `invitation_galleries` | `caption` | ≥1 non-blank | tidak ada | O | ya | tidak | `:81` |
| 5.1 | `invitation_contents` + `invitation_musics` | `musik.data.music.source_type` | `none` (keputusan sah) ∨ `youtube`+url valid ∨ `upload/library`+`invitation_musics.path` non-blank | `source_type` null (belum pernah disimpan) | O | ya | ya | `InvitationTabRequest.php:84-102`,`278-366` |
| 5.2 | `invitations` | `rsvp_enabled`,`rsvp_maybe_enabled` | kolom terbaca | – | O | ya | ya | `UserInvitationController.php:325-330` |
| 5.3 | `invitations` | `wishes_enabled` | kolom terbaca | – | O | ya | tidak | `:306-308` |
| 5.4 | `invitation_contents` + `gift_accounts` | `gift_enabled`, `gift_accounts[*]` | `gift_enabled=false` ∨ (`count ≥ 1` ∧ semua field wajib non-blank) | `true` tanpa rekening | O | ya | ya | `InvitationTabRequest.php:122-130` |
| 5.5 | `invitation_contents` | `streaming.data.streaming_url` | https valid | blank (belum dikonfigurasi, bukan selesai) | O | ya | ya | `:163-166`; `PublicInvitationController.php:207-218` |
| 6.1 | `invitations` | `slug` | cocok regex ∧ unik | – | R | ya | ya | `InvitationTabRequest.php:34-40` |
| 6.2 | `invitation_contents` | `seo-url.data.seo_title` ∨ `seo_description` | ≥1 non-blank | keduanya blank | O | ya | tidak | `:154-158` |
| B.1 | `template_versions.components` + `invitation_contents` | `custom-fields.data.custom_fields{key}` | semua komponen `active && required`: `saved ?? default` non-blank | ada yang blank | **W** | ya | ya | `UserInvitationController.php:374-386` |
| B.2 | idem | komponen `active && !required` | ≥1 terisi | tidak ada | O | ya | tidak | `:191-195` |
| B.3 | `invitations` | `slug` | valid | – | R | ya | ya | – |

**D2 — Kondisi task (ringkas):** kondisi per ID di atas harus mengikuti aturan backend yang sebenarnya. Catatan:
- Pemeriksaan file harus menggunakan mekanisme storage Laravel yang sesuai, bukan mengasumsikan file tersedia hanya karena path tidak kosong.
- Aturan validasi harus mengikuti `InvitationTabRequest`.
- Kondisi file, kepemilikan, dan kuota harus mengikuti aturan backend yang sebenarnya.
- Nilai `gallery_quota = null` harus mempunyai semantik eksplisit dan konsisten.
- Kondisi `gift_accounts` harus mengikuti aturan wajib per jenis rekening/metode pembayaran.
- Evaluator musik tidak boleh hanya mengandalkan pola string path.

**D3 — Task 3.3:** label dan rule harus sama-sama memeriksa data yang disebutkan. Jika hanya `message_opening` yang diperiksa, label menjadi "Narasi pembuka". Jika label tetap "Narasi pembuka & penutup", kedua field (`message_opening` dan `message_closing`) harus diperiksa.

**D4 — Task 5.5:** URL streaming kosong tidak boleh dianggap sebagai task selesai. Karena task bersifat Optional, kondisi kosong cukup ditampilkan sebagai belum dikonfigurasi tanpa memengaruhi persentase.

### 14.3 Rumus progress

Dua angka, tanpa pembobotan (mudah diverifikasi & diuji):

```
wajib      = { task : status == 'W' }   # statis: 2.1, 3.1 | dinamis: B.1
disarankan = { task : status == 'R' }
opsional   = { task : status == 'O' }

progressPersen = (selesai(wajib) + selesai(disarankan))
                 / (jumlah(wajib) + jumlah(disarankan)) * 100   → dibulatkan

contentReady   = completed(2.1) AND completed(3.1)      # statis
                 = completed(B.1)                        # dinamis

siapPublikasi  = semua(wajib) selesai    # badge terpisah dari ring; sama artinya contentReady untuk statis
```

- Task `O` tidak memengaruhi persen; hanya tampil di checklist sebagai saran.
- Task `6.3` dikeluarkan dari daftar task karena merupakan indikator kesiapan konten, bukan persyaratan independen.
- Bila `jumlah(wajib) + jumlah(disarankan) == 0` → progress 100% (tidak terjadi pada data saat ini).
- Untuk template dinamis, task `B.1` menjadi persyaratan wajib dan menjadi dasar `contentReady`.

### 14.4 Perubahan karena edit / hapus

| Aksi user | Efek yang harus terlihat |
|---|---|
| Hapus semua event (`susunan-acara` kosong) | 3.1 → belum; `contentReady` false |
| Hapus foto galeri terakhir | 4.3 → belum |
| Kosongkan `couple[1].nickname` | 2.1 → belum; `contentReady` false |
| Ganti musik ke `none` | 5.1 tetap selesai (keputusan sah) |
| Hapus cover image | 2.4 → belum |
| Tambah galeri melebihi kuota | simpan **ditolak** server → progress tidak berubah |
| Streaming dikosongkan | 5.5 → belum dikonfigurasi (bukan selesai) |

### 14.5 Perubahan akibat penghapusan (D6)

Penghapusan data harus langsung menurunkan status task terkait setelah penyimpanan berhasil. Task yang gagal disimpan tidak boleh mengubah status progres. Upload yang belum disimpan ke data tab tidak boleh langsung dianggap menyelesaikan task.

### 14.6 Kapan progress dihitung ulang (D5)

Saat render halaman: PHP menghitung progres dari data yang dimuat server; manifest menjadi sumber status awal.

Setelah autosave berhasil: server mengonfirmasi penyimpanan. Jika respons server belum mengembalikan progres, JavaScript hanya boleh melakukan evaluasi mirror sementara. Status mirror harus dibedakan dari status yang telah diverifikasi server. Reload halaman mengembalikan status otoritatif PHP.

Jika nantinya B1 disetujui, server dapat mengembalikan hasil progres yang telah dievaluasi setelah penyimpanan.

Penyebutan "progress hanya berasal dari database" tidak boleh digunakan untuk evaluasi client yang hanya membaca payload form.

| Waktu | Mekanisme |
|---|---|
| Render halaman | PHP (`GuidedBuilderManifest`) — **otoritatif** |
| Setelah `saveForm()` sukses (HTTP 200) | server mengonfirmasi; bila respons belum membawa progres → JS boleh mirror sementara (status dibedakan dari status terverifikasi server) |
| Setelah upload sukses | upload belum mengubah data tab sampai autosave berikutnya → progress tidak berubah dulu |
| Setelah simpan gagal (4xx/5xx) | **tidak ada** perubahan progress |
| Setelah reload halaman | kembali ke nilai otoritatif PHP |

**Batasan yang diakui:** mirror client bisa berbeda dari server bila ada perubahan dari tab browser lain atau hasil normalisasi server. Karena tidak ada state progress yang dipersist, perbedaan ini **self-healing** pada reload berikutnya.

---

## 15. Desktop Wireframe

```
┌───────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ ← Undangan Saya        Rani & Dimas                                     [MODE: Panduan ▾]               │
│                        /invitation/rani-dimas                ● Tersimpan   (◔ 62% · 1/2 wajib)          │
│                                                              [Simpan bagian ini] [Preview] [Publikasikan]│
├───────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│ TAHAP 2 · INFORMASI PASANGAN                              Langkah 2 dari 6   ●●○○○○  (4)                 │
├────────────────────┬──────────────────────────────────────────┬───────────────────────────────────────────┤
│ SIDEBAR TAHAP      │  WORKSPACE (form asli, 1 tahap aktif)    │  PREVIEW                                  │
│                    │                                          │ ┌─────────────────────────────────────┐   │
│ ✓ 1 Desain &       │  ┌ Nama & nama panggilan  ● WAJIB ✓     │ │ [📱][🖥]  Ponsel  [Muat ulang]      │   │
│     Tampilan       │  │ ┌──────────────────────────────────┐  │ │                                     │   │
│                    │  │ │ Mempelai pria                    │  │ │    ┌──────────────────────────┐    │   │
│ ▸ 2 Informasi      │  │ │ Nama lengkap  [____________]     │  │ │    │                          │    │   │
│     Pasangan  (2/5)│  │ │ Nama panggilan[____________]     │  │ │    │      iframe preview      │    │   │
│   ✓ 2.1 Nama (W)   │  │ │ Nama orang tua[___________]      │  │ │    │      (undangan asli)     │    │   │
│   ○ 2.2 Orang tua  │  │ │ Instagram     [@__________]      │  │ │    │                          │    │   │
│   ○ 2.3 Foto       │  │ │ Foto  [Pilih file]  [img]        │  │ │    └──────────────────────────┘    │   │
│   ○ 2.4 Cover      │  │ └──────────────────────────────────┘  │ └─────────────────────────────────────┘   │
│   ○ 2.5 Judul      │  │ ┌ Mempelai wanita ················┐  │                                           │
│   ○ 2.6 Quote      │  │                                          │                                           │
│                    │  └──────────────────────────────────┘  │                                           │
│ ○ 3 Detail Acara   │                                          │                                           │
│ ○ 4 Cerita & Galeri│  ┌─────────── POPOVER TUTORIAL ─────────┐│                                           │
│ ○ 5 Fitur Undangan │  │ 💡 Isi nama lengkap dan nama panggilan││                                           │
│ ○ 6 Periksa &      │  │    kedua mempelai. Ini wajib agar      ││                                           │
│     Publikasikan   │  │    undangan bisa dipublikasikan.       ││                                           │
│                    │  │    [Kembali] [Lewati] [Lanjut: Foto →] ││                                           │
│ [Mode Bebas]       │  └───────────────────────────────────────┘│                                           │
│                    │  ▲ spotlight: outline emas pada fieldset  │                                           │
└────────────────────┴──────────────────────────────────────────┴───────────────────────────────────────────┘
```

Ketentuan desktop (E1):

- Pertahankan layout dan mekanisme editor lama sejauh tidak menyebabkan regresi.
- Sebelum menetapkan grid `220px | minmax(280px,390px) | 1fr` sebagai kontrak tetap, **verifikasi ukuran aktual dan perilaku breakpoint dari CSS yang berlaku** (`user-dashboard.css:12`, `:16-18`).
- Pada lebar layar yang tidak cukup:
  - preview dapat dipindahkan ke area terpisah;
  - popover tidak boleh menutupi input;
  - form tetap dapat digunakan;
  - tidak boleh ada kolom yang terlalu sempit.
- Header menambah **2 elemen** saja: progress ring + tombol mode. Semua tombol lama (Simpan, Preview, Publikasikan,
  Salin link, WhatsApp, Jadikan draf) tetap (`editor.blade.php:44-62`).
- Sidebar tahap menggantikan `.editor-tabs` **hanya saat Guided Builder aktif**; di Mode Bebas, 16 tab lama tetap
  tersedia (dikelompokkan per tahap, dapat dilipat).
- Popover **tidak** boleh menutup field: ditempatkan di bawah target, `max-width:320px`, dan
  `scrollIntoView` selalu dipanggil sebelum tampil.
- pada `max-width:1100px` grid menjadi 3 kolom sempit → popover dipindah ke bawah form (bukan melayang).

---

## 16. Mobile Wireframe (< 576px)

```
┌─────────────────────────────────────┐
│ ☰  Rani & Dimas          ◔ 62%  ⋯  │   ← topbar layout (tidak berubah)
├─────────────────────────────────────┤
│ ← Undangan Saya                     │
│ Rani & Dimas            [Panduan]   │   ← editor-header; tombol jadi ikon
│ ● Tersimpan                         │
│ [Simpan] [Preview] [Publikasikan]   │   ← wrap (sudah ada, css:18)
├─────────────────────────────────────┤
│ TAHAP 2 · INFORMASI PASANGAN        │
│ Langkah 2 dari 6                    │
│ ●●○○○○                              │   ← step indicator
│ [Layout 1] [2 Pasangan] [3 Acara] … │   ← chip tahap, scroll horizontal
├─────────────────────────────────────┤
│ ▼ Nama & nama panggilan  ● WAJIB ○  │   ← accordion (1 terbuka)
│   Nama lengkap                      │
│   [_______________________________] │
│   Nama panggilan                    │
│   [_______________________________] │
│   Nama orang tua                    │
│   [_______________________________] │
│   Instagram                         │
│   [@______________________________] │
│   Foto   [Pilih file]  [ preview ]  │
├─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─┤
│ ▸ Foto sampul            DISARANKAN │   ← tertutup
│ ▸ Judul undangan         DISARANKAN │
│ ▸ Kutipan                OPSIONAL   │
├─────────────────────────────────────┤
│  💡 Isi nama lengkap dan nama       │   ← tutorial = bottom sheet
│     panggilan kedua mempelai.       │      (fixed, max-height 40vh)
│     [Kembali] [Lewati] [Lanjut →]   │       tidak menutup field fokus
├─────────────────────────────────────┤
│ [ ← Kembali ]      [ Lanjut → ]     │   ← nav sticky bawah (safe-area)
└─────────────────────────────────────┘
```

Ketentuan mobile (E2):

- Preview dapat dibuka melalui route preview yang sudah tersedia (`invitation.preview`, `editor.blade.php:46`); preview **tidak** inline di mobile.
- Gunakan tab baru dengan perlindungan `rel="noopener noreferrer"` apabila memakai `target="_blank"`.
- Chip tahap boleh memiliki horizontal scroll sendiri (`overflow-x:auto`, `scroll-snap-type:x mandatory`) — `<body>` tidak ikut scroll.
- Body tidak boleh mengalami horizontal overflow.
- Jangan menggunakan `overflow-x:hidden` untuk menyembunyikan masalah layout.
- Tinggi target sentuh minimum 44px (`.btn-dashboard{min-height:42px}` perlu dicek agar ≥44px).
- Bottom sheet harus memperhitungkan safe area (`env(safe-area-inset-bottom)`).
- Field yang sedang diedit tidak boleh tertutup tutorial.
- Accordion harus mempertahankan nilai form dan tidak menyebabkan event listener lama kehilangan referensi.

| Masalah | Solusi yang dirancang |
|---|---|
| Sidebar 16 tab dibatasi `max-height:230px` (`user-dashboard.css:18`) | diganti **chip tahap** horizontal-scroll — `<body>` tidak ikut scroll |
| Preview iframe `min-height:560px` (`:18`) memenuhi layar | preview **tidak** inline di mobile; tombol "Preview" membuka `invitation.preview` di tab baru |
| Satu fokus per layar | semua task jadi accordion (`aria-expanded`), hanya satu terbuka |
| Tutorial menutupi field | bottom sheet `max-height:40vh` + `padding-bottom` pada form + `scrollIntoView({block:'center'})` |
| Tombol navigasi sulit dijangkau | nav sticky bawah + `env(safe-area-inset-bottom)`; tinggi ≥44px |
| Tidak boleh horizontal overflow | semua input `.form-control` (width 100%); chip row punya scroll sendiri. Jangan mengandalkan `overflow-x:hidden` untuk menyembunyikan masalah layout |
| Target sentuh | semua tombol ≥44×44 px |

---

## 17. Technical Architecture Proposal

### 17.1 Bentuk implementasi — lapisan, bukan penulisan ulang

```
Blade (editor.blade.php)                 ← tambah atribut + 1 partial baru
  ├─ <div id="guidedBuilder" data-manifest='@json(...)'>
  ├─ sidebar (dirender dari manifest; 16 tab lama tetap ada sebagai target)
  ├─ form 16 tab (TIDAK BERUBAH selain input slug di data-utama)
  └─ @push('scripts') script editor lama (logika TIDAK DIUBAH)

public/js/invitation-guide.js            ← baru: state, progres, tutorial, mode
public/css/invitation-guide.css          ← baru: step rail, ring, spotlight, popover
```

**Kunci:** `saveForm()` (`editor.blade.php:802-843`) tidak diubah. Lapisan baru hanya:

1. Membaca `[data-editor-form]` untuk mengenali field.
2. Memanggil `document.querySelector('[data-editor-tab="N"]').click()` untuk berpindah tab (handler lama, `:591-598`).
3. Mendengarkan status simpan untuk mengetahui kapan data berubah.

> **Hook minimum yang direkomendasikan (Phase 3.3) (F3):** satu baris di dalam `saveForm()` setelah server mengonfirmasi penyimpanan sukses dan respons sesuai kontrak (`response.ok`):
>
> ```javascript
> document.dispatchEvent(
>     new CustomEvent('editor:saved', {
>         detail: {
>             tab: form.dataset.tab,
>             revision: savedRevision,
>             saved: true
>         }
>     })
> );
> ```
>
> Detail event harus disesuaikan dengan variabel dan struktur aktual `saveForm()` (`savedRevision` adalah nama variabel saat ini, `editor.blade.php:806`). Jangan mengirim token, data sensitif, atau informasi yang tidak diperlukan. Event hanya dipancarkan setelah server mengonfirmasi penyimpanan sukses dan respons sesuai kontrak.
> Alternatif tanpa menyentuh script lama (`MutationObserver` pada `#saveState`) lebih rapuh → tidak direkomendasikan.

### 17.2 Pemisahan 4 jenis state (wajib tegas)

| Jenis state | Contoh | Disimpan di mana | Dihitung sebagai progress? |
|---|---|---|---|
| **UI state sementara** | tahap aktif, accordion terbuka, posisi scroll, target spotlight | memori variabel JS | ❌ |
| **Persisted user data** | seluruh isi undangan | database via `saveTab` (kontrak lama) | ✅ **hanya ini** |
| **Tutorial progress** | `version`, `mode`, `activeTaskId`, `skipped[]`, `seen` | `localStorage` per browser per undangan (divalidasi sebelum dipakai; gagal baca/tulis tidak memblokir editor — F6) | ❌ (navigasi saja) |
| **Completion status** | ✓/○ tiap tugas, %, `contentReady` | **tidak dipersist** — turunan dari data | ✅ turunan |

**Aturan keras:** status tugas **tidak boleh** ditulis ke database/`localStorage`/cookie sebagai "selesai". `completedFlow` tidak diperlukan; status penyelesaian panduan diturunkan dari task yang relevan (C4).

### 17.3 Manifest PHP tetap menjadi sumber konfigurasi (F1)

Usulan file baru: `app/Support/GuidedBuilderManifest.php` (kelas murni).

Manifest bertanggung jawab untuk:
- varian template;
- urutan tahap;
- daftar task;
- status Required/Recommended/Optional;
- tab tujuan;
- label dan instruksi;
- definisi rule;
- hasil evaluasi awal dari server.

Semua ID task harus unik dan semua tab statis harus terpetakan tepat satu kali.

```php
// JSON yang di-embed ke halaman
[
  'variant' => 'static' | 'dynamic',
  'steps' => [ ['id'=>'step-1','title'=>'Desain & Tampilan','tasks'=>['1.1','1.2']], /* … */ ],
  'tasks' => [
    [
      'id' => '2.1', 'step' => 'step-2', 'tab' => 'profil-pasangan-pengundang',
      'label' => 'Nama & nama panggilan',
      'status' => 'required' | 'recommended' | 'optional',
      'rule' => ['type' => 'couple_names_complete'],
      'message' => 'Lengkapi nama lengkap dan nama panggilan kedua mempelai.',
    ],
  ],
  'progress' => [
    'percent' => 62,
    'requiredDone' => 1, 'requiredTotal' => 2,
    'recommendedDone' => 5, 'recommendedTotal' => 9,
    'contentReady' => false,
    'completed' => ['2.1' => true, '3.1' => false /* … */],
  ],
]
```

- **F4 — Perjelas query manifest:** pernyataan "tanpa query tambahan" harus diverifikasi melalui pemeriksaan eager loading dan query aktual. Jika manifest memerlukan relasi atau layanan yang memicu query tambahan, dokumentasikan dan evaluasi dampaknya. Jangan mengasumsikan seluruh data sudah dimuat hanya berdasarkan keberadaan model `Invitation`.
- Satu-satunya perubahan controller: tambah kunci view `'guide' => GuidedBuilderManifest::for($invitation)`
  (`editor()` `:132-138`) — bagian dari Phase 3.2.
- **F5 — Perbaiki keamanan JSON manifest:** jangan mengandalkan asumsi bahwa `@json` pada sembarang konteks HTML otomatis aman. Gunakan mekanisme encoding yang tepat untuk konteks penempatan manifest (mis. `@json` dalam atribut `data-*` yang di-escape, atau `<script type="application/json">`). Pastikan:
  - teks UI dirender dengan `textContent`;
  - tidak menggunakan `innerHTML` untuk teks dari manifest;
  - atribut HTML di-escape;
  - data manifest tidak di-cache secara publik;
  - manifest hanya disajikan setelah otorisasi view;
  - data yang dikirim hanya informasi yang diperlukan oleh UI.

### 17.4 Evaluator rule — PHP otoritatif, JS mirror (F2)

Pemisahan tanggung jawab evaluator:
- **PHP:** otoritatif untuk evaluasi awal; mengikuti aturan bisnis backend; menghitung status publikasi berdasarkan data server.
- **JavaScript:** mengelola interaksi tutorial, navigasi, dan pembaruan tampilan; boleh melakukan evaluasi mirror sementara setelah penyimpanan sukses.

Jangan mengklaim evaluator JavaScript identik dengan database apabila ia hanya membaca data form.

| `rule.type` | PHP | JS |
|---|---|---|
| `non_blank` | `blank($v) === false` | `v !== '' && v != null` |
| `any_non_blank` | minimal 1 path non-blank | idem |
| `https_url` | `parse_url` + scheme https | `new URL(v).protocol === 'https:'` |
| `slug_valid` | regex `InvitationTabRequest.php:38` | regex sama |
| `couple_names_complete` | mirror `UserInvitationController.php:397-401` | mirror |
| `event_location_complete` | mirror `UserInvitationController.php:402-405` | mirror |
| `count_between` | `$count >= $min && $count <= $max` | idem |
| `theme_customized` | `theme !== defaultValues(visual_schema)` | bandingkan dengan `visual_schema.settings[*].default` yang di-embed |
| `music_decided` | `source_type` terisi & konsisten | idem |
| `dynamic_required_complete` | mirror `UserInvitationController.php:374-386` | memakai `components` + `custom_fields` yang di-embed |

`visual_schema` dan `templateVersion.components` juga di-embed ke manifest (keduanya sudah dimuat, `:129-137`).

### 17.5 State machine & modul JS

```
GuidedBuilder (IIFE di public/js/invitation-guide.js)
├─ state (memori)     : activeStepId, activeTaskId, mode, openAccordions, spotlightEl
├─ persistedUi         : localStorage key "elea.guide.{invitationId}"
│                        { mode, activeTaskId, skipped:[taskIds], seen:true, version:1 }
├─ data (manifest)     : tasks[], steps[], progress{completed}
└─ api
     ├─ start()         → pilih task pertama yang belum selesai
     ├─ goTo(taskId)    → aktifkan tab target + render sidebar + render popover
     ├─ next() / prev()
     ├─ skip(taskId)
     ├─ finish()        → mode = free
     ├─ onSaved(detail) → evaluasi ulang rule → renderProgress()
     └─ render()        → sidebar, header ring, checklist, popover, spotlight
```

| Aspek | Keputusan |
|---|---|
| **Mode default** | `guided` bila `localStorage.elea.guide.{id}` belum ada; `free` bila pernah menekan "Akhiri Tutorial" |
| **Resume** | `activeTaskId` dibaca saat load; bila sudah selesai → pindah ke task berikutnya yang belum |
| **Error handling** | error simpan (`state.error`, `827-830`) ditampilkan di popover + pada fieldset target (`.guide-error`) |
| **Save state** | lapisan baru hanya membaca; indikator `#saveState` tetap milik script lama |
| **Responsive** | `window.matchMedia('(max-width: 575px)')`; popover → bottom sheet di mobile |
| **Aksesibilitas** | popover `role="dialog"` + `aria-labelledby`/`aria-describedby`, `Esc` menutup & mengembalikan fokus; jangan pakai `role="tablist"` kecuali seluruh pola tab ARIA dipenuhi; navigasi tahap memakai struktur navigasi yang sesuai (C5) |
| **localStorage** | hanya `version`/`mode`/`activeTaskId`/`skipped[]`/`seen`, ID di-whitelist. Gagal baca/tulis tidak boleh membuat editor gagal dibuka: Mode Bebas tetap jalan, progress dari server, tutorial dapat dimulai ulang (F6) |
| **XSS** | teks manifest ditulis via `textContent`; tidak `innerHTML`; atribut HTML di-escape (F5) |
| **Tanpa build step** | JS/CSS statis di `public/`, dimuat via `@push` (`layouts/user-dashboard.blade.php:13`,`51`) |
| **Idempotensi** | bila `#guidedBuilder` tidak ada, script berhenti tanpa error |

### 17.6 Rekomendasi perubahan backend — TERPISAH, butuh persetujuan

Tidak ada satu pun dari daftar ini yang wajib untuk Phase 3.2–3.5.

| # | Rekomendasi | Alasan | Dampak | Prioritas |
|---|---|---|---|---|
| B1 | `saveTab` mengembalikan `progress` di respons JSON | menghilangkan duplikasi evaluator PHP↔JS | aditif; `{saved,status}` tetap ada | Sedang |
| B2 | `GET .../progress` endpoint | refresh progress tanpa reload | 1 route + 1 method | Rendah |
| B3 | Route ganti template | gap P8 | entitlement + migrasi konten + versi template — risiko tinggi | Rendah (fase terpisah) |
| B4 | UI tema untuk template dinamis | gap P12 | butuh dukungan `visual_config` di markup dinamis (`DynamicTemplateRenderer.php:24-30`) | Sedang |
| B5 | Hapus dead code `if ($tab === 'rsvp')` (`UserInvitationController.php:300-305`) | kebersihan kode | 6 baris, tanpa perubahan perilaku | Rendah |
| B6 | Field pengundang terpisah | "profil pengundang" belum terpenuhi oleh `parents` | perubahan payload + validasi | Rendah |

---

## 18. Backward Compatibility Analysis

### 18.1 Kontrak yang TIDAK BOLEH berubah

G — Pertahankan seluruh kontrak lama. Tidak boleh mengubah:
- route dan HTTP method;
- format payload `saveTab`;
- daftar tab yang diterima backend;
- validasi dan batas upload;
- authorization dan policy;
- media path;
- publish validation;
- atribut `data-*` yang digunakan JavaScript lama;
- selector DOM yang digunakan script lama;
- fungsi preview, upload, autosave, publish, unpublish, dan delete.

Perubahan markup hanya boleh bersifat aditif kecuali perubahan spesifik telah disetujui. Input slug boleh dipindahkan secara visual, tetapi payload dan mekanisme penyimpanan backend tetap dipertahankan. Sidebar Guided Builder tidak boleh membuat form atau endpoint penyimpanan kedua.

| Kontrak | Bukti | Alasan |
|---|---|---|
| 9 route editor (URL + method) | `routes/web.php:106-114` | dipakai JS, form publish/unpublish, link eksternal |
| Body JSON `formDataToObject()` untuk `PUT .../tabs/{tab}` | `editor.blade.php:600-637`,`813-817` | `InvitationTabRequest` bergantung padanya |
| 17 `tab` id + alias `daftar-rekening` | `UserInvitationController.php:247-252` | `saveTab` menolak tab lain (`:331-333`) |
| `{"saved":true,"status":"Tersimpan"}` | `:340` | `saveForm()` membaca `result.errors` (`:819`) |
| Validasi & batas ukuran upload | `:183-197` | keamanan + kuota |
| Aturan publish | `:358-412` | test `test_incomplete_static_invitation_cannot_be_published` |
| Path media `invitations/{id}/media/...` | `InvitationTabRequest.php:259-267` | proteksi lintas undangan |
| Semua atribut `data-*` editor (`data-editor-form`, `data-tab`, `data-save-url`, `data-upload-url`, `data-upload-kind`, `data-upload-target`, `data-media-preview`, `data-row-list`, `data-row-template`, `data-add-row`, `data-move-row`, `data-remove-row`, `data-boolean`, `data-json-array`, `data-music-source*`, `data-music-library-select`, `data-live-theme`, `data-live-section`, `data-section-order-*`) | `editor.blade.php` | seluruh JS lama bergantung padanya |
| selector: `#saveState`, `#saveInvitation`, `#livePreview`, `#refreshPreview`, `#previewScale`, `[data-preview-device]`, `[data-publish-form]`, `[data-copy-link]`, `[data-share-status]` | `:43-62`,`430-440`,`845-901` | JS + test |

### 18.2 Assertion test yang harus dihormati

| Assertion | File:baris | Konsekuensi |
|---|---|---|
| `assertSee('Data utama')` | `InvitationEditorTest.php:37` | label tab tetap ada |
| `assertSee('data-move-row="up"')` | `:38` | tombol pindah baris tetap |
| `assertSee('Pindahkan foto ke bawah')` | `:39` | `aria-label` tetap |
| `assertSee('Salin link')`, `wa.me/?text=`, `route('invitation.public', …)` | `:76-78` | blok published tetap |
| `assertDontSee('Warna utama')` | `:120`,`:129` | template tanpa visual config |
| `name="theme[sections][stories]"` / `assertDontSee(streaming)` / `assertDontSee(sections)` | `:759-762` | render tema tetap dari schema |
| `name="custom_fields[bride_name]"`, `assertDontSee('custom_fields[fixed_note]')`, `Terkunci oleh admin` | `DynamicTemplateManagementTest.php:206-208` | teks kunci komponen tetap |
| `assertViewHas('musicLibrary', …)` | `InvitationEditorTest.php:619` | variabel view tetap dikirim |

### 18.3 Perubahan yang aman (aditif)

- Partial Blade baru untuk sidebar tahap, dirender **di dalam** `editor.blade.php`.
- Atribut `data-guide-*` pada elemen yang sudah ada.
- `<link>` CSS & `<script>` baru via `@push`.
- Kunci view `guide` pada `editor()`.
- Menyembunyikan input `slug` di `data-utama` — test `:441-583` mengirim `slug` via payload API, bukan DOM → aman.

### 18.4 Risiko regresi utama

| Risiko | Mitigasi |
|---|---|
| Sidebar baru menghilangkan tombol tab lama | sidebar tahap **membungkus** 16 tombol lama, tidak mengganti |
| Popover/spotlight memblokir klik field | scrim `pointer-events:none`; tanpa overlay `position:fixed` penangkap klik |
| Progress dihitung dari DOM | manifest PHP otoritatif + mirror hanya setelah HTTP 200 (§14.5) |
| Task `W` dianggap selesai padahal server menolak | 2.1/3.1 memakai rule identik `validatePublishContent`; diverifikasi test baru |
| Template dinamis rusak | Varian B dari manifest `variant=dynamic`; `dynamic-editor-fields.blade.php` tetap dipakai |

---

## 19. Security & Authorization Considerations

### 19.1 Manifest data minimum (H)

Manifest harus menggunakan prinsip data minimum. Jangan memasukkan:
- data tamu;
- nomor telepon tamu;
- token undangan;
- kredensial;
- data pribadi yang tidak diperlukan untuk menampilkan tutorial.

Jangan memindahkan validasi atau authorization dari server ke JavaScript. Progress dan tombol publish hanya merupakan informasi UI. Server tetap memvalidasi: kepemilikan, entitlement, validitas konten, validitas media, validitas URL, kuota, dan seluruh prasyarat publikasi.

### 19.2 Matriks keamanan

| Area | Temuan | Aturan untuk Guided Builder |
|---|---|---|
| Kepemilikan undangan | `InvitationPolicy::view/update/delete/publish` membandingkan `user_id` (`InvitationPolicy.php:11-30`) | lapisan UI tidak menambah jalur akses data; manifest dibangun setelah `Gate::authorize('view')` (`UserInvitationController.php:125`) |
| `saveTab` | dua lapis: `InvitationTabRequest::authorize()` + `Gate::authorize('update')` (`InvitationTabRequest.php:17-24`; `UserInvitationController.php:236`) | jangan memindahkan otorisasi ke JS |
| Publish | owner + `hasTemplateAccess` (`InvitationPolicy.php:26-30`) | tombol publish di UI hanya penghias; server tetap penentu |
| Media | path wajib `invitations/{id}/media/…` + tolak `..` (`InvitationTabRequest.php:259-267`) | uploader baru wajib memakai `invitation.media.upload` yang sama |
| Musik lintas user | `musicPathRule` menolak file milik user lain (`:312-319`) | rule progress tidak boleh menyimpulkan "sah" hanya dari pola path |
| URL eksternal | `httpsUrlRule` (`:269-276`) + `safeHttpsUrl` (`PublicInvitationController.php:207-218`) + `youtubeUrlRule` (`:323-366`) | rule progress memakai aturan https yang sama |
| Data di manifest | manifest memuat data minimum yang diperlukan UI (bukan data tamu/kredensial/token) | hanya dirender di halaman ber-`Gate::authorize('view')`; jangan di-cache publik, jangan dikirim ke endpoint tanpa auth (H) |
| `localStorage` | preferensi UI | hanya `version`, `mode`, `activeTaskId`, `skipped[]`, `seen`. **Dilarang** menyimpan isi undangan, token, atau status selesai permanen (C4) |
| XSS | popover menampilkan label dari manifest | render via `textContent`, jangan `innerHTML`; atribut HTML di-escape; gunakan encoding sesuai konteks penempatan manifest — jangan mengandalkan asumsi `@json` auto-aman (F5) |
| CSRF | fetch memakai `X-CSRF-TOKEN` (`editor.blade.php:815`) | script baru **tidak** melakukan request tulis sendiri |
| Rate limiting | RSVP/wishes publik `throttle:5,1` (`routes/web.php:142-145`) | tidak terpengaruh |
| Privasi data tamu | `invitation_guests` tidak dimuat di editor | manifest tidak memuat data tamu |

**Risiko yang sudah ada dan tidak diubah fase ini:** `guest_name` default `'Nama Tamu'` (`UserInvitationController.php:104`),
dan preview dirender dengan data asli — hanya untuk pemilik (`Gate::authorize('view')`).

---

## 20. Regression Test Plan

### 20.1 Test yang SUDAH ada

| File | Jumlah test | Cakupan relevan |
|---|---|---|
| `tests/Feature/InvitationEditorTest.php` | 16 | buat/edit/publish/delete; editor user lain → 403; draft → 404; publish butuh template access; publish gagal bila tidak lengkap; preview draft berisi konten tersimpan; lokasi tanpa event; hapus baris repeatable + upload milik sendiri; optimasi gambar + tolak mime/ukuran tanpa sisa file; file lama dihapus hanya bila tak direferensikan; simpan **semua** 16 tab + validasi https; musik library/youtube + lintas user; visual setting mengikuti schema; section sesuai template |
| `tests/Feature/DynamicTemplateManagementTest.php` | 6 | komponen dinamis hanya yang `editable`; `fixed_note` terkunci; publish gagal bila komponen wajib kosong; versi template tidak berubah untuk undangan lama |
| `tests/Feature/InvitationGuestManagementTest.php` | 15 | kuota tamu & galeri, RSVP/wish settings |
| `tests/Feature/BusinessFlowTest.php` | 1 | register → bayar → buat undangan → RSVP & wish |
| `tests/Feature/AdminMusicControllerTest.php` | 4 | musik library aktif/nonaktif |
| lainnya (`PaymentWebhookTest`, `PublicCmsTest`, `TemplateRegistryTest`, …) | ~70 | di luar editor tetapi memakai model `Invitation` |

Total: **147** method `test_*` di `tests/Feature` (hasil scan `Select-String 'public function test_'`).

**I1 — Verifikasi ulang jumlah test:** angka 147 tidak boleh dianggap sebagai jumlah final sebelum scan aktual dilakukan. Dokumentasikan: jumlah test Feature; jumlah test Unit; total test; jumlah assertion aktual; test yang dilewati; hasil eksekusi. Jangan mencampurkan jumlah test method dengan jumlah seluruh test suite.

### 20.2 Test baru yang direkomendasikan (per batch)

| ID | Nama test (usulan) | Yang diuji | Batch |
|---|---|---|---|
| T1 | `test_guided_builder_renders_all_legacy_tabs` | 16 label tab lama + atribut `data-editor-tab`/`data-editor-content` | 3.2 |
| T2 | `test_guided_builder_manifest_exposes_six_steps_for_static_template` | `variant=static`, 6 steps, semua task id ada | 3.2 |
| T3 | `test_guided_builder_manifest_exposes_three_steps_for_dynamic_template` | `variant=dynamic`, 3 steps, hanya task B.* | 3.2 |
| T4 | `test_progress_is_incomplete_on_fresh_invitation` | `percent` awal < 100, `publishReady=false` | 3.4 |
| T5 | `test_progress_reaches_publish_ready_after_required_data_saved` | simpan profil + acara → 2.1/3.1 selesai; `contentReady=true` | 3.4 |
| T6 | `test_progress_decreases_when_repeatable_rows_are_deleted` | hapus event/galeri → kembali belum | 3.4 |
| T7 | `test_failed_validation_does_not_complete_task` | `starts_at` kosong → 3.1 tetap belum | 3.4 |
| T8 | `test_progress_matches_publish_validation_rules` | (I2) evaluator konten sesuai `validatePublishContent()`; kondisi fixture memiliki authorization & entitlement valid; kegagalan publikasi akibat faktor lain tidak dianggap kesalahan evaluator konten | 3.4 |
| T9 | `test_manifest_does_not_leak_guest_data` | manifest tanpa nama/WA tamu | 3.4 |
| T10 | `test_progress_rules_match_dynamic_required_components` | komponen wajib kosong → B.1 belum | 3.4 |
| T11 | `test_editor_page_still_contains_all_legacy_upload_inputs` | semua `data-upload-kind`/`data-upload-target` | 3.2 |
| T12 | `test_editor_uses_existing_save_and_upload_routes` | `data-save-url` = `route('invitation.tab.save', …)` ×16 | 3.2 |
| T13 | `test_other_user_cannot_read_guided_manifest` | 403 (sudah tercakup `:132-151`, ulangi untuk manifest) | 3.2 |
| T14 | `test_guided_manifest_structure_is_valid` | (I3) ID task unik; urutan tahap valid; semua tab statis terpetakan tepat satu kali; alias backend (`daftar-rekening`) tidak dianggap tab UI; task dinamis hanya muncul pada template dinamis; status task sesuai data fixture; tidak ada data tamu sensitif; manifest hanya dapat dilihat pemilik undangan | 3.2 |
| T15 | `test_placeholder_default_does_not_complete_content_task` | (I4) placeholder seperti `Nama Tamu` tidak membuat task konten otomatis selesai bila belum memenuhi tujuan pengisian | 3.4 |

### 20.3 Yang TIDAK bisa diuji otomatis di repo ini

| Kebutuhan | Alasan | Rencana |
|---|---|---|
| Perilaku tutorial (klik, spotlight, popover, resume) | tidak ada Dusk/Pest/Playwright (`composer.json:16-25`); UI murni JS + `localStorage` | manual browser QA checklist di Phase 3.6, atau tambah Dusk (perlu persetujuan) |
| Tidak ada horizontal overflow di mobile | butuh rendering engine | QA manual (DevTools 320/375/414px) |
| Kontras spotlight | subjektif | QA manual |

### 20.4 Baseline test (I5) dan status eksekusi

Sebelum Phase 3.2:
- jalankan suite dari commit yang terdokumentasi;
- catat hash commit;
- catat hasil aktual;
- jangan menyatakan test lulus apabila tidak benar-benar dijalankan.

| Perintah | Hasil |
|---|---|
| `php artisan test --filter=InvitationEditorTest` | **NOT RUN** — shell terintegrasi memutus proses panjang (`output could not be captured through shell integration`), file output kosong |
| seluruh suite `php artisan test` | **NOT RUN** — alasan sama |
| `php -v` | ✅ PHP 8.5.10 terverifikasi |

**Konfigurasi test aman:** `phpunit.xml:26-27` memakai `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` sehingga test
tidak menyentuh database aplikasi. Tidak ada test dijalankan dan **tidak ada database yang diubah** pada fase ini.

---

## 21. Risks & Limitations

| # | Risiko / Keterbatasan | Dampak | Mitigasi / status |
|---|---|---|---|
| R1 | Tutorial bergantung `localStorage`; tidak sinkron antar perangkat | perangkat lain melihat panduan dari awal | progress (%) tetap benar (dari data); hanya posisi tutorial hilang |
| R2 | Evaluator ganda PHP↔JS bisa drift | progress salah | test T8 membandingkan evaluator konten dengan `validatePublishContent()`; rekomendasi B1 menghapus duplikasi |
| R3 | `editor.blade.php` satu file 908 baris; menambah lapisan memperbesar risiko konflik | sulit dirawat | Phase 3.2 hanya menambah partial + atribut; refactor pemisahan script diusulkan terpisah |
| R4 | Preview iframe reload tiap simpan (P9) | kedip + beban server | tidak diubah di 3.2; usulan debounce/partial refresh di fase lanjut |
| R5 | Template dinamis tidak punya UI tema (P12) | fitur tidak setara | dicatat; rekomendasi B4. Varian B hanya 3 tahap agar tidak menjanjikan yang tidak ada |
| R6 | Tidak ada E2E test | regresi UI tidak tertangkap otomatis | checklist QA manual + usulan Dusk |
| R7 | Kuota galeri bergantung paket aktif | progress 4.3 bisa berubah bila paket berakhir | rule membandingkan `gallery_quota` saat render; bila kuota `null` → tidak membatasi |
| R8 | `slug` di dua tab (P5) | perubahan tak terduga | rekomendasi §12 menghapus input duplikat; validasi backend tetap |
| R9 | Tidak ada kill-switch | bila guided builder bermasalah tidak ada jalan keluar | Mode Bebas + usulan `?editor=legacy` (hanya membaca query, tanpa route baru) |
| R10 | Repo berisi file scratch `__*.txt` ter-track | kebisingan `git status` | tidak disentuh |
| R11 | Audit tidak dapat menjalankan PHPUnit | baseline test belum terverifikasi ulang pada commit ini | jalankan `php artisan test` di terminal stabil **sebelum** Phase 3.2 (gate) |
| R12 | `template.source_type` bisa berubah setelah undangan dibuat | manifest bisa salah varian | manifest memilih `variant` dari `invitation.template_version_id` (sama seperti Blade `:33`), bukan dari `template.source_type` |
| R13 | Perbedaan status data form dan data tersimpan | evaluator client dapat membaca nilai form yang belum identik dengan hasil normalisasi server | mitigasi: hanya memperbarui mirror setelah respons sukses; status mirror tidak diklaim sebagai verifikasi database; reload mengembalikan evaluasi server |
| R14 | Nilai default dianggap selesai | nilai placeholder dapat menghasilkan false positive | mitigasi: definisikan placeholder yang tidak boleh dianggap selesai; uji dengan fixture undangan baru |
| R15 | Duplikasi navigasi | sidebar baru dapat berbenturan dengan handler tab lama | mitigasi: gunakan tab lama sebagai mekanisme navigasi kanonis; sidebar baru hanya mengelompokkan dan memicu navigasi lama |
| R16 | Kegagalan localStorage | pengaturan browser dapat menonaktifkan atau membatasi localStorage | mitigasi: gunakan fallback Mode Bebas; jangan menjadikan localStorage prasyarat pembukaan editor |
| R17 | JSON manifest tidak aman dalam konteks HTML | — | mitigasi: gunakan encoding sesuai konteks; render teks melalui `textContent`; uji input yang mengandung karakter khusus |

---

## 22. Recommended Implementation Batches

### Phase 3.2 — Guided Builder Layout Foundation

- **Focus:** layout; sidebar tahap; Mode Bebas; kerangka manifest; **tidak ada** tutorial engine; **tidak ada** progress evaluator lengkap.
- **File target:** `resources/views/mockup/user/editor.blade.php` (atribut + include), partial baru
  `resources/views/mockup/user/partials/guided-steps.blade.php`, `public/css/invitation-guide.css`,
  `app/Support/GuidedBuilderManifest.php` (kerangka), `UserInvitationController@editor` (+1 kunci view).
- **Acceptance:** semua tab lama tetap berfungsi; tidak ada payload berubah; tidak ada route berubah; tidak ada upload atau autosave yang rusak; manifest memiliki struktur valid; baseline test terverifikasi.
- **Test:** `php artisan test --filter=InvitationEditorTest` + test baru (T1, T2, T3, T11, T12, T13, T14).
- **Dokumentasi:** `docs/CHANGELOG.md` + penyesuaian §11–§18 bila perlu.

### Phase 3.3 — Interactive Tutorial Engine

- **Focus:** tutorial; popover; spotlight; navigasi; resume; event `editor:saved`.
- **File target:** `public/js/invitation-guide.js` (baru), `public/css/invitation-guide.css`,
  `editor.blade.php` (hook + markup launcher/popover).
- **Acceptance:** form asli digunakan; tidak ada request tulis baru; tombol Lewati tidak mengubah status data; tombol Akhiri Tutorial tidak berarti Panduan Selesai; Mode Bebas tetap berfungsi.
- **Test:** T1–T3 + QA manual (§20.3). **Dokumentasi:** changelog + update §13.

### Phase 3.4 — Data-Driven Progress Checklist

- **Focus:** evaluator progres; checklist; progress ring; `contentReady`; integrasi hasil autosave.
- **File target:** `app/Support/GuidedBuilderManifest.php` (lengkap + evaluator),
  `public/js/invitation-guide.js`, `editor.blade.php` (markup checklist Step 6).
- **Acceptance:** tidak ada double-count task wajib; penghapusan data menurunkan progres; kegagalan penyimpanan tidak menaikkan progres; nilai placeholder tidak menghasilkan false positive; progres server dan evaluator mirror mempunyai batas kewenangan yang jelas.
- **Test:** T4–T10, T15. **Dokumentasi:** changelog + update §14.

### Phase 3.5 — Responsive Editor Refinement

- **Focus:** mobile; chip tahap; accordion; bottom sheet; sticky navigation; preview.
- **File target:** `public/css/invitation-guide.css`, `public/js/invitation-guide.js`, `editor.blade.php`.
- **Acceptance:** tidak ada horizontal overflow pada 320, 375, dan 414px; semua kontrol dapat dioperasikan dengan keyboard dan sentuhan; desktop tidak mengalami regresi.
- **Test:** QA manual + regression test lama. **Dokumentasi:** changelog + update §15/§16.

### Phase 3.6 — Regression Testing & Browser QA

- **Focus:** regression testing; browser QA; seluruh template statis; template dinamis; laporan hasil QA.
- **File target:** `tests/Feature/GuidedBuilderTest.php` (baru).
- **Acceptance:** seluruh test lama + test baru lulus; checklist QA ditandatangani; tidak ada regresi visual pada
  5 template statis dan template dinamis.
- **Test:** `php artisan test`. **Dokumentasi:** changelog + laporan QA.
- Dusk atau browser automation hanya ditambahkan dengan persetujuan terpisah.

**Urutan sesuai hasil audit:** layout (aman, aditif) → tutorial → progress berbasis data → mobile → QA.
Perubahan backend (B1–B6) **tidak** dimasukkan ke batch mana pun dan menunggu keputusan terpisah.

---

## 23. Final Readiness Decision

### 23.1 Keputusan

**CONDITIONAL GO** untuk Phase 3.2.

**Alasan GO:**

- Kontrak backend editor (route, payload, validasi, otorisasi) sudah stabil dan teruji → Guided Builder dapat dibangun
  sebagai **lapisan UI** tanpa perubahan backend wajib.
- Sumber data progres sudah dimuat `editor()` (`UserInvitationController.php:126-129`) — klaim "tanpa query tambahan" tetap harus diverifikasi melalui eager loading & query aktual (F4).
- Aturan "siap publikasi" sudah ada dalam kode (`:358-412`) → bisa dicerminkan sebagai checklist.
- Tidak ada mekanisme tutorial/progress yang sudah ada → tanpa konflik dengan kode lama.
- Semua tab lama dapat dipetakan 1:1 ke tahap baru (§12).

**Syarat sebelum Phase 3.2 dimulai:**

| # | Kondisi | Pemilik | Status |
|---|---|---|---|
| C1 | Keputusan produk atas struktur enam tahap dan tiga tahap | produk | ⏳ menunggu |
| C2 | Persetujuan definisi Required, Recommended, Optional | produk | ⏳ menunggu |
| C3 | Persetujuan rumus progress | produk | ⏳ menunggu |
| C4 | Persetujuan `localStorage` sebagai preferensi UI | teknis + produk | ⏳ menunggu |
| C5 | Persetujuan hook event setelah penyimpanan sukses | teknis | ⏳ menunggu |
| C6 | Baseline PHPUnit dijalankan dan hasilnya dicatat (R11, §20.4) | teknis | ⏳ **belum dilakukan** |
| C7 | Gap tema template dinamis secara eksplisit ditunda | produk | ⏳ menunggu |
| C8 | Seluruh koreksi kritis dokumen telah diterapkan | dokumentasi | ✅ (Correction Register ini) |

Phase 3.2 tidak boleh dimulai sebelum syarat tersebut diselesaikan. Phase 3.3–3.5 tetap memerlukan review spesifikasi dan acceptance criteria masing-masing sebelum implementasi.

**Alasan tidak GO penuh:** baseline test belum terverifikasi di commit ini (C6) dan keputusan produk (C1, C2, C3, C7)
belum disetujui.

### 23.2 Kesesuaian dengan acceptance criteria fase 3.1

| Kriteria | Status | Bukti |
|---|---|---|
| Semua tab editor yang benar-benar ada diinventarisasi | ✅ | §7.1, §7.2 (16 statis + 1 dinamis + 1 alias) |
| Semua fitur lama dipetakan ke rancangan baru | ✅ | §12 (18 id, 1:1) |
| Save/upload/preview/publish flow dipahami | ✅ | §8, §9 |
| Tutorial dapat dijalankan pada formulir asli | ✅ dirancang | §13 (memakai `[data-editor-form]` + `saveTab` lama) |
| Progress berbasis data aktual | ✅ | §14.2 (setiap task punya sumber data + bukti baris) |
| Mode Panduan & Mode Bebas dirancang | ✅ | §13.2, §17.5 |
| Desktop & mobile wireframe | ✅ | §15, §16 |
| Tidak ada fitur lama hilang tanpa keputusan eksplisit | ✅ | §11.4 + §12 |
| Dokumentasi audit & changelog dibuat | ✅ | dokumen ini + `docs/CHANGELOG.md` |
| Tidak ada source code / database diubah | ✅ | `git status` bersih; hanya file dokumentasi yang ditambah/diubah |

---

## Lampiran A — Daftar file yang diperiksa

**Backend**

| File | Baris |
|---|---|
| `routes/web.php` | 312 |
| `routes/mockup.php` | 115 |
| `app/Http/Controllers/UserInvitationController.php` | 432 |
| `app/Http/Controllers/PublicInvitationController.php` | 294 |
| `app/Http/Requests/InvitationTabRequest.php` | 367 |
| `app/Policies/InvitationPolicy.php` | 36 |
| `app/Models/Invitation.php` | 69 |
| `app/Models/InvitationContent.php` | 16 |
| `app/Models/InvitationEvent.php`, `InvitationStory.php`, `InvitationGallery.php`, `InvitationMusic.php`, `GiftAccount.php` | 9–13 |
| `app/Models/Template.php` | 71 |
| `app/Enums/InvitationStatus.php` | 11 |
| `app/Services/AccessService.php` | 424 |
| `app/Services/InvitationRenderer.php` | 82 |
| `app/Services/DynamicTemplateRenderer.php` | 39 |
| `app/Services/InvitationMediaService.php` | 110 |
| `app/Services/TemplateVisualConfigurationService.php` | 450 |

**Frontend**

| File | Baris |
|---|---|
| `resources/views/mockup/user/editor.blade.php` | 908 |
| `resources/views/mockup/user/dynamic-editor-fields.blade.php` | 81 |
| `resources/views/layouts/user-dashboard.blade.php` | 53 |
| `resources/views/mockup/user/invitations.blade.php` | 35 |
| `resources/views/mockup/user/dashboard.blade.php` | 65 |
| `resources/views/mockup/user/templates.blade.php` | 6 |
| `resources/views/public/template-detail.blade.php` | baris 7 dan 10 diperiksa |
| `public/css/user-dashboard.css` | 44 |
| `resources/js/app.js`, `vite.config.js`, `package.json` | 1 / 24 / 19 |

**Konfigurasi & database**

| File | Baris |
|---|---|
| `config/invitation_templates.php` | 173 |
| `database/migrations/2026_11_30_000003_create_invitations_tables.php` | 98 |
| `database/migrations/2026_11_30_090000_create_invitation_guest_and_wish_tables.php` | 66 |
| `database/migrations/2026_12_02_034000_add_dynamic_template_versions.php` | 53 |
| `phpunit.xml` | 36 |
| `composer.json` | 88 |

**Test**

| File | Baris |
|---|---|
| `tests/Feature/InvitationEditorTest.php` | 764 |
| `tests/Feature/DynamicTemplateManagementTest.php` | bagian 186–275 diperiksa |
| daftar 147 method `test_*` dari seluruh `tests/Feature/*.php` | – |

**Dokumentasi**

| File | Baris |
|---|---|
| `docs/CHANGELOG.md` | 82 (diperiksa lalu diperbarui) |
| `docs/architecture/DOCUMENTATION_STANDARD.md` | 91 |

## Lampiran B — File / hal yang TIDAK dapat diperiksa

| Item | Alasan |
|---|---|
| Eksekusi `php artisan test` (semua suite) | shell terintegrasi memutus perintah berjalan panjang; output kosong → dicatat **NOT RUN** (§20.4) |
| `public/build/*` (bundle Vite) | tidak dipakai editor; tidak relevan |
| Isi `storage/` (file media nyata) | data runtime, bukan source code |
| `.env` | sengaja tidak dibaca (rahasia) |
| Database runtime (baris data nyata) | tidak diakses sama sekali — fase audit dilarang menyentuh data |
| Markup 5 template statis (`resources/views/templates/*`) | hanya keberadaan & jalur yang dipetakan dari `config/invitation_templates.php`; markup detail tidak memengaruhi struktur editor |
| Halaman tamu/RSVP/ucapan (`InvitationGuestController`, dll.) | hanya route & tautan dari editor yang dicatat; bukan bagian audit editor |

---

**AKHIR DOKUMEN — Phase 3.1 (audit & desain saja; tidak ada implementasi).**
**STOP. Phase 3.2 tidak dimulai tanpa persetujuan eksplisit.**

























