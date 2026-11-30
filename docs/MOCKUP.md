# Mockup Frontend Elora Invitation

## Status

Dokumen ini akan diperbarui pada akhir setiap batch. Pada Batch 1 disediakan fondasi route, data dummy, layout, komponen, dan indeks halaman mockup.

## Peta halaman

- `/mockup` - indeks seluruh area mockup.
- `/mockup/...` - halaman yang diimplementasikan bertahap per batch.
- `/mockup/invitation/{slug}` - template undangan dari lima slug terdaftar.

## Komponen Blade

- `x-page-header`
- `x-stat-card`
- `x-status-badge`
- `x-empty-state`
- `x-form-field`

## Konvensi

- Semua route mockup hanya dimuat pada environment `local`.
- Data dummy terpusat di `app/Support/MockupData.php`.
- Layout situs publik menggunakan `resources/views/layouts/public.blade.php`.
- Warna identitas didefinisikan sebagai CSS variable di `public/css/site.css`.
- Teks aksi backend menampilkan toast mockup melalui atribut `data-mockup-action`.

## Migrasi ke data database

Ganti pemanggilan `MockupData` pada `MockupController` dengan query atau service repository pada tahap backend. Pertahankan bentuk array atau ubah menjadi DTO hanya jika seluruh view/template sudah menyesuaikan kontrak data.
