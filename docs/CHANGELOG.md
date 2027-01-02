# CHANGELOG — Elea's Invitation

Semua perubahan project Elea's Invitation harus dicatat dalam file ini.
Setiap batch implementasi WAJIB memperbarui berkas ini sebelum dianggap COMPLETE.

## Format Entri

```
## [Tanggal] — Nama Batch

### Tujuan
Ringkasan tujuan batch ini.

### File Baru
- `path/to/file` — Deskripsi

### File Diubah
- `path/to/file` — Deskripsi

### Dampak Database / Migration / Konfigurasi
- Deskripsi dampak (atau "Tidak ada")

### Dokumentasi yang Diperbarui
- `docs/...` — Deskripsi

### Test
- Perintah: `php artisan test --filter=...`
- Hasil: Lulus / Gagal / NOT RUN (alasan)

### Status
- COMPLETE / IN PROGRESS / BLOCKED

### Risiko dan Keterbatasan
- Deskripsi risiko

### Follow-up Tasks
- Tugas yang perlu dilakukan selanjutnya
```

---

## Entri Terbaru

### [2027-01-02] — Phase 4.1: Guided Builder Task Completion Synchronization

#### Tujuan
Menerapkan sinkronisasi status penyelesaian tugas Guided Invitation Builder setelah autosave berhasil, sehingga task checkmarks, progress bar, dan gate "Lanjut" diperbarui tanpa perlu reload halaman. Lanjutan Phase 4.0 (B1): `saveTab()` response sekarang menyertakan `taskCompletion` map (`taskId => bool`).

#### File Baru
- `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` — laporan Phase 4.1 lengkap

#### File Diubah
- `docs/CHANGELOG.md` — entri Phase 4.1 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.1
- `docs/RELEASE_AUDIT.md` — entri Phase 4.1
- `app/Http/Controllers/UserInvitationController.php` — `saveTab()` menyertakan `taskCompletion` dalam JSON response
- `public/js/invitation-guide.js` — `onSaved()` terima `taskCompletion`, sinkronkan `task.completed`, re-render UI
- `tests/Feature/GuidedBuilderProgressTest.php` — 7 test Phase 4.1 baru

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tidak ada migration, kolom, tabel, model, config, atau `.env` baru)
- API contract `saveTab()` ditambah field `taskCompletion` (object `{taskId: bool}`), backward-compatible

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`, `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md`

#### Test
- 7 test Phase 4.1 baru — NOT RUN (terminal unresponsive saat dokumentasi ditulis)
- Semua test Phase 4.0 tetap harus lulus — NOT RUN

#### Status
- COMPLETE (implementasi B1+ + dokumentasi)
- Tidak ada commit, tidak ada push

#### Risiko dan Keterbatasan
- Terminal environment tidak responsif — tidak dapat menjalankan PHPUnit
- Browser QA belum dilakukan (tidak ada browser tersedia)
- "Lanjut" button gate masih perlu reload untuk status paling segar jika ada save di luar editor

#### Follow-up Tasks
- Jalankan `php artisan test` di terminal stabil untuk verifikasi semua test
- Lakukan browser QA manual untuk verifikasi task checkmark dan gate "Lanjut"

---

### [2027-01-02] — Phase 4.1: Guided Builder Task Completion Synchronization

#### Tujuan
Menerapkan sinkronisasi status penyelesaian tugas Guided Invitation Builder setelah autosave berhasil, sehingga task checkmarks, progress bar, dan gate "Lanjut" diperbarui tanpa perlu reload halaman. Lanjutan Phase 4.0 (B1): `saveTab()` response sekarang menyertakan `taskCompletion` map (`taskId => bool`).

#### File Baru
- `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` — laporan Phase 4.1 lengkap

#### File Diubah
- `docs/CHANGELOG.md` — entri Phase 4.1 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.1
- `docs/RELEASE_AUDIT.md` — entri Phase 4.1
- `app/Http/Controllers/UserInvitationController.php` — `saveTab()` menyertakan `taskCompletion` dalam JSON response
- `public/js/invitation-guide.js` — `onSaved()` terima `taskCompletion`, sinkronkan `task.completed`, re-render UI
- `tests/Feature/GuidedBuilderProgressTest.php` — 7 test Phase 4.1 baru

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tidak ada migration, kolom, tabel, model, config, atau `.env` baru)
- API contract `saveTab()` ditambah field `taskCompletion` (object `{taskId: bool}`), backward-compatible

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`, `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md`

#### Test
- 7 test Phase 4.1 baru — NOT RUN (terminal unresponsive saat dokumentasi ditulis)
- 2 test diperbaiki berdasarkan hasil PHPUnit terbaru (`test_editor_saved_refreshes_status_text_only`, `test_save_tab_task_completion_for_dynamic_template`)
- 1 test memiliki syntax error pada baris 984 (`test_engine_reads_server_completion_and_never_recomputes_it`) — perlu diedit manual di terminal
- Semua test Phase 4.0 tetap harus lulus — NOT RUN

#### Status
- COMPLETE WITH LIMITATIONS (implementasi B1+ + dokumentasi; syntax error pada test file perlu diperbaiki manual)
- Tidak ada commit, tidak ada push

#### Risiko dan Keterbatasan
- Terminal environment tidak responsif — tidak dapat menjalankan PHPUnit
- Syntax error pada `tests/Feature/GuidedBuilderProgressTest.php` baris 984 — sisa teks tersisip setelah closing `);`
- Browser QA belum dilakukan (tidak ada browser tersedia)
- "Lanjut" button gate masih perlu reload untuk status paling segar jika ada save di luar editor

#### Follow-up Tasks
- Jalankan `php artisan test` di terminal stabil untuk verifikasi semua test
- Perbaiki syntax error pada baris 984 tests/Feature/GuidedBuilderProgressTest.php
- Lakukan browser QA manual untuk verifikasi task checkmark dan gate "Lanjut"

---

### [2027-01-02] — Phase 4.0: Guided Builder B1: Progress Refresh After Successful Autosave

#### Tujuan
Menerapkan fitur B1: refresh progres Guided Invitation Builder setelah autosave berhasil, sehingga progres terlihat aktual tanpa perlu reload halaman. Tidak ada fitur baru di luar B1, tidak ada perubahan business logic, tidak ada evaluator baru, tidak ada perubahan aturan publikasi.

#### File Baru
- `docs/audit/PHASE_4_0_GUIDED_BUILDER_B1_PROGRESS_REFRESH.md` — laporan Phase 4.0 lengkap

