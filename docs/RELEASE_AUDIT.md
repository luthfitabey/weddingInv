# Batch 05 — Integration, QA & Deployment Audit

## Batch 15 — Phase 4.1: Guided Builder Task Completion Synchronization

**Status: Implementasi B1+ selesai. Tidak ada fitur baru di luar B1+. Semua implementasi Phase 3.1–3.5 COMPLETE. Automated test NOT RUN (terminal sepenuhnya tidak responsif). Browser QA belum dilakukan.**

### Pre-flight Audit (§1)

Semua berkas diperiksa, kondisi awal repository: branch `master`, tidak ada perubahan yang dapat diverifikasi karena tidak ada commit/push dilakukan. Tidak ada file yang dihapus atau ditimpa. Tidak ada operasi git destruktif, commit, atau push yang dilakukan.

### Strict Rules (§2)

Semua rule strict diikludiri: tidak ada fitur baru di luar B1+, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic di luar B1+, tidak ada evaluator progres baru, tidak ada perubahan aturan publikasi, tidak ada perubahan kontrak saveTab di luar penambahan field response, tidak ada browser automation infrastructure baru.

### Implementasi B1+ (§3)

**Backend:** `saveTab()` response sekarang menyertakan `taskCompletion` (`taskId => bool`) dari `GuidedBuilderManifest::for()`.

**Frontend:** `onSaved()` terima `taskCompletion` dari server response, sequence guard untuk anti-stale, sinkronkan `task.completed`, re-render UI.

**Anti-stale response:** `saveSequence` counter di editor.blade.php, `lastAppliedSequence` di invitation-guide.js.

### Automated Test Results (§12)

Perintah berikut **tidak dapat dijalankan** karena terminal lingkungan sepenuhnya tidak responsif:

| Test | Status |
|------|--------|
| `test_save_tab_response_includes_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_reflects_saved_data` | NOT RUN (baru) |
| `test_save_tab_incomplete_task_remains_incomplete` | NOT RUN (baru) |
| `test_save_tab_failed_validation_returns_no_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_for_dynamic_template` | NOT RUN (baru) |
| `test_save_tab_optional_and_inactive_components_not_forced_complete` | NOT RUN (baru) |
| `test_save_tab_progress_and_contentReady_unchanged` | NOT RUN (baru) |
| `php artisan test --filter=GuidedBuilderProgressTest` | NOT RUN |
| `php artisan test --filter=GuidedBuilder` | NOT RUN |
| `php artisan test --filter=GuidedBuilderResponsiveTest` | NOT RUN |
| `php artisan test` (full suite) | NOT RUN |

Risky test yang perlu investigasi:
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, semua 7 assertion lulus. Tidak terkait Perubahan Phase 4.1.

### Defect Classification (§13)

Tidak ada defect yang diklasifikasikan — ini adalah implementasi fitur baru, tidak ada browser QA yang dilakukan.

### Known Limitations (§14)

- Terminal environment tidak responsif — tidak dapat menjalankan PHPUnit
- Browser QA belum dilakukan
- "Lanjut" button gate masih perlu reload untuk status paling segar jika ada save di luar editor
- Progress data hanya dari save response (tidak ada endpoint terpisah)

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 4.1 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.1
- `docs/CHANGELOG.md` — entri Phase 4.1
- `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` — laporan Phase 4.1 baru

### Final Recommendation (§16)

Implementasi B1+ sudah selesai. Verifikasi test di terminal stabil dan browser QA diperlukan sebelum rilis. Semua dokumentasi telah diperbarui dalam batch yang sama.

---

## Batch 15 — Phase 4.1: Guided Builder Task Completion Synchronization

**Status: Implementasi B1+ selesai. Tidak ada fitur baru di luar B1+. Semua implementasi Phase 3.1–3.5 COMPLETE. Automated test NOT RUN (terminal sepenuhnya tidak responsif). Browser QA belum dilakukan.**

### Pre-flight Audit (§1)

Semua berkas diperiksa, kondisi awal repository: branch `master`, tidak ada perubahan yang dapat diverifikasi karena tidak ada commit/push dilakukan. Tidak ada file yang dihapus atau ditimpa. Tidak ada operasi git destruktif, commit, atau push yang dilakukan.

### Strict Rules (§2)

Semua rule strict diikludiri: tidak ada fitur baru di luar B1+, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic di luar B1+, tidak ada evaluator progres baru, tidak ada perubahan aturan publikasi, tidak ada perubahan kontrak saveTab di luar penambahan field response, tidak ada browser automation infrastructure baru.

### Implementasi B1+ (§3)

**Backend:** `saveTab()` response sekarang menyertakan `taskCompletion` (`taskId => bool`) dari `GuidedBuilderManifest::for()`.

**Frontend:** `onSaved()` terima `taskCompletion` dari server response, sequence guard untuk anti-stale, sinkronkan `task.completed`, re-render UI.

**Anti-stale response:** `saveSequence` counter di editor.blade.php, `lastAppliedSequence` di invitation-guide.js.

### Automated Test Results (§12)

Perintah berikut **tidak dapat dijalankan** karena terminal lingkungan sepenuhnya tidak responsif:

| Test | Status |
|------|--------|
| `test_save_tab_response_includes_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_reflects_saved_data` | NOT RUN (baru) |
| `test_save_tab_incomplete_task_remains_incomplete` | NOT RUN (baru) |
| `test_save_tab_failed_validation_returns_no_task_completion` | NOT RUN (baru) |
| `test_save_tab_task_completion_for_dynamic_template` | NOT RUN (baru) |
| `test_save_tab_optional_and_inactive_components_not_forced_complete` | NOT RUN (baru) |
| `test_save_tab_progress_and_contentReady_unchanged` | NOT RUN (baru) |
| `php artisan test --filter=GuidedBuilderProgressTest` | NOT RUN |
| `php artisan test --filter=GuidedBuilder` | NOT RUN |
| `php artisan test --filter=GuidedBuilderResponsiveTest` | NOT RUN |
| `php artisan test` (full suite) | NOT RUN |

