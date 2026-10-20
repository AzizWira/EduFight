# Panduan menerapkan PATCH EduFight v1.0.1 (Windows + localhost + ngrok)

## Persiapan

1. Berhenti dulu dari server `php artisan serve` (`Ctrl+C`).
2. Backup folder `D:\gawean\EduFight` dan `.env` saat ini. Jangan mengganti `.env` menggunakan file dari ZIP.
3. Ekstrak `EduFight-Laravel-v1.0.1-PATCH.zip`. Salin isi folder **`EduFight-Laravel-v1.0.1` di dalam ZIP** ke root `D:\gawean\EduFight` dengan pilihan overwrite file yang sudah ada. File lain dan data MySQL tidak perlu dihapus.
4. Pastikan `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` dan `GEMINI_API_KEY` yang valid masih tersimpan di `.env`.

## Google login untuk domain ngrok yang kamu pakai

Di Google Cloud Console -> Google Auth Platform -> Clients -> OAuth client EduFight, pastikan dua Redirect URI ini tersimpan **persis**:

```
http://127.0.0.1:8000/auth/google-callback.php
https://hula-backless-uninvited.ngrok-free.dev/auth/google-callback.php
```

Di `D:\gawean\EduFight\.env` (nilai rahasia tetap dari akunmu):

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=https://hula-backless-uninvited.ngrok-free.dev
TRUSTED_PROXIES=127.0.0.1,::1
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=false

GOOGLE_CLIENT_ID=ISI_DARI_GOOGLE
GOOGLE_CLIENT_SECRET=ISI_DARI_GOOGLE
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google-callback.php
GOOGLE_ADDITIONAL_REDIRECT_URIS=https://hula-backless-uninvited.ngrok-free.dev/auth/google-callback.php
```

**Mengapa `SESSION_SECURE_COOKIE=false` di contoh ini?** Agar pengujian kedua alamat localhost (HTTP) dan ngrok (HTTPS) tetap dapat berlangsung di browser yang sama. Ini khusus **development**. Saat deploy ke domain HTTPS produksi, gunakan `SESSION_SECURE_COOKIE=true`, hanya daftar callback domain produksi, dan `APP_DEBUG=false`.

Kedua callback bisa memiliki format konvensional `/auth/google/callback` **jika** route dan daftar Google Console + `.env` seluruhnya menggunakan format itu. Patch tetap mendukung path `.php` lama tanpa perlu menggantinya sekarang.

**PENTING**: jangan mengakses lewat `localhost:8000` (tanpa IP) jika hanya mendaftarkan `127.0.0.1:8000`; keduanya dianggap origin berbeda.

## Perintah PowerShell

```powershell
cd D:\gawean\EduFight
php artisan optimize:clear
php artisan route:list --path=auth
php scripts/check-question-regression.php
php scripts/check-quiz-flow.php
php artisan serve --host=127.0.0.1 --port=8000
```

Pada PowerShell kedua (pastikan ngrok sudah login/terinstal):

```powershell
ngrok http 8000
```

Buka **`https://hula-backless-uninvited.ngrok-free.dev/`** (URL tersebut hanya benar selama endpoint ngrok masih milikmu/aktif). Klik login Google, pilih akun, pastikan browser kembali ke **domain ngrok yang sama** dan profil tampil. Uji juga dari `http://127.0.0.1:8000/` secara terpisah. Jika alamat ngrok berubah, ganti `.env` dan Google redirect yang terkait.

## Uji kuis

1. Login sebagai pengguna valid.
2. Buka Buat Kuis AI, pilih topik Aljabar, 5 soal dan klik Generate.
3. Pastikan jumlah pertanyaan 5 dan preview tampil.
4. Klik Regenerate dan periksa ada perubahan pertanyaan (tidak boleh persis sama dengan riwayat sesi).
5. Bila API menolak kunci, kuota, atau model, lihat notifikasi dan cek bagian terakhir `storage/logs/laravel.log` tanpa membagikan kuncinya.

## Jika masih gagal

- Error 409 saat klik Google: origin yang terbaca Laravel tidak sama dengan daftar `GOOGLE_*_REDIRECT_URIS`. Pastikan `TRUSTED_PROXIES=127.0.0.1,::1`, URL ngrok, dan Google Console benar, kemudian `php artisan optimize:clear`.
- Error 400 `redirect_uri_mismatch` di Google: `redirect_uri` dari link Google tidak terdaftar persis di OAuth client yang sama.
- Sesi login tidak cocok: cookie terpisah antara localhost/ngrok; login harus dimulai dan diakhiri di domain yang sama, bersihkan cookie lama domain terkait.
- Error token Google: baca log Laravel untuk kategori masalah dan pastikan client ID/secret benar.
- Gemini 401/403: API key bermasalah atau tidak memiliki akses. Gemini 404: model salah. Gemini 429: kuota habis.
- Jangan gunakan API key Gemini lama yang sudah pernah tertulis di HTML frontend; buat/rotasi key baru.

**Tidak diperlukan `php artisan migrate:fresh` maupun penghapusan database.** Patch ini hanya memperbaiki kode dan contoh konfigurasi.
