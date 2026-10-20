# Struktur Proyek

```text
app/
  Http/Controllers/
    Controller.php          Dasar controller
    PageController.php      Home / tampilan
    LoginController.php     OTP + Google OAuth + sesi
    EduFightController.php  Endpoint kuis/game/profile/badge
  Models/User.php           Model autentikasi Laravel
  Providers/AppServiceProvider.php
  Support/
    Engine.php              Adaptor SQL & utilitas backend
    Game.php                Logika multiplayer/server-authoritative
    Quiz.php                Integrasi Gemini + anti-repeat
    Pusher.php              Autentikasi + emit private event
bootstrap/                  Bootstrap Laravel
config/                     Pengaturan Laravel, variabel .env
routes/web.php              URL halaman + API + OAuth
database/migrations/        Skema MySQL
database/seeders/           Master badge (tanpa pemain dummy)
resources/views/            HTML EduFight sebagai Blade
public/assets/             JavaScript EduFight
public/index.php            Entry-point framework (webroot)
docs/                       Panduan instalasi, perubahan, UAT
```

Endpoint tetap kompatibel dengan UI: `GET /api.php?action=me` dan `POST /api.php?action=<action>`. Semua request dikendalikan Laravel `web` middleware (sessions, cookie encryption, CSRF).

Sistem ini memakai Laravel untuk routing, auth, Mail, Http client, validasi, rate limiting, migrations dan konfigurasi. Aturan game historis sengaja dipindah sebagai modul namespaced PHP agar tidak mengubah mekanisme permainan tanpa kebutuhan.