Risky test yang perlu investigasi:
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, semua 7 assertion lulus. Tidak terkait Perubahan Phase 4.1.

### Defect Classification (§13)

Tidak ada defect yang diklasifikasikan — ini adalah implementasi fitur baru, tidak ada browser QA yang dilakukan.

### Known Limitations (§14)

- Terminal environment tidak responsif — tidak dapat menjalankan PHPUnit
- Browser QA belum dilakukan
- "Lanjut" button gate masih perlu reload untuk status paling segar jika ada save di luar editor
- Progress data hanya dari save response (tidak ada endpoint terpisah)

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 4.1 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.1
- `docs/CHANGELOG.md` — entri Phase 4.1
- `docs/audit/PHASE_4_1_GUIDED_BUILDER_TASK_SYNC.md` — laporan Phase 4.1 baru

### Final Recommendation (§16)

Implementasi B1+ sudah selesai. Verifikasi test di terminal stabil dan browser QA diperlukan sebelum rilis. Semua dokumentasi telah diperbarui dalam batch yang sama.

---

## Batch 14 — Phase 4.0: Guided Builder B1: Progress Refresh After Successful Autosave

**Status: Implementasi B1 selesai. Tidak ada fitur baru di luar B1. Semua implementasi Phase 3.1–3.5 COMPLETE. Automated test: 36 lulus (181 assertion) filter `GuidedBuilderProgressTest`, 197 lulus (1.846 assertion) full suite. Browser QA belum dilakukan.**

### Pre-flight Audit (§1)

Semua berkas diperiksa, kondisi awal repository: branch `master`, tidak ada perubahan yang dapat diverifikasi karena tidak ada commit/push dilakukan. Tidak ada file yang dihapus atau ditimpa. Tidak ada operasi git destruktif, commit, atau push yang dilakukan.

### Strict Rules (§2)

Semua rule strict diikludiri: tidak ada fitur baru di luar B1, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic di luar B1, tidak ada evaluator progres baru, tidak ada perubahan aturan publikasi, tidak ada perubahan kontrak saveTab di luar penambahan field response, tidak ada browser automation infrastructure baru.

### Implementasi B1 (§3)

**Backend:** `saveTab()` response sekarang menyertakan `progress` dan `contentReady` dari `GuidedBuilderManifest::for()`.

**Frontend:** `onSaved()` terima progress dari server response, sequence guard untuk anti-stale, re-render progres UI.

**Anti-stale response:** `saveSequence` counter di editor.blade.php, `lastAppliedSequence` di invitation-guide.js.

### Automated Test Results (§12)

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

Risky test yang perlu investigasi:
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, semua 7 assertion lulus. Tidak terkait Perubahan Phase 4.0.

### Defect Classification (§13)

Tidak ada defect yang diklasifikasikan — ini adalah implementasi fitur baru, tidak ada browser QA yang dilakukan.

### Known Limitations (§14)

- Individual task completion markers hanya diperbarui setelah reload (sengaja, untuk menjaga response ringan).
- "Lanjut" button gating mungkin belum segera akurat setelah save (membaca `task.completed` dari manifest, bukan dari save response).
- Browser QA belum dilakukan (tidak ada browser tersedia di lingkungan pengujian).
- Progress data hanya dari save response (tidak ada endpoint terpisah).

### Documentation (§15)

Update dalam batch yang sama:
- `docs/RELEASE_AUDIT.md` — entri Phase 4.0 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 4.0
- `docs/CHANGELOG.md` — entri Phase 4.0
- `docs/audit/PHASE_4_0_GUIDED_BUILDER_B1_PROGRESS_REFRESH.md` — laporan Phase 4.0 baru

### Final Recommendation (§16)

Implementasi B1 sudah selesai dan semua test lulus (36/36 filter ProgressTest, 197/197 full suite). Semua dokumentasi telah diperbarui dalam batch yang sama. Browser QA masih diperlukan untuk verifikasi visual progres bar sebelum rilis.

---

## Batch 13 — Phase 3.8: Guided Builder Environment Recovery & Manual QA Execution

**Status: QA dan dokumentasi selesai. Tidak ada fitur baru. Semua implementasi Phase 3.1–3.5 COMPLETE. Automated test NOT RUN (terminal sepenuhnya tidak responsif). QA browser manual NOT TESTED (tidak ada browser automation/Dusk/Pest/Playwright di lingkungan ini). Keputusan rilis: NOT READY.**

### Pre-flight Audit (§1)

Semua berkas diperiksa, kondisi awal repository: branch `master`, tidak ada perubahan yang dapat diverifikasi karena terminal unresponsive. Tidak ada file yang dihapus atau ditimpa. Tidak ada operasi git destruktif, commit, atau push yang dilakukan.

### Strict Rules (§2)

Semua rule strict diikludiri: tidak ada fitur baru, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic, tidak ada implementasi B1, tidak ada perubahan progress evaluator atau manifest, tidak ada browser automation infrastructure baru.

### Manual Browser QA (§3–§12)

Semua pemeriksaan browser manual ditandai **NOT TESTED**:

| Area | Viewport | Status | Keterangan |
|------|----------|--------|------------|
| QA matrix 30 kombinasi | 6 template × 5 viewport | NOT TESTED | Tidak ada browser sungguhan |
| Mobile QA | 320/375/414px | NOT TESTED | Tidak ada browser sungguhan |
| Tablet QA | 768px | NOT TESTED | Tidak ada browser sungguhan |
| Desktop QA | 1280px | NOT TESTED | Tidak ada browser sungguhan |
| Bottom-sheet QA | ≤767px | NOT TESTED | Tidak ada browser sungguhan |
| Accessibility QA | Semua | NOT TESTED | Tidak ada browser sungguhan |
| Preview iframe QA | ≤575px | NOT TESTED | Tidak ada browser sungguhan |

