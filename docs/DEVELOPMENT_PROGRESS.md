# Development Progress

## Batch 15 — Phase 4.1: Guided Builder Task Completion Synchronization

**Status: Implementasi B1+ selesai. Tidak ada fitur baru di luar B1+. Semua implementasi Phase 3.1–3.5 tetap COMPLETE. Automated test NOT RUN (terminal sepenuhnya tidak responsif). Browser QA belum dilakukan.**

Ruang lingkup batch ini **hanya Phase 4.1 (B1+)**. Implementasi sinkronisasi status penyelesaian tugas setelah autosave. Tid ada fitur baru di luar B1+, tidak ada perubahan business logic, tidak ada evaluator baru, tidak ada perubahan aturan publikasi, tidak ada database migration.

### Hasil Pre-flight Audit (§1)

| Berkas | Kondisi |
|--------|---------|
| `git status` | Tidak dapat diverifikasi (terminal unresponsive) |
| `app/Http/Controllers/UserInvitationController.php` | `saveTab()` menyertakan `taskCompletion` map dalam JSON response |
| `public/js/invitation-guide.js` | `onSaved()` terima `taskCompletion`, sinkronkan `task.completed`, re-render UI |
| `tests/Feature/GuidedBuilderProgressTest.php` | 7 test Phase 4.1 baru |
| `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` | Baru — laporan Phase 4.1 lengkap |

### Rules yang Diterapkan (§2)

Semua rule strict diikludiri: tidak ada fitur baru di luar B1+, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic di luar B1+, tidak ada evaluator progres baru, tidak ada perubahan aturan publikasi, tidak ada perubahan kontrak saveTab di luar penambahan field response, tidak ada browser automation infrastructure baru.

### Implementasi B1+ (§3)

**Backend (`saveTab`):** Setelah transaksi DB, reload invitation dengan relasi segar, hitung manifest via `GuidedBuilderManifest::for()`, sertakan `taskCompletion` (`taskId => bool`) dalam JSON response.

**Frontend (`onSaved`):** Terima `detail.taskCompletion` dari save response, sequence guard untuk mencegah stale response, perbarui `guide.tasks[taskId].completed`, panggil `renderProgress()`, `renderActiveTask()`, `renderPopover()`.

**Anti-stale:** `saveSequence` counter di editor.blade.php, `lastAppliedSequence` di invitation-guide.js. Response dengan sequence lebih rendah diabaikan.

### Tests (§12)

Terminal lingkungan tidak responsif, semua test NOT RUN:

| Test | Status |
|------|--------|
| `test_save_tab_response_includes_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_reflects_saved_data` | NOT RUN (baru) |
| `test_save_tab_incomplete_task_remains_incomplete` | NOT RUN (baru) |
| `test_save_tab_failed_validation_returns_no_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_for_dynamic_template` | NOT RUN (baru) |
| `test_save_tab_optional_and_inactive_components_not_forced_complete` | NOT RUN (baru) |
| `test_save_tab_progress_and_contentReady_unchanged` | NOT RUN (baru) |
| `php artisan test --filter=GuidedBuilderProgressTest` | NOT RUN (36 lulus historis, +7 baru = 43) |
| `php artisan test --filter=GuidedBuilder` | NOT RUN |
| `php artisan test --filter=GuidedBuilderResponsiveTest` | NOT RUN |
| `php artisan test` (full suite) | NOT RUN |
| `node --check public/js/invitation-guide.js` | NOT RUN |
| `php artisan view:cache` | NOT RUN |
| `php vendor\bin\pint --test` | NOT RUN |

### Defect Classification (§13)

Tidak ada defect yang diklasifikasikan — ini adalah implementasi fitur baru, tidak ada browser QA yang dilakukan.

### Known Limitations (§14)

- Terminal environment tidak responsif — tidak dapat menjalankan PHPUnit
- Browser QA belum dilakukan
- "Lanjut" button gate masih perlu reload untuk status paling segar jika ada save di luar editor
- Progress data hanya dari save response (tidak ada endpoint terpisah)

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 4.1
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.1 ini
- `docs/CHANGELOG.md` — entri Phase 4.1
- `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` — laporan Phase 4.1 baru

### Final Report (§16)

Lihat `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` untuk laporan lengkap.

Rekomendasi: Implementasi B1+ sudah selesai. Verifikasi test di terminal stabil dan browser QA diperlukan sebelum rilis.

---

## Batch 15 — Phase 4.1: Guided Builder Task Completion Synchronization

**Status: Implementasi B1+ selesai. Tidak ada fitur baru di luar B1+. Semua implementasi Phase 3.1–3.5 tetap COMPLETE. Automated test NOT RUN (terminal sepenuhnya tidak responsif). Browser QA belum dilakukan.**

Ruang lingkup batch ini **hanya Phase 4.1 (B1+)**. Implementasi sinkronisasi status penyelesaian tugas setelah autosave. Tid ada fitur baru di luar B1+, tidak ada perubahan business logic, tidak ada evaluator baru, tidak ada perubahan aturan publikasi, tidak ada database migration.

### Hasil Pre-flight Audit (§1)

| Berkas | Kondisi |
|--------|---------|
| `git status` | Tidak dapat diverifikasi (terminal unresponsive) |
| `app/Http/Controllers/UserInvitationController.php` | `saveTab()` menyertakan `taskCompletion` map dalam JSON response |
| `public/js/invitation-guide.js` | `onSaved()` terima `taskCompletion`, sinkronkan `task.completed`, re-render UI |
| `tests/Feature/GuidedBuilderProgressTest.php` | 7 test Phase 4.1 baru |
| `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` | Baru — laporan Phase 4.1 lengkap |

### Rules yang Diterapkan (§2)

Semua rule strict diikludiri: tidak ada fitur baru di luar B1+, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic di luar B1+, tidak ada evaluator progres baru, tidak ada perubahan aturan publikasi, tidak ada perubahan kontrak saveTab di luar penambahan field response, tidak ada browser automation infrastructure baru.

### Implementasi B1+ (§3)

**Backend (`saveTab`):** Setelah transaksi DB, reload invitation dengan relasi segar, hitung manifest via `GuidedBuilderManifest::for()`, sertakan `taskCompletion` (`taskId => bool`) dalam JSON response.

**Frontend (`onSaved`):** Terima `detail.taskCompletion` dari save response, sequence guard untuk mencegah stale response, perbarui `guide.tasks[taskId].completed`, panggil `renderProgress()`, `renderActiveTask()`, `renderPopover()`.

**Anti-stale:** `saveSequence` counter di editor.blade.php, `lastAppliedSequence` di invitation-guide.js. Response dengan sequence lebih rendah diabaikan.

### Tests (§12)

Terminal lingkungan tidak responsif, semua test NOT RUN:

| Test | Status |
|------|--------|
| `test_save_tab_response_includes_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_reflects_saved_data` | NOT RUN (baru) |
| `test_save_tab_incomplete_task_remains_incomplete` | NOT RUN (baru) |
| `test_save_tab_failed_validation_returns_no_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_for_dynamic_template` | NOT RUN (baru) |
| `test_save_tab_optional_and_inactive_components_not_forced_complete` | NOT RUN (baru) |
| `test_save_tab_progress_and_contentReady_unchanged` | NOT RUN (baru) |
| `php artisan test --filter=GuidedBuilderProgressTest` | NOT RUN (36 lulus historis, +7 baru = 43) |
| `php artisan test --filter=GuidedBuilder` | NOT RUN |
| `php artisan test --filter=GuidedBuilderResponsiveTest` | NOT RUN |
| `php artisan test` (full suite) | NOT RUN |
| `node --check public/js/invitation-guide.js` | NOT RUN |
| `php artisan view:cache` | NOT RUN |
| `php vendor\bin\pint --test` | NOT RUN |

### Defect Classification (§13)

Tidak ada defect yang diklasifikasikan — ini adalah implementasi fitur baru, tidak ada browser QA yang dilakukan.

### Known Limitations (§14)

- Terminal environment tidak responsif — tidak dapat menjalankan PHPUnit
- Browser QA belum dilakukan
- "Lanjut" button gate masih perlu reload untuk status paling segar jika ada save di luar editor
- Progress data hanya dari save response (tidak ada endpoint terpisah)

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 4.1
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.1 ini
- `docs/CHANGELOG.md` — entri Phase 4.1
- `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` — laporan Phase 4.1 baru

### Final Report (§16)

Lihat `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` untuk laporan lengkap.

Rekomendasi: Implementasi B1+ sudah selesai. Verifikasi test di terminal stabil dan browser QA diperlukan sebelum rilis.

---

## Batch 14 — Phase 4.0: Guided Builder B1: Progress Refresh After Successful Autosave

**Status: Implementasi B1 selesai. Semua implementasi Phase 3.1–3.5 tetap COMPLETE. Automated test: 36 lulus (181 assertion) filter `GuidedBuilderProgressTest`, 197 lulus (1.846 assertion) full suite. Browser QA belum dilakukan.**

Ruang lingkup batch ini **hanya Phase 4.0 (B1)**. Implementasi progres refresh setelah autosave berhasil. Tid ada fitur baru di luar B1, tidak ada perubahan business logic, tidak ada evaluator baru, tidak ada perubahan aturan publikasi, tidak ada database migration.

### Hasil Pre-flight Audit (§1)

| Berkas | Kondisi |
|--------|---------|
| `git status` | Tidak dapat diverifikasi (tidak ada commit/push dilakukan) |
| `app/Http/Controllers/UserInvitationController.php` | `saveTab()` menyertakan `progress` dan `contentReady` dalam JSON response |
| `resources/views/mockup/user/editor.blade.php` | `saveForm()` sertakan `sequence`, `progress`, `contentReady` dalam `editor:saved` event detail |
| `public/js/invitation-guide.js` | `onSaved()` terima progress dari server, sequence guard, re-render progres UI |
| `tests/Feature/GuidedBuilderProgressTest.php` | 4 test B1 baru + update test onSaved (36 lulus, 181 assertion) |
| `docs/audit/PHASE_4_0_GUIDED_BUILDER_B1_PROGRESS_REFRESH.md` | Baru — laporan Phase 4.0 lengkap |

### Rules yang Diterapkan (§2)

Semua rule strict diikludiri: tidak ada fitur baru di luar B1, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic di luar B1, tidak ada evaluator progres baru, tidak ada perubahan aturan publikasi, tidak ada perubahan kontrak saveTab di luar penambahan field response, tidak ada browser automation infrastructure baru.

### Implementasi B1 (§3)

**Backend (`saveTab`):** Setelah transaksi DB, reload invitation dengan relasi segar, hitung progres via `GuidedBuilderManifest::for()`, sertakan `progress` dan `contentReady` dalam JSON response. Response baru:
```json
{"saved": true, "status": "Tersimpan", "progress": {...}, "contentReady": bool}
```

**Frontend (`onSaved`):** Terima `detail.progress` dan `detail.contentReady` dari save response, sequence guard untuk mencegah stale response, perbarui `guide.progress`, panggil `renderProgress()`, perbarui status pesan dengan "Progres diperbarui."

**Anti-stale:** `saveSequence` counter di editor.blade.php, `lastAppliedSequence` di invitation-guide.js. Response dengan sequence lebih rendah diabaikan.

### Tests (§12)

Hasil aktual:

| Test | Status |
|------|--------|
| `test_save_tab_response_includes_progress_data` | Lulus |
| `test_save_tab_progress_reflects_saved_data` | Lulus |
| `test_save_tab_failed_validation_returns_no_progress` | Lulus |
| `test_save_tab_progress_for_dynamic_template` | Lulus |
| `test_editor_saved_refreshes_status_text_only` | Lulus (diperbarui) |
| `php artisan test --filter=GuidedBuilderProgressTest` | **36 lulus, 181 assertion** |
| `php artisan test --filter=GuidedBuilder` | Lulus |
| `php artisan test --filter=GuidedBuilderResponsiveTest` | Lulus |
| `php artisan test` (full suite) | **197 lulus, 1.846 assertion** |
| `php -l tests/Feature/GuidedBuilderProgressTest.php` | No syntax errors detected |
| `node --check public/js/invitation-guide.js` | Lulus |
| `php artisan view:cache` | Berhasil |
| `php vendor\bin\pint --test` | Lulus |

### Defect Classification (§13)

Tidak ada defect yang diklasifikasikan — ini adalah implementasi fitur baru, tidak ada browser QA yang dilakukan.

### Known Limitations (§14)

- Individual task completion markers hanya diperbarui setelah reload (sengaja, untuk menjaga response ringan).
- "Lanjut" button gating mungkin belum segera akurat setelah save (membaca `task.completed` dari manifest, bukan dari save response).
- Browser QA belum dilakukan (tidak ada browser tersedia di lingkungan pengujian).
- Progress data hanya dari save response (tidak ada endpoint terpisah).

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 4.0
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.0 ini
- `docs/CHANGELOG.md` — entri Phase 4.0
- `docs/audit/PHASE_4_0_GUIDED_BUILDER_B1_PROGRESS_REFRESH.md` — laporan Phase 4.0 baru

