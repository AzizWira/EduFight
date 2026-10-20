# EduFight v1.0.2 — Perbaikan Fatal Error Bootstrap Laravel

Tanggal: 20 Oktober 2026. Basis: v1.0.1.

## Mengapa gagal

Di v1.0.1, `bootstrap/app.php` memanggil `config('app.trusted_proxies', '')` dari closure `withMiddleware()` terlalu awal. Saat CLI memulai, container belum mempunyai service `config`, sehingga `php artisan optimize:clear`, `php artisan serve`, dan perintah Artisan lain gagal dengan `Target class [config] does not exist`.

## Yang diperbaiki

- `bootstrap/app.php`: menghapus pembacaan konfigurasi sebelum bootstrap Laravel selesai.
- `app/Providers/AppServiceProvider.php`: konfigurasi trusted proxy dibaca pada `boot()` dari `app.trusted_proxies` yang sudah bersumber dari `.env` melalui `config/app.php`. Proxy yang dipercaya tetap hanya yang didaftarkan (contoh loopback untuk ngrok), bukan semua alamat.
- `scripts/check-bootstrap-proxy.php`: uji regresi offline untuk memvalidasi perbaikan bootstrap/proxy.
- Dokumentasi rilis dan instruksi patch diperbarui.

## Tidak berubah

- Database, migrasi, seed, login Google, API Gemini, sistem room, UI, dan .env tetap sama dengan v1.0.1.
- Tidak perlu composer update, migrate:fresh, atau hapus vendor.

## Batas pengujian

Skrip offline dan PHP linter telah dijalankan untuk file yang diubah. Tidak dapat menjalankan `php artisan` sesungguhnya dalam lingkungan pengemasan karena tidak tersedia folder Composer `vendor/`. Validasi Laravel sesungguhnya harus dilakukan di komputer yang telah menginstal dependency.