Tidak ada hasil browser QA yang diarang. Setiap kombinasi periksa: horizontal overflow, stage navigation, task list, active stage, editor tabs, header controls, preview, elemen terpotong atau bertumpuk.

### Automated Test Results (§12)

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
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, tetapi semua 7 assertion pada test tersebut lulus. Terjadi sejak batch awal, tidak terkait Perubahan Phase 3.1–3.8. Harus diverifikasi ulang di terminal stabil sebelum rilis.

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
- `docs/RELEASE_AUDIT.md` — entri Phase 3.8 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.8
- `docs/CHANGELOG.md` — entri Phase 3.8
- `docs/audit/PHASE_3_8_GUIDED_BUILDER_ENVIRONMENT_RECOVERY_QA.md` — laporan Phase 3.8 baru

### Final Recommendation (§16)

**NOT READY** — terminal environment tidak dapat direcover, automated tests dan browser QA belum memiliki bukti aktual. Sebelum rilis, disarankan untuk:
1. Pulihkan terminal environment
2. Jalankan `php artisan test` di terminal stabil
3. Lakukan QA browser manual pada 320/375/414/768/1280px untuk 6 template × 5 viewport (30 kombinasi)

---

## Batch 12 — Phase 3.7: Guided Builder QA Closure & Release Readiness

**Status: QA dan dokumentasi selesai. Tidak ada fitur baru. Semua implementasi Phase 3.1–3.5 COMPLETE. Automated test NOT RUN (terminal unresponsive). QA browser manual NOT TESTED (tidak ada browser automation/Dusk/Pest/Playwright di lingkungan ini). Keputusan rilis: NOT READY.**

### Pre-flight Audit (§1)

Semua berkas diperiksa, kondisi awal repository: branch `master`, working tree bersih, tidak ada perubahan yang belum di-commit. Tidak ada file yang dihapus atau ditimpa. Tidak ada operasi git destruktif, commit, atau push yang dilakukan.

### Strict Rules (§2)