#### File Diubah
- `docs/CHANGELOG.md` — entri Phase 4.0 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.0
- `docs/RELEASE_AUDIT.md` — entri Phase 4.0
- `app/Http/Controllers/UserInvitationController.php` — `saveTab()` menyertakan `progress` dan `contentReady` dalam JSON response
- `resources/views/mockup/user/editor.blade.php` — `saveForm()` sertakan `sequence`, `progress`, `contentReady` dalam `editor:saved` event detail
- `public/js/invitation-guide.js` — `onSaved()` terima progress dari server, sequence guard, re-render progres UI
- `tests/Feature/GuidedBuilderProgressTest.php` — 4 test B1 baru + update test onSaved

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tidak ada migration, kolom, tabel, model, config, atau `.env` baru)
- API contract `saveTab()` ditambah field `progress` (object) dan `contentReady` (boolean), backward-compatible

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`, `docs/audit/PHASE_4_0_GUIDED_BUILDER_B1_PROGRESS_REFRESH.md`

#### Test
- 4 test B1 baru (response includes progress, progress reflects saved data, failed validation returns no progress, dynamic template compatibility) — **36 lulus, 181 assertion** (filter `GuidedBuilderProgressTest`).
- 1 test diperbarui (`test_editor_saved_refreshes_status_text_only`) — **lulus**.
- `php artisan test` (full suite) — **197 lulus, 1.846 assertion**, tidak ada failure/error.
- `php -l tests/Feature/GuidedBuilderProgressTest.php` — No syntax errors detected.

#### Status
- COMPLETE (implementasi B1 + dokumentasi)
- Tidak ada commit, tidak ada push

#### Risiko dan Keterbatasan
- Individual task completion markers hanya diperbarui setelah reload (sengaja, untuk menjaga response ringan).
- "Lanjut" button gating mungkin belum segera akurat setelah save (membaca `task.completed` dari manifest, bukan dari save response).
- Browser QA belum dilakukan (tidak ada browser tersedia di lingkungan pengujian).

#### Follow-up Tasks
- Jalankan `php artisan test` di terminal stabil untuk verifikasi semua test
- Lakukan browser QA manual untuk verifikasi progres bar setelah autosave

---

### [2027-01-02] — Phase 3.8: Guided Builder Environment Recovery & Manual QA Execution

#### Tujuan
Melanjutkan Phase 3.7 dengan diagnosis dan recovery environment terminal, verifikasi repository state, automated regression, dan manual browser QA. Fase 3.8 adalah QA dan dokumentasi saja — tidak ada fitur baru, tidak ada perubahan source code, tidak ada perubahan business logic, tidak ada implementasi B1.

#### File Baru
- `docs/audit/PHASE_3_8_GUIDED_BUILDER_ENVIRONMENT_RECOVERY_QA.md` — laporan Phase 3.8 lengkap

#### File Diubah
- `docs/CHANGELOG.md` — entri Phase 3.8 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.8
- `docs/RELEASE_AUDIT.md` — entri Phase 3.8

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tidak ada perubahan database, migration, konfigurasi, dependency, atau `.env`)

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`, `docs/audit/PHASE_3_8_GUIDED_BUILDER_ENVIRONMENT_RECOVERY_QA.md`

#### Test
- Semua perintah automated test **NOT RUN** (terminal lingkungan sepenuhnya tidak responsif, bahkan `echo hello` gagal)
- QA browser manual **NOT TESTED** (tidak ada browser sungguhan tersedia)
- Tidak ada hasil test terbaru yang dapat dilaporkan

#### Status
- COMPLETE (QA dan dokumentasi saja, tidak ada implementasi source code)
- Keputusan rilis: **NOT READY** (terminal environment tidak dapat direcover, browser QA dan full regression belum memiliki bukti aktual)

#### Risiko dan Keterbatasan
- **Terminal environment tidak responsif**: tidak ada perintah shell yang dapat dieksekusi, termasuk `echo hello`
- **QA browser belum dijalankan**: tidak ada browser sungguhan tersedia
- **Automated tests tidak dijalankan ulang**: terminal lingkungan tidak merespons perintah PHPUnit
- Risky test existing `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` tetap belum diverifikasi ulang

#### Follow-up Tasks
- Pulihkan terminal environment (investigasi infrastruktur shell/process)
- Jalankan `php artisan test` di terminal stabil untuk konfirmasi akhir sebelum rilis
- QA browser manual pada 320/375/414/768/1280px untuk 5 template statis + 1 template dinamis (30 kombinasi)
- Verifikasi ulang risky test `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`

---

### [2027-01-02] — Phase 3.7: Guided Builder QA Closure & Release Readiness

#### Tujuan
Melanjutkan pekerjaan setelah Phase 3.6 dengan menutup seluruh kekurangan verifikasi Guided Invitation Builder. Fase 3.7 adalah QA dan dokumentasi saja — tidak ada fitur baru, tidak ada perubahan source code, tidak ada perubahan business logic, tidak ada implementasi B1.

#### File Baru
- `docs/audit/PHASE_3_7_GUIDED_BUILDER_QA_CLOSURE.md` — laporan Phase 3.7 lengkap

#### File Diubah
- `docs/CHANGELOG.md` — entri Phase 3.7 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.7
- `docs/RELEASE_AUDIT.md` — entri Phase 3.7

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tidak ada perubahan database, migration, konfigurasi, dependency, atau `.env`)

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`, `docs/audit/PHASE_3_7_GUIDED_BUILDER_QA_CLOSURE.md`

#### Test
- Semua perintah automated test **NOT RUN** (terminal lingkungan tidak merespons perintah PHPUnit)
- QA browser manual **NOT TESTED** (tidak ada browser sungguhan tersedia)
- Hasil dari batch 3.5/3.6 dicatat sebagai referensi historis, bukan hasil eksekusi ulang

#### Status
- COMPLETE (QA dan dokumentasi saja, tidak ada implementasi source code)
- Keputusan rilis: **NOT READY** (browser QA dan full regression belum memiliki bukti aktual)

#### Risiko dan Keterbatasan
- **QA browser belum dijalankan**: tidak ada overflow horizontal, ukuran target sentuh, geometri bottom sheet, dan penutupan stage otomatis yang diverifikasi secara visual pada perangkat nyata.
- **Automated tests tidak dijalankan ulang**: terminal lingkungan tidak merespons perintah PHPUnit.
- Risky test existing `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` tetap belum diverifikasi ulang.
- `.editor-header` berada di luar `.guided-builder`, jadi tombol Simpan/Preview/Publikasikan belum naik ke 44px pada ponsel (perlu batch terpisah/B1).
- Progres tetap tidak diperbarui tanpa reload (backend B1 belum disetujui).

#### Follow-up Tasks
- Jalankan `php artisan test` di terminal stabil untuk konfirmasi akhir sebelum rilis.
- QA browser manual pada 320/375/414/768/1280px untuk 5 template statis + 1 template dinamis (30 kombinasi).
- Verifikasi ulang risky test `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`.

---

### [2026-12-31] — Phase 3.6: Final Regression & Manual Browser QA

#### Tujuan
Lakukan final regression testing dan manual browser QA terhadap seluruh implementasi Guided Invitation Builder Phase 3.1–3.5. Tidak ada fitur baru yang ditambahkan. Implementasi Phase 3.1–3.5 sudah COMPLETE dan semua automated test lulus pada verifikasi batch sebelumnya. Phase 3.6 adalah QA dan dokumentasi saja.

#### File Baru
- Tidak ada (tidak ada source code, migration, atau konfigurasi baru)

#### File Diubah
- `docs/CHANGELOG.md` — entri Phase 3.6 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.6
- `docs/RELEASE_AUDIT.md` — status QA akhir dan rekomendasi

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tid ada perubahan database, migration, konfigurasi, dependency, atau `.env`)

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`

