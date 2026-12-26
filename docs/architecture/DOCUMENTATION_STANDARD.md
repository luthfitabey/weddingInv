# DOCUMENTATION_STANDARD.md
## Standar Dokumentasi Project — Elea's Invitation

Ini adalah standar permanen untuk project Elea's Invitation.

### Aturan Wajib

**Setiap perubahan source code, UI/UX, fitur, database, konfigurasi, dependency, security, maupun testing WAJIB disertai pembaruan dokumentasi dalam batch yang sama.**

Dokumentasi tidak boleh ditunda sampai akhir proyek. Sebuah batch TIDAK boleh dinyatakan COMPLETE jika dokumentasi belum diperbarui.

---

## 1. Berkas Dokumentasi yang Diperlukan

| Berkas | Tujuan | Konten yang Diperlukan |
|--------|--------|-----------------------|
| `docs/CHANGELOG.md` | Catatan perubahan | Tanggal, nama batch, ringkasan, file yang berubah, dampak pengguna, test yang dijalankan, status |
| `docs/architecture/` | Dokumentasi arsitektur | Arsitektur sistem, alur data, arsitektur komponen, versioning, batas keamanan |
| `docs/features/` | Dokumentasi fitur | Cara kerja fitur, aturan bisnis, alur pengguna, hak akses, masukan dan keluaran, batasan fitur |
| `docs/testing/` | Dokumentasi pengujian | Rencana pengujian, kasus pengujian, perintah pengujian, hasil aktual, cakupan regresi, kegagalan yang diketahui |
| `docs/audit/` | Dokumentasi audit | Temuan audit, bukti sumber, keputusan teknis, status penyelesaian, risiko yang masih terbuka |

---

## 2. Laporan Setiap Batch Implementasi

Setiap batch implementasi WAJIB menghasilkan laporan dengan elemen berikut:

1. **Tujuan dan scope** — Apa yang dicapai dan cakupan perubahan
2. **File baru** — Daftar berkas yang dibuat dengan deskripsi
3. **File yang diubah** — Daftar berkas yang dimodifikasi dengan deskripsi
4. **Penjelasan teknis** — Rincian implementasi
5. **Dampak database / migration / konfigurasi** — Dampak terhadap basis data (atau "Tidak ada")
6. **Dokumentasi yang diperbarui** — Berkas dokumentasi yang diubah
7. **Perintah test dan hasil aktual** — Perintah yang dijalankan dan hasilnya (atau `NOT RUN` dengan alasan)
8. **Risiko dan keterbatasan** — Risiko yang teridentifikasi
9. **Follow-up tasks** — Tugas yang perlu dilakukan selanjutnya

---

## 3. Kriteria Acceptance Dokumentasi

Sebuah batch TIDAK boleh dinyatakan COMPLETE jika:

- Perubahan source code belum didokumentasikan
- `docs/CHANGELOG.md` belum diperbarui
- Dokumentasi fitur yang terdampak belum diperbarui
- Test yang relevan belum dicatat
- Keputusan arsitektur belum dicatat
- Dokumentasi masih menjelaskan perilaku lama

Jika test tidak dapat dijalankan, tulis secara eksplisit `NOT RUN` dan alasannya. Jangan mengarang hasil test.

---

## 4. Contoh Entri Changelog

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