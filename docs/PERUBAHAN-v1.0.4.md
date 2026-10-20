# EduFight v1.0.4 — Perbaikan generate soal topik bebas

Tanggal: 20 Oktober 2026.

## Masalah yang diperbaiki

- Topik seperti `matematika`, `matematika tingkat SD`, dan bahkan preset dapat gagal walaupun Gemini telah mengembalikan beberapa soal bagus.
- v1.0.3 menolak satu batch jika *satu* soal memiliki `hint` kosong, indeks jawaban berbentuk huruf/string, jumlah respons berbeda sedikit, atau satu soal berulang.
- Respons `questions: [...]` atau code fences dapat gagal pada sebagian keluaran AI.
- Saat generate gagal, topik terakhir untuk preview berhasil dapat tertimpa topik baru yang gagal.

## Perubahan

1. `app/Support/Quiz.php`: parser dan validator per-soal; normalisasi indeks jawaban yang tidak ambigu, opsi benar/salah, serta petunjuk kosong.
2. Menerima JSON array atau object `questions`/`items`/`quiz`; penanganan JSON tidak lengkap eksplisit.
3. Mengambil **hanya soal valid**; bila jumlah belum cukup, meminta batch soal tambahan (maksimal 9 panggilan AI tergantung jumlah soal).
4. Pengulangan soal tetap dicegah terhadap sesi-sesi terdahulu dan batch berjalan; soal tidak pernah dibuat dari teks dummy.
5. Data kuis disimpan ke MySQL **hanya setelah seluruh jumlah soal valid terpenuhi**.
6. Mencatat ringkasan penolakan per jenis ke `storage/logs/laravel.log` tanpa menyimpan API key atau isi jawaban di log.
7. `public/assets/edufight.js`: topik pada preview tidak berubah sampai generasi benar-benar berhasil.
8. `scripts/check-flexible-quiz.php`: tes offline untuk topik bebas, respons parsial, duplikasi, benar/salah, dan regenerasi.

## Batasan

- Validasi **struktur** dan antiduplikasi teks tidak sama dengan pemeriksaan fakta. Model generatif masih bisa salah dalam penjelasan/kunci. Host perlu meninjau preview.
- Topik yang sangat luas dapat menghasilkan variasi konten yang kurang terarah; hal ini berbeda dari bug validasi sebelumnya.
- Soal 15/20 meminta beberapa batch berurutan. Shared hosting yang memiliki batas waktu request rendah mungkin memerlukan optimasi atau antrean asinkron berikutnya.
- Google API **tidak dapat diuji langsung** di lingkungan penyusun ini. Uji lokal dengan `.env` yang sudah berisi Gemini API key aktif.
