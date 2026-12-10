# EduFight — Laravel 13 + MySQL + Pusher (v1.0.5)

Pengembangan aplikasi dari `EduFight.html` (prototype) menjadi aplikasi Laravel. Tampilan pixel-game dipertahankan, sementara identitas pengguna, soal AI, room, skor, dan badge dilayani backend.

**Rilis v1.0.5 (22 Oktober 2026):** memperbaiki login Google HTTP 409 akibat reverse proxy produksi dan pemulihan otomatis ke room/soal berjalan setelah refresh. Menyimpan Hint/50:50 per soal agar pemulihan konsisten. **Wajib jalankan migration baru (`php artisan migrate --force`)**. Lihat `docs/PANDUAN-PATCH-v1.0.5.md`.

**Rilis v1.0.4 (20 Oktober 2026):** perbaikan generate kuis **topik bebas**; validasi per soal, penyelamatan respons parsial dan pengisian soal kurang melalui panggilan AI tambahan. Tidak memerlukan perubahan `.env` atau migration. Panduan: `docs/PANDUAN-PATCH-v1.0.4.md`.

**Rilis v1.0.2 (20 Oktober 2026):** koreksi urutan bootstrap Laravel saat mendaftarkan trusted proxies; mengatasi `Target class [config] does not exist` pada Artisan. Konfigurasi `.env` dan data MySQL tidak perlu diganti. Panduan: `docs/PANDUAN-PATCH-v1.0.2.md`.

**Riwayat v1.0.1 (20 Oktober 2026):** perbaikan Google OAuth localhost/ngrok serta error `array_map()` saat generate soal. Panduan khusus: `docs/PANDUAN-PATCH-v1.0.1.md` dan `docs/PERUBAHAN-v1.0.1.md`.

## Yang diimplementasikan

- Login/daftar **tanpa password**: 6-digit OTP email (5 menit, batas percobaan, cooldown pengiriman), sesi Laravel, logout.
- Google OAuth 2.0 dengan state, nonce, pemeriksaan ID token dan pengikatan akun berdasar email terverifikasi. Callback localhost/ngrok dipilih berdasarkan origin yang benar-benar diakses (hanya dari daftar redirect yang dikonfigurasi).
- Gemini API di sisi server, validasi JSON + jumlah soal + jawaban, batch tambahan apabila ada soal ditolak, larangan ulang soal terbaru, dan **error eksplisit** jika generate gagal. Tidak lagi menampilkan pertanyaan palsu sebagai fallback.
- Room 6 karakter (maksimum **20 pemain**), role host/peserta, sinkronisasi lobi dan soal, jawaban sekali per soal, timer 15 detik dari server, penalti timeout, anti-double submit, skor/server-side leaderboard.
- Pusher private-channel dengan autentikasi anggota room, tambahan polling 3 detik (berjalan juga tanpa Pusher namun lebih lambat).
- Badge + XP dan statistik profil tersimpan di MySQL. Seed hanya master badge, **tidak membuat pengguna atau skor dummy**.
- QR scanner menggunakan BarcodeDetector pada browser yang mendukung; pengguna lain bisa gabung via PIN/link.

## Kebutuhan minimum

- PHP **8.3+**, disarankan PHP 8.4 di Hostinger, ekstensi Laravel (mbstring, PDO MySQL, OpenSSL, cURL, XML, fileinfo), MySQL 8/MariaDB yang kompatibel.
- Composer 2 dan akses SSH untuk `composer install` + `artisan`.
- SMTP aktif, konfigurasi OAuth client Google, Gemini API key, kredensial Pusher Channels **Sandbox/Free**.
- HTTPS/domain sendiri (penting untuk cookie aman + Google OAuth + QR/kamera).
- Laravel tidak memerlukan Blade di seluruh kode frontend: Blade hanya membungkus halaman HTML, sedangkan CSS/JS asli sebagian besar tetap digunakan.

**Paket ZIP berisi source proyek, bukan folder `vendor`/`.env` atau kredensial.** `composer install` perlu koneksi internet. Versi paket terpilih akan dikunci oleh `composer.lock` setelah instalasi pertama; simpan `composer.lock` itu untuk deployment berikutnya.

## Instalasi lokal

1. Ekstrak ZIP dan buka folder `EduFight-Laravel-v1.0.4`.
2. Jalankan:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