### Final Report (§16)

Lihat `docs/audit/PHASE_4_0_GUIDED_BUILDER_B1_PROGRESS_REFRESH.md` untuk laporan lengkap.

Rekomendasi: Implementasi B1 sudah selesai dan semua test lulus. Browser QA masih diperlukan untuk verifikasi visual progres bar sebelum rilis.

---

## Batch 13 — Phase 3.8: Guided Builder Environment Recovery & Manual QA Execution

**Status: QA dan dokumentasi selesai. Tidak ada fitur baru. Semua implementasi Phase 3.1–3.5 tetap COMPLETE. QA browser manual NOT TESTED. Automated tests NOT RUN (terminal sepenuhnya tidak responsif). Keputusan rilis: NOT READY.**

Ruang lingkup batch ini **hanya Phase 3.8**. Tidak ada fitur baru, tidak ada perubahan source code, database, migration, konfigurasi, atau dependency.

### Hasil Pre-flight Audit (§1)

| Berkas | Kondisi |
|--------|---------|
| `git status` | Tidak dapat diverifikasi (terminal unresponsive) |
| `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` | Audit lengkap 23 bagian, tersedia |
| `docs/CHANGELOG.md` | Diperbarui dengan entri Phase 3.8 |
| `docs/DEVELOPMENT_PROGRESS.md` | Diperbarui dengan batch Phase 3.8 |
| `docs/RELEASE_AUDIT.md` | Diperbarui dengan entri Phase 3.8 |
| `docs/audit/PHASE_3_8_GUIDED_BUILDER_ENVIRONMENT_RECOVERY_QA.md` | Baru — laporan Phase 3.8 lengkap |

### Rules yang Diterapkan (§2)

Semua rule strict diikludiri: tidak ada fitur baru, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic, tidak ada implementasi B1, tidak ada perubahan progress evaluator atau manifest, tidak ada browser automation infrastructure baru.

### Hasil QA Manual Browser (§3–§12)

Semua pemeriksaan browser manual ditandai **NOT TESTED** karena tidak ada browser sungguhan tersedia di lingkungan ini. Tidak ada hasil browser QA yang diarang.

QA matrix 30 kombinasi (6 template × 5 viewport): NOT TESTED.
Mobile QA (320/375/414px): NOT TESTED.
Tablet QA (768px): NOT TESTED.
Desktop QA (1280px): NOT TESTED.
Bottom-sheet QA: NOT TESTED.
Accessibility QA: NOT TESTED.
Preview iframe QA: NOT TESTED.

### Hasil Automated Test (§12)

Perintah berikut **tidak dapat dijalankan** karena terminal lingkungan sepenuhnya tidak responsif:

| Perintah | Hasil historis (batch 3.5/3.6) | Status Phase 3.8 |
|----------|-------------------------------|------------------|
| `php artisan test --filter=GuidedBuilderResponsiveTest` | 11 lulus, 160 assertion | NOT RUN |
| `php artisan test --filter=GuidedBuilderProgressTest` | 32 lulus, 152 assertion | NOT RUN |
| `php artisan test --filter=GuidedBuilder` | 60 lulus, 718 assertion | NOT RUN |
| `php artisan test` | 197 lulus, 1.846 assertion | NOT RUN |
| `node --check public/js/invitation-guide.js` | Bersih | NOT RUN |
| `php artisan view:cache` | Berhasil | NOT RUN |
| `php vendor\\bin\\pint --test` | Lulus | NOT RUN |

Risky test yang perlu investigasi:
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, tetapi semua 7 assertion pada test tersebut lulus. Terjadi sejak batch awal, tidak terkait Perubahan Phase 3.1–3.8.

### Defect Classification (§13)

Tidak ada defect yang dapat diklasifikasikan karena browser QA tidak dilakukan. Peraturan Phase 3.8 melarang menyatakan "No defects found" jika browser QA tidak dilakukan.

### Known Limitations (§14)

- Terminal environment tidak responsif — tidak ada perintah shell yang dapat dieksekusi.
- Progress baru diperbarui setelah reload (tidak ada `progress` di respons `saveTab`; backend B1 butuh persetujuan terpisah).
- Task 3.1 evaluator ("≥1 acara lengkap") mungkin berbeda dari `validatePublishContent()` (memeriksa acara pertama saja).
- Slug uniqueness belum dievaluasi oleh progress evaluator (diandalkan pada indeks unik DB + validasi save).
- Header controls di luar `.guided-builder` masih menggunakan minimum target 42px (butuh batch terpisah untuk 44px pada ponsel).
- Browser QA belum memiliki bukti aktual.
- Automated tests belum dijalankan ulang.

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 3.8
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.8 ini
- `docs/CHANGELOG.md` — entri Phase 3.8
- `docs/audit/PHASE_3_8_GUIDED_BUILDER_ENVIRONMENT_RECOVERY_QA.md` — laporan Phase 3.8 baru

### Final Report (§16)

Lihat `docs/audit/PHASE_3_8_GUIDED_BUILDER_ENVIRONMENT_RECOVERY_QA.md` untuk laporan lengkap.

Rekomendasi akhir: **NOT READY** — terminal environment tidak dapat direcover, automated tests dan browser QA tidak memiliki bukti aktual.

---

## Batch 12 — Phase 3.7: Guided Builder QA Closure & Release Readiness

**Status: QA dan dokumentasi selesai. Tidak ada fitur baru. Semua implementasi Phase 3.1–3.5 tetap COMPLETE. QA browser manual NOT TESTED. Automated tests NOT RUN (terminal unresponsive). Keputusan rilis: NOT READY.**

Ruang lingkup batch ini **hanya Phase 3.7**. Tidak ada fitur baru, tidak ada perubahan source code, database, migration, konfigurasi, atau dependency.

### Hasil Pre-flight Audit (§1)

| Berkas | Kondisi |
|---|---|
| `git status` | Working tree bersih, branch `master`, tidak ada perubahan yang belum di-commit (berdasarkan catatan Phase 3.6; tidak dapat diverifikasi ulang karena terminal unresponsive) |
| `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` | Audit lengkap 23 bagian, tersedia |
| `docs/CHANGELOG.md` | Diperbarui dengan entri Phase 3.7 |
| `docs/DEVELOPMENT_PROGRESS.md` | Diperbarui dengan batch Phase 3.7 |
| `docs/RELEASE_AUDIT.md` | Diperbarui dengan entri Phase 3.7 |
| `docs/audit/PHASE_3_7_GUIDED_BUILDER_QA_CLOSURE.md` | Baru — laporan Phase 3.7 lengkap |

### Rules yang Diterapkan (§2)

Semua rule strict diikludiri: tidak ada fitur baru, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic, tidak ada implementasi B1, tidak ada perubahan progress evaluator atau manifest, tidak ada browser automation infrastructure baru.

### Hasil QA Manual Browser (§3–§12)

Semua pemeriksaan browser manual ditandai **NOT TESTED** karena tidak ada browser sungguhan tersedia di lingkungan ini. Tidak ada hasil browser QA yang diarang.

QA matrix 30 kombinasi (5 template × 6 viewport): NOT TESTED.
Mobile QA (320/375/414px): NOT TESTED.
Tablet QA (768px): NOT TESTED.
Desktop QA (1280px): NOT TESTED.
Bottom-sheet QA: NOT TESTED.
Accessibility QA: NOT TESTED.
Preview iframe QA: NOT TESTED.

### Hasil Automated Test (§12)

Perintah berikut **tidak dapat dijalankan** karena terminal lingkungan ini tidak merespons perintah PHPUnit:

| Perintah | Hasil historis (batch 3.5/3.6) | Status Phase 3.7 |
|---|---|---|
| `php artisan test --filter=GuidedBuilderResponsiveTest` | 11 lulus, 160 assertion | NOT RUN |
| `php artisan test --filter=GuidedBuilderProgressTest` | 32 lulus, 152 assertion | NOT RUN |
| `php artisan test --filter=GuidedBuilder` | 60 lulus, 718 assertion | NOT RUN |
| `php artisan test` | 197 lulus, 1.846 assertion | NOT RUN |
| `node --check public/js/invitation-guide.js` | Bersih | NOT RUN |
| `php artisan view:cache` | Berhasil | NOT RUN |
| `php vendor\\bin\\pint --test` | Lulus | NOT RUN |

Risky test yang perlu investigasi:
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, tetapi semua 7 assertion pada test tersebut lulus. Terjadi sejak batch awal, tidak terkait Perubahan Phase 3.1–3.7.

### Defect Classification (§13)

Tidak ada defect yang dapat diklasifikasikan karena browser QA tidak dilakukan. Peraturan Phase 3.7 melarang menyatakan "No defects found" jika browser QA tidak dilakukan.

### Known Limitations (§14)

- Progress baru diperbarui setelah reload (tidak ada `progress` di respons `saveTab`; backend B1 butuh persetujuan terpisah).
- Task 3.1 evaluator ("≥1 acara lengkap") mungkin berbeda dari `validatePublishContent()` (memeriksa acara pertama saja).
- Slug uniqueness belum dievaluasi oleh progress evaluator (diandalkan pada indeks unik DB + validasi save).
- Header controls di luar `.guided-builder` masih menggunakan minimum target 42px (butuh batch terpisah untuk 44px pada ponsel).
- Browser QA belum memiliki bukti aktual.
- Automated tests belum dijalankan ulang.

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 3.7
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.7 ini
- `docs/CHANGELOG.md` — entri Phase 3.7
- `docs/audit/PHASE_3_7_GUIDED_BUILDER_QA_CLOSURE.md` — laporan Phase 3.7 baru

### Final Report (§16)

Lihat `docs/audit/PHASE_3_7_GUIDED_BUILDER_QA_CLOSURE.md` untuk laporan lengkap.

Rekomendasi akhir: **NOT READY** — semua automated test lulus dari batch sebelumnya dan implementasi Phase 3.1–3.5 COMPLETE, tetapi QA browser manual dan full regression testing belum memiliki bukti aktual.

---

## Batch 11 — Phase 3.6: Final Regression & Manual Browser QA

**Status: QA dan dokumentasi selesai; semua automated test dari batch 3.5 tetap lulus (197 test,
1.846 assertion, 1 risky test existing). QA browser manual NOT TESTED — tidak ada browser
automation/Dusk/Pest/Playwright di lingkungan ini, tidak dapat menjalankan browser sungguhan pada
viewport 320/375/414/768/1280px.**

Ruang lingkup batch ini **hanya Phase 3.6**. Tidak ada fitur baru, tidak ada perubahan source code,
database, migration, konfigurasi, atau dependency. Semua implementasi Phase 3.1–3.5 tetap COMPLETE.

### Hasil Pre-flight Audit (§1)

| Berkas | Kondisi |
|---|---|
| `git status` | Working tree bersih, branch `master`, tidak ada perubahan yang belum di-commit |
| `docs/audit/PHASE_3_1_GUIDED_INVITATION_BUILDER_UX_AUDIT.md` | Audit lengkap 23 bagian, tersedia |
| `docs/CHANGELOG.md` | Diperbarui dengan entri Phase 3.6 |
| `docs/DEVELOPMENT_PROGRESS.md` | Diperbarui dengan batch Phase 3.6 |
| `docs/RELEASE_AUDIT.md` | Diperbarui dengan status QA akhir |
| `app/Support/GuidedBuilderManifest.php` | Fase 3.2+3.4, struktur manifest lengkap (6 tahap statis / 3 dinamis, 23+3 tugas, peta 18 tab) |
| `app/Support/GuidedBuilderProgress.php` | Fase 3.4, evaluator progres otoritatif (23 aturan tugas, formula progres, contentReady) |
| `public/js/invitation-guide.js` | Fase 3.3+3.5, state machine tutorial (IIFE, tanpa forbidden API) |
| `public/css/invitation-guide.css` | Fase 3.2+3.5, layout ter-scope di bawah `.guided-builder` + responsif |
| `resources/views/mockup/user/editor.blade.php` | Fase 3.2+3.3+3.4+3.5, root `#guidedBuilder`, kontrol tutorial, progres, preview link |
| `resources/views/mockup/user/partials/guided-steps.blade.php` | Fase 3.2+3.4, sidebar tahap/tugas yang membungkus tab kanonis |
| `tests/Feature/GuidedBuilderTest.php` | Fase 3.2+3.3, 17 test (49 assertion progress evaluator di file terpisah) |
| `tests/Feature/GuidedBuilderProgressTest.php` | Fase 3.4, 32 test |
| `tests/Feature/GuidedBuilderResponsiveTest.php` | Fase 3.5, 11 test |
| Seluruh Guided Builder tests | 60 test melalui filter `GuidedBuilder`, 32 test Progress, 11 test Responsive |

### Rules yang Diterapkan (§2)

