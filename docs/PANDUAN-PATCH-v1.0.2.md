# Panduan penerapan patch EduFight Laravel v1.0.2

## Prasyarat

- Proyek lokal yang sudah berada pada EduFight v1.0.1.
- Backup folder proyek (khususnya `.env`, database bila sudah aktif, dan kode yang telah dimodifikasi sendiri).

## Penerapan di Windows PowerShell

1. Ekstrak ZIP patch (berisi subfolder dan file relatif terhadap akar proyek).
2. Salin konten patch ke `D:\gawean\EduFight\` dengan **struktur folder tetap**, dan timpa file yang namanya sama. Jangan timpa `.env`, `vendor/`, atau berkas database.
3. Jalankan perintah:

```powershell
cd D:\gawean\EduFight
php -l bootstrap/app.php
php -l app/Providers/AppServiceProvider.php
php scripts/check-bootstrap-proxy.php
php artisan about
php artisan optimize:clear
php scripts/check-question-regression.php
php scripts/check-quiz-flow.php
php artisan serve
```

4. Jika server berjalan, buka `http://127.0.0.1:8000/`. Untuk ngrok, tetap gunakan alamat ngrok dengan `.env` `TRUSTED_PROXIES=127.0.0.1,::1` dan `GOOGLE_ADDITIONAL_REDIRECT_URIS` sesuai konfigurasi v1.0.1. Jika `APP_URL` masih localhost, tidak perlu diganti hanya untuk uji `artisan`.

## Hasil yang diharapkan

- `php scripts/check-bootstrap-proxy.php` menampilkan `PASS`.
- `php artisan about` menampilkan informasi instalasi Laravel (tidak fatal `Target class [config]`).
- `php artisan optimize:clear` berhasil.
- `php artisan serve` menghidupkan localhost.

## Jika masih error

- Pastikan file `D:\gawean\EduFight\bootstrap\app.php` sudah ditimpa.
- Cek file konfigurasi `app/Providers/AppServiceProvider.php` sudah berisi `TrustProxies::at(...)` di metode `boot()`.
- Kirim 20–30 baris pertama pesan error baru atau `storage/logs/laravel.log` dengan semua secret/password/OTP disembunyikan.

**Tidak perlu** `php artisan migrate:fresh` dan **jangan menghapus** `.env` / `vendor` / database.
