# Perubahan EduFight — Laravel 13 v1.0.0

**Basis awal:** satu berkas `EduFight.html` statis dengan JS internal, pemain simulasi, badge hardcoded, dan fallback pertanyaan generik.

**Versi baru:** proyek Laravel dengan halaman Blade untuk HTML dan satu JS asset, API Laravel, Auth Laravel, database migration + badge seeder, serta layanan eksternal berbasis `.env`.

1. Tampilan utama Pixel RPG dipertahankan.
2. Login/daftar menggunakan OTP email dan Google OAuth; sesi browser Laravel.
3. Room 6 karakter, host/peserta sebenarnya, kuota 20 pemain, validasi membership.
4. Data room, skor, jawaban, XP, badge, statistik tersimpan dalam MySQL.
5. Sinkronisasi room menggunakan Pusher private channel + polling 3 detik.
6. Timer dan perhitungan skor dinilai backend; timeout kehilangan nyawa.
7. Badge dipicu oleh kriteria nyata dan XP diberikan 1x per pencapaian.
8. Soal Gemini disimpan, variasi regenerate diperketat, fallback dummy dihapus.
9. Gemini/API/SMTP/Pusher/Google secret dikeluarkan dari frontend.
10. Prosedur instalasi + UAT blackbox disertakan.

**Catatan migrasi:** karena proyek sumber bukan aplikasi Laravel, patch tidak dapat diterapkan dengan menimpa satu file HTML. Pakai `EduFight-Laravel-v1.0.0.zip` sebagai root proyek baru. ZIP patch berisi file aplikasi inti yang dibuat/diubah, berguna untuk review atau pemindahan ke scaffold Laravel yang sama.
