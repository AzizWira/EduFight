# EduFight UAT / Blackbox Checklist

Jalankan dengan `.env` yang benar, database sudah migrate+seed, SMTP dan semua API siap. Gunakan minimal 2 perangkat/profil browser (A=host, B=guest). Tulis hasil aktual dan bukti screenshot/log.

| ID | Skenario uji | Ekspektasi |
|---|---|---|
| AUTH-01 | Daftar dengan email aktif | OTP terkirim, pengguna tercipta setelah OTP valid |
| AUTH-02 | OTP salah 5 kali | Ditolak; tidak membuat akun; OTP tidak bisa di-brute-force |
| AUTH-03 | OTP kedaluwarsa >5 menit | Ditolak |
| AUTH-04 | Kirim ulang OTP dalam 60 detik | Ditolak cooldown |
| AUTH-05 | Login ulang dari email sama | Masuk ke akun sama, XP/Badge tersimpan |
| AUTH-06 | Login Google (email sama dengan OTP) | Akun terkait tanpa menciptakan duplikat |
| AUTH-07 | Google OAuth callback state salah | Ditolak |
| AUTH-08 | Logout lalu akses endpoint buat room | 401 tanpa sesi |
| AUTH-09 | CSRF token tidak valid | 419 ditolak |
| AI-01 | Generate 5 soal topik Fotosintesis | Ada 5 soal, opsi unik, jawaban valid, penjelasan |
| AI-02 | Regenerate topik dan jumlah sama | Soal baru (tidak identik dengan soal terbaru), quiz ID baru |
| AI-03 | Generate 20 soal sulit | 20 soal; atau error jelas bila model gagal, bukan fallback dummy |
| AI-04 | Mode Benar/Salah | 2 opsi persis: Benar / Salah |
| AI-05 | API Gemini nonaktif/kuota habis | Error informatif, quiz lama tidak tertimpa |
| ROOM-01 | A buat room | Kode room acak 6 karakter; host menjadi peserta pertama |
| ROOM-02 | B gabung kode A | 2 pemain asli terlihat pada kedua browser |
| ROOM-03 | B gabung kode salah | Pesan room tidak ditemukan |
| ROOM-04 | Pemain baru ke-21 | Ditolak saat room penuh |
| ROOM-05 | B mencoba mulai room | 403; hanya host yang boleh mulai |
| ROOM-06 | A mulai | Kedua browser melihat soal & timer server yang sama |
| ROOM-07 | B refresh lalu gabung ulang menggunakan kode | Member lama tetap tercatat; tidak membuat peserta ganda |
| ROOM-08 | C mencoba gabung setelah game dimulai | Ditolak jika belum terdaftar |
| GAME-01 | A benar dan B salah | Skor hanya A naik, nyawa B berkurang |
| GAME-02 | Jawab soal sama dua kali | Jawaban kedua ditolak |
| GAME-03 | Ubah skor melalui devtools | Server tetap menampilkan skor terverifikasi |
| GAME-04 | Tidak menjawab hingga timer habis | Tercatat sebagai timeout; nyawa berkurang |
| GAME-05 | Uji 50:50, hint, +10 detik | Berlaku sekali; +10s hanya host dan memengaruhi satu room |
| GAME-06 | Coba jawaban/powerup setelah deadline | Ditolak server |
| GAME-07 | Semua soal selesai | Leaderboard skor benar; room ditandai finished |
| BADGE-01 | Mendapat ≥500 poin | Unlock Quiz Master satu kali saja; XP bertambah |
| BADGE-02 | 3 jawaban cepat berturut-turut <3 detik | Speed Demon unlock |
| BADGE-03 | Selesaikan seluruh 5 soal benar | Perfect Score unlock |
| BADGE-04 | Total XP ≥5000 | Knowledge Hero unlock |
| BADGE-05 | Juara dengan nyawa 1 | Comeback King unlock |
| BADGE-06 | Keluar dan login ulang | Badge, level, statistik tetap tersimpan |
| REALTIME-01 | A/B online, Pusher aktif | Update lobby/game ditampilkan tanpa manual reload |
| REALTIME-02 | Pusher down sesaat | Polling cadangan masih menyinkronkan state |
| QR-01 | Scan link room di browser yang didukung | Menghubungkan ke room sesuai kode |
| DEPLOY-01 | Akses domain HTTPS | Aplikasi normal, CSS & JS termuat, tidak bisa akses `.env` |
| DEPLOY-02 | Database mati/API key salah | Pesan kegagalan aman; rahasia tidak tampil |

Catatan: kualitas soal AI dan relevansi jawaban perlu diperiksa manual oleh manusia, terutama pada topik khusus.