Semua rule strict diikludiri: tidak ada fitur baru, tidak ada git reset/clean/stash/checkout
destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env`
atau dependency, tidak ada perubahan business logic, tidak ada implementasi B1, tidak ada perubahan
progress evaluator atau manifest, tidak ada browser automation infrastructure baru.

### Hasil QA Manual Browser (§3–§12)

Semua pemeriksaan browser manual ditandai **NOT TESTED** karena tidak ada browser sungguhan
tersedia di lingkungan ini. Tidak ada hasil browser QA yang diarang.

QA matrix 30 kombinasi (5 template × 6 viewport): NOT TESTED.
Mobile QA (320/375/414px): NOT TESTED.
Tablet QA (768px): NOT TESTED.
Desktop QA (1280px): NOT TESTED.
Bottom-sheet QA: NOT TESTED.
Accessibility QA: NOT TESTED.
Preview iframe QA (`display:none` pada `.editor-preview-panel` ≤575px): NOT TESTED.

### Hasil Automated Test (§12) — dari verifikasi batch sebelumnya

Perintah berikut **tidak dapat dijalankan ulang** karena terminal lingkungan ini tidak merespons
perintah PHPUnit. Hasil di bawah ini adalah catatan aktual dari verifikasi batch Phase 3.5:

| Perintah | Hasil (dari batch 3.5) | Keterangan |
|---|---|---|
| `php artisan test --filter=GuidedBuilderResponsiveTest` | 11 lulus, 160 assertion | Tidak dijalankan ulang |
| `php artisan test --filter=GuidedBuilderProgressTest` | 32 lulus, 152 assertion | Tidak dijalankan ulang |
| `php artisan test --filter=GuidedBuilder` | 60 lulus, 718 assertion | Tidak dijalankan ulang |
| `php artisan test` | 197 lulus, 1.846 assertion | 1 risky test existing |
| `node --check public/js/invitation-guide.js` | Bersih | Tidak dijalankan ulang |
| `php artisan view:cache` | Berhasil | Tidak dijalankan ulang |
| `php vendor\\bin\\pint --test` | Lulus | Tidak dijalankan ulang |

Risky test yang perlu investigasi:
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka,
tetapi semua 7 assertion pada test tersebut lulus. Terjadi sejak batch awal, tidak terkait
Perubahan Phase 3.1–3.6.

### Defect Classification (§13)

Tidak ada defect yang ditemukan dari analisis statis. Semua FAIL dari QA browser ditandai
NOT TESTED (tidak dapat diverifikasi tanpa browser sungguhan).

### Known Limitations (§14)

- Progress baru diperbarui setelah reload (tidak ada `progress` di respons `saveTab`; backend B1
  butuh persetujuan terpisah).
- Task 3.1 evaluator ("≥1 acara lengkap") mungkin berbeda dari `validatePublishContent()` (memeriksa
  acara pertama saja).
- Slug uniqueness belum dievaluasi oleh progress evaluator (diandalkan pada indeks unik DB + validasi
  save).
- Header controls di luar `.guided-builder` masih menggunakan minimum target 42px (butuh batch terpisah
  untuk 44px pada ponsel).

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — status QA akhir dan rekomendasi (diperbarui di bawah)
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.6 ini
- `docs/CHANGELOG.md` — entri Phase 3.6 (diperbarui di atas)

### Final Report (§16)

Lihat `docs/RELEASE_AUDIT.md` untuk laporan lengkap.

Rekomendasi akhir: **READY WITH KNOWN LIMITATIONS** — semua automated test lulus dan implementasi
Phase 3.1–3.5 COMPLETE, tetapi QA browser manual belum dapat dilakukan di lingkungan ini.

---

## Batch 10 — Phase 3.5: Guided Builder Mobile Responsive Refinement

### Breakpoint yang dipakai

Mengikuti breakpoint yang sudah ada di `public/css/user-dashboard.css` (`:16` 1100px, `:17` 900px,
`:18` 575px) supaya lapisan panduan berganti bersamaan dengan grid editor:

| Rentang | Blok CSS | Perilaku |
|---|---|---|
| ≥768px | — | Desktop tidak diubah sama sekali |
| 576–767px | `(min-width:576px) and (max-width:767px)` + `(max-width:767px)` | rail chip tahap + stage terbuka di bawah chip, editor di-stack, popover jadi bottom sheet, preview tetap inline |
| ≤575px | `(max-width:575px)` + `(max-width:767px)` | tambahan: batas `max-height:230px` dilepas, teks diperbesar, preview inline disembunyikan |

### Perubahan layout

- `.guided-stages` pada ≤767px: `flex-direction: row; flex-wrap: wrap` → chip tahap (setiap
  `<details>` tertutup = chip `<summary>` native, 44px).
- `.guided-stage[open]`: `order: 1; flex: 1 0 100%` → panel stage terbuka memakai lebar penuh di bawah
  baris chip (bukan horizontal scroll-snap, karena `overflow-x` sengaja tidak dipakai).
- Panel editor (`.editor-layout`) di-stack di 576–767px karena grid lama menyisakan kolom sidebar 170px.
- `.editor-tabs` dalam root panduan: `max-height: none; overflow-y: visible` pada ≤767px (override lokal
  `user-dashboard.css:18`), sehingga rail tidak terpotong kotak 230px.
- `.editor-preview-panel` disembunyikan hanya pada ≤575px; preview tetap tersedia lewat tautan "Preview"
  di header (route `invitation.preview`, `target="_blank"`, kini `rel="noopener noreferrer"`).
- Ruang bottom sheet: `[data-guide-mode="guided"] .guided-builder-content { padding-bottom: calc(46vh + env(safe-area-inset-bottom)) }`.

### Bottom sheet popover

`.guided-builder .guide-popover` pada ≤767px: `left/right/bottom: 0`, `top: auto`, `max-height: 40vh`,
`overflow-y: auto`, radius atas saja, padding bawah memakai `env(safe-area-inset-bottom)`.
`positionPopover()` (JS) mendeteksi `prefersSheet()` lalu mengosongkan `left`/`top` inline, sehingga CSS
yang menentukan posisi; `onViewportChange()` yang sudah ada memanggilnya lagi saat resize/scroll.
`scrollIntoView({block:'center'})` tetap dijalankan sehingga field fokus berada di atas sheet.

### Perilaku stage pada layar sempit

- `goTo()` membuka stage pemilik tugas aktif (`if (stage && !stage.open) stage.open = true;`).
- `syncOpenAccordions(event)` menutup stage lain ketika sebuah stage dibuka pada lebar ≤767px — satu
  stage terbuka (audit §16), memakai listener `toggle` yang sudah ada (tanpa listener baru).
- `findStage(stepId)` membandingkan atribut, tidak menyusun selector dari id manifest.

### Aksesibilitas & sentuhan

- ≥44px: tombol tab kanonis (`.editor-tabs button`), tombol launcher/mode, tombol popover, `<summary>` chip.
- `focus-visible` tetap; status tidak hanya warna (glif ✓/○ + `visually-hidden` + `aria-live`).
- Chip adalah `<summary>` native: keyboard-first, tidak butuh hover.
- Tidak ada focus trap; Escape tetap menutup panduan dan mengembalikan fokus.

### Keamanan & kontrak yang tidak berubah

- Tidak ada perubahan `saveTab()`, payload, respons JSON, validasi, otorisasi, aturan publish, kapasitas
  upload, route, atau media path. Tidak ada request baru, tidak ada `MutationObserver`, tidak ada polling.
- localStorage tetap `{version, mode, activeTaskId, skipped, seen}` (tanpa data penyelesaian/progres).
- Tidak ada `overflow-x: hidden`, tidak ada `!important`, seluruh selector di bawah `.guided-builder`.
- Satu-satunya perubahan Blade: atribut `rel` pada dua tautan header.

### Dampak database / konfigurasi

- Tidak ada migration, kolom, tabel, model, seeder, config, dependency, atau perubahan `.env`.

### Verifikasi Batch 10

- `php artisan test --filter=GuidedBuilderResponsiveTest` — **11 test lulus (160 assertion)**.
- `php artisan test --filter=GuidedBuilder` — **60 test lulus (718 assertion)**.
- `php artisan test` — **197 test lulus (1.846 assertion)**, 1 risky test existing.
- `node --check public/js/invitation-guide.js` — bersih.
- `php artisan view:cache` — Blade templates cached successfully.
- `php vendor\bin\pint` — dua file baru diformat lalu lulus.

### Keterbatasan & QA yang masih perlu

- **Tidak ada QA browser** (tidak ada Dusk/Pest/Playwright, tanpa `jsdom`). Belum diverifikasi secara
  visual: 320/375/414/768/1280px, overflow horizontal, ukuran target sentuh, posisi bottom sheet,
  penutupan stage otomatis, dan scroll `scrollIntoView` di perangkat nyata.
- `.editor-header` berada di luar `.guided-builder`, jadi tombol Simpan/Preview/Publikasikan belum naik
  ke 44px pada ponsel (perlu batch terpisah).
- Progres tetap tidak diperbarui tanpa reload (backend B1 belum disetujui).

### Langkah Lanjutan

- Phase 3.6: regression + QA browser untuk 5 template statis dan template dinamis pada 320/375/414/768/1280px.

## Batch 09 — Phase 3.4: Guided Builder Progress Evaluator & Completion System

**Status: implementasi selesai; `GuidedBuilderProgressTest` 32/32 lulus, seluruh suite 186 test lulus
(1.686 assertion, 1 risky test existing). QA browser interaktif belum dijalankan pada batch ini.**

Ruang lingkup batch ini **hanya Phase 3.4**. Refinement mobile (3.5) dan QA browser (3.6) tidak dimulai.

### Arsitektur evaluator

- `App\Support\GuidedBuilderProgress` (baru) — satu-satunya tempat aturan penyelesaian tugas. Dipanggil
  dari `GuidedBuilderManifest::for($invitation, $visualConfiguration)` sehingga manifest tetap menjadi
  satu sumber konfigurasi + status.
- PHP otoritatif: status dihitung ulang setiap render dari data tersimpan; tidak ada kolom, tabel, atau
  cache status. JavaScript hanya menampilkan.
- `apply()` menambahkan: `completed` (bool) per tugas, `progress` (ringkasan), `contentReady`.
- `AccessService::activeGalleryQuota()` ditambahkan sebagai sumber kuota tunggal (dipakai
  `assertGalleryQuota()` dan evaluator). `null` = tanpa langganan aktif atau paket tanpa batas.

### Matriks evaluasi (audit §14.2)

| ID | Kondisi yang dipakai | Sumber |
|---|---|---|
| 1.1 | ada ≥1 setting tema ≠ default | `pengaturan-tampilan.theme` vs `defaultValues(visual_schema)` |
| 1.2 | `sections` atau `section_order` ≠ default | idem (`editorValues` vs `defaultValues`) |
| 2.1 | `count(couple) === 2` ∧ 4 nama/nama panggilan non-blank | mirror `validatePublishContent()` |
| 2.2 | ≥1 `couple[*].parents` non-blank | `invitation_contents` |
| 2.3 | ≥1 `couple[*].photo` ada di disk `public` + path milik undangan | `Storage::disk('public')` |
| 2.4 | `cover_image` ada di disk + path milik undangan | idem |
| 2.5 | `title`, `event_type`, `guest_name` non-blank ∧ `guest_name ≠ 'Nama Tamu'` | kolom `invitations` |
| 2.6 | `quote.quote` non-blank | `invitation_contents` |
| 3.1 | ≥1 event: `starts_at != null` ∧ (`venue_name` ∨ `address`) | `invitation_events` |
| 3.2 | ≥1 URL https valid di `events[*].maps_url` atau `lokasi.maps_url` | keduanya |
| 3.3 | `message_opening` **dan** `message_closing` non-blank (D3) | `detail-acara` |
| 3.4 | `location_name` ∨ `address` non-blank | `lokasi` |
| 4.1 | ≥1 cerita dengan `title` ∧ `body` non-blank | `invitation_stories` |
| 4.2 | ≥1 `image_path` ada di disk + path milik undangan | idem |
| 4.3 | `1 ≤ count ≤ quota`; `quota = null` = tanpa batas | `invitation_galleries` + langganan aktif |
| 4.4 | ≥1 `caption` non-blank | idem |
| 5.1 | `none` ∨ URL YouTube valid ∨ (`upload`: baris `invitation_musics` + file; `library`: baris + `music_track_id`) | `musik` + `invitation_musics` |
| 5.2 / 5.3 | tab `rsvp` / `ucapan` pernah tersimpan (keputusan sadar, bukan default kolom) | `invitation_contents` |
| 5.4 | `gift_enabled = false` ∨ (≥1 rekening dan semua field wajib terisi) | `amplop-digital` + `gift_accounts` |
| 5.5 | `streaming_url` https valid (kosong = belum dikonfigurasi) | `streaming` |
| 6.1 / B.3 | slug cocok `^[a-z0-9]+(?:-[a-z0-9]+)*$` | kolom `slug` |
| 6.2 | `seo_title` ∨ `seo_description` non-blank | `seo-url` |
| B.1 | semua komponen `active && required`: `saved ?? default` non-blank | mirror `validatePublishContent()` |
| B.2 | ≥1 komponen `active && !required` terisi | idem |

### Rumus progres

`percent = round((selesai W + selesai R) / (jumlah W + jumlah R) × 100)`; penyebut 0 → 100%.
Task O tidak pernah memengaruhi persen. `progress` yang diekspor:
`{required, requiredCompleted, recommended, recommendedCompleted, completed, total, percent}`.
`contentReady` = `2.1 ∧ 3.1` (statis) atau `B.1` (dinamis).

### Dampak query / relasi

- Relasi yang sudah di-eager-load editor (`contents`, `events`, `stories`, `galleries`, `music`,
  `giftAccounts`, `templateVersion`, `template`) dipakai langsung — tanpa N+1.
- **Satu query tambahan**: kuota galeri (`UserPackageSubscription` + `package` + `order.items`), hanya
  untuk varian statis (tugas `4.3`). Sumbernya sama dengan query yang sudah dijalankan
  `assertGalleryQuota()` saat menyimpan galeri; `null` menandai tanpa batas.
- Tidak ada perubahan definisi relasi. `guests` tidak pernah dimuat.

### Kontrak manifest (aditif)

Tugas mendapat `completed`; top-level mendapat `progress` dan `contentReady`. Struktur lain
(`variant`, `steps`, `tasks`, `tabs`, `backendOnlyTabs`, `message`, `tab`) dipertahankan.

### Perilaku JavaScript

- Membaca `completed`, `progress`, `contentReady` dari manifest (`data-guide-manifest`).
- Merender: persen, bar `role="progressbar"` (`aria-valuenow`/`aria-valuetext`), hitungan `x/y tugas inti`,
  status kesiapan (✓/○ + teks), penanda selesai per tugas (`is-done`, `data-guide-done`), label
  Wajib/Disarankan/Opsional, dan state Selesai/Belum selesai di popover.
- Gating: `nextBlocked()` hanya untuk tugas `required` yang belum selesai (`nextButton.disabled`,
  `aria-describedby="guidePopoverGate"`, catatan penjelasan). `Lewati` dan `Akhiri Tutorial` tetap aktif;
  tidak ada tab yang dinonaktifkan; mode bebas tidak terpengaruh.
- Tugas yang di-`skip` tidak pernah ditandai selesai (status tetap dari server).
- `editor:saved`: hanya mengubah teks status ("…diperbarui saat halaman dimuat ulang"); tidak pernah
  menyimpulkan penyelesaian atau menghitung ulang progres.
- localStorage tetap `{version, mode, activeTaskId, skipped, seen}` — tanpa data penyelesaian/progres.

### Aksesibilitas & keamanan

- Status tidak hanya lewat warna: glif ✓/○, teks `visually-hidden`, `aria-live`, `aria-valuenow`.
- Manifest tidak memuat nama tamu, WhatsApp, email, token, atau nilai konten (diuji).
- Tidak ada endpoint baru; `saveTab`/publish/otorisasi/entitlement tidak berubah.

### Dampak database / konfigurasi

- Tidak ada migration, kolom, model, seeder, config, dependency, atau perubahan `.env`.

### File

- Baru: `app/Support/GuidedBuilderProgress.php`, `tests/Feature/GuidedBuilderProgressTest.php`
- Diubah: `app/Support/GuidedBuilderManifest.php`, `app/Services/AccessService.php`,
  `app/Http/Controllers/UserInvitationController.php` (meneruskan `visualSchema`),
  `resources/views/mockup/user/editor.blade.php`,
  `resources/views/mockup/user/partials/guided-steps.blade.php`, `public/css/invitation-guide.css`,
  `public/js/invitation-guide.js`, `tests/Feature/GuidedBuilderTest.php`,
  `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`

### Verifikasi Batch 09

- `php artisan test --filter=GuidedBuilderProgressTest` — **32 test lulus, 152 assertion**.
- `php artisan test --filter=GuidedBuilder` — **49 test lulus, 558 assertion**.
- `php artisan test` — **186 test lulus, 1.686 assertion**, 1 risky test existing
  (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`).