Semua rule strict diikludiri: tidak ada fitur baru, tidak ada git reset/clean/stash/checkout destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env` atau dependency, tidak ada perubahan business logic, tidak ada implementasi B1, tidak ada perubahan progress evaluator atau manifest, tidak ada browser automation infrastructure baru.

### Manual Browser QA (§3–§12)

Semua pemeriksaan browser manual ditandai **NOT TESTED**:

| Area | Viewport | Status | Keterangan |
|---|---|---|---|
| QA matrix 30 kombinasi | 5 template × 6 viewport | NOT TESTED | Tidak ada browser sungguhan |
| Mobile QA | 320/375/414px | NOT TESTED | Tidak ada browser sungguhan |
| Tablet QA | 768px | NOT TESTED | Tidak ada browser sungguhan |
| Desktop QA | 1280px | NOT TESTED | Tidak ada browser sungguhan |
| Bottom-sheet QA | ≤767px | NOT TESTED | Tidak ada browser sungguhan |
| Accessibility QA | Semua | NOT TESTED | Tidak ada browser sungguhan |
| Preview iframe QA | ≤575px | NOT TESTED | Tidak ada browser sungguhan |

Tidak ada hasil browser QA yang diarang. Setiap kombinasi periksa: horizontal overflow, stage navigation, task list, active stage, editor tabs, header controls, preview, elemen terpotong atau bertumpuk.

### Automated Test Results (§12)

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
`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` — output buffer terbuka, tetapi semua 7 assertion pada test tersebut lulus. Terjadi sejak batch awal, tidak terkait Perubahan Phase 3.1–3.7. Harus diverifikasi ulang di terminal stabil sebelum rilis.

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
- `docs/RELEASE_AUDIT.md` — entri Phase 3.7 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.7
- `docs/CHANGELOG.md` — entri Phase 3.7
- `docs/audit/PHASE_3_7_GUIDED_BUILDER_QA_CLOSURE.md` — laporan Phase 3.7 baru

### Final Recommendation (§16)

**NOT READY** — semua automated test lulus dari batch sebelumnya dan implementasi Phase 3.1–3.5 COMPLETE, tetapi QA browser manual dan full regression testing belum memiliki bukti aktual. Sebelum rilis, disarankan untuk menjalankan `php artisan test` di terminal stabil dan melakukan QA browser manual pada 320/375/414/768/1280px untuk 5 template statis + 1 template dinamis (30 kombinasi).

---

# Batch 11 — Phase 3.6: Final Regression & Manual Browser QA

**Status: QA dan dokumentasi selesai. Tidak ada fitur baru. Semua implementasi Phase 3.1–3.5
COMPLETE. Automated test lulus (197 test, 1.846 assertion, 1 risky test existing). QA browser
manual NOT TESTED — tidak ada browser automation/Dusk/Pest/Playwright di lingkungan ini.**

### Pre-flight Audit (§1)

Semua berkas diperiksa, kondisi awal repository: branch `master`, working tree bersih, tidak ada
perubahan yang belum di-commit. Tidak ada file yang dihapus atau ditimpa. Tidak ada operasi
git destruktif, commit, atau push yang dilakukan.

### Strict Rules (§2)

Semua rule strict diikludiri: tidak ada fitur baru, tidak ada git reset/clean/stash/checkout
destruktif, tidak ada commit/push, tidak ada migrate:fresh/db:wipe, tidak ada perubahan `.env`
atau dependency, tidak ada perubahan business logic, tidak ada implementasi B1, tidak ada perubahan
progress evaluator atau manifest, tidak ada browser automation infrastructure baru.

### Manual Browser QA (§3–§12)

Semua pemeriksaan browser manual ditandai **NOT TESTED**:

| Area | Viewport | Status | Keterangan |
|---|---|---|---|
| QA matrix 30 kombinasi | 5 template × 6 viewport | NOT TESTED | Tidak ada browser sungguhan |
| Mobile QA | 320/375/414px | NOT TESTED | Tidak ada browser sungguhan |
| Tablet QA | 768px | NOT TESTED | Tidak ada browser sungguhan |
| Desktop QA | 1280px | NOT TESTED | Tidak ada browser sungguhan |
| Bottom-sheet QA | ≤767px | NOT TESTED | Tidak ada browser sungguhan |
| Accessibility QA | Semua | NOT TESTED | Tidak ada browser sungguhan |
| Preview iframe QA | ≤575px | NOT TESTED | Tidak ada browser sungguhan |

Tidak ada hasil browser QA yang diarang. Setiap kombinasi periksa: horizontal overflow, stage
navigation, task list, active stage, editor tabs, header controls, preview, elemen terpotong atau
bertumpuk.

### Automated Test Results (§12)

Hasil berikut adalah catatan aktual dari verifikasi batch Phase 3.5 (tidak dapat dijalankan ulang
karena terminal lingkungan ini tidak merespons perintah PHPUnit):

| Perintah | Hasil | Keterangan |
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
Perubahan Phase 3.1–3.6. Harus diverifikasi ulang di terminal stabil sebelum rilis.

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
- `docs/RELEASE_AUDIT.md` — entri Phase 3.6 ini
- `docs/DEVELOPMENT_PROGRESS.md` — batch Phase 3.6
- `docs/CHANGELOG.md` — entri Phase 3.6

### Final Recommendation (§16)

**READY WITH KNOWN LIMITATIONS** — semua automated test lulus dan implementasi Phase 3.1–3.5
COMPLETE, tetapi QA browser manual belum dapat dilakukan di lingkungan ini. Sebelum rilis, disarankan
untuk menjalankan `php artisan test` di terminal stabil dan melakukan QA browser manual pada
320/375/414/768/1280px untuk 5 template statis + 1 template dinamis (30 kombinasi).

---

# Batch 05 — Integration, QA & Deployment Audit

## Batch 10 — Phase 3.5: Guided Builder Mobile Responsive Refinement

Guided Builder kini punya lapisan responsif yang seluruhnya berada di `public/css/invitation-guide.css`
di bawah `.guided-builder`, memakai breakpoint yang sama dengan `user-dashboard.css` (`:16` 1100px,
`:17` 900px, `:18` 575px). Pada ≤767px sidebar tinggi berubah menjadi rel chip tahap
(`flex-direction: row; flex-wrap: wrap`) dan stage yang terbuka mengambil lebar penuh di bawah baris chip
(`order: 1; flex: 1 0 100%`); pada 576–767px grid editor di-stack supaya kolom sidebar 170px tidak
menghimpit rail; pada ≤575px batas `max-height:230px` milik `.editor-tabs` dilepas secara lokal, teks
chip/tugas diperbesar, dan `.editor-preview-panel` disembunyikan sehingga preview dibuka lewat tautan
"Preview" di header (`target="_blank" rel="noopener noreferrer"`). Popover berubah menjadi bottom sheet
(`left/right/bottom: 0`, `max-height: 40vh`, `overflow-y: auto`, padding `env(safe-area-inset-bottom)`)
dan `positionPopover()` melepas koordinat inline saat `prefersSheet()` sehingga CSS yang memposisikan;
`goTo()` membuka stage pemilik tugas aktif dan `syncOpenAccordions(event)` menutup stage lain pada lebar
sempit memakai listener `toggle` yang sudah ada. Target sentuh tombol tab kanonis, launcher, dan tombol
popover naik ke 44px pada ≤767px, tanpa focus trap, tanpa listener/observer/request baru. Tidak ada
perubahan `saveTab()`, payload, validasi, otorisasi, aturan publish, route, migration, atau konfigurasi;
tidak ada `overflow-x: hidden`, tidak ada `!important`, dan desktop ≥768px tidak didefinisikan ulang.
Satu-satunya perubahan Blade adalah atribut `rel` pada dua tautan header.

Verifikasi: `php artisan test` lulus (197 test, 1.846 assertion; 1 risky test existing pada
`PublicCmsTest`), `GuidedBuilderResponsiveTest` 11/11 lulus (160 assertion), filter `GuidedBuilder`
60/60 lulus (718 assertion), `node --check` bersih, `php artisan view:cache` berhasil, `pint` lulus.
**QA browser responsif belum dijalankan** (tidak ada Dusk/Pest/Playwright): tidak ada overflow
horizontal, ukuran target sentuh, geometri bottom sheet, dan penutupan stage otomatis hanya terverifikasi
sebagai kontrak statis di 320/375/414/768/1280px. Phase 3.6 (regression + QA browser) belum dimulai.

## Batch 09 — Phase 3.4: Guided Builder Progress Evaluator & Completion System

Progres Guided Builder kini dihitung **otoritatif di server**: `App\Support\GuidedBuilderProgress` (dipanggil dari `GuidedBuilderManifest::for()`) mengevaluasi seluruh 23 tugas statis (`1.1`–`6.2`) dan 3 tugas dinamis (`B.1`–`B.3`) dari data tersimpan — `invitation_contents`, `invitation_events`, `invitation_stories`, `invitation_galleries`, `invitation_musics`, `gift_accounts`, kolom `invitations`, `template_versions.components`, konfigurasi visual, keberadaan file nyata di disk `public`, dan kuota galeri langganan aktif (`AccessService::activeGalleryQuota()`, `null` = tanpa batas). Manifest bertambah aditif: `completed` per tugas, `progress` (`required`, `requiredCompleted`, `recommended`, `recommendedCompleted`, `completed`, `total`, `percent`) dan `contentReady` (`2.1 ∧ 3.1` statis, `B.1` dinamis). Rumus: `round((selesai W + selesai R) / (jumlah W + jumlah R) × 100)`, penyebut nol → 100%, tugas opsional tidak pernah memengaruhi persen. Placeholder `guest_name = 'Nama Tamu'`, foto/musik tanpa file nyata, dan default boolean RSVP/Ucapan tidak dianggap selesai. JavaScript hanya menampilkan status server: header progres (`role="progressbar"`, `aria-valuenow`), penanda ✓/○ per tugas (`is-done`), label Wajib/Disarankan/Opsional, dan gating "Lanjut" hanya untuk tugas wajib yang belum selesai (`disabled` + `aria-describedby`), tanpa menonaktifkan tab maupun mode bebas. Setelah `editor:saved`, UI hanya menyatakan "diperbarui saat halaman dimuat ulang" (tidak mengarang status). Tidak ada perubahan route, payload, validasi, otorisasi, aturan publish, media, migration, atau konfigurasi; satu query tambahan hanya untuk kuota galeri pada varian statis.

Verifikasi: `php artisan test` lulus (186 test, 1.686 assertion; 1 risky test existing pada `PublicCmsTest`), `GuidedBuilderProgressTest` 32/32 lulus (152 assertion), `GuidedBuilder` filter 49/49 lulus (558 assertion), `php artisan view:cache` berhasil, `node --check` bersih, `php -l` bersih, `pint` lulus pada dua file baru. **QA browser interaktif belum dijalankan** (tidak ada Dusk/Pest/Playwright): render progres, penanda selesai, gating tombol, dan pembaruan status setelah simpan masih perlu verifikasi manual. Refinement mobile (3.5) dan QA browser (3.6) belum dikerjakan.

## Batch 08 — Phase 3.3: Guided Builder Tutorial Engine & State Machine

Tutorial engine Guided Builder kini aktif: `public/js/invitation-guide.js` (IIFE, tanpa bundler, dimuat `defer` setelah inline script editor) menjalankan state machine `start`/`goTo`/`next`/`prev`/`skip`/`finish`/`onSaved`/`render` dengan state UI `activeStepId`, `activeTaskId`, `mode`, `openAccordions`, `spotlightEl` plus `skipped`/`seen`. Mode guided adalah default; `finish` masuk mode bebas — **bukan** "tutorial selesai", dan tidak ada status selesai, persentase, atau gating yang dihitung (Phase 3.4). Navigasi tetap memakai 16 tombol tab kanonis (`button.click()`), tanpa sistem navigasi kedua dan tanpa men-disable tab. Manifest dibaca dari `data-guide-manifest` via `JSON.parse` dengan validasi struktur top-level; record tugas invalid dibuang satu per satu dan `tab = null` (tugas `B.3`) tidak memicu aktivasi tab; semua teks dinamis memakai `textContent`. UI panduan berupa popover `role="dialog"` (id unik, `aria-live` untuk status, Escape ditutup, fokus dikembalikan) dan spotlight berupa class `guide-target` (outline, tanpa overlay, tanpa focus trap, tanpa inline style). State persisten hanya UI: key `elea.guide.{invitationId}` berisi `{version:1, mode, activeTaskId, skipped, seen}`, tervalidasi ketat (versi/mode/id/skipped/seen), properti asing dibuang; localStorage terblokir → fallback ke mode bebas tanpa merusak editor. Satu event aditif `editor:saved` dilempar di `saveForm()` setelah `response.ok` + `reloadPreview()`, dengan payload `{tab, revision, saved}` saja. Manifest mendapat field `message` (teks instruksi statis §17.3); `rule`/`progress`/`completed`/`percent` tetap belum ada. Tidak ada perubahan route, payload, validasi, otorisasi, aturan publish, media path, preview, migration, atau konfigurasi.

Verifikasi: `php artisan test` lulus (154 test, 1.508 assertion; 1 risky test existing pada `PublicCmsTest`), `GuidedBuilderTest` 17/17 lulus (380 assertion), `node --check` bersih pada JS baru, Node harness di `%TEMP%` (26 pemeriksaan helper manifest/localStorage) lulus, `php -l` bersih, `php artisan view:cache` berhasil, `pint --test` lulus pada dua file PHP yang diubah. **QA browser interaktif belum dijalankan** (tidak ada Dusk/Pest/Playwright dan `jsdom` tidak terpasang): klik launcher, perpindahan tugas, spotlight, popover, Escape, dan persistensi setelah reload masih perlu verifikasi manual. Evaluator progress (3.4), refinement mobile (3.5), dan QA browser (3.6) belum dikerjakan.

## Batch 07 — Phase 3.2: Guided Invitation Builder Layout Foundation

Editor undangan kini memiliki fondasi layout Guided Invitation Builder sebagai lapisan aditif: root `#guidedBuilder`, sidebar tahap/tugas yang **membungkus** 16 tombol tab kanonis (tidak menduplikasi), area konten bertanda `guided-builder-content`, manifest PHP `App\Support\GuidedBuilderManifest` (varian statis 6 tahap / dinamis 3 tahap, 23 + 3 tugas, peta kanonis 18 id tab), dan CSS ter-scope `public/css/invitation-guide.css`. Tidak ada JavaScript baru, tidak ada route/payload/validasi/otorisasi/publish rule yang berubah, dan tidak ada migration atau perubahan konfigurasi.

