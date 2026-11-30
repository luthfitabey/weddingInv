# Backup dan Recovery

Repository tidak mengaktifkan backup otomatis atau mengirim salinan data keluar. Operator deployment harus menetapkan RPO/RTO, retensi, enkripsi, lokasi terpisah, kontrol akses, dan uji pemulihan sebelum go-live.

## Data yang harus dicadangkan

- Database MySQL/MariaDB: user/order/payment, invitations/guests, role/permission, CMS, ledger dan audit.
- `storage\app\private`: bukti pembayaran, expense, withdrawal, dan file privat lainnya.
- `storage\app\public`: foto profil, logo, gambar CMS, dan asset unggahan.
- Konfigurasi deployment `.env` dan `APP_KEY` dalam secret store/backup terenkripsi terpisah. APP_KEY diperlukan untuk membaca data rekening yang dienkripsi; jangan simpan salinan plaintext atau pada server web.
- Source/artifact release dan versi dependency yang digunakan.

## Backup database

Contoh PowerShell (password diminta secara interaktif oleh `mysqldump`):

```powershell
mysqldump --single-transaction --routines --triggers -u backup_user -p weddinginv > C:\secure-backups\weddinginv-2026-11-30.sql
```

Pindahkan output ke storage backup terenkripsi dengan akses terbatas. Jangan menyimpan backup di `public`, root repository, atau Git.

## Recovery runbook

1. Isolasi instance terdampak; simpan log dan catat waktu recovery.
2. Siapkan host staging/recovery bersih dengan versi aplikasi yang kompatibel.
3. Buat database kosong dengan charset/collation yang sama, lalu restore dump:

   ```powershell
   mysql -u restore_user -p weddinginv < C:\secure-backups\weddinginv-2026-11-30.sql
   ```

4. Pulihkan `storage\app\private` dan `storage\app\public` ke lokasi privat yang benar; verifikasi permission dan `storage:link`.
5. Pulihkan `.env` dan `APP_KEY` dari secret backup yang terotorisasi.
6. Deploy kode yang sesuai, jalankan migrasi yang belum diterapkan, bersihkan cache, dan verifikasi homepage, login, data transaksi, bukti privat, ledger balance/reversal, serta akses role.
7. Jalankan reconciliation dan bandingkan transaksi dengan sumber provider sebelum membuka kembali pembayaran.
8. Simpan hasil test recovery dan waktu aktual sebagai bukti RTO; jangan menguji recovery pada database production aktif.

Jadwalkan backup otomatis melalui platform operasi terkelola setelah retensi dan lokasi off-site ditentukan; uji restore berkala di lingkungan terisolasi.
