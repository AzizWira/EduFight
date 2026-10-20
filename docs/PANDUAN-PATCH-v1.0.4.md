# Pemasangan Patch v1.0.4

Basis: EduFight Laravel v1.0.3. Patch tidak mengubah tabel database, kredensial, atau rute autentikasi.

1. Backup direktori proyek `D:\gawean\EduFight` dan database sebagaimana prosedur backup kamu.
2. Ekstrak `EduFight-Laravel-v1.0.4-PATCH.zip`.
3. Salin file dalam ZIP ke akar `D:\gawean\EduFight\`, **pertahankan struktur folder** dan overwrite bila diminta.
4. **Jangan menyalin `.env` dari versi apa pun**; patch tidak berisi `.env`.
5. Buka PowerShell di folder proyek:

```powershell
cd D:\gawean\EduFight
php artisan optimize:clear
php scripts/check-question-regression.php
php scripts/check-quiz-flow.php
php scripts/check-flexible-quiz.php
php artisan serve
```

6. Login, buka menu AI Quiz, pilih **5 soal / pilihan ganda** kemudian coba:
   - `matematika tingkat SD`
   - `aljabar kelas 7`
   - preset `Fotosintesis Tumbuhan`
   - ulangi `regenerate` pada topik sama, periksa tidak ada soal identik.
7. Uji juga **Benar / Salah** dan opsi 10/15/20 bila dibutuhkan. Semua harus berjumlah sesuai pilihan.
8. Bila masih gagal, lihat bagian bawah `storage/logs/laravel.log` dan `php artisan edufight:gemini-models --probe` (memakai kuota API). Jangan membagikan API key/credential di log.

## Tidak perlu dijalankan

- `migrate:fresh`, penghapusan database, atau reset kredensial.
- Konfigurasi ulang Google/Pusher jika keduanya sudah berfungsi.

## Catatan

Pengujian skrip di atas adalah simulasi. API Gemini dan database pengguna sebenarnya baru dapat dipastikan berfungsi melalui pengujian di perangkat pengguna.