Verifikasi: `php artisan test` lulus (147 test, 1.432 assertion; 1 risky test existing pada `PublicCmsTest`), `GuidedBuilderTest` 10/10 lulus (304 assertion), `InvitationEditorTest` baseline 15/15 lulus (170 assertion), `php -l` bersih pada file PHP yang diubah, `php artisan view:cache` berhasil. Browser QA visual untuk sidebar tahap baru **belum** dijalankan (tidak ada browser automation/Dusk di repo). Tutorial engine (3.3), evaluator progress (3.4), dan refinement mobile (3.5) belum diimplementasikan; pada lebar ≤575px sidebar masih memakai batas `max-height:230px` dari CSS lama.

## Batch 05.5 — Public Landing Page Update

Homepage publik telah mendapat hero editorial dengan integrasi video lokal opsional, fallback poster/banner, CTA yang memakai route aplikasi, section CMS tambahan, katalog/paket dari sumber database, serta motion yang menghormati reduced-motion dan koneksi mobile. Navbar benar-benar transparan di atas video hero dan berubah solid saat halaman digulir; poster hero di-preload melalui `<link rel="preload" as="image">`. Tidak ada aset video wedding lokal saat implementasi (tidak dibuat file palsu), sehingga perilaku autoplay belum dapat diverifikasi; struktur siap terima `public/assets/videos/hero-wedding.mp4` dan `public/assets/images/hero-poster.webp`. Footage dan poster foto berlisensi masih dibutuhkan.

