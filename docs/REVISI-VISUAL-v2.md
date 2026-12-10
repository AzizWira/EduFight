# EduFight — revisi visual pixel RPG

Revisi lokal 11 Desember 2026, berdasarkan referensi desain yang diberikan.

- Landing page memakai ilustrasi kerajaan malam, kastil, pegunungan, tiga karakter, tombol utama besar, serta menu permainan di bagian atas.
- Awan bergerak, bintang berkelip, karakter bergerak saat diam, pohon dan rumput bergoyang, serta kunang-kunang bergerak. Animasi berhenti ketika tab tidak aktif dan mengikuti `prefers-reduced-motion`.
- Tema panel, tombol, input, pengaturan, profil, lobi, soal, leaderboard, hasil, dan reward diperbarui bersama.
- Ikon utama berupa SVG langsung di HTML, tanpa penggantian ikon setelah halaman dimuat. Ikon lain yang sudah ada tetap memakai Font Awesome.
- Musik latar berupa melodi chiptune sintetis lokal, diaktifkan lewat tombol pengguna. Volume memengaruhi musik dan efek suara. Volume serta pilihan efek suara disimpan pada browser.
- Beranda dapat dilihat sebelum login. Membuat kuis atau bergabung room tetap memerlukan login; akses API tetap memakai autentikasi yang sudah ada.

## File dan aset

- `public/assets/fantasy.css`: tema dan breakpoint responsif.
- `public/assets/fantasy.js`: animasi dekoratif, pengaturan audio, serta interaksi popup.
- `public/assets/fantasy/kingdom.png`: ilustrasi latar.
- `public/assets/fantasy/party.png`: atlas tiga karakter, ditampilkan sebagai tiga lapisan dengan rasio yang dipertahankan.
- `public/assets/fantasy/cloud.png` dan `tree.png`: lapisan transparan yang dianimasikan terpisah.
- `resources/views/edufight.blade.php`: susunan halaman dan ikon SVG.
- `docs/fantasy-asset-prompts.json`: prompt lengkap keempat ilustrasi. Dibuat menggunakan tool image_gen bawaan; bukan CLI/API key lokal.

## Menjalankan

```powershell
php artisan serve --host=127.0.0.1 --port=8015
```

Buka http://127.0.0.1:8015. Gunakan refresh paksa jika browser masih menyimpan aset lama.

## Pemeriksaan

- PHPUnit: 9 tes, 17 assertion, lulus.
- Pemeriksaan sintaks JavaScript, bootstrap Laravel, pemulihan room backend, dan pemulihan tampilan setelah refresh: lulus.
- Pemeriksaan browser pada lebar 320, 390, 768, dan 1440 piksel. Tata letak HP mencakup beranda, login, formulir kuis, PIN room, lobi, soal, leaderboard, hasil, dan reward.
- Perbaikan khusus HP: HUD nyawa/timer, toolbar power-up, judul formulir, kode room, kartu hasil, tombol reward, dan tab leaderboard.
- Pengujian alur permainan visual menggunakan server fixture lokal `scripts/preview-fantasy.py` pada port 8016. Server ini hanya mengikat localhost, tidak memakai database, dan tidak menjadi bagian dari rute produksi. Semua data di sana sintetis.
- OTP, OAuth Google, Gemini, dan multiplayer dengan dua pengguna nyata belum diuji ulang sebagai bagian revisi visual ini.

## Kondisi lokal yang sudah ada

Pengecekan `migrate:status` menemukan migration `2026_10_22_000000_add_powerup_resume_to_room_players` belum dijalankan. Migration itu berasal dari fitur pemulihan room sebelumnya. Revisi visual ini tidak menjalankan migration atau mengubah data pemain. Sebelum UAT room nyata, jalankan migration yang sudah ada dengan `php artisan migrate`.

Perubahan lokal yang sudah ada pada `docs/STRUKTUR.md` dan status staging file LSP di `storage/framework` dipertahankan.