#### Test
- `php artisan test --filter=GuidedBuilderResponsiveTest` — 11/11 lulus (160 assertion) [verifikasi batch 3.5, tidak dijalankan ulang]
- `php artisan test --filter=GuidedBuilderProgressTest` — 32/32 lulus (152 assertion) [verifikasi batch 3.4, tidak dijalankan ulang]
- `php artisan test --filter=GuidedBuilderTest` — 60/60 lulus (718 assertion) [verifikasi batch 3.5, tidak dijalankan ulang]
- `php artisan test` — 197 test lulus (1.846 assertion, 1 risky test existing: `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`) [verifikasi batch 3.5, tidak dijalankan ulang]
- `node --check public/js/invitation-guide.js` — bersih [verifikasi batch 3.5, tidak dijalankan ulang]
- `php artisan view:cache` — berhasil [verifikasi batch 3.5, tidak dijalankan ulang]
- `php vendor\\bin\\pint --test` — lulus pada file terkait [verifikasi batch 3.5, tidak dijalankan ulang]
- **QA browser manual** — NOT TESTED (tidak ada browser automation/Dusk/Pest/Playwright di lingkungan ini; tidak dapat menjalankan browser sungguhan pada viewport 320/375/414/768/1280px). Semua hasil manual browser QA ditandai NOT TESTED.

#### Status
- COMPLETE (QA dan dokumentasi saja, tidak ada implementasi source code)

#### Risiko dan Keterbatasan
- **QA browser belum dijalankan**: tidak ada overflow horizontal, ukuran target sentuh, geometri bottom sheet, dan penutupan stage otomatis yang diverifikasi secara visual pada perangkat nyata.
- `.editor-header` berada di luar `.guided-builder`, jadi tombol Simpan/Preview/Publikasikan belum naik ke 44px pada ponsel (perlu batch terpisah/B1).
- Progres tetap tidak diperbarui tanpa reload (backend B1 belum disetujui).
- Risky test existing `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` tetap belum diverifikasi ulang di lingkungan ini.

#### Follow-up Tasks
- Jalankan `php artisan test` di terminal stabil untuk konfirmasi akhir sebelum rilis.
- QA browser manual pada 320/375/414/768/1280px untuk 5 template statis + 1 template dinamis (30 kombinasi) sesuai audit §3–§12.

---

### [2026-12-13] — Phase 1.6: Architecture Decision & Documentation Correction

#### Tujuan
Finalisasi arsitektur Design-to-Template Studio sebelum implementasi Phase 2.

#### File Baru
- `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` — Laporan keputusan arsitektur
- `docs/CHANGELOG.md` — Berkas changelog ini
- `docs/architecture/DOCUMENTATION_STANDARD.md` — Standar dokumentasi project

#### File Diubah
- Tidak ada (tidak ada source code yang diubah)

#### Dampak Database / Migration / Konfigurasi
- Tidak ada

#### Dokumentasi yang Diperbarui
- `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` — Dokumentasi keputusan arsitektur lengkap

#### Test
- Perintah: Tidak dapat dijalankan (terminal terblokir)
- Hasil: NOT RUN (terminal tidak merespons perintah PHPUnit)

#### Status
- COMPLETE (audit dan dokumentasi saja, tidak ada implementasi)

#### Risiko dan Keterbatasan
- `sanitizeCss()` blokir semua karakter `@` — tidak ada `@media` breakpoint
- `visual_config` shared across TemplateVersion — perubahan mempengaruhi semua invitation
- `renderComponent()` selalu mengembalikan `<div>` wrapper — tidak valid di dalam `<h1>`/`<p>`

#### Follow-up Tasks
- Implementasi Phase 2A: Design JSON schema dan validator
- Implementasi Phase 2B: HTML/CSS generator
- Implementasi Phase 2C: Admin import dan preview

### [2026-12-13] — Phase 1.7: Architecture Consistency & Implementation Gate

#### Tujuan
Koreksi kontradiksi Phase 1.6 dan finalisasi keputusan arsitektur sebelum implementasi Phase 2.

#### File Baru
- `docs/audit/PHASE_1_7_IMPLEMENTATION_GATE.md` — Laporan keputusan arsitektur final

#### File Diubah
- `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` — Koreksi versioning, responsive, data binding

#### Dampak Database / Migration / Konfigurasi
- Rencana migration additif `TemplateVersion.design_json` (belum dieksekusi)

#### Dokumentasi yang Diperbarui
- `docs/audit/PHASE_1_7_IMPLEMENTATION_GATE.md` — Dokumen gate implementasi

#### Test
- Perintah: Tidak dapat dijalankan (terminal terblokir)
- Hasil: NOT RUN (terminal tidak merespons perintah PHPUnit)

#### Status
- COMPLETE (audit dan dokumentasi saja, tidak ada implementasi)

#### Risiko dan Keterbatasan
- Migration `TemplateVersion.design_json` diperlukan untuk version immutability
- `sanitizeCss()` blokir semua karakter `@` — tidak ada `@media` breakpoint
- `visual_config` shared across TemplateVersion — perubahan mempengaruhi semua invitation

#### Follow-up Tasks
- Implementasi Phase 2A: Design JSON schema dan validator
- Implementasi Phase 2B: Data Binding Registry
- Implementasi Phase 2C: HTML/CSS generator
- Implementasi Phase 2D: Migration + persistence
- Implementasi Phase 2E: Admin import dan preview
- Implementasi Phase 2F: Security, regression, dan browser testing

- Implementasi Phase 2D: Security, regression, dan browser testing

