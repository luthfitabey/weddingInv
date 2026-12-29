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