# EduFight v1.0.5 — Google OAuth Production dan Resume Game

## Penyebab dan perbaikan

1. **HTTP 409 pada `/auth/google-start.php` di Hostinger**: pemeriksaan callback membandingkan skema `https` dari `.env` dengan `http` yang terlihat dari reverse proxy Hostinger. Kini callback dipilih hanya dari daftar Google redirect yang secara eksplisit diizinkan dan dicocokkan menggunakan **hostname** (serta port eksplisit untuk localhost). Tidak ada redirect yang dibangun dari header Host/X-Forwarded-Host sewenang-wenang. `state` dan `nonce` OAuth tetap diverifikasi di callback.
2. **Refresh halaman selama game mengembalikan pemain ke awal/lobby**: state awal JavaScript tidak lagi menjadi sumber kebenaran. Setelah login dan setiap refresh, klien meminta `resume-room` dan server mencari room aktif yang benar-benar diikuti akun tersebut. Menggunakan room terakhir di browser sebagai preferensi, lalu fallback ke room aktif dari MySQL. Status `playing` -> kembali ke soal berjalan; `lobby` -> lobby; hasil `finished` -> leaderboard jika room terakhir diketahui.
3. **Progres peserta tidak direset**: skor, nyawa, jawaban, soal aktif, waktu kedaluwarsa pertanyaan, dan power-up dipulihkan dari state server. Hint dan eliminasi 50:50 saat soal tersebut aktif juga dipulihkan melalui kolom tambahan di `room_players`.
4. **Cache browser**: versi asset JavaScript dinaikkan ke `v1.0.5-oauth-resume`.

## Batasan

- Timer tetap mengikuti waktu server: **refresh tidak menjeda atau mengulang hitungan mundur**. Jika batas waktu terlewat saat offline, server dapat mencatat timeout sesuai mekanisme game.
- `resume-room` hanya mengembalikan room yang benar-benar memiliki catatan keanggotaan pemain. Jika beberapa room masih terbuka, server menggunakan preferensi terakhir di browser atau prioritas room `playing` terbaru.
- `GOOGLE_REDIRECT_URI` di produksi harus menunjuk domain produksi yang didaftarkan di Google Cloud Console. Patch tidak bisa memperbaiki konfigurasi callback yang tidak terdaftar.
- Tes kode dan simulasi telah dilakukan offline; OAuth Google asli, MySQL produksi dan gameplay lewat perangkat berbeda perlu UAT pada lingkungan Hostinger.