3. Buat database MySQL dan isi `DB_*` di `.env`.
4. Konfigurasi `MAIL_*`, `GOOGLE_*`, `GEMINI_*`, `PUSHER_*`. Saat lokal gunakan `APP_URL=http://127.0.0.1:8000` dan `SESSION_SECURE_COOKIE=false`. Untuk penggunaan bersamaan localhost/ngrok, atur `GOOGLE_ADDITIONAL_REDIRECT_URIS` dan `TRUSTED_PROXIES` seperti di `docs/PANDUAN-PATCH-v1.0.1.md`.
5. Jalankan:

```bash
php artisan migrate --seed
php artisan serve
```

6. Kunjungi http://127.0.0.1:8000 dan uji alur sesuai `docs/UAT-CHECKLIST.md`.

## Deployment Hostinger shared hosting

**Gunakan PHP 8.4. Jangan tempatkan folder proyek Laravel langsung sebagai document root!** Cukup `public/` yang boleh diakses browser. Direkomendasikan structure:

```text
~/domains/edufight.example.com/
  app/             # composer.json, .env, vendor, routes, storage, dll.
  public_html/     # diarahkan / symlink ke app/public
```

1. Buat domain/subdomain di Hostinger, enable SSL, pilih PHP 8.4 dan siapkan database MySQL.
2. Upload dan extract source ke folder `app` (misal `~/domains/DOMAIN/app`).
3. Dari SSH dan folder `app`, jalankan:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
cp .env.example .env
php artisan key:generate
```

4. Edit `.env`: `APP_URL=https://DOMAIN`, `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, semua `DB_*`, SMTP, Google OAuth, Pusher, Gemini.
5. Jalankan:

```bash
php artisan migrate --seed --force
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
```

6. Di hPanel atur document root menjadi `app/public` bila fitur tersedia. Jika tidak, **setelah mem-backup dan memindahkan isi `public_html` lama**, arahkan `public_html` ke `app/public` dengan symlink sesuai kemampuan Hostinger. Contoh (jalankan di direktori domain, JANGAN secara otomatis pada situs yang berisi data lama):

```bash
# Pastikan public_html asli sudah dicadangkan dan tidak ada situs aktif
ln -s "$HOME/domains/DOMAIN/app/public" "$HOME/domains/DOMAIN/public_html"
```

7. Pastikan `storage/` dan `bootstrap/cache` bisa ditulis user PHP. Jangan memberi permission 777.
8. Buka website melalui HTTPS, tes OTP, Google callback, Gemini dan 2 browser (host vs peserta).

**Composer/install di komputer pembuat juga boleh**, kemudian upload beserta folder `vendor` dan `composer.lock` yang dibangun untuk PHP & ekstensi server yang kompatibel. ZIP ini sengaja tidak mengandung vendor agar ringan.

## Konfigurasi OAuth Google

- Google Cloud Console → buat OAuth Web Application.
- Authorized redirect URI harus **identik** dengan salah satu URI di `GOOGLE_REDIRECT_URI` atau `GOOGLE_ADDITIONAL_REDIRECT_URIS`, contohnya `https://edufight.example.com/auth/google-callback.php`.
- Untuk localhost dan ngrok, gunakan origin yang sama dari halaman login sampai callback; Laravel memilih redirect yang cocok dari daftar server. Untuk ngrok, set `TRUSTED_PROXIES=127.0.0.1,::1`. Dua opsi path (`/auth/google-callback.php` maupun `/auth/google/callback`) sama-sama tersedia.
- Callback sukses/gagal mengarahkan kembali ke origin tersebut, tidak lagi memaksa localhost.
- Perhatikan test users/publishing status bila consent screen masih Testing.
- Masukkan Client ID dan Client Secret ke `.env` (jangan ke JS/HTML).

## Pusher Channels — paket Free

- Daftar di https://pusher.com/channels/pricing/, buat **Channels App** dalam paket gratis.
- Isi `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER`.
- Aplikasi membuat private channel per room, tanpa menjalankan WebSocket server di shared hosting.
- Jika Pusher belum dikonfigurasi, polling tetap dapat berjalan 3-detik **untuk uji terbatas**; untuk target multiplayer real-time pasang Pusher.
- Perhatikan limit koneksi dan pesan di dashboard Pusher. Jangan mencantumkan limit gratis sebagai jaminan permanen tanpa mengecek paket.