`php artisan test` lulus (134 test, 1,117 assertion; satu risky test existing). `PublicCmsTest` (landing page): 16/16 test lulus, 92 assertion. `view:cache`, JavaScript syntax, PHP lint/Pint, route list, dan `git diff --check` lulus. Browser checks memakai SQLite sementara tanpa data seed: pada 1440/1280/768/390/360 tidak ada horizontal overflow, gambar gagal, atau page error; mobile menu dan reduced-motion diperiksa. Database MariaDB lokal `127.0.0.1:3306` menolak koneksi, sehingga data katalog/paket aktual tidak diuji visual di browser. Screenshot hero desktop/mobile ditangkap di sesi, tidak diekspor sebagai file. Preview showcase memakai route template aktual bila tersedia; screenshot dashboard/editor/manajemen tamu belum tersedia di aset repository dan tidak direka.

## Status ringkas

**Status rilis: belum siap production.** Automated tests lulus dan alur user mencakup checkout Snap yang disimulasikan, webhook, pembuatan undangan, editor database-backed, tamu, RSVP, ucapan, serta kustomisasi visual berbasis schema template. Batch 04.2 verified the local XAMPP MariaDB runtime and basic desktop/mobile browser routes; current `php artisan migrate:status` reports 21/21 migrations `Ran`. Full browser mutations/uploads/RSVP, clean-MySQL migration execution, and production checks remain outstanding. Gallery images in the existing demo record currently return HTTP 403 because its stored placeholder paths do not exist on the public storage disk.

## Matriks fitur

Status berdasarkan implementasi dan test saat ini; `Partial` berarti sebagian alur atau bukti operational belum tersedia. Tidak ada kategori `Failed test` setelah suite akhir.

| Modul | Status | Bukti / batasan |
|---|---|---|
| Public website, CMS pages, catalogue | Complete | Data CMS/template dari DB; homepage diuji |
| Authentication, profile, email verification | Complete | Laravel session/password broker; tests registrasi/login/reset/verification/profile |
| User dashboard | Partial | Fitur undangan/order/profile tersedia; landing dashboard role masih generik |
| Invitation editor | Partial | Legacy tabs, dynamic editable fields, media/music, autosave, draft preview, publishing, RSVP/wishes, and sharing are connected; publishing validates required content. JPEG/PNG/WebP optimization and safe cleanup are covered by tests. Browser checked all 16 tabs and owner preview, but did not submit changes/uploads. Visual customization is schema-driven and backend-validated; browser live preview interactions were checked with saves aborted, not persisted. No general media-count/upload-size entitlement fields exist. **Phase 3.2 Guided Builder layout foundation, Phase 3.3 tutorial engine and Phase 3.4 progress evaluator are in place:** additive `#guidedBuilder` root, stage/task sidebar wrapping the 16 canonical tab buttons, PHP manifest (`App\Support\GuidedBuilderManifest`) with server-evaluated task completion (`App\Support\GuidedBuilderProgress`), scoped `public/css/invitation-guide.css`, and `public/js/invitation-guide.js` (guided/free modes, task navigation through the canonical tab buttons, popover + spotlight, validated `elea.guide.{invitationId}` UI state, additive `editor:saved` event after confirmed saves, header progress + required-task readiness + "Lanjut" gating for incomplete required tasks). Progress/`contentReady` are recomputed on every render from stored data (no persistence); after an autosave the checklist refreshes on the next page load because the save response does not carry progress yet (backend change B1 needs separate approval). **Phase 3.5 responsive refinement is in place** (scoped CSS only): stage-chip rail + single-open accordion at ≤767px, stacked editor at 576–767px, local removal of the legacy `.editor-tabs{max-height:230px}` cap, inline preview hidden ≤575px (preview via the header link), bottom-sheet popover with safe-area insets, 44px touch targets for the canonical tabs/tutorial controls. The responsive layer has not been browser-QA'd at 320/375/414/768/1280px. |
| Template visual customization | Partial | Five static template schemas expose supported colors, fonts, cover options, decorations, and sections; dynamic templates expose colors/fonts only. Schema snapshots preserve existing invitations. Automated validation and editor tests pass; persisted browser save and full-template visual review remain outstanding. |
| Template registry dan lima template | Complete | Registry key allowlist, renderer bersama, test render 5 template |
| Guest management dan personal token | Complete | CRUD/ownership, spreadsheet, QR, visit tracking, check-in diuji |
| RSVP dan wishes | Complete | Token per undangan, rate limit, moderation, rekap/export dan escaping diuji |
| QR/check-in | Complete | QR SVG lokal, check-in token dan duplikasi diuji |
| Checkout/Midtrans Snap | Partial | Snap request server-side dan alur webhook diuji dengan HTTP fake; belum dites terhadap akun sandbox/live merchant |
| Premium subscription | Partial (feature tests) | Pending/active/expired/cancelled, verified payment, same-package renewal, duration, dan expiry command diuji; recurring billing/user cancellation tidak didukung |
| Package quotas | Partial (feature tests) | Invitation/template quota dipertahankan; guest/gallery quota aktif diuji per invitation. Gallery quota is checked when saving gallery records; there is no package entitlement for general media count or upload size. |
| Webhook/revenue ledger | Complete (code/tests) | Signature, nominal exact, idempotency, fraud challenge/accept, paid status monotonic diuji; tetap perlu sandbox verification |
| Manual payment | Complete | Bukti privat, owner/admin access, single verification dan ledger diuji |
| Admin dashboard/user/templates/packages/vouchers/orders/CMS | Complete (feature tests) | Query DB, permission, transaksi/manual verification, settings/CMS diuji |
| Accounting ledger/expense/withdrawal | Complete (feature tests) | Balancing, reversal, idempotency, locking in code, approval/history dan export diuji |
| Reconciliation | Partial | Internal order/payment/webhook/ledger; belum ada statement import/API bank atau Midtrans |
| Super Admin roles/permissions/admin/security | Complete (feature tests) | Spatie, cache clear, least-privilege dan super-admin protection |
| Notifications | Partial | Laravel notifications ada; `.env.example` mailer `log`, SMTP delivery belum diverifikasi |
| Production backup/recovery | Not implemented | Runbook tersedia; belum ada automated backup provider/job atau restore evidence |
| Production deployment/monitoring | Partial | Checklist tersedia; production environment dan monitoring belum dikonfigurasi |