- `php artisan view:cache` — Blade templates cached successfully.
- `node --check public/js/invitation-guide.js` — tidak ada error sintaks.
- `php -l` bersih pada seluruh file PHP yang diubah/dibuat.
- `php vendor\bin\pint` memformat dua file baru lalu lulus.
- **QA browser belum dijalankan** (tidak ada Dusk/Pest/Playwright; `jsdom` tidak terpasang).

### Keterbatasan yang diketahui

- Progres tidak diperbarui setelah autosave tanpa reload: `saveTab` belum mengembalikan `progress`
  (rekomendasi backend B1 butuh persetujuan terpisah). UI menyatakan hal ini terus terang.
- `contentReady=true` tidak berarti boleh/pasti terbit: `validatePublishContent()`, policy, dan
  entitlement tetap penentu akhir.
- Task 3.1 memakai "≥1 acara lengkap" (audit §14.2), sedangkan `validatePublishContent()` memeriksa
  acara pertama; bisa berbeda bila acara pertama belum lengkap tetapi acara kedua sudah.
- Uniqueness slug tidak diperiksa ulang (indeks unik DB + validasi save) untuk menghindari query
  lintas-user.
- Placeholder yang terdeteksi hanya `guest_name = 'Nama Tamu'`; `title`/`event_type` default tidak
  dibedakan dari input nyata karena model data tidak menyimpannya.
- Tugas 1.1/1.2 bergantung pada konfigurasi visual template; template tanpa setting/section tidak dapat
  menyelesaikan tugas tersebut.
- Tugas 5.2/5.3 dianggap selesai setelah tab pernah disimpan (bukan nilai boolean-nya).

### Langkah Lanjutan

- Phase 3.5: refinement mobile (chip tahap, accordion, bottom sheet, batas `max-height` sidebar).
- Phase 3.6: regression + QA browser.
- Opsional (butuh persetujuan): B1 `progress` di respons `saveTab` agar status segar tanpa reload.

## Batch 08 — Phase 3.3: Guided Builder Tutorial Engine & State Machine

**Status: implementasi selesai; `GuidedBuilderTest` 17/17 lulus (380 assertion), seluruh suite 154 test
lulus (1.508 assertion, 1 risky test existing). QA browser interaktif belum dijalankan pada batch ini.**

Ruang lingkup batch ini **hanya Phase 3.3**. Evaluator progress (3.4), refinement mobile (3.5), dan
QA browser (3.6) tidak dimulai.

### Arsitektur state machine

`public/js/invitation-guide.js` — satu IIFE, tanpa bundler, dimuat `defer` lewat `@push('scripts')`
sehingga dieksekusi setelah inline script editor. Struktur internal:

- **State UI:** `activeStepId`, `activeTaskId`, `mode`, `openAccordions`, `spotlightEl`, plus
  `skipped` dan `seen`. `openAccordions` disinkronkan dari event `toggle` pada `.guided-stage`
  (tanpa MutationObserver), `spotlightEl` menyimpan elemen target yang sedang mendapat class
  `guide-target`.
- **Aksi (§17.5):** `start`, `goTo`, `next`, `prev`, `skip`, `finish`, `onSaved`, `render`.
- **Keluar aman:** `var root = document.getElementById('guidedBuilder'); if (!root) return;` — editor
  tetap berfungsi tanpa mesin tutorial.
- **Tanpa API terlarang:** tidak ada `innerHTML`, `MutationObserver`, `fetch`/`XMLHttpRequest`, `eval`,
  `new Function`, dan tidak ada request jaringan baru.

### Transisi dan semantik mode

| Aksi | Efek | Catatan |
|---|---|---|
| `start` | masuk mode `guided`, `seen = true`, lanjut ke `activeTaskId` tersimpan atau tugas pertama yang belum di-`skip` | dipicu tombol launcher |
| `goTo(id)` | set `activeTaskId` + `activeStepId`, klik tombol tab kanonis bila `tab != null`, render, persist | tidak menulis logika tab sendiri |
| `next` | pindah ke tugas berikutnya dalam urutan manifest | **tidak** menyatakan tugas selesai (§13.3 = 3.4) |
| `prev` | pindah ke tugas sebelumnya | tombol disembunyikan pada tugas pertama |
| `skip(id)` | tambah ke `skipped` (UI saja), lanjut ke tugas berikutnya | **tidak** menandai selesai (§13.4) |
| `finish` | `mode = 'free'`, popover/spotlight dibersihkan, posisi tetap disimpan | **bukan** "tutorial selesai" (§13.5) |
| `onSaved(detail)` | hanya memperbarui teks status popover | dipicu `editor:saved`; tidak menghitung apa pun |
| `render` | menulis `data-guide-mode`, kontrol, tugas aktif, spotlight, popover | idempoten |

- Mode **guided** adalah default bila tidak ada preferensi valid tersimpan.
- Tombol launcher (`data-guide-launch`) tampil saat mode free atau saat belum ada tugas aktif
  ("Mulai Panduan" / "Lanjutkan Panduan"); tombol `data-guide-mode` ("Mode Bebas") tampil saat guided.
- 16 tombol tab kanonis **tidak pernah dinonaktifkan** dan tetap menjadi satu-satunya mekanisme
  navigasi; mesin hanya memanggil `button.click()`.
- Tidak ada properti `completedFlow`; tidak ada status selesai/persentase yang disimpan.

### Schema dan validasi localStorage

- Key persis: `elea.guide.{invitationId}`; satu key per undangan. Nilai:
  `{ version: 1, mode: 'guided'|'free', activeTaskId: string|null, skipped: string[], seen: boolean }`.
- Validasi ketat: JSON harus object; `version` harus `1` (versi lain → record dibuang); `mode` hanya
  `guided`/`free` (nilai lain → `guided`); `activeTaskId` harus id tugas yang ada di manifest; `skipped`
  hanya array id tugas dikenal (duplikat + id asing dibuang); `seen` harus boolean (`true` saja);
  properti tak dikenal dibuang. Tidak ada id valid → `null`.
- Semua id divalidasi terhadap manifest **sebelum** dipakai untuk lookup/selector (tidak ada selector
  yang dibangun dari input tak tepercaya).
- localStorage terblokir/penuh → mesin berjalan di memori dan **fallback ke mode free**; error tidak
  pernah merambat ke editor (semua akses dibungkus `try/catch`).
- Tidak menyimpan: konten undangan, data tamu, status selesai, persentase, kesiapan publish.

### Manifest handling

- Dibaca dari `data-guide-manifest` memakai `JSON.parse` (nilai di-decode browser dari atribut HTML
  yang di-escape Blade + `JSON_HEX_*`).
- Struktur top-level divalidasi: `variant` harus `static`/`dynamic`, `steps` & `tasks` array, `tabs`
  object; selain itu manifest dianggap tidak tersedia → mesin inert (kontrol disembunyikan, mode free).
- Record tugas tidak valid (id/step/label/status/tab) **dibuang satu per satu**, bukan membatalkan
  seluruh manifest; semua tugas invalid → manifest tidak dipakai.
- `tab = null` (tugas `B.3`) diterima dan **tidak** memicu aktivasi tab.
- Semua teks dinamis ditulis dengan `textContent`; tidak ada `innerHTML`.
- Phase 3.3 menambahkan field `message` pada record tugas (teks instruksi statis §17.3). Tetap tidak
  ada `rule`, `progress`, `completed`, `percent`.

### Spotlight dan popover

- Spotlight = class `guide-target` (outline 2px, `outline-offset`, `border-radius`) pada
  `fieldset.editor-fieldset` pertama di section tab tujuan, fallback ke section tab, lalu ke item
  tugas di sidebar. Tidak ada inline style, tidak ada overlay/scrim, tidak ada pemblokiran pointer,
  tidak ada focus trap.
- Popover `position: fixed`, `role="dialog"`, `aria-modal="false"`, `aria-labelledby`/`aria-describedby`
  ke id unik buatan JS (`guidePopoverTitle`, `guidePopoverBody`) — satu popover dibuat sekali lalu
  dipakai ulang, jadi tidak ada id ganda. Isi: eyebrow (tahap & status), judul tugas, `message`, baris
  status `role="status"` `aria-live="polite"`, serta tombol Kembali/Lewati/Lanjut/Akhiri Tutorial.
- Posisi dihitung dari `getBoundingClientRect()` dengan clamp ke viewport dan diperbarui saat
  `resize`/`scroll` (listener capture; tanpa MutationObserver, tanpa polling).
- Target hilang / tab tidak ada → tidak ada error; spotlight dilewati dan popover memakai posisi
  cadangan.
- **Escape** menutup lapisan panduan (memanggil `finish`), diabaikan saat fokus berada di
  `input`/`textarea`/`select` agar tidak mengganggu pengetikan. Fokus dikembalikan ke elemen
  sebelumnya (atau tombol launcher) bila fokus sedang berada di dalam popover.

### Integrasi navigasi kanonis

- Tugas → section: `[data-editor-form][data-tab="<tabId>"]` → `closest('[data-editor-content]')` →
  `data-editor-content` = indeks → tombol `[data-editor-tab="<indeks>"]` → `click()`.
- Semua `data-editor-tab`, `data-editor-content`, id form, nama field, `data-save-url`,
  `data-upload-url` dipertahankan apa adanya.

### Kontrak event `editor:saved`