## Gemini

- `GEMINI_API_KEY` wajib ada untuk generate soal.
- Model disetel lewat `GEMINI_MODEL` (default `gemini-3.5-flash-lite`; pilih model lain jika akun API mendukung).
- Diagnostik model: `php artisan edufight:gemini-models` melihat daftar model yang mendukung `generateContent`, dan `php artisan edufight:gemini-models --probe` menguji model yang dipilih dengan permintaan pendek (mengonsumsi kuota).
- HTTP 404 dapat terjadi jika model tidak tersedia untuk API key/proyek meskipun model tertulis pada dokumentasi resmi; daftar model dan uji generate memberi petunjuk lebih akurat.
- Bila API error/kuota habis, website **tidak** memberikan soal template dummy. Informasi kegagalan ditampilkan, detail teknis tersimpan di `storage/logs/laravel.log`.
- **ROTASI API key Gemini lama!** File EduFight HTML yang pertama kali diserahkan berisi string kunci API di JavaScript sehingga tidak boleh dianggap privat.
- Pola soal baru menggunakan riwayat topik pengguna; server menolak pengulangan kalimat identik di batch terbaru. Keragaman semantik tidak dapat dijamin 100% oleh model generatif.

## Privasi / pengamanan

- Sesi Laravel terenkripsi dan dilindungi CSRF; sesi dirotasi setelah login/logout.
- OTP disimpan sebagai HMAC, bukan plaintext; ada batas pengiriman dan upaya verifikasi.
- Pusher secret, Gemini key, Google secret, SMTP password hanya ada di `.env` backend.
- Data hasil per pemain diberikan hanya kepada member room; kunci jawaban tidak diberikan sebelum peserta menjawab / hasil akhir.
- Pembuat soal bisa melihat preview benar/salah karena dia host. Untuk ujian kompetitif formal, dapat dipertimbangkan opsi sembunyikan jawaban dari host.
- Hapus `.env` dari shared file, nonaktifkan `APP_DEBUG` saat produksi, aktifkan SSL, batasi akses database, backup rutin.

## Batasan yang perlu dicatat

- Fungsionalitas harus dites end-to-end dengan kredensial nyata dan dua sesi browser setelah `composer install` + migrate. Paket ini telah melalui pemeriksaan sintaks PHP/JS dan inspeksi statis, **belum melalui pengujian runtime Laravel** karena lingkungan pembuat ZIP tidak memiliki Composer/vendor serta koneksi ke layanan eksternal.
- Kode saat ini memakai Tailwind CDN (mengikuti desain prototype). Untuk trafik produksi tinggi, CSS dapat dikompilasi secara lokal pada iterasi berikutnya.
- BarcodeDetector hanya tersedia di browser tertentu; input kode/link room tetap menjadi alternatif.
- Revisi visual pixel RPG: ilustrasi berlapis, animasi lingkungan/karakter, ikon SVG utama, musik chiptune sintetis, dan volume aktif. Lihat `docs/REVISI-VISUAL-v2.md`.
- Timer/game dipicu saat API room dipanggil (polling/push). Jika semua browser keluar, transisi permainan diproses saat request berikutnya, bukan daemon worker.
- Paket OTP/Google/Gemini/Pusher pihak ketiga mungkin memiliki limit/biaya di luar hosting.

Lihat `docs/UAT-CHECKLIST.md`, `docs/PERUBAHAN-v1.0.4.md`, `docs/STRUKTUR.md`.


## Verifikasi bootstrap / proxy v1.0.2

```powershell
php scripts/check-bootstrap-proxy.php
php artisan about
php artisan optimize:clear
php artisan serve
```

Jika `php artisan about` berhasil, berarti Laravel sudah melewati tahap bootstrap yang sebelumnya fatal. Jangan jalankan `migrate:fresh`; tidak ada perubahan database.


## Perbaikan Gemini 404 v1.0.3

Lihat `docs/PANDUAN-PATCH-v1.0.3.md`. Patch ini **tidak mengubah `.env` lokalmu secara otomatis**; untuk proyek lama, set `GEMINI_MODEL=gemini-3.5-flash-lite`, lalu `php artisan optimize:clear`. Jalankan `php artisan edufight:gemini-models` untuk melihat model yang bisa dicoba dan `--probe` untuk memverifikasi kemampuan generate.