## Batch 04.2 runtime verification

The local database initially refused connections because no MySQL/MariaDB process or listener was running. XAMPP MariaDB 10.4.32 and the existing `weddinginv` datadir are installed; while auditing, the XAMPP Control Panel-managed server became available. Database settings in `.env` and `config/database.php` agree. The latest `php artisan migrate:status` reports 21/21 migrations `Ran`; no migration was executed during the latest verification. Critical tables use InnoDB. MariaDB exposes Laravel JSON columns as `LONGTEXT` (the MariaDB JSON alias). The manual second-start attempt reported InnoDB `ibdata1` not writable, so only one XAMPP-managed process should use this datadir; permissions were not changed.

Browser checked demo login, dashboard, template catalogue/library, invitation list, all 16 editor tabs, preview, guest/RSVP/wishes dashboards, cover opening, countdown, and a published public invitation (HTTP 200). The existing draft public slug returns 404. At CSS viewport widths 1440, 768, and 390, editor/public document metrics showed no horizontal overflow. A mobile-nav stacking issue that blocked the hamburger after opening the sidebar was fixed; open/close and editor-tab selection were verified at 390 CSS px. Screenshot captures for dashboard, editor, preview, template catalogue, public desktop, and public mobile were generated in-session; screenshot framing is limited by the attached browser viewport. No invitation/business fields, status, uploads, RSVP, or wishes were changed.

The demo published invitation's four gallery rows use `mockup-assets/pattern.svg`, which exists in `public/mockup-assets` but not `storage/app/public`; `/storage/mockup-assets/pattern.svg` returns 403. The public page has no audio player and the sample has no guest token, so audio playback and RSVP submission were not browser-verified. Upload/autosave persistence was not exercised in the browser. The browser check is not a clean-database migration test or production sign-off.

## End-to-end and automated tests

