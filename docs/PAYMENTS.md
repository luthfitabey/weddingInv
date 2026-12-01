# Checkout dan Payment Flow

## Midtrans Snap

Checkout meminta backend membuat order dan payment pending. `MidtransSnapService` mengirim permintaan HTTPS server-to-server ke Snap:

- sandbox: `https://app.sandbox.midtrans.com/snap/v1/transactions`
- production: `https://app.midtrans.com/snap/v1/transactions`

Server Key dikirim melalui HTTP Basic Auth dan hanya dibaca dari `MIDTRANS_SERVER_KEY`. Nilai payment method dibatasi sesuai pilihan checkout: QRIS (`other_qris`), Virtual Account (`bank_transfer`), atau e-wallet (`gopay`, `ovo`, `dana`, `shopeepay`). Token disimpan non-serializable; user diarahkan ke `redirect_url` HTTPS dari host Midtrans sesuai environment. URL pihak lain ditolak. Order/payment tetap pending sampai notifikasi backend yang tervalidasi diterima.

Atur environment:

```dotenv
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```

Kredensial sandbox hanya untuk environment test. Untuk produksi, set key production yang disediakan akun merchant, verifikasi dengan transaksi kecil yang disetujui, dan hanya lalu ubah `MIDTRANS_IS_PRODUCTION=true`. Jangan memasukkan key ke Git atau halaman admin. `MIDTRANS_CLIENT_KEY` saat ini disediakan untuk kebutuhan integrasi browser, sedangkan alur redirect server-side memakai Server Key.

## Metode pembayaran checkout

Pengaturan admin `payment.enabled_methods` menjadi sumber kebenaran untuk pilihan checkout dan validasi backend. Nilai yang didukung adalah `qris`, `va`, `ewallet`, dan `manual`. Seeder menginisialisasi daftar kosong, sehingga admin harus mengaktifkan metode yang memang akan diproses.

Metode Midtrans hanya ditampilkan jika `MIDTRANS_SERVER_KEY` tidak kosong dan metodenya diaktifkan. Transfer manual tidak memerlukan credential gateway. Credential yang tidak kosong tetapi tidak valid akan ditolak provider ketika transaksi dibuat; checkout lalu menampilkan error, dan status order tetap belum dibayar.

## Webhook dan status finansial

Daftarkan URL publik `https://<domain>/webhooks/midtrans` pada dashboard Midtrans. Endpoint ini dikecualikan dari CSRF web middleware karena server Midtrans tidak memiliki session; service memverifikasi signature SHA-512 atas `order_id + status_code + gross_amount + Server Key` dengan perbandingan konstan, memeriksa nominal exact hingga dua digit desimal, lalu mengunci order/payment.

- `settlement` atau `capture` dengan `fraud_status=accept` menandai pembayaran sukses, mengaktifkan akses, memposting revenue satu kali, dan menebus voucher.
- `capture` dengan status fraud selain `accept` tidak mengaktifkan akses.
- Notifikasi duplicate idempotent; challenge dan accept yang datang terpisah diproses sebagai event berbeda.
- Status paid tidak diturunkan oleh notifikasi gagal/kedaluwarsa yang datang terlambat.
- Signature, authorization header, dan secret tidak disimpan dalam payment log.
- Jika notifikasi sukses datang setelah order lokal kedaluwarsa, sistem tidak memberikan entitlement dan menandai transaksi expired; jurnal revenue/refund tidak dibuat otomatis. Rekonsiliasi kasus ini memerlukan kebijakan keuangan dan proses manual.

Redirect browser Midtrans hanya membawa user kembali ke halaman status; status pembayaran tidak dipercaya dari browser. Webhook adalah sumber mutasi status.

## Pembayaran manual

Transfer manual menyimpan bukti di disk `local` privat, dibatasi tipe file dan ukuran, serta hanya dapat diakses melalui route admin yang berpermission. Verifikasi/reject dicatat dengan petugas, waktu, alasan/history, dan revenue ledger idempotent.

## Subscription dan expiry

Order paket membuat subscription `pending` tanpa hak akses. Pembayaran Midtrans tervalidasi atau persetujuan bukti manual mengubah subscription menjadi `active`; pembayaran gagal/rejected menjadi `cancelled`; masa berakhir atau order pending yang kedaluwarsa menjadi `expired`. Pembelian awal saat paket masih aktif hanya dapat memperpanjang paket yang sama, dengan tanggal mulai setelah periode aktif/terjadwal terakhir. Auto-renewal tidak digunakan.

Laravel Scheduler menjalankan `subscriptions:expire` setiap jam. Server production harus menjalankan `php artisan schedule:run` setiap menit melalui cron/scheduler hosting. Untuk verifikasi operasional sekali jalan, jalankan `php artisan subscriptions:expire`; command ini mempertahankan histori dan tidak menghapus undangan maupun akses template satuan.

## Testing dan batasan

Feature tests memakai HTTP fake; tidak menghubungi Midtrans live. Webhook signature, nominal, replay/idempotency, capture challenge/accept, redirect host, owner access, dan aktivasi akses diuji. Sebelum rilis, lakukan sandbox test end-to-end dengan endpoint webhook publik HTTPS. Rekonsiliasi saat ini memakai order/payment internal dan webhook valid; belum mengimpor statement bank/Midtrans eksternal.
