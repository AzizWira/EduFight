# EduFight Laravel v1.0.1 — Perbaikan OAuth & Generator Kuis

## A. Perbaikan login Google

**Masalah v1.0.0**: Saat membuka via ngrok, proses login dapat kembali ke `http://127.0.0.1:8000/` atau menampilkan `Login Google gagal` akibat domain asal, callback, dan cookie sesi berbeda.

**Perubahan:**

- Redirect sukses **dan** gagal sekarang diarahkan ke **origin callback terdaftar** yang memulai login, bukan `redirect('/')` yang bergantung pada konfigurasi URL lokal/proxy.
- Login memilih callback yang cocok dengan origin browser. Daftar diperoleh hanya dari konfigurasi server (`GOOGLE_REDIRECT_URI` serta `GOOGLE_ADDITIONAL_REDIRECT_URIS`); tidak menerima redirect arbitrer dari browser.
- Callback yang dipilih disimpan di sesi dan **harus sama** saat tukar `code` dengan Google. State, nonce, expired 10 menit, dan identitas Google tetap diverifikasi.
- Jika user mengakses origin yang tidak dikonfigurasi, request ditolak lebih awal dengan pesan pengaturan yang jelas, bukan memulai OAuth yang pasti gagal.
- Dukungan trusted proxies lewat `TRUSTED_PROXIES` agar Laravel mengenali `https://` dari ngrok, tanpa membuka kepercayaan ke semua proxy.
- Alias route konvensional `/auth/google` dan `/auth/google/callback` ditambahkan, sementara `/auth/google-start.php` dan `/auth/google-callback.php` tetap berfungsi untuk konfigurasi Google yang sudah dipakai.
- `SESSION_DOMAIN` dikosongkan akan diartikan host-only cookie. Contoh `.env` sekarang aman untuk localhost (development).
- Pesan error OAuth bersifat spesifik tanpa membocorkan client secret, authorization code atau ID token. Detail kategori error dicatat di `storage/logs/laravel.log`.

**Penggunaan terpisah untuk local dan ngrok**: Kedua redirect harus didaftarkan di Google Cloud Console. Cookie localhost dan ngrok adalah sesi browser yang **berbeda**, tetapi masing-masing login dapat berhasil jika host sebelum/sesudah OAuth konsisten.

## B. Perbaikan AI generate / regenerate

**Masalah v1.0.0**: `array_map('normalized_question', ...)` mencoba memanggil fungsi global, padahal fungsi dideklarasikan sebagai `App\Support\normalized_question`. Saat generate, PHP mengeluarkan `array_map(): Argument #1 ($callback) must be a valid callback`.

**Perubahan:**

- Callback diganti dengan closure eksplisit dalam `normalize_question_list()` yang memanggil fungsi bernamespace benar.
- Normalisasi pertanyaan sebelumnya dan opsi jawaban kini konsisten, serta mampu mendeteksi duplikasi string yang berbeda tanda baca/huruf besar.
- Kode error Gemini 400/401/403/404/429/5xx memiliki pesan yang lebih jelas (model, key, kuota, status layanan).
- Saat regenerate gagal, preview kuis sebelumnya tidak lagi menghilang permanen, sehingga user bisa mencoba lagi tanpa kehilangan sesi berhasil.
- Tanpa soal dummy/fallback palsu. Variasi diupayakan melalui riwayat soal + seed, tetapi kesamaan semantik yang tidak identik tetap mungkin — model generatif tidak menjamin keunikan 100%.
- `error_log` diganti Laravel Log agar mudah ditelusuri pada `storage/logs/laravel.log`.
- Query Gemini tetap di backend; jangan memasukkan API key ke HTML/JS.

## C. Pemeriksaan yang tersedia

Tanpa Composer atau akun layanan eksternal, dapat dijalankan:

```powershell
php scripts/check-question-regression.php
php scripts/check-quiz-flow.php
```

Setelah Composer terinstal:

```powershell
php artisan test --filter=QuestionNormalizationTest
php artisan test --filter=GoogleOAuthOriginsTest
```

### Status verifikasi

- **Lulus**: seluruh file PHP diperiksa sintaks `php -l`, JS `node --check`, test normalisasi offline, dua putaran generate/regenerate dengan Gemini dan DB simulasi.
- **Belum diuji langsung**: OAuth Google sungguhan, koneksi Gemini sungguhan, konfigurasi sesi/ngrok pengguna, SMTP, database MySQL nyata, Pusher, dua pemain. Ini membutuhkan kredensial dan server lokal pengguna.

## D. Batasan patch

Patch ini tidak mengganti database atau memerlukan `migrate:fresh`. Tidak ada migration baru. **Jangan menimpa `.env` milik proyekmu.** File `.env.example` adalah referensi pengaturan.