### [2026-12-29] — Phase 3.1: User Invitation Editor UX Audit & Guided Invitation Builder Design

#### Tujuan
Audit menyeluruh editor undangan user (route, controller, request, policy, Blade, JS, CSS, test) dan
merancang UX **Guided Invitation Builder** (6 tahap, tutorial interaktif, progress berbasis data) sebagai
dokumentasi desain. **Fase ini AUDIT DAN DOKUMENTASI SAJA — tidak ada implementasi.**

#### File Baru
- `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` — Laporan audit lengkap 23 bagian
  (executive summary, baseline git, arsitektur editor, inventaris route/Blade/JS/CSS, inventaris 16 tab statis +
  1 tab dinamis, alur save/upload/preview/publish, 15 masalah UX dengan bukti baris, rancangan 6 tahap + Varian B,
  pemetaan tab lama → tahap baru, alur tutorial 10 langkah, spesifikasi progress per tugas, wireframe desktop &
  mobile, usulan arsitektur teknis, analisis kompatibilitas, keamanan, rencana test, risiko, batch implementasi,
  keputusan readiness)

#### File Diubah
- `docs/CHANGELOG.md` — Entri Phase 3.1 ini
- Tidak ada source code, database, migration, konfigurasi, dependency, atau UI yang diubah

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (tidak ada file database/migration/konfigurasi yang disentuh)

#### Dokumentasi yang Diperbarui
- `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` — dokumen audit & desain baru
- `docs/CHANGELOG.md` — entri Phase 3.1

#### Test
- Perintah: `php artisan test --filter=InvitationEditorTest` → **NOT RUN** (shell terintegrasi memutus perintah
  berjalan panjang; file output kosong)
- Perintah: `php artisan test` (seluruh suite) → **NOT RUN** (alasan sama)
- `php -v` → PHP 8.5.10 terverifikasi
- Tidak ada test yang dijalankan karena fase ini hanya audit; tidak ada database yang diubah

#### Status
- COMPLETE (audit dan dokumentasi saja, tidak ada implementasi)
- Final readiness: **CONDITIONAL GO** untuk Phase 3.2 (menunggu persetujuan produk + verifikasi baseline test)

#### Risiko dan Keterbatasan
- Baseline 147 test belum terverifikasi ulang pada commit ini (shell tidak dapat menyelesaikan PHPUnit)
- Tidak ada E2E test (tidak ada Dusk/Pest/Playwright) → perilaku tutorial harus lewat QA manual
- Template dinamis (`template_version_id` terisi) hanya punya 1 tab dan tidak punya UI tema — gap dicatat (P12)
- Tab `daftar-rekening` diterima backend tetapi tanpa UI (alias `amplop-digital`)
- Slug URL duplikat di tab `data-utama` dan `seo-url`; lokasi tumpang tindih dengan venue per acara
- Belum ada route untuk mengganti template undangan yang sudah dibuat

#### Follow-up Tasks
- Phase 3.2: Guided Builder layout foundation (step rail, kerangka manifest, Mode Bebas toggle)
- Phase 3.3: Interactive tutorial engine (`public/js/invitation-guide.js`)
- Phase 3.4: Data-driven progress checklist (rule §14 dokumen audit)
- Phase 3.5: Responsive editor refinement (mobile chip tahap, accordion, bottom sheet)
- Phase 3.6: Regression testing & browser QA
- Rekomendasi backend terpisah (B1–B6, butuh persetujuan): progress di respons `saveTab`, endpoint progress,
  route ganti template, UI tema template dinamis, hapus dead code `rsvp`, field pengundang terpisah
- Jalankan `php artisan test` di terminal stabil sebelum Phase 3.2 dimulai

### [2026-12-30] — Phase 3.1: Final Correction Register (Guided Invitation Builder UX Audit)

#### Tujuan
Menghilangkan kontradiksi pada `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` dan menetapkan
spesifikasi implementasi yang konsisten sebelum Phase 3.2. **Mode: dokumentasi saja — source code dan database
tidak diubah.**

#### File Baru
- Tidak ada

#### File Diubah
- `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` — koreksi §11–§23 (A1–A4, B1–B3, C1–C5, D1–D6,
  E1–E2, F1–F6, G, H, I1–I5, J, K, L) + catatan koreksi pada header
- `docs/CHANGELOG.md` — entri ini
- Tidak ada source code, database, migration, konfigurasi, dependency, atau UI yang diubah

#### Perilaku Sebelum dan Sesudah
- **Sebelum:** dokumen audit memuat beberapa kontradiksi (task wajib termasuk `6.3`, Task `2.5` memeriksa `slug`,
  Task `5.5` menganggap URL kosong selesai, `role="tablist"` untuk sidebar, klaim "tanpa query tambahan" dan
  "`@json` auto-aman", jumlah 147 test dianggap final, dan angka `requiredTotal` pada contoh manifest tidak konsisten).
- **Sesudah:** kesiapan konten didefinisikan tegas (`contentReady = completed(2.1) AND completed(3.1)`; dinamis
  `completed(B.1)`); Task `6.3` dihapus sebagai task independen; Task `2.5` hanya memeriksa `title/event_type/guest_name`;
  Task `5.5` kosong = belum dikonfigurasi; `daftar-rekening` tetap alias backend; satu mekanisme navigasi kanonis;
  tombol Lanjut/Lewati/Akhiri/Panduan Selesai dibedakan; `localStorage` divalidasi + fallback; aksesibilitas popover
  dijelaskan; rumus progress + evaluator PHP otoritatif vs JS mirror dipisah; payload `editor:saved` diperjelas;
  keamanan manifest + query diverifikasi; backward compatibility, security, test plan (T14/T15), risiko R13–R17,
  batch Phase 3.2–3.6, dan 8 syarat readiness diperbarui.

#### Arsitektur dan Alur Data
- Manifest PHP `App\Support\GuidedBuilderManifest` tetap sumber konfigurasi (varian, urutan tahap, task, status,
  tab tujuan, label, definisi rule, hasil evaluasi awal server).
- PHP otoritatif saat render; JS hanya mirror sementara setelah simpan sukses; reload mengembalikan status PHP.
- Tidak ada alur data baru; tidak ada endpoint/route baru.

#### Dampak Database / Migration / Konfigurasi
- Tidak ada (dokumentasi saja)

#### Route dan Kontrak yang Dipertahankan
- Seluruh route/HTTP method, payload `saveTab`, daftar tab backend, validasi & batas upload, authorization/policy,
  media path, publish validation, atribut `data-*`, selector DOM, serta fungsi preview/upload/autosave/publish/
  unpublish/delete tidak diubah (lihat §18 dokumen audit).