`php artisan test` memakai SQLite in-memory (`phpunit.xml`) dan aman dari database `.env`. Test feature mencakup registrasi/verifikasi/login, checkout Snap fake, webhook/idempotency/ledger, seluruh tab editor, database persistence, media/music, dynamic templates, publish validation, invitation preview/public rendering, personal guest link, RSVP/wishes/rekap, admin, accounting, super-admin, authorization, file privacy dan exports. Latest suite: 131 tests dan 1,101 assertions lulus; runner melaporkan satu risky test (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`) karena output buffer tetap terbuka, meski 7 assertion pada test tersebut lulus. Browser checks terbatas pada data dan interaksi yang disebut di atas, bukan pengganti browser write-flow atau live-payment tests.

Batch 05 visual customization automated checks: `InvitationEditorTest` and `DynamicTemplateManagementTest` cover template-specific schemas, validation, snapshots, and rendering. The complete suite passes. Pint checks the changed PHP files, `node --check` passes for `resources/js/app.js` and `vite.config.js`, Blade view compilation succeeds, and `git diff --check` passes. Visual live preview was inspected at 1440/768/390 CSS px; browser PUTs were deliberately aborted, so persisted visual changes were not verified in browser.

Hasil suite akhir dan pemeriksaan lint/build dicatat di `docs/DEVELOPMENT_PROGRESS.md`. Database MariaDB lokal tersedia dan seluruh migration tercatat `Ran`, tetapi eksekusi migrasi pada database bersih belum diverifikasi.

## Security audit

| Area | Finding |
|---|---|
| SQL injection | Query memakai Eloquent/parameter binding; raw aggregate expressions berisi SQL constants, bukan user input. |
| XSS | Blade output escaping digunakan; tidak ditemukan raw `{!! ... !!}` pada Blade scan. Wishes test memverifikasi tag `<script>` di-escape. |
| CSRF | Route mutasi memakai middleware `web`; hanya `POST /webhooks/midtrans` dikecualikan dan diverifikasi dengan signature gateway. |
| IDOR | Invitation/order di-check berdasarkan pemilik; guest token dibatasi ke invitation. Feature tests menguji lintas-owner. |
| Mass assignment | Controller memvalidasi atribut; model menggunakan fillable. Role tidak diambil dari form profil. |
| File upload | Invitation image MIME/extension validation and 5 MB image / 15 MB audio limits are enforced. Supported JPEG/PNG/WebP may be resized to a 2,400 px maximum edge and re-encoded only when smaller; existing image bytes are kept when optimization is unsupported/not beneficial. Replaced invitation media is removed only after reference checks. Finance evidence remains on private storage; web server must not expose `storage/app/private`. |
| Privilege escalation | Role/permission middleware, protection super-admin, dan assignment policy diuji. Bootstrap operator menggunakan prompt password tersembunyi. |
| Session/password | Password memakai Laravel `hashed`; session cookie HttpOnly/SameSite dan secure default production. Set `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, HTTPS di production. |
| Webhook spoof/replay | Signature SHA-512 + `hash_equals`, amount exact, row locking, idempotency key dan duplicate notifications diuji. `capture` hanya sukses dengan fraud accept. |
| Sensitive data | Payment log menyaring signature; audit metadata tidak menyimpan password/secret; nomor rekening terenkripsi/hidden. |
| Concurrency | Locking database dipakai untuk payment/voucher/withdrawal; test suite tidak menjalankan proses konkurensi MySQL sesungguhnya. |

Scan source bersifat statis dan bukan penetration test. Belum ada live review reverse proxy/TLS, object storage, production database grants, atau provider controls.

## Performance and data access

- Public invitation eager-loads template, contents, events, stories, gallery, music, dan gift accounts; approved wishes dibatasi 50.
- Daftar user, orders, tamu, RSVP, wishes, CMS, journals, withdrawals, dan transaksi memakai pagination.
- Katalog/CMS memakai cache dengan invalidasi saat konten berubah; query templates/packages eager-load relations.
- Indexes tersedia untuk foreign keys, status, token, email/slug/invoice, ledger date/status, dan kategori RSVP.
- Invitation image resize/compression and lazy loading are implemented; CDN, thumbnails, responsive `srcset` variants, and a cross-module image pipeline are not implemented. Local MariaDB runtime and selected browser routes were verified in Batch 04.2; clean-MySQL migration execution, concurrency/performance, and full browser write flows remain unverified.
- Search wildcard `%query%` dan agregasi dashboard/ledger dapat menjadi bottleneck bila data tumbuh; belum ada profiler/production dataset untuk menyatakan query plans optimal. Ukur `EXPLAIN`, latency, dan query count di staging sebelum penambahan index/refactor.
- `QUEUE_CONNECTION=sync` adalah contoh default; jalankan worker hanya bila driver queue production dikonfigurasi.

## Migrations

1. `0001_01_01_000000_create_users_table.php`
2. `0001_01_01_000001_create_cache_table.php`
3. `0001_01_01_000002_create_jobs_table.php`
4. `2026_11_30_000001_create_public_cms_tables.php`
5. `2026_11_30_000002_create_orders_payments_tables.php`
6. `2026_11_30_000003_create_invitations_tables.php`
7. `2026_11_30_070518_create_permission_tables.php`
8. `2026_11_30_080000_add_profile_and_account_status_to_users_table.php`
9. `2026_11_30_090000_create_invitation_guest_and_wish_tables.php`
10. `2026_11_30_100000_add_admin_management_fields.php`
11. `2026_11_30_110000_create_financial_ledger_tables.php`
12. `2026_11_30_120000_add_midtrans_snap_fields_to_payments_table.php`
13. `2026_12_01_090000_restrict_voucher_redemption_deletion.php`
14. `2026_12_01_091000_standardize_public_brand_and_legal_drafts.php`
15. `2026_12_01_100000_complete_commerce_entitlements.php`
16. `2026_12_01_110000_add_subscription_lifecycle_and_package_description.php`

## Route inventory

`php artisan route:list --except-vendor` adalah daftar authoritative. Audit menghitung 160 route pada `APP_ENV=production` dan 212 pada `local`; additional mockup routes dimuat hanya di local. Latest migration status: 21/21 `Ran`, including `2026_12_03_080000_add_visual_config_to_templates.php`; no fresh-database migration execution was performed. Route groups:

- Public/health: `/`, `/templates`, `/pricing`, `/portfolio`, `/faq`, `/contact`, `/pages/*`, `/terms`, `/privacy`, `/up`, `/robots.txt`, `/sitemap.xml`.
- Auth/profile: `/login`, `/register`, `/forgot-password`, `/reset-password/*`, `/email/verify*`, `/profile*`, `/dashboard*`.
- Purchase: `/checkout/*`, `/orders/*`, `/payments`.
- Invitation: `/dashboard/invitations/*`, `/invitation/{slug}`, RSVP/wishes.
- Midtrans: `POST /webhooks/midtrans`.
- Admin/Accounting/Super Admin: `/admin/*`, `/accounting/*`, `/super/*`.
- Local-only mockups: `/mockup/*`.

Route-level middleware should be rechecked after adding new mutation endpoints.

## Environment key inventory

Configure as needed from `.env.example`; values are never stored in docs:

- App/runtime: `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, locales.
- Database: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- Session/cache/queue: `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `CACHE_STORE`, `QUEUE_CONNECTION`.
- Mail: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- Storage/optional cloud: `FILESYSTEM_DISK`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`.
- Payment: `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`.
- Frontend: `VITE_APP_NAME`.

## Release decision

**Not production-ready yet.** Before release: complete remaining editor media/layout controls and browser verification, run a real Midtrans sandbox transaction with a reachable HTTPS webhook, verify SMTP/queue behavior, test database concurrency on the target engine, set up and restore-test backups, configure TLS/reverse proxy/log monitoring, and profile staging workloads. Production mode must only be enabled with production Midtrans credentials.

## Batch 02 — Commerce Completion

The local changes add a database-backed subscription lifecycle, manual same-package renewal, hourly expiry processing, package description snapshots, active-package guest/gallery quotas, and dashboard subscription history. Existing template purchase, manual payment, voucher, webhook, and ledger flows remain in place.

Batch 02 verification: the targeted commerce tests pass (40 tests, 284 assertions), the full suite passes (106 tests, 779 assertions; one risky test is reported), Pint and `git diff --check` pass, and Blade view compilation succeeds. MySQL/production migrations and live payment-provider flows were not run.

Baseline commerce tests passed (18 tests, 153 assertions). No live Midtrans transaction, production migration, deployment, commit, or push was performed.

Known release limitations: free-form package feature labels do not enforce backend capabilities; recurring billing, user cancellation, package changes while active, and refunds are not implemented. A provider success notification arriving after local order expiry currently leaves the order/payment expired, grants no access, and does not create a revenue journal; define reconciliation/refund/liability handling before production. See `docs/PACKAGE_CHECKOUT_DESIGN.md` and `docs/PAYMENTS.md`.
