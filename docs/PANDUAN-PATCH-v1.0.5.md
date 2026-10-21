# Panduan patch EduFight v1.0.5 (dari v1.0.4)

## Sebelum deploy

1. Backup proyek aplikasi dan database MySQL. Jangan salin `.env` dari ZIP untuk menimpa `.env` server.
2. Pastikan repo GitHub benar-benar berisi source v1.0.4 sebelum menimpa file patch; jika ada edit yang lebih baru, tinjau konflik terlebih dahulu.
3. Pada Google Cloud Console → OAuth Client → Authorized redirect URIs, pastikan persis ada:

   `https://edufight.awicode.com/auth/google-callback.php`

4. Pada `.env` produksi, pastikan nilai:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://edufight.awicode.com
GOOGLE_REDIRECT_URI=https://edufight.awicode.com/auth/google-callback.php
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=
```

Pastikan juga `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` dari OAuth Client yang sama. Jangan posting client secret.

## Menerapkan patch dengan GitHub dan Hostinger

Di laptop, ekstrak isi `EduFight-Laravel-v1.0.5-PATCH.zip` ke root repo, periksa perubahan, lalu commit dan push.

```powershell
cd D:\gawean\EduFight
git status
git add app/Http/Controllers app/Support/Game.php app/Support/OAuthOrigin.php database/migrations public/assets/edufight.js resources/views/edufight.blade.php scripts docs README.md
git commit -m "fix: restore active game after refresh and fix Google OAuth behind proxy"
git push origin main
```

Di SSH Hostinger:

```bash
cd ~/domains/edufight.awicode.com/app
git status --short
git pull --ff-only origin main
/opt/alt/php84/usr/bin/php artisan optimize:clear
/opt/alt/php84/usr/bin/php artisan migrate --force
/opt/alt/php84/usr/bin/php artisan optimize
```

> `migrate --force` diperlukan karena v1.0.5 menambahkan tiga kolom nullable untuk menyimpan konteks Hint/50:50. **Jangan `migrate:fresh`**, jangan reset seeder atau `APP_KEY`.

Jika belum memiliki `composer.lock` committed, perubahan ini tidak menambah paket Composer. Jika berubahnya composer autoload di repo lain, gunakan PHP 8.4 untuk Composer.

## Uji mandiri (opsional; php/node di laptop)

```powershell
php scripts/check-oauth-host.php
php scripts/check-room-resume.php
node scripts/check-refresh-resume.js
```

## Uji akhir pada domain produksi

1. Buka `https://edufight.awicode.com` dan klik Login Google; pastikan redirect ke Google, kembali ke domain produksi dan akun login. Jika masih 409, jalankan `php artisan tinker` untuk mengecek nilai `config('services.google.redirect')` **tanpa menampilkan secret**; pastikan `.env` dan `optimize:clear` sesuai.
2. Login sebagai host (tab pertama) dan pemain lain (browser/perangkat kedua), buat room dan mulai 5–10 soal.
3. Di pertengahan soal, refresh kedua browser. Harus kembali ke soal aktif yang sama tanpa mengulang/skor reset. Timer boleh sudah berkurang sesuai waktu server.
4. Jawab soal lalu refresh: jawaban tidak bisa dikirim dua kali. Refresh saat permainan baru mulai, saat berada di lobby, setelah memakai 50:50/Hint, dan menjelang hasil akhir.
5. Setelah game selesai, uji kembali ke leaderboard dan Main Lagi; kemudian refresh dan pastikan tidak menghidupkan kembali room yang sudah ditinggalkan.

Kalau error, lihat `storage/logs/laravel.log` dan tab Network browser, jangan menempel isi `.env` atau token OAuth.