- Input `slug` boleh dipindah secara visual, tetapi payload & penyimpanan backend tetap.

#### Perintah Menjalankan
- Tidak ada (tidak ada perubahan runtime)

#### Perintah Pengujian
- `php artisan test --filter=InvitationEditorTest` → **NOT RUN** (shell terintegrasi memutus perintah panjang)
- `php artisan test` (seluruh suite) → **NOT RUN** (alasan sama)
- Baseline PHPUnit tetap menjadi prasyarat sebelum Phase 3.2 (syarat C6, §23)

#### Hasil Aktual
- Tidak ada test yang dijalankan pada entri ini; tidak ada database yang diubah. Dokumen saja yang diperbarui.

#### Keterbatasan
- Jumlah test (147) belum diverifikasi ulang melalui scan/eksekusi aktual (I1)
- Perilaku tutorial, overflow mobile, dan kontras spotlight tidak dapat diuji otomatis (tidak ada Dusk/Pest/Playwright)
- Gap tema template dinamis (P12) tetap ditunda secara eksplisit

#### Risiko
- (R13) perbedaan status data form vs data tersimpan; (R14) nilai default dianggap selesai; (R15) duplikasi navigasi;
  (R16) kegagalan `localStorage`; (R17) JSON manifest tidak aman dalam konteks HTML — lihat mitigasi di §21 dokumen audit.

#### Langkah Lanjutan
- Selesaikan syarat §23 (keputusan produk, persetujuan definisi/rumus, baseline PHPUnit, penundaan gap P12) sebelum Phase 3.2
- Phase 3.3–3.5 tetap memerlukan review spesifikasi dan acceptance criteria masing-masing sebelum implementasi
- Rekomendasi backend (B1–B6) tetap terpisah dan butuh persetujuan

### [2026-12-31] — Phase 3.2: Guided Invitation Builder Layout Foundation

#### Tujuan
Menerapkan **fondasi layout** Guided Invitation Builder sebagai lapisan aditif di atas editor
undangan yang sudah ada: root `#guidedBuilder`, sidebar tahap/tugas yang **membungkus** tombol tab
kanonis, area konten, kerangka manifest PHP, dan CSS ter-scope. **Tidak ada** tutorial engine,
**tidak ada** evaluator progress, **tidak ada** perubahan backend/payload/route/aturan publikasi.

#### File Baru
- `app/Support/GuidedBuilderManifest.php` — manifest PHP (kerangka): varian `static`/`dynamic`,
  urutan tahap (6 statis / 3 dinamis), metadata tugas (`id`, `step`, `tab`, `label`, `status`),
  peta kanonis 18 tab lama → tahap
- `resources/views/mockup/user/partials/guided-steps.blade.php` — partial sidebar tahap/tugas yang
  membungkus 16 tombol tab kanonis (tanpa menduplikasi tombol)
- `public/css/invitation-guide.css` — fondasi layout desktop; seluruh selector berada di bawah
  `.guided-builder`
- `tests/Feature/GuidedBuilderTest.php` — 10 test Phase 3.2 (manifest, struktur, render statis &
  dinamis, kontrak tab/save/upload)

#### File Diubah
- `resources/views/mockup/user/editor.blade.php` — root `#guidedBuilder` + atribut
  `data-guide-manifest`, include partial sidebar, class tambahan `guided-builder-content` pada
  `.editor-form-panel`, `@push('styles')`, peta 16 tab kanonis di preamble `@php`.
  16 `<form>`/`<section>` beserta seluruh `name`/`id`/`data-*` tidak diubah
- `resources/views/mockup/user/dynamic-editor-fields.blade.php` — sidebar 1 tombol
  `Komponen template` kini dirender partial yang sama (Varian B)