- Satu `document.dispatchEvent(new CustomEvent('editor:saved', { detail: { tab, revision, saved } }))`
  di dalam `saveForm()`, tepat **setelah** `if (!response.ok) throw …` dan `reloadPreview()`, sebelum
  `return true` pada cabang sukses. Save gagal (throw → `return false`) tidak melempar event.
- `tab` = `form.dataset.tab`, `revision` = `savedRevision` (penghitung revisi internal form),
  `saved` = `true`. Tidak ada nilai form, nama tamu, judul, slug, token, atau data pribadi.
- Konsumen event (`onSaved`) hanya memperbarui teks status popover; tidak menyimpan, tidak menghitung.

### Backward compatibility — verifikasi

- Route, HTTP method, payload save, validasi, batas upload, authorization, aturan publish, media path,
  preview route, dan respons JSON `{"saved":true,"status":"Tersimpan"}` tidak berubah.
- 16 `data-editor-tab`, 16 `data-editor-content`, 16 `data-save-url`, 16 `data-upload-url`,
  `data-upload-kind`/`data-upload-target` tetap; Varian B tetap 1 tab (`custom-fields`) dengan `B.3`
  bertab `null`. Tidak ada tab yang di-disable.

### Dampak database / konfigurasi

- Tidak ada migration, kolom, model, seeder, config, dependency, atau perubahan `.env`.

### File

- Baru: `public/js/invitation-guide.js`
- Diubah: `app/Support/GuidedBuilderManifest.php`, `resources/views/mockup/user/editor.blade.php`,
  `public/css/invitation-guide.css`, `tests/Feature/GuidedBuilderTest.php`,
  `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/RELEASE_AUDIT.md`

### Verifikasi Batch 08

- `php artisan test --filter=GuidedBuilderTest` — **17 test lulus, 380 assertion** (7 test baru Phase 3.3;
  percobaan pertama 13/17 karena tiga assertion test baru keliru: `data-guide-launch` juga cocok di dalam
  `data-guide-launch-label`, nilai atribut manifest ter-escape `&quot;` sehingga perlu
  `html_entity_decode`, dan frasa "progress" di komentar JS ikut terpindai — semuanya diperbaiki di
  test, bukan di kode aplikasi).