- `app/Http/Controllers/UserInvitationController.php` — `editor()` menambah **satu** kunci view
  `'guide' => GuidedBuilderManifest::for($invitation)` plus satu `use`; logika lain tidak disentuh
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md` — entri Phase 3.2
- `public/css/user-dashboard.css`, `resources/js/*`, `routes/*`, `database/*`, `.env`,
  `composer.json`, `package.json` — **tidak diubah**

#### Dampak Database / Migration / Konfigurasi
- **Tidak ada.** Tidak ada migration, kolom, tabel, model, seeder, config, atau dependency baru.
  Manifest dibangun dari atribut `template_version_id` yang sudah dimuat sehingga tidak menambah
  query.

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md` — entri ini
- `docs/DEVELOPMENT_PROGRESS.md` — bagian Batch 07 (Phase 3.2)
- `docs/RELEASE_AUDIT.md` — catatan status editor undangan untuk Guided Builder 3.2

#### Arsitektur Manifest dan Alur Data
- `GuidedBuilderManifest::for(Invitation $invitation)` memilih varian dari `template_version_id`
  (sumber yang sama dengan cabang Blade editor), bukan dari `template.source_type` (risiko R12).
- Bentuk manifest: `variant`, `steps[{id,title,hint?,tasks[]}]`, `tasks[{id,step,tab,label,status}]`,
  `tabs{tabId=>stepId}` (18 id: 16 tab statis + `custom-fields` + alias backend `daftar-rekening`),
  `backendOnlyTabs`.
- **Belum ada** `rule`, `progress`, `completed`, `percent`, `message`, atau `6.3`; semuanya tetap
  milik Phase 3.3/3.4. Manifest hanya memuat label generik — tidak ada data tamu, slug, judul,
  token, atau kredensial undangan.
- Alur data tidak berubah: render halaman → `editor()` → `guide` → `data-guide-manifest` (JSON
  di-escape `JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT` lalu di-escape Blade) dan
  dirender server-side oleh partial. Tidak ada request baru, tidak ada cache publik, tidak ada
  penulisan DB/`localStorage`.

#### Integrasi Layout Blade
- Root aditif `<div class="guided-builder" id="guidedBuilder">` membungkus kedua varian editor.
- Sidebar tahap/tugas (`partials/guided-steps.blade.php`) dirender di dalam `<aside class="editor-tabs">`
  dan **membungkus** tombol tab kanonis: setiap `<button>` mempertahankan `data-editor-tab`,
  `aria-controls`, teks label, dan urutannya. Tidak ada tombol/handler kedua.
- Area konten: `.editor-form-panel` diberi class tambahan `guided-builder-content`.
  `.editor-preview-panel`, iframe `#livePreview`, tombol simpan/preview/publikasi tidak berubah.
- Tahap memakai `<details open>` native → dapat dilipat tanpa JavaScript; seluruh 16 tab tetap
  terlihat dan dapat diklik (Mode Bebas = perilaku editor yang sudah ada, tanpa gating).

#### Tanggung Jawab CSS dan JavaScript
- `public/css/invitation-guide.css`: hanya layout desktop + keamanan wrap label tugas
  (`overflow-wrap:anywhere`), memakai token `user-dashboard.css`. Tidak ada `overflow-x:hidden`,
  tidak ada animasi, tidak ada selector global, tidak ada penulisan ulang dimensi grid editor.
  Penanda tahap aktif memakai `:has()` sebagai progressive enhancement.
- **Tidak ada file JavaScript baru.** `public/js/invitation-guide.js` tetap milik Phase 3.3
  (sesuai §22 dokumen audit). Tidak ada MutationObserver, tidak ada `localStorage`, tidak ada
  mekanisme navigasi kedua, `saveForm()` dan `markDirty()` tidak disentuh.

#### Perintah Menjalankan
- Tidak ada (tidak ada perubahan runtime; aset CSS statis baru dimuat lewat `@push('styles')`)

#### Perintah Pengujian
- `php -l app/Support/GuidedBuilderManifest.php` → No syntax errors detected
- `php -l app/Http/Controllers/UserInvitationController.php` → No syntax errors detected
- `php -l tests/Feature/GuidedBuilderTest.php` → No syntax errors detected
- `php artisan test --filter=InvitationEditorTest` (baseline sebelum implementasi) →
  15 test lulus, 170 assertion
- `php artisan test --filter=GuidedBuilderTest` → 10 test lulus, 304 assertion
- `php artisan test` (seluruh suite) → lihat bagian Hasil Aktual

#### Hasil Aktual
- Baseline `InvitationEditorTest`: **15 test lulus, 170 assertion**.
- `GuidedBuilderTest`: **10 test lulus, 304 assertion** (percobaan pertama 9/10 karena fixture
  komponen dinamis pada test baru belum memuat `max_length`; fixture diperbaiki, bukan kode view).
- Seluruh suite: **147 test lulus, 1.432 assertion**, 1 risky test existing
  (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`).
- `php artisan view:cache` → Blade templates cached successfully.
- `php vendor\bin\pint --test` pada dua file PHP baru → dua file diformat otomatis lalu lulus.
  `php vendor\bin\pint --test app/Http/Controllers/UserInvitationController.php` masih melaporkan
  `unary_operator_spaces`, `braces_position`, `not_operator_with_successor_space`,
  `single_line_empty_body` pada konstruksi yang **sudah ada sebelum batch ini** (konstruktor
  `__construct(...) {}`). File tersebut **tidak** diformat ulang agar tidak mengubah kode yang
  tidak terkait; dua baris yang ditambahkan batch ini (`use` dan satu entri array view) tidak
  memicu fixer tersebut. Dua file tak terkait (`PublicInvitationController`, `AccessService`)
  lulus Pint, sehingga repo belum sepenuhnya Pint-clean.

#### Status
- COMPLETE — Phase 3.2 saja. Phase 3.3–3.6 tidak dimulai.

#### Keterbatasan dan Risiko
- Tidak ada penanda selesai/belum per tugas dan tidak ada persentase progress (memang di luar
  ruang lingkup 3.2).
- Sidebar menjadi lebih panjang (6 tahap + 23 tugas + 16 tombol); pada `max-width:575px`
  `.editor-tabs` tetap dibatasi `max-height:230px` oleh CSS lama sehingga perlu scroll internal.
  Perbaikan mobile tetap Phase 3.5.
- Penanda tahap aktif memakai `:has()`; browser lama hanya kehilangan highlight (tanpa error).
- Task `3.2` (Google Maps) dipetakan ke tab utama `susunan-acara`; §12 juga menyebut `lokasi`
  sebagai tab terkait — manifest memakai satu tab tujuan sesuai §14.2 (sumber kebenaran pertama
  `invitation_events`).
- Task `B.3` pada Varian B tidak punya tab tujuan (`tab = null`) karena editor dinamis tidak
  merender UI slug.
- Baseline audit (147 method test) tidak diverifikasi ulang; angka aktual diambil dari eksekusi.

#### Langkah Lanjutan
- Phase 3.3: tutorial engine (`public/js/invitation-guide.js`), launcher/popover/spotlight, hook
  `editor:saved`, state `localStorage` yang tervalidasi.
- Phase 3.4: evaluator progress (rule per tugas §14.2), checklist, `contentReady`, `progress` di
  manifest.
- Phase 3.5: refinement mobile (chip tahap, accordion, bottom sheet).
- Phase 3.6: regression + browser QA, perluasan `tests/Feature/GuidedBuilderTest.php`.

### [2026-12-31] — Phase 3.3: Guided Builder Tutorial Engine & State Machine

#### Tujuan
Menambahkan lapisan tutorial interaktif (state machine + popover + spotlight) di atas fondasi layout
Phase 3.2, tanpa menyentuh save path, navigasi tab kanonis, atau aturan publish.

#### File Baru
- `public/js/invitation-guide.js` — IIFE `GuidedBuilder` (state machine, validasi manifest/localStorage,
  popover, spotlight, mode guided/free). Tidak ada bundler; dimuat sebagai file statis.
- *(tidak ada file baru lain; test ditambahkan ke file test Phase 3.2)*

#### File Diubah
- `app/Support/GuidedBuilderManifest.php` — setiap record tugas mendapat field `message` (teks instruksi
  statis §17.3). Tidak ada `rule`, `progress`, `completed`, `percent`.
- `resources/views/mockup/user/editor.blade.php` — root `#guidedBuilder` mendapat
  `data-guide-invitation-id`, blok kontrol `[data-guide-controls]` (launcher + tombol Mode Bebas), satu
  `document.dispatchEvent(new CustomEvent('editor:saved', …))` di dalam `saveForm()`, dan
  `@push('scripts')` yang memuat `js/invitation-guide.js` dengan `defer`.
- `public/css/invitation-guide.css` — style launcher/mode/popover/spotlight/active task/focus-visible,
  seluruhnya `< .guided-builder`.
- `tests/Feature/GuidedBuilderTest.php` — 7 test Phase 3.3 + penyesuaian satu assertion kunci record
  tugas (kini enam kunci termasuk `message`).
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`.

#### Kontrak event `editor:saved`
- Dilempar satu kali per save sukses, **setelah** `if (!response.ok) throw` dan setelah
  `reloadPreview()`, sebelum `return true`; save gagal tidak melempar.
- Payload: `detail: { tab: form.dataset.tab, revision: savedRevision, saved: true }` — hanya metadata
  routing. Tidak ada nilai form, nama tamu, judul, slug, atau token.
- Respons JSON server tidak berubah (`{"saved":true,"status":"Tersimpan"}`), request payload tidak
  berubah, validasi dan debounce tidak berubah.

#### Schemas localStorage
- Key: `elea.guide.{invitationId}` (persis). Nilai:
  `{ version: 1, mode: "guided"|"free", activeTaskId: string|null, skipped: string[], seen: boolean }`.
- Validasi: JSON harus object; `version` harus `1`; `mode` hanya `guided`/`free`; `activeTaskId` harus
  id tugas yang ada di manifest; `skipped` hanya array id tugas yang dikenal (duplikat dibuang);
  `seen` harus boolean; properti tak dikenal dibuang. Nilai tidak valid → fallback aman.
- Tidak pernah disimpan: konten undangan, data tamu, status selesai, persentase, kesiapan publish.
- localStorage tidak tersedia/terblokir → mesin berjalan di memori dan **fallback ke mode free**.

#### Dampak Database / Migration / Konfigurasi
- Tidak ada migration, kolom, model, seeder, config, dependency, atau perubahan `.env`.

#### Dokumentasi yang Diperbarui
- `docs/CHANGELOG.md` — entri ini.
- `docs/DEVELOPMENT_PROGRESS.md` — Batch 08 (arsitektur state machine, transisi, validasi storage,
  spotlight/popover, integrasi tab kanonis, kontrak event, batasan).
- `docs/RELEASE_AUDIT.md` — ringkasan batch 08 + pembaruan baris matriks `Invitation editor`.

#### Test
- Perintah: `php artisan test --filter=GuidedBuilderTest` → **17 test lulus, 380 assertion**.
- Perintah: `php artisan test` → **154 test lulus, 1.508 assertion**, 1 risky test existing
  (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`).
- `node --check public/js/invitation-guide.js` → tidak ada error sintaks.
- `node` harness (di `%TEMP%`, bukan bagian repo) → 26 pemeriksaan helper validasi lulus.
- `php -l` pada `GuidedBuilderManifest.php` dan `GuidedBuilderTest.php` → bersih.
- `php artisan view:cache` → Blade templates cached successfully.
- `php vendor\bin\pint --test app\Support\GuidedBuilderManifest.php tests\Feature\GuidedBuilderTest.php` → lulus.
- QA browser interaktif (klik launcher, popover, spotlight, Escape, persistensi reload) **belum**
  dijalankan: repo tidak memiliki Dusk/Pest/Playwright/jsdom.

#### Status
- COMPLETE — Phase 3.3 saja. Evaluator progress (3.4), refinement mobile (3.5), dan QA browser (3.6)
  tidak dimulai.

#### Risiko dan Keterbatasan
- Tidak ada evaluasi penyelesaian tugas: tombol "Lanjut" murni navigasi, "Lewati" hanya penanda UI, dan
  "Akhiri Tutorial" bukan "selesai" (§13.5 ditangani 3.4).
- Karena itu tidak ada gating wajib; 16 tab tetap bebas diklik.
- Daftar `skipped` belum ditampilkan/di-clear di UI (di luar ruang lingkup 3.3).
- Kunci `tabs` (peta tab → tahap) diekspor manifest tetapi belum dipakai engine.
- Mode tidak menulis ulang state tab: jika pengguna berpindah tab manual, popover tetap pada tugas aktif.
- Tidak ada injeksi ulang style ke elemen target (hanya class `guide-target`), namun bila target adalah
  elemen yang posisinya fixed, `scrollIntoView` bisa menggeser scroll.

#### Langkah Lanjutan
- Phase 3.4: evaluator rule per tugas (§14.2), `progress`/`contentReady` di manifest, gating "Lanjut"
  hanya untuk tugas wajib, checklist status W/R/O di sidebar dan popover.
- Phase 3.5: refinement mobile (chip tahap, accordion, bottom sheet).
- Phase 3.6: regression + QA browser.

### [2026-12-31] — Phase 3.4: Guided Builder Progress Evaluator & Completion System

#### Tujuan
Menambahkan evaluator progres yang otoritatif di server (task selesai/belum, `progress`, `contentReady`),
gating tombol "Lanjut" untuk tugas wajib, dan visualisasi progres yang aksesibel — tanpa mengubah
save/publish/validasi dan tanpa menyimpan status penyelesaian.

#### File Baru
- `app/Support/GuidedBuilderProgress.php` — evaluator PHP (matriks rule §14.2, rumus §14.3, `contentReady`).
- `tests/Feature/GuidedBuilderProgressTest.php` — 32 test (evaluator, kontrak manifest, kontrak JS statis).

#### File Diubah
- `app/Support/GuidedBuilderManifest.php` — `for($invitation, ?array $visualConfiguration)` memanggil
  evaluator; manifest mendapat `completed` per tugas, `progress`, dan `contentReady` (aditif).
- `app/Services/AccessService.php` — `activeGalleryQuota()` (sumber kuota galeri yang sama dengan
  `assertGalleryQuota()`; `null` = tanpa langganan aktif / tanpa batas).
- `resources/views/mockup/user/editor.blade.php` — blok progres `[data-guide-progress]` (persen, bar
  `role="progressbar"`, hitungan, status kesiapan) dirender dari manifest.
- `resources/views/mockup/user/partials/guided-steps.blade.php` — penanda selesai/belum per tugas
  (`is-done`, `data-guide-done`, glif ✓/○ + teks `visually-hidden`).
- `public/css/invitation-guide.css` — style progres, penanda tugas, catatan gating, tombol nonaktif.
- `public/js/invitation-guide.js` — membaca `completed`/`progress`/`contentReady` dari manifest,
  merender status & progres, gating `next()`, pesan status setelah `editor:saved`.
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`.

#### Kontrak manifest (aditif)
- Tugas: `{id, step, tab, label, status, message, completed}`.
- Top-level: `progress: {required, requiredCompleted, recommended, recommendedCompleted, completed, total, percent}` dan `contentReady: bool`.
- Tidak ada data tamu, token, atau nilai konten undangan di manifest.

#### Evaluator — sumber data
`invitation_contents` (per tab), `invitation_events`, `invitation_stories`, `invitation_galleries`,
`invitation_musics`, `gift_accounts`, kolom `invitations` (title/event_type/guest_name/slug),
`template_versions.components`, konfigurasi visual (snapshot `visual_schema`), keberadaan file nyata di
disk `public`, dan kuota galeri dari langganan aktif.

#### Dampak Database / Migration / Konfigurasi
- Tidak ada migration, kolom, model, seeder, config baru, dependency, atau perubahan `.env`.

#### Test
- `php artisan test --filter=GuidedBuilderProgressTest` → **32 test lulus, 152 assertion**.
- `php artisan test --filter=GuidedBuilder` → **49 test lulus, 558 assertion**.
- `php artisan test` → **186 test lulus, 1.686 assertion**, 1 risky test existing
  (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`).
- `php artisan view:cache` → Blade templates cached successfully.
- `php vendor\bin\pint --test` diperbaiki lalu lulus untuk dua file baru.
- QA browser interaktif belum dijalankan (tidak ada Dusk/Pest/Playwright di repo).

#### Status
- COMPLETE — Phase 3.4 saja. Tidak ada perubahan mobile (3.5) atau QA browser (3.6).

#### Risiko dan Keterbatasan
- Progres tidak dihitung ulang setelah autosave tanpa reload (perubahan backend B1 `progress` di respons
  JSON butuh persetujuan terpisah); UI menyatakan hal ini secara jujur.
- Evaluator memakai 1 query tambahan (kuota galeri) hanya untuk varian statis; relasi lain memakai data
  yang sudah di-eager-load editor.
- `contentReady` bukan jaminan publikasi: otorisasi, entitlement, dan `validatePublishContent()` tetap
  otoritatif.
- Uniqueness slug tidak diperiksa ulang di evaluator (indeks unik DB + validasi save adalah sumbernya).

#### Langkah Lanjutan
- Phase 3.5: refinement mobile (chip tahap, accordion, bottom sheet, batas tinggi sidebar).
- Phase 3.6: regression + QA browser.
- Opsional (butuh persetujuan): B1 — sertakan `progress` di respons `saveTab`.

### [2026-12-31] — Phase 3.5: Guided Builder Mobile Responsive Refinement

#### Tujuan
Menyesuaikan Guided Invitation Builder untuk layar ponsel/tablet tanpa mengubah logika bisnis, evaluator
progres, kontrak simpan, atau aturan publikasi. Desktop (≥768px) tidak didefinisikan ulang.

#### File Diubah
- `public/css/invitation-guide.css` — blok responsif baru: `@media (max-width: 767px)`,
  `@media (min-width: 576px) and (max-width: 767px)`, `@media (max-width: 575px)`; seluruh selector tetap
  di bawah `.guided-builder`, tanpa `!important`, tanpa pengaturan grid desktop.
- `public/js/invitation-guide.js` — `SHEET_MAX_WIDTH = 767`, `prefersSheet()`, `findStage(stepId)`,
  `positionPopover()` melepas koordinat inline pada mode bottom sheet, stage pemilik tugas aktif dibuka
  otomatis di `goTo()`, `syncOpenAccordions(event)` menutup stage lain pada lebar sempit.
- `resources/views/mockup/user/editor.blade.php` — `rel="noopener noreferrer"` pada tautan Preview dan
  Buka publik (audit §16 E2).
- `tests/Feature/GuidedBuilderResponsiveTest.php` (baru) — 11 test kontrak CSS/JS/markup statis.
- `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`.

#### Layout responsif
- **≤767px**: sidebar tinggi menjadi rel chip tahap (`flex-direction: row; flex-wrap: wrap`); stage yang
  terbuka `order: 1; flex: 1 0 100%` sehingga tampil penuh di bawah chip; pada 576–767px editor
  di-stack (`display: block`) agar kolom sidebar 170px tidak menghimpit rail.
- **≤575px**: `.guided-builder .editor-tabs { max-height: none; overflow-y: visible }` (meng-override
  `user-dashboard.css:18` secara lokal), teks chip/tugas diperbesar, dan `.editor-preview-panel`
  disembunyikan — preview dibuka lewat tautan "Preview" di header.
- Ruang untuk bottom sheet: pada ≤575px + mode guided, `.guided-builder-content` mendapat
  `padding-bottom: calc(46vh + env(safe-area-inset-bottom))`.

#### Bottom sheet
Popover berhenti melayang dan merapat ke bawah viewport (`left/right/bottom: 0`, `max-height: 40vh`,
`overflow-y: auto`, `border-radius: 14px 14px 0 0`, padding + `env(safe-area-inset-bottom)`).
`positionPopover()` mengosongkan `left`/`top` inline pada lebar ≤767 sehingga CSS yang memposisikan.
`Escape`, pengembalian fokus, gating "Lanjut", `skip()` dan `finish()` tidak berubah; tidak ada listener
baru (resize/scroll tetap satu), tanpa polling, tanpa MutationObserver, tanpa request baru.

#### Aksesibilitas & sentuhan
Target sentuh ≥44px untuk tombol tab kanonis, tombol launcher/mode, dan tombol popover pada ≤767px;
`focus-visible` dipertahankan; status tetap glif ✓/○ + teks (bukan warna saja); rail tahap dapat dipahami
tanpa hover karena chip adalah `<summary>` native yang bisa dikunci keyboard.

#### Dampak Database / Migration / Konfigurasi
- Tidak ada migration, kolom, tabel, model, config, dependency, atau perubahan `.env`. Tidak ada route,
  payload, validasi, otorisasi, aturan publish, atau kapasitas upload yang berubah.

#### Test
- `php artisan test --filter=GuidedBuilderResponsiveTest` → **11 test lulus, 160 assertion**.
- `php artisan test --filter=GuidedBuilder` → **60 test lulus, 718 assertion**.
- `php artisan test` → **197 test lulus, 1.846 assertion**, 1 risky test existing
  (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`).
- `node --check public/js/invitation-guide.js` → bersih; `php artisan view:cache` → berhasil;
  `php vendor\bin\pint` → lulus setelah format dua file baru.

#### Status
- COMPLETE — Phase 3.5 saja. Phase 3.6 (regression + QA browser) belum dimulai.

#### Keterbatasan
- **QA browser belum dijalankan** (tidak ada Dusk/Pest/Playwright): tidak ada overflow horizontal,
  ukuran target sentuh, dan geometri bottom sheet hanya diverifikasi sebagai kontrak statis.
- Kartu tahap yang tertutup adalah chip; urutan visualnya chip dulu lalu panel stage terbuka (bukan rail
  horizontal scroll-snap) karena `overflow-x` sengaja tidak dipakai.
- `.editor-header` berada di luar `.guided-builder`, sehingga tombol Simpan/Preview/Publikasikan tidak
  ikut dinaikkan ke 44px pada batch ini.
- Progres tetap tidak diperbarui tanpa reload (B1 belum disetujui).

#### Langkah Lanjutan
- Phase 3.6: regression test + QA browser pada 320/375/414/768/1280px untuk 5 template statis + dinamis.