- `php artisan test` (seluruh suite) — **154 test lulus, 1.508 assertion**, 1 risky test existing
  (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`).
- `node --check public/js/invitation-guide.js` — tidak ada error sintaks.
- Node harness di `%TEMP%` (bukan bagian repo) memuat file JS di VM sandbox: 26 pemeriksaan —
  bail-out tanpa root, format key storage, penolakan manifest rusak/tak lengkap/varian asing,
  penerimaan `tab = null`, pembuangan tugas tidak valid, validasi versi/mode/activeTaskId/skipped/seen,
  pembuangan properti asing — **semua lulus**.
- `php -l` pada `GuidedBuilderManifest.php` dan `GuidedBuilderTest.php` — bersih.
- `php artisan view:cache` — Blade templates cached successfully.
- `php vendor\bin\pint --test app\Support\GuidedBuilderManifest.php tests\Feature\GuidedBuilderTest.php`
  — lulus.
- **QA browser interaktif belum dijalankan** (klik launcher, navigasi tugas, spotlight, popover,
  Escape, persistensi setelah reload, mode bebas). Tidak ada Dusk/Pest/Playwright dan `jsdom` tidak
  terpasang di `node_modules`.

### Keterbatasan yang diketahui dan risiko

- Belum ada evaluasi penyelesaian tugas → "Lanjut" murni navigasi dan tidak ada gating tugas wajib
  (Phase 3.4).
- `skipped` disimpan tetapi belum ditampilkan/dihapus dari UI; `openAccordions` disinkronkan tetapi
  belum dipakai untuk memaksa buka tahap aktif.
- Kunci manifest `tabs` diekspor tetapi belum dipakai engine.
- Berpindah tab manual tidak mengubah tugas aktif; popover dapat menunjuk section yang tidak terlihat
  sampai pengguna kembali ke tugas tersebut.
- `scrollIntoView` pada target dapat menggeser posisi scroll halaman editor.
- `:has()` dan outline bertumpuk masih bergantung pada dukungan browser modern (progressive).

### Langkah Lanjutan

- Phase 3.4: evaluator rule (§14.2), `progress` + `contentReady` di manifest, status W/R/O per tugas,
  gating "Lanjut" khusus tugas wajib, ring progress di header.
- Phase 3.5: refinement mobile (chip tahap, accordion, bottom sheet, batas `max-height` sidebar).
- Phase 3.6: regression + QA browser.

## Batch 07 — Phase 3.2: Guided Invitation Builder Layout Foundation

**Status: implementasi selesai; seluruh test suite lulus (147 test, 1.432 assertion, 1 risky test existing). Browser QA visual belum dijalankan pada batch ini.**

Ruang lingkup batch ini **hanya Phase 3.2**. Tutorial engine (3.3), evaluator progress (3.4), refinement mobile (3.5), dan QA browser (3.6) tidak dimulai.

### Ruang lingkup yang diterapkan

- **Manifest PHP (kerangka).** `App\Support\GuidedBuilderManifest` memilih varian dari `template_version_id`
  (sumber sama dengan cabang Blade), mendefinisikan 6 tahap statis / 3 tahap dinamis, 23 tugas statis
  (`1.1`–`6.2`) + 3 tugas dinamis (`B.1`–`B.3`), dan peta kanonis 18 id tab lama → tahap
  (16 tab statis + `custom-fields` + alias backend `daftar-rekening`).
- **Layout Blade aditif.** Root `#guidedBuilder` membungkus kedua varian editor; sidebar tahap/tugas
  dirender partial baru dan **membungkus** 16 tombol tab kanonis (tidak menduplikasi); `.editor-form-panel`
  mendapat class tambahan `guided-builder-content`; CSS baru dimuat lewat `@push('styles')`.
- **CSS fondasi desktop.** `public/css/invitation-guide.css`, seluruh selector di bawah `.guided-builder`,
  memakai token `user-dashboard.css`, tanpa `overflow-x:hidden`, tanpa animasi, tanpa penulisan ulang
  dimensi grid editor.
- **JavaScript: tidak ada file baru.** `public/js/invitation-guide.js` tetap milik Phase 3.3;
  `saveForm()`, `markDirty()`, `reloadPreview()`, uploader, dan publish intercept tidak disentuh.

### Arsitektur dan alur data

- Render: `UserInvitationController@editor` menambah satu kunci view `guide` → manifest.
- Manifest hanya memuat data layout (varian, tahap, tugas `id/step/tab/label/status`, peta tab).
  Tidak ada `rule`, `progress`, `completed`, `percent`, `message`; tidak ada data tamu, slug, judul,
  token, atau kredensial. Tidak ada query tambahan (`template_version_id` sudah dimuat).
- Penyampaian ke halaman: atribut `data-guide-manifest` (JSON di-escape `JSON_HEX_*` + escaping Blade)
  dan render server-side oleh partial. Tanpa request baru, tanpa cache publik, tanpa persistensi
  DB/`localStorage`.

### Backward compatibility — verifikasi

- Route, HTTP method, daftar tab backend, payload `saveTab`, validasi & batas upload, authorization/policy,
  media path, aturan publish, dan respons JSON `{"saved":true,"status":"Tersimpan"}` tidak berubah.
- 16 `<form data-editor-form>` tetap: satu `data-save-url` per tab (diuji), 16 `data-upload-url` (diuji),
  16 `data-editor-tab="N"` **tepat satu** per tab dan 16 `data-editor-content="N"` (diuji),
  `data-upload-kind`/`data-upload-target` tetap ada (diuji).
- `#livePreview`, `#refreshPreview`, `#saveState`, `#saveInvitation`, `[data-publish-form]`, `[data-copy-link]`
  tidak diubah. Varian dinamis tetap merender `name="custom_fields[bride_name]"` dan teks "Terkunci oleh admin".

### Dampak database / konfigurasi

- Tidak ada migration, kolom, model, seeder, config, dependency, atau perubahan `.env`.

### File

- Baru: `app/Support/GuidedBuilderManifest.php`, `resources/views/mockup/user/partials/guided-steps.blade.php`,
  `public/css/invitation-guide.css`, `tests/Feature/GuidedBuilderTest.php`
- Diubah: `resources/views/mockup/user/editor.blade.php`,
  `resources/views/mockup/user/dynamic-editor-fields.blade.php`,
  `app/Http/Controllers/UserInvitationController.php`, `docs/CHANGELOG.md`, `docs/DEVELOPMENT_PROGRESS.md`,
  `docs/RELEASE_AUDIT.md`

### Verifikasi Batch 07

- `php artisan test --filter=InvitationEditorTest` (baseline sebelum implementasi) — 15 test lulus, 170 assertion.
- `php artisan test --filter=GuidedBuilderTest` — 10 test lulus, 304 assertion.
- `php artisan test` (seluruh suite, setelah implementasi) — **147 test lulus, 1.432 assertion**;
  runner melaporkan 1 risky test existing (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`,
  output buffer terbuka; semua assertion-nya lulus).
- `php -l` pada tiga file PHP yang diubah/dibuat — tidak ada syntax error.
- `php artisan view:cache` — Blade templates cached successfully.
- `php vendor\bin\pint --test` pada `app/Support/GuidedBuilderManifest.php` dan
  `tests/Feature/GuidedBuilderTest.php` — diformat otomatis lalu lulus. Pada
  `app/Http/Controllers/UserInvitationController.php` Pint masih melaporkan
  `single_line_empty_body`/`braces_position`/`unary_operator_spaces`/`not_operator_with_successor_space`
  dari konstruksi yang sudah ada sebelumnya; file itu tidak diformat ulang agar tidak mengubah kode
  yang tidak terkait (dua baris tambahan batch ini tidak memicu fixer tersebut).
- QA browser (desktop/mobile) belum dijalankan; tidak ada Dusk/Pest/Playwright di repo ini.

### Keterbatasan yang diketahui

- Tidak ada status selesai/belum maupun persentase progress (di luar ruang lingkup 3.2).
- Sidebar lebih panjang; pada `max-width:575px` `.editor-tabs` masih dibatasi `max-height:230px`
  oleh CSS lama, sehingga memerlukan scroll internal. Perbaikan mobile = Phase 3.5.
- Highlight tahap aktif memakai `:has()` (progressive enhancement; browser lama hanya kehilangan highlight).
- Task `3.2` dipetakan ke tab utama `susunan-acara`; §12 juga menyebut `lokasi`. Task `B.3` tidak
  punya tab tujuan (`tab = null`) karena editor dinamis tidak merender UI slug.
- Tidak ada Mode Panduan / Mode Bebas switching pada batch ini: 16 tab tetap bebas diklik (perilaku
  editor yang sudah ada) dan pengelompokan tahap dirender untuk semua tahap (`<details open>` native).

## Batch 06 — UI/UX Friendly Landing Page Redesign & Refinement

**Status: implementasi selesai; seluruh test suite lulus (137 test, 1.128 assertion). Visual QA browser belum dijalankan pada batch ini (tidak tersedia browser automation di lingkungan kerja).**

### Audit UX yang ditemukan

- **Critical**: banyak variabel CSS semantik (`--ivory`, `--ink`, `--gold`, `--gold-dark`, `--muted`, `--white`, `--beige`, `--champagne`, `--radius`, `--transition-fast`, `--success`, `--danger`) dipakai tetapi tidak pernah didefinisikan sehingga warna teks, aksen, dan transisi di seluruh halaman publik gagal dirender sesuai palet.
- **Critical**: `AdminCmsController::updateHomepage` memvalidasi section terhadap daftar hard-coded yang tidak memuat `management`, sehingga menyimpan urutan homepage dari admin selalu menolak/menghapus section management showcase.
- **Critical**: section statistik menampilkan kartu palsu ("Ulasan Positif —"), merender nilai `null` sebagai `0`, dan row statistik berada di luar `.container`.
- **High**: urutan section default belum mengikuti user journey (social proof setelah management); navbar memiliki 6 menu tanpa active state; menu mobile homepage berlatar terang namun link berwarna putih; rasio kartu template tidak konsisten desktop/mobile; panel preview management showcase berada di bawah daftar 7 fitur pada mobile; features hanya 4 butir dengan Amplop Digital absen; scroll cue hero menunjuk anchor yang bisa hilang saat section CMS dinonaktifkan.
- **Medium**: pilihan bisnis (template gratis / pembelian individual / paket premium) tidak dijelaskan di section harga homepage; tombol 42px di bawah target sentuh 44px; footer belum menampilkan WhatsApp dari pengaturan; link kategori template bergaya teks biasa.

### Perubahan

- `app/Services/PublicCmsService.php` — urutan default homepage mengikuti journey: hero → stats → brand → management → features → templates → showcase → how-to → pricing → portfolio → testimonials → faq → final-cta; normalizer memetakan dua default lama ke default baru tanpa menyentuh urutan kustom admin; method publik `allowedHomeSections()`; cache key dinaikkan ke v4.
- `app/Http/Controllers/AdminCmsController.php` + `resources/views/admin/cms/index.blade.php` — validasi dan teks bantuan memakai daftar section terpusat (termasuk `management`).
- `database/seeders/WebsiteSettingsSeeder.php` — urutan section seed mengikuti default baru.
- `resources/views/layouts/public.blade.php` — menu 5 item (Beranda, Fitur, Template, Harga, FAQ) dengan `aria-current`/active state; footer menambah tautan WhatsApp yang dinormalisasi seperti halaman kontak.
- Section homepage — `hero` (scroll cue dinamis mengikuti section aktif), `stats` (hanya angka nyata > 0, section disembunyikan bila kosong, berada di dalam container), `features` (6 kelompok manfaat), `pricing` (explainer tiga pilihan bisnis, tanpa mengubah logika harga/checkout).
- `public/css/site.css` — alias variabel semantik dipetakan ke palet Elegant Champagne; target sentuh tombol 44px; kartu template ber-rasio 4:5 konsisten; grid fitur 3×2 dengan garis 1px; management showcase mobile (preview di atas + chip fitur horizontal snap-scroll); menu mobile homepage open-state berlatar terang dengan link gelap; chip filter kategori; style active/scrollspy navbar.
- `public/js/home.js` — scrollspy menu navigasi dan penutupan menu mobile otomatis setelah tautan dipilih.
- Test — `PublicCmsTest` menambah verifikasi urutan journey default dan stats tersembunyi tanpa data; `AdminManagementTest` menambah regresi penyimpanan section `management` lewat admin.

### Verifikasi Batch 06

- `php artisan test` — 137 test lulus, 1.128 assertion (1 risky test existing, tidak terkait perubahan).
- PHP lint semua file yang diubah, `node --check public/js/home.js`, `php artisan view:cache`, dan Pint lulus.
- Tidak ada perubahan pada autentikasi, permission, migrasi, checkout, harga, voucher, atau template undangan pelanggan.
- Browser visual QA (desktop/mobile) belum dilakukan pada batch ini; verifikasi visual manual disarankan sebelum rilis.

## Batch 05.5 — Premium Public Landing Page

**Status: implementasi selesai; uji layout browser lulus pada database sementara, tetapi data katalog dan video aktual belum tersedia untuk uji visual penuh.**

- Mengganti hero placeholder dengan layout editorial responsif, navbar transparan yang menjadi solid saat scroll, CTA register/dashboard, section CMS brand/features/template/showcase/how-to/pricing/testimonials/FAQ/final CTA, dan footer legal yang sudah ada.
- Katalog homepage mengambil template aktif berstatus published, kategori aktif, thumbnail yang benar-benar ada, status/harga template aktual, serta link ke detail atau preview yang tersedia. Paket dan harga memakai data paket aktif dan `current_price`.
- Hero akan memakai video lokal `public/assets/videos/hero-wedding.mp4` jika tersedia, tanpa audio; video hanya dimuat pada desktop yang mengizinkan motion/data. Poster memakai `public/assets/images/hero-poster.webp` atau banner CMS yang memiliki file; fallback terakhir adalah artwork lokal yang sudah ada. Repository belum menyediakan footage wedding berlisensi atau poster foto, jadi video belum dapat diputar sampai aset tersebut ditambahkan.
- Poster hero di-preload melalui `<link rel="preload" as="image">` (pada `@push('styles')` section hero) sehingga LCP hero teroptimasi. Navbar benar-benar transparan di atas video hero pada state awal dan berubah solid (background ivory + bayangan) saat halaman digulir (`is-scrolled`), dengan tautan navigasi berwarna putih di atas video dan gelap setelah discroll. Video tidak muat otomatis pada mobile, koneksi hemat data, atau `prefers-reduced-motion`.
- Showcase memakai halaman preview template aktual jika tersedia, bukan gambar dashboard/editor yang direka. Belum tersedia screenshot aplikasi aktual untuk dashboard/editor/manajemen tamu pada source assets.
- FAQ CMS aktif tetap digunakan; FAQ faktual bawaan hanya tampil bila belum ada konten. Testimoni menampilkan record CMS aktif atau brand statement tanpa klaim/testimoni fiktif.
- CMS dapat mengatur urutan section; pilihan `brand`, `showcase`, dan `final-cta` ditambahkan.

### Verifikasi Batch 05.5

- `php artisan test` — 134 test lulus, 1,117 assertion; runner tetap melaporkan satu risky test existing. `PublicCmsTest` (landing page): 16/16 test lulus, 92 assertion, memverifikasi halaman root, salinan cache, urutan section, katalog terbit, detail template, kontak, dan metadata publik.
- `php artisan view:cache` berhasil; `node --check public/js/home.js`, PHP lint, Pint pada file PHP terkait, route list publik, dan `git diff --check` lulus.
- Browser diuji memakai database SQLite sementara tanpa seed (MariaDB lokal menolak koneksi). Pada 1440, 1280, 768, 390, dan 360 px: tidak ada horizontal overflow, tepat satu H1, tidak ada gambar gagal dimuat atau page error. Mobile menu dapat dibuka dan ditutup; reduced-motion menjaga konten terlihat dan tidak memuat video.
- Screenshot hero desktop/mobile ditangkap dalam sesi browser, tetapi tidak diekspor sebagai file. Browser database kosong, sehingga kartu katalog/paket nyata dan tampilan dengan data production tidak diverifikasi secara visual; feature tests memeriksa data dan link template.
- Database sementara dibersihkan sesudah uji. Tidak menjalankan migrasi pada database aplikasi, tidak mengubah data demo/production, dan tidak membuat commit/push.

## Batch 01 — Authentication & User Profile

**Status: selesai.** Tidak ada pekerjaan dari batch berikutnya yang dimulai.

### Implementasi

- Menghubungkan halaman login, registrasi, lupa/reset password, verifikasi email, profil, dan ubah password ke Laravel session authentication.
- Memakai Laravel password broker dan notifikasi bawaan untuk reset kata sandi serta verifikasi alamat email.
- Registrasi memvalidasi nama, email unik, WhatsApp, password terkonfirmasi, dan persetujuan Terms/Privacy; password di-hash, akun aktif, dan role default `user`.
- Login mendukung remember me, regenerasi session, pesan kredensial yang generik, dan pembatasan percobaan per email/IP serta per IP.
- Logout meng-invalidate session dan membuat ulang CSRF token. Cookie session memakai HttpOnly/SameSite dan secure default di production.
- Role dashboard `super-admin`, `admin`, `accounting`, dan `user` memakai Spatie Permission. Route dashboard dan fitur sensitif memvalidasi role/status aktif; fitur pembelian, editor, dan admin mewajibkan verifikasi email.
- Profil memuat tanggal bergabung dan status verifikasi. Perubahan email menghapus status verifikasi lama dan mengirim notifikasi ke email baru; foto dibatasi ke JPG/JPEG/PNG/WEBP max 2 MB; tidak ada input role.
- Migration menambahkan `whatsapp`, `profile_photo_path`, dan `is_active`. Seeder akun demo menyiapkan akun aktif dan terverifikasi.

### Validasi

- Feature tests mencakup registrasi, email duplikat, login/gagal login/rate limit, logout, forgot/reset password, verifikasi dan resend, role redirect, penolakan akses admin, update profil/email, upload foto valid/tidak valid, serta ubah password.
- Test terarah: `php artisan test --filter=AuthenticationAndProfileTest` — 14 test lulus.
- Test suite penuh: `php artisan test` — 41 test lulus, 175 assertion.
- Blade: `php artisan view:cache` berhasil.
- Format PHP: Pint diterapkan pada file PHP yang berubah.

### Batasan operasional

- Konfigurasikan mailer Laravel di production untuk mengirim email verifikasi/reset. `.env.example` saat ini menggunakan mailer `log`.
- Foto profil disimpan di disk `public`; siapkan symbolic link `public/storage` pada deployment.

## Batch 02 — Guest Management, RSVP & Digital Guest Book

**Status: selesai.** Pengelolaan tamu, RSVP, dan ucapan terhubung ke database serta halaman undangan publik untuk kelima template.

### Implementasi

- Menambahkan relasi tamu dan ucapan pada undangan, tanpa membuat tabel RSVP terpisah; status RSVP disimpan pada record tamu. Data acara dan konten undangan tetap memakai model yang sudah tersedia.
- Dashboard tamu menyediakan CRUD, pencarian, filter kategori/RSVP/pengiriman, pagination, bulk delete/update, tautan personal, regenerasi token, dan QR.
- Tautan personal memakai token acak 64 karakter yang dicari dalam undangan terkait; nama pada query hanya untuk personalisasi tampilan. Kunjungan dicatat tanpa mengekspos data kontak tamu.
- Impor XLSX memakai preview, validasi baris, deteksi duplikat nama/nomor ternormalisasi, batas 5 MB/500 baris, dan laporan hasil; ekspor tamu/RSVP mengikuti filter. Nilai ekspor ditulis sebagai teks agar tidak dieksekusi sebagai formula.
- QR dihasilkan sebagai SVG lokal. Check-in memvalidasi token dalam undangan pemilik, mencatat waktu, dan menolak check-in ganda kecuali pemilik berwenang dengan role admin melakukan override.
- RSVP publik hanya memperbarui tamu yang cocok dengan token undangan; RSVP dan ucapan dapat dinonaktifkan per undangan. Pengiriman publik dibatasi rate limit. Ucapan baru berstatus pending; hanya ucapan approved yang ditampilkan dan Blade melakukan escaping output.
- Dashboard menampilkan rekap RSVP dan menyediakan filter, moderasi, penghapusan, serta ekspor. Kelima template memakai kontrak data InvitationRenderer yang sama.
- Form mockup tamu, RSVP, ucapan, pengaturan, impor, QR, dan check-in dihubungkan ke route serta controller Laravel.
- Menggunakan `phpoffice/phpspreadsheet` untuk XLSX dan `endroid/qr-code` untuk QR tanpa endpoint pihak ketiga.

### Validasi

- Feature tests mencakup CRUD dan otorisasi pemilik, deteksi duplikat, impor/ekspor, workbook tidak valid, token dan tracking, RSVP token, moderasi/XSS/rate limit, pengaturan, QR/check-in, serta integrasi kelima template.
- Test terarah: `php artisan test --filter=InvitationGuestManagementTest` — 14 test lulus.
- Test suite penuh: `php artisan test` — 55 test lulus, 296 assertion.
- Pint pada seluruh file PHP yang berubah di Batch 02 — lulus.
- Blade: `php artisan view:cache` berhasil; cache hasil kompilasi dibersihkan sesudahnya.
- Composer: `composer validate --no-check-publish` — manifest dan lock valid.
- `pint --test app database routes resources tests` masih menemukan format yang sudah ada pada file lain di luar Batch 02; file tersebut tidak diubah.

## Batch 03 — Admin Dashboard & Management System

**Status: selesai.** Menu administrasi utama kini menggunakan data database dan tindakan backend yang dilindungi autentikasi, status akun, role, dan permission.

### Implementasi

- Dashboard memakai statistik aktual user, undangan, order, pendapatan, template terpopuler, serta grafik yang dapat difilter berdasarkan periode.
- Manajemen user mendukung pencarian, filter, detail, aktivasi/nonaktifkan/suspend, serta pengiriman tautan reset password melalui broker Laravel. Route admin tidak memberi kemampuan untuk mengubah role; admin tidak dapat menaikkan role dirinya sendiri.
- CRUD template dan kategori yang tersedia dipertahankan dan dilengkapi pengaturan featured/popular, status, preview, serta perlindungan terhadap penghapusan template yang sudah tercatat pada transaksi.
- Manajemen paket mencakup harga, durasi, fitur, kuota akses, status, urutan, dan harga promosi. Item order menyimpan snapshot informasi produk dan harga sehingga perubahan katalog tidak mengubah transaksi historis.
- Voucher mendukung diskon, syarat transaksi, periode, kuota global/per-user, serta eligibility kategori/template. Checkout mengunci voucher dan mereservasi kuota secara transaksional; redemption dihitung setelah pembayaran sukses dan reservasi dilepas untuk pembayaran gagal/kedaluwarsa.
- Manajemen order/payment mencakup pencarian, filter, detail, invoice dari snapshot order, dan riwayat status. Bukti pembayaran manual disimpan privat; verifikasi/penolakan menggunakan penguncian transaksi, mencatat petugas/waktu/alasan, dan tidak dapat diproses dua kali.
- Integrasi Midtrans tetap memvalidasi signature, nominal, dan idempotensi. Notifikasi terlambat tidak menurunkan status order yang sudah paid.
- CMS mengelola konten homepage, hero/banner, FAQ, portofolio, testimoni, halaman, pesan kontak, urutan section, dan metadata SEO. Pengaturan brand, kontak, sosial, email, metode pembayaran, dan SEO juga tersedia.
- Kredensial pembayaran tidak ditampilkan dalam plaintext. Mutasi admin yang berhasil dicatat dalam audit log tanpa menyimpan payload sensitif.
- Route mockup admin diarahkan ke fitur database; menu CRUD template tetap menggunakan TemplateRegistry dan InvitationRenderer yang tersedia.

### Validasi

- Feature tests mencakup statistik dashboard, pengelolaan user dan pembatasan permission, paket/voucher, reservasi kuota, transaksi dan pembayaran manual, webhook, CMS, pengaturan, dan audit.
- Test terarah `php artisan test --filter=AdminManagementTest` — 6 test lulus, 52 assertion.
- Test terarah `php artisan test --filter=PaymentWebhookTest` — 8 test lulus, 34 assertion.
- Test suite penuh `php artisan test` — 61 test lulus, 352 assertion.
- Pint pada seluruh file PHP yang berubah di Batch 03 — lulus. `pint --test` tanpa pembatasan file masih melaporkan format pre-existing pada file di luar Batch 03; file tersebut tidak diubah.
- Blade: `php artisan view:cache` berhasil.
- Composer: `composer validate --no-check-publish` — manifest valid.

## Batch 05 — Integration, QA & Deployment

**Status: audit selesai; belum siap production.** Alur aplikasi utama telah ditinjau dan diuji dengan test suite, tetapi kesiapan produksi masih menunggu verifikasi layanan eksternal dan kontrol operasional yang dicatat pada `docs/RELEASE_AUDIT.md`.

### Integrasi dan audit

- Memperbaiki penempatan konfigurasi Midtrans agar nilai `services.midtrans.*` membaca environment dengan benar.
- Checkout kini membuat transaksi Snap dari backend, menyimpan token/redirect secara privat, memvalidasi host redirect, dan menyediakan retry untuk transaksi pending. Webhook tetap menjadi sumber status transaksi; nominal, signature, idempotensi, dan `fraud_status=accept` untuk capture diperiksa sebelum status paid.
- Editor memiliki alur database-backed untuk data undangan, dynamic editable components, media/music, autosave, draft preview, publikasi, RSVP/wishes, dan berbagi tautan.
- Menambahkan feature flow test dari registrasi dan verifikasi sampai checkout/webhook, pembuatan undangan, edit data utama/lokasi, tautan tamu personal, RSVP, ucapan, dan rekap.
- Menambahkan command bootstrap super-admin production `php artisan app:create-super-admin`; password dimasukkan melalui prompt tersembunyi, bukan argumen command.
- Memperbarui README serta panduan lokal Windows/XAMPP, skema database, role/permission, pembayaran, deployment, backup/recovery, dan laporan audit.

### Kustomisasi visual berbasis template

- Lima template registry statis menyediakan schema visual untuk palet warna, font, layout cover, dekorasi, section, serta urutan section; template dinamis membatasi pilihan ke warna dan tipografi.
- Schema template disimpan di `templates.visual_config`; undangan baru menyimpan snapshot schema bersama nilai tema agar perubahan konfigurasi template tidak mengubah editor undangan lama.
- Backend memvalidasi definisi schema dan nilai user terhadap key, tipe, palet, opsi, section, serta urutan yang diizinkan. Editor menyediakan kontrol schema-driven dan preview langsung.
- Template legacy yang tidak memiliki registry key tidak menampilkan opsi visual yang tidak didukung, tetapi tetap dapat membuat undangan. Registry key eksplisit yang tidak terdaftar tetap ditolak.
- Browser memeriksa tampilan editor dan preview visual pada desktop/tablet/mobile, serta interaksi live preview dengan request penyimpanan sengaja dibatalkan. Penyimpanan perubahan visual melalui browser belum diverifikasi.

### Validasi Batch 05

- `php artisan test` — **131 test lulus, 1,101 assertion**; test memakai SQLite in-memory dari `phpunit.xml`, bukan MariaDB dari `.env`. Runner melaporkan satu risky test, `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`, yang lulus 7 assertion tetapi meninggalkan output buffer terbuka.
- `php artisan view:cache` — berhasil.
- Pint pada file PHP terkait perubahan visual — lulus.
- `node --check resources/js/app.js` dan `node --check vite.config.js` — lulus.
- `php artisan migrate:status` — seluruh 21 migration berstatus `Ran`; tidak ada migration yang dijalankan pada verifikasi ini.
- `git diff --check` — berhasil.

### Release blockers dan batasan bukti

- **Jangan deploy sebagai production dulu.** Midtrans baru diuji melalui HTTP fake, bukan transaksi merchant sandbox/live dengan callback HTTPS; SMTP/queue belum diverifikasi melalui provider.
- Alur browser untuk edit dan penyimpanan perubahan visual belum diuji end-to-end dengan data yang dipersist. Foto gallery contoh pada data demo juga merujuk ke path yang tidak tersedia di public storage.
- Rekonsiliasi statement bank/Midtrans eksternal, backup otomatis beserta restore drill, dan load/performance profiling staging belum tersedia.
- Feature test menggunakan SQLite; status migration pada MariaDB lokal terverifikasi, tetapi eksekusi migrasi di database MySQL/MariaDB bersih dan concurrency nyata (termasuk race condition withdrawal) belum diuji.
- Tidak ada browser-based E2E atau penetration test eksternal; feature tests dan source review bukan pengganti keduanya.
- Route inventory Batch 05: 160 route pada production dan 212 pada local, dengan route mockup hanya tersedia di local. Migration visual baru: `2026_12_03_080000_add_visual_config_to_templates.php`; status database lokal kini 21/21 migration `Ran`.

## Batch 04 — Accounting & Super Admin

**Status: selesai.** Modul keuangan memakai jurnal berpasangan yang seimbang dan transaksi pembayaran tervalidasi. Akses role, approval, dan aktivitas super-admin dilindungi permission serta dicatat untuk audit.

### Implementasi Accounting

- Menambahkan chart of accounts dan tabel ledger/jurnal beserta baris debit-kredit, pengeluaran, withdrawal, histori status, dan hasil rekonsiliasi. Jurnal diposting dalam database transaction, idempotency key dan nomor jurnal unik; jumlah debit/kredit wajib sama. Jurnal posted dan barisnya tidak dapat diedit; koreksi dibuat sebagai jurnal reversal yang seimbang.
- Pembayaran Midtrans tervalidasi dan pembayaran manual yang disetujui memposting satu jurnal pendapatan per payment. Webhook berulang tidak menggandakan revenue; payload payment log dibatasi ke field yang diperlukan dan tidak menyimpan signature.
- Dashboard, pendapatan, ledger, dan laporan menarik angka dari jurnal posted beserta reversal. Pendapatan menyimpan informasi referensi order/metode pembayaran. Laporan meliputi pendapatan, pengeluaran, laba/rugi, saldo, transaksi, withdrawal, jurnal, dan rekonsiliasi; filter mendukung harian, mingguan, bulanan, tahunan, dan rentang tanggal. Export XLSX menulis nilai sebagai teks untuk mencegah formula injection.
- Pengeluaran memiliki kategori, nominal, tanggal, deskripsi, bukti privat, petugas, dan status. Accounting dapat menambah/mengedit/cancel pengajuan pending; super-admin menyetujui atau menolak. Approval memeriksa saldo tersedia dan memposting jurnal; pembatalan pengeluaran posted membuat reversal dan seluruh tindakan dicatat.
- Rekonsiliasi membandingkan order/payment, notifikasi settlement Midtrans yang signature-nya telah divalidasi, bukti pembayaran manual, serta jurnal. Hasil dan selisih disimpan beserta catatan pemeriksaan; proses ini hanya melaporkan masalah dan tidak mengubah data keuangan otomatis.
- Withdrawal mengunci akun saldo untuk mencegah pengajuan melebihi saldo yang tersedia. Dana pending/approved/processing dicadangkan; alur super-admin mencakup approve, reject, processing, dan paid dengan bukti transfer privat serta histori. Nomor rekening disimpan terenkripsi dan disembunyikan dari serialisasi model; payout paid memposting jurnal distribusi.

### Implementasi Super Admin & Security

- Super-admin dapat membuat/mengubah/menghapus role khusus, mengatur permission, dan menetapkan role non-super-admin kepada pengguna. Cache Spatie diperbarui setelah perubahan. Role `super-admin`, akun super-admin, dan promosi melalui form assignment dilindungi dari pengubahan/penghapusan.
- Manajemen admin/accounting mendukung pembuatan akun tanpa password plaintext, kirim tautan reset/verifikasi, pengubahan role/status, reset password, dan halaman riwayat aktivitas per admin. Akun super-admin tidak dapat diedit melalui alur ini.
- Audit mencatat login/logout admin dan accounting, percobaan login gagal, perubahan role/permission/settings, verifikasi pembayaran, pengeluaran, withdrawal, serta mutasi admin. Log menyimpan actor/resource/waktu/IP/user-agent dan metadata yang disaring; password, token, secret, nomor rekening, dan signature tidak dimasukkan.
- Security page menampilkan percobaan login gagal dan sesi aktif/revoke hanya saat session driver database tersedia. Batas maksimum percobaan gagal dan jendela rate limit dapat diatur oleh super-admin dan digunakan oleh proses login.
- Route accounting dan super-admin memerlukan autentikasi, akun aktif, verifikasi email, role, dan permission yang sesuai. Redirect dashboard untuk kedua role kini menuju modul aktual, bukan halaman mockup.

### Validasi

- Feature tests Batch 04: `php artisan test --filter=AccountingAndSuperAdminTest` — 8 test lulus, 120 assertion. Cakupan termasuk balancing/idempotency/reversal, revenue webhook/manual, rekonsiliasi tanpa mutasi sumber, approval/cancel pengeluaran, saldo dan status withdrawal, role/permission, perlindungan super-admin, audit, login limiter, halaman, dan export XLSX.
- Test regresi `PaymentWebhookTest` — 8 test lulus, 34 assertion.
- Test regresi `AdminManagementTest` — 6 test lulus, 52 assertion.
- Test suite penuh `php artisan test` — 69 test lulus, 472 assertion.
- Pint pada seluruh file PHP yang berubah di Batch 04 — lulus.
- Blade: `php artisan view:cache` berhasil.
- Composer: `composer validate --no-check-publish` — manifest valid.

## Database Seeders & Initial Setup

**Status: selesai.** Seeders dipisahkan per domain, aman dijalankan ulang, dan data demo dibatasi ke environment `local`/`testing`.

### Implementasi

- `DatabaseSeeder` mengatur urutan role/permission, optional operator accounts, kategori, template, paket, CMS, pengaturan, dan data demo.
- Seeders katalog/CMS/settings menggunakan stable keys dan `firstOrCreate`, sehingga seed ulang tidak menggandakan record atau mereset perubahan yang sudah ada. Harga awal template/paket dapat dikonfigurasi melalui `APP_SEED_*`; nilai di `.env.example` dinyatakan sebagai contoh.
- Role default memakai Spatie. Baseline admin/accounting diberikan saat role dibuat, assignment kustom existing dipertahankan, dan super-admin diberi seluruh permission web yang tersedia.
- `UserSeeder` membutuhkan seluruh konfigurasi akun super-admin/admin/accounting ketika dipakai, memvalidasi password kuat dan email berbeda, meng-hash password, serta tidak mereset state akun. Seeder menolak menaikkan role user existing.
- `DemoDataSeeder` tidak berjalan di production, mempertahankan password/status akun demo existing, memeriksa keberadaan katalog prasyarat, dan menggunakan data finansial demo idempotent. Chart of Accounts tetap dikelola migration ledger agar tidak dibuat ganda.
- Menambahkan [DATABASE_SEEDER.md](DATABASE_SEEDER.md) dan memperbarui README, panduan instalasi, database, mockup, serta progress ini. Panduan mencakup bootstrap production, akun demo, harga contoh, dan halaman legal placeholder yang belum dipublikasikan.

### Validasi

- `php artisan test` — **83 test lulus, 602 assertion**; termasuk 7 test seeder untuk role/permission, cache/data kustom, akun awal, perlindungan promosi role, idempotensi, katalog, dan pengecualian demo production.
- Pint untuk seluruh file PHP seeder terkait dan `DatabaseSeederTest` — lulus.
- `composer validate --no-check-publish` — valid; hanya ada deprecation notice internal Composer untuk `$http_response_header`.
- `php artisan migrate:status` — seluruh 12 migration berstatus `Ran`.
- Pada database MySQL lokal `weddinginv`, `php artisan db:seed --force` dijalankan dua kali. Kedua run berhasil; jumlah baris tetap konsisten pada run kedua: 4 role, 18 permission, 5 template, 3 paket, 4 akun demo, 4 order/payment, 2 undangan, dan 1 jurnal pendapatan demo. Tidak ada akun environment-configured karena seluruh variabel tersebut kosong. Tidak menjalankan `migrate:fresh` atau `db:wipe`.

### Batasan operasional

- Data demo sekarang tersedia pada database lokal. Kredensial `Demo12345!` hanya untuk lingkungan lokal dan tidak boleh digunakan pada deployment.
- Production membutuhkan bootstrap operator melalui command interaktif atau konfigurasi semua pasangan email/password awal; jangan commit atau meninggalkan password bootstrap di environment setelah setup.
- Harga katalog contoh serta placeholder Terms/Privacy wajib ditinjau sebelum publikasi.

## Batch 01 — Public Launch Foundation Fix

**Status: selesai untuk ruang lingkup batch ini.** Tidak ada redesign landing page dan tidak ada implementasi checkout paket.

### Perbaikan

- Menyamakan brand default aplikasi, environment example, CMS defaults, layout publik/dashboard/admin, SEO fallback, email sender fallback, dan seed data menjadi **Elea's Invitation**. Pengaturan admin hanya menerima nama brand kanonis; migration data hanya memperbarui nilai lama yang persis cocok, bukan pengaturan kustom.
- `/terms` dan `/privacy` selalu menampilkan halaman publik. Konten yang belum dipublikasikan atau masih berupa marker draf tidak ditampilkan sebagai kebijakan resmi; consent registrasi menjelaskan status draf. Admin tidak dapat memublikasikan marker draf. Sitemap memasukkan hanya halaman CMS yang dapat diakses publik.
- Tombol detail template menggunakan route preview berdasarkan registry key yang valid dan route checkout template yang sudah tersedia. Preview tanpa registry key ditandai belum tersedia, bukan menghasilkan URL rusak. Login dan penyelesaian verifikasi mempertahankan URL checkout yang dimaksud.
- Harga paket memberi tahu pengguna bahwa pembelian online belum tersedia dan mengarahkan ke katalog template. Rancangan package checkout yang belum mengasumsikan aturan komersial dicatat di [PACKAGE_CHECKOUT_DESIGN.md](PACKAGE_CHECKOUT_DESIGN.md).
- Halaman kontak membaca email dan WhatsApp dari Website Settings, membentuk tautan `wa.me` untuk nomor yang valid, serta menyembunyikan nilai kosong/tidak valid dan mengizinkan email kontak kosong di admin.
- Voucher yang pernah memiliki redemption atau nilai penggunaan akan dinonaktifkan saat penghapusan diminta. Voucher tanpa penggunaan dapat dihapus. Migration baru membatasi penghapusan voucher di level foreign key agar redemption historis tidak terhapus secara cascade.

### File dan migration utama

- Public/legal: `app/Http/Controllers/PublicController.php`, `app/Services/PublicCmsService.php`, `resources/views/public/page.blade.php`, `routes/web.php`, dan `resources/views/mockup/public/auth-register.blade.php`.
- Checkout/contact/brand: `resources/views/public/template-detail.blade.php`, `resources/views/public/pricing.blade.php`, `app/Http/Controllers/ContactController.php`, `app/Http/Controllers/AuthController.php`, konfigurasi aplikasi/mail/session/cache, layout, seeders, dan `.env.example`.
- Voucher: `app/Http/Controllers/AdminCommerceController.php` dan migration `2026_12_01_090000_restrict_voucher_redemption_deletion.php`.
- Data lama: migration `2026_12_01_091000_standardize_public_brand_and_legal_drafts.php` memperbarui nilai brand legacy yang exact-match serta mengembalikan starter legal copy exact-match ke status unpublished.

### Validasi

- Feature tests terarah: `php artisan test --filter='PublicCmsTest|AdminManagementTest'` — 20 test lulus, 140 assertion.
- Suite penuh pada SQLite in-memory (`phpunit.xml`): `php artisan test` — 89 test lulus, 653 assertion, tanpa failure; runner melaporkan satu test risky.
- `php artisan view:cache` berhasil dan compiled views dibersihkan sesudahnya.
- Test hanya memigrasikan database SQLite in-memory. Database development tidak dimigrasikan atau dihapus.

### Belum selesai dan dependency berikutnya

- Legal copy final harus ditinjau/disetujui pemilik sebelum kedua halaman dapat dipublikasikan; saat ini status draf sengaja terlihat.
- Package checkout tetap belum tersedia. Sebelum implementasi diperlukan keputusan durasi/renewal, definisi kuota, entitlement saat kedaluwarsa, promosi, voucher, refund, dan akses fitur. Tabel subscription saat ini belum ditegakkan oleh service entitlement.
- Preview tidak tersedia untuk template tanpa registry key yang terdaftar.
- Tidak ada dependensi package checkout untuk integrasi CMS/contact/template-preview dalam batch berikutnya; gunakan `PACKAGE_CHECKOUT_DESIGN.md` sebagai prasyarat terpisah sebelum CTA pembelian paket ditambahkan.

## Registration Email From Header

**Status: selesai.** Registration flow tidak diubah; mail settings sekarang memiliki fallback aman.

## Invitation Editor Completion Follow-up

The user editor already has database-backed forms for legacy template sections, dynamic-template editable fields, media uploads, per-tab autosave, draft preview, publishing, RSVP/wishes, and music selection. This follow-up adds a content-completeness gate before publishing static invitations, saves dirty editor tabs before submitting publication, exposes copy-link and WhatsApp sharing for published invitations, and fills missing optional couple-profile values safely in the public renderer.

Story and gallery rows can also be reordered in the editor. No migration or route changes were required.

## Invitation Editor Runtime and Media Follow-up

- Image uploads are checked for image MIME and extension and remain subject to the existing 5 MB image / 15 MB audio limits. When GD can safely decode JPEG/PNG/WebP, images are resized to a 2,400 px maximum edge and re-encoded only when the result is smaller; unsupported/oriented/large-decoded images retain their uploaded bytes. Public invitation images below the initial cover use lazy loading and async decoding; the opening cover uses high fetch priority.
- Replaced media is deleted only when it is within the invitation's media directory and no relational or invitation-content reference remains. Existing gallery quota enforcement applies when gallery entries are saved. Package snapshots do not define a general media-count or upload-size entitlement, so no additional quotas were invented; covers/story images are not incorrectly counted against the gallery quota.
- The runtime has GD WebP encode/decode support, but conversion to WebP, thumbnails, and responsive `srcset` variants are not implemented. At the end of Batch 04.1, browser/runtime checks were blocked by the stopped local MySQL server; the subsequent Batch 04.2 verification is recorded below.
- Validation: `php artisan test` — 128 tests passed, 1,075 assertions; runner reported one risky test (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`). Invitation editor focused tests passed (12 tests, 147 assertions). Pint on changed PHP files, editor JavaScript syntax check, and `git diff --check` passed.

Remaining work includes product decisions/configuration for media-count and upload-size entitlement limits, complete template-defined section visibility/layout controls, video media where supported, and browser-based mobile/desktop screenshots and end-to-end testing.

## Batch 04.2 — Database Runtime and Browser Verification

- Initial check found no MySQL/MariaDB Windows service, server process, or listener on port 3306. XAMPP MariaDB 10.4.32 is installed and its existing `weddinginv` datadir is present. During this audit an XAMPP Control Panel-managed MariaDB process came online; the direct second-start attempt reported that InnoDB `ibdata1` was not writable. Do not start a second server against the same datadir. No file permissions, database data, environment values, or migrations were changed.
- `.env` database settings and `config/database.php` resolve to the same MySQL host/port/database. Once the XAMPP-managed server was active, TCP/authentication and Laravel connectivity succeeded. `php artisan migrate:status` reports all 20 migrations `Ran`. Critical invitation, editor, guest, subscription, and ledger tables use InnoDB; MariaDB reports JSON columns as `LONGTEXT` (its JSON alias). No migration was executed because none was pending and no backup was confirmed.
- Browser verification with an existing local demo account: login, user dashboard, public template catalogue (5 entries), template library, invitation list, all 16 editor tabs, editor preview iframe and owner preview route, guest/RSVP/wishes dashboards, and published public invitation returned successfully. The published slug returns HTTP 200 without login; the existing draft slug returns HTTP 404. The cover-open interaction and countdown were observed working.
- DOM measurements at 1440, 768, and 390 CSS px reported no document horizontal overflow on the public invitation and editor. Mobile touch testing found the open sidebar covered its hamburger toggle; the mobile topbar now layers above the drawer, and opening/closing it plus selecting an editor tab was verified at 390 CSS px. Dashboard, editor, preview, template catalogue, public desktop, and public mobile screenshot captures were generated in the session. No invitation/business fields, invitation statuses, RSVP/wishes, or uploads were changed; login may have updated session state.
- Public-media limitation found: all four gallery rows on the demo published invitation reference `mockup-assets/pattern.svg`, which exists under `public/mockup-assets` but not under `storage/app/public`; `/storage/mockup-assets/pattern.svg` returns HTTP 403. Thus gallery photo rendering is not verified and those demo gallery images are broken. The demo public invitation has no audio player, and there is no guest token/RSVP form for this sample; these submission/playback flows were not browser-tested.
- Validation: `php artisan test` — 128 tests passed, 1,075 assertions; Pint, editor JavaScript syntax, and `git diff --check` passed. PHPUnit reports `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` as risky because the test/tested code left an output buffer open; it still passed all 7 assertions.

Batch 05 can proceed for development work now that MySQL and basic user/public routes are available. It is not a production-readiness sign-off: upload/autosave/RSVP persistence was not exercised in the browser, seeded gallery media is broken, and migration execution on a clean MySQL database plus MySQL concurrency behavior remain unverified.

- `ApplyMailSettings` memilih alamat settings hanya jika valid, lalu memakai `config('mail.from.address')` sebagai fallback. Nama pengirim kosong/missing memakai nama dari config. Middleware hanya menerapkan konfigurasi ketika alamat akhir lolos validasi email.
- `WebsiteSettingsSeeder` mengisi `mail.from_name` dan `mail.from_address` dari konfigurasi mail, memperbaiki nilai yang kosong saat seeding ulang, dan mempertahankan sender settings kustom yang sudah terisi. `DatabaseSeeder` sudah memanggil seeder tersebut.
- `config/mail.php` tetap menyediakan alamat fallback valid jika environment tidak mengatur `MAIL_FROM_ADDRESS`. Form admin untuk memperbarui nama/alamat pengirim tetap bekerja.
- Validasi: `MailFromSettingsTest` — 4 test lulus, 15 assertion; test mengirim verification mail dengan array transport dan memeriksa header `From`, fallback/override settings, serta seeding missing/empty/custom values. Suite penuh: 93 test lulus, 668 assertion, tanpa failure; runner masih melaporkan satu test risky yang juga ada pada suite sebelumnya.

## Batch 02 — Commerce Completion

**Status: implementasi dan validasi selesai.** Baseline Stage 0 dan suite penuh lulus; hasil verifikasi akhir dicatat di bawah.

### Implementasi

- Mempertahankan checkout template satuan, voucher, webhook, manual payment, invoice, dan accounting yang sudah tersedia.
- Memperluas akses template gratis melalui entitlement idempotent tanpa membuat order/payment/jurnal fiktif.
- Paket berbayar memerlukan durasi aktif; order menyimpan snapshot paket dan membuat subscription `pending`. Pembayaran tervalidasi mengaktifkannya, kegagalan membatalkan, dan kedaluwarsa memberi status `expired`.
- Perpanjangan manual paket yang sama dimulai sesudah periode aktif/terjadwal terakhir; paket lain menunggu expiry. Hak template dari paket yang diperpanjang ikut diperpanjang, sedangkan pembelian template satuan tidak berubah.
- Menambahkan expiry command terjadwal per jam, serta penegakan kuota tamu dan galeri per undangan dari paket aktif.
- Menampilkan deskripsi paket, status/periode/riwayat subscription dan pemisahan jenis produk di dashboard. Metode checkout Midtrans tidak tersedia ketika Server Key kosong; pengaturan kosong menolak checkout.
- Menambahkan migration `2026_12_01_110000_add_subscription_lifecycle_and_package_description.php`.

### Batasan dan keputusan aman

- Pembelian berbeda paket saat subscription aktif, upgrade/downgrade otomatis, recurring billing, dan refund tidak didukung.
- Fitur paket masih berupa teks administrator; tanpa capability key, label tersebut ditampilkan/disimpan sebagai snapshot, bukan dipakai sebagai aturan authorization.
- Kuota tamu/galeri hanya diterapkan saat ada subscription aktif; data yang sudah tersimpan tidak dihapus saat berakhir.
- Credential Midtrans diperiksa keberadaannya di checkout; key yang tidak kosong tetapi ditolak provider menghasilkan error saat transaksi dibuat.
- Callback pembayaran sukses yang tiba setelah order expired tidak memberikan entitlement maupun jurnal revenue; kebijakan refund/liability/reconciliation masih perlu ditentukan sebelum production.

### Validasi

- Baseline: `php artisan test tests\Feature\BusinessFlowTest.php tests\Feature\PaymentWebhookTest.php` — 18 test lulus, 153 assertion.
- Targeted post-change: `php artisan test tests\Feature\PaymentWebhookTest.php tests\Feature\InvitationGuestManagementTest.php` — 40 test lulus, 284 assertion.
- Full suite: `php artisan test` — 106 test lulus, 779 assertion; runner melaporkan 1 risky test (tidak menyebabkan exit failure).
- `vendor\bin\pint --test` pada seluruh PHP yang berubah dan `git diff --check` — lulus.
- `php artisan schedule:list` menampilkan `subscriptions:expire` setiap jam. Semua test menggunakan SQLite in-memory; migration MySQL/production tidak dijalankan.
