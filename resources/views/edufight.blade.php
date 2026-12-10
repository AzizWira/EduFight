<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduFight - Belajar Jadi Seru, Kuis Jadi Adu!</title>
    <meta name="theme-color" content="#090d16">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Retro Gaming & Clean Body Text -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&family=Press+Start+2P&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --pixel-border-color: #0b0f19;
            --bg-dark-navy: #0f172a;
            --panel-bg: #1e1b4b;
            --panel-border: #4338ca;
            --accent-gold: #fbbf24;
            --accent-green: #10b981;
            --accent-red: #f43f5e;
            --accent-blue: #3b82f6;
            --accent-purple: #a855f7;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #090d16;
            color: #f8fafc;
            user-select: none;
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 50% 20%, rgba(67, 56, 202, 0.25) 0%, transparent 60%),
                radial-gradient(circle at 80% 80%, rgba(168, 85, 247, 0.15) 0%, transparent 50%);
        }

        .font-pixel {
            font-family: 'Press Start 2P', cursive;
            line-height: 1.4;
        }

        .font-silkscreen {
            font-family: 'Silkscreen', cursive;
        }

        /* RETRO PIXEL CONTAINER & BORDER EFFECTS */
        .pixel-box {
            background-color: var(--panel-bg);
            border: 4px solid #000;
            box-shadow: 
                inset -4px -4px 0px 0px rgba(0, 0, 0, 0.4),
                inset 4px 4px 0px 0px rgba(255, 255, 255, 0.15),
                6px 6px 0px 0px #000;
            border-radius: 8px;
            position: relative;
        }

        .pixel-box-gold {
            background-color: #78350f;
            border: 4px solid #000;
            box-shadow: 
                inset -4px -4px 0px 0px rgba(0, 0, 0, 0.5),
                inset 4px 4px 0px 0px rgba(254, 240, 138, 0.3),
                6px 6px 0px 0px #000;
            border-radius: 8px;
        }

        .pixel-box-dark {
            background-color: #0f172a;
            border: 3px solid #334155;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.6), 4px 4px 0px #000;
            border-radius: 6px;
        }

        /* RETRO BUTTONS */
        .pixel-btn {
            font-family: 'Press Start 2P', cursive;
            font-size: 0.75rem;
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 1.25rem;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #fff;
            border: 3px solid #000;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.08s ease;
            text-shadow: 2px 2px 0px #000;
        }

        .pixel-btn-yellow {
            background: linear-gradient(to bottom, #fbbf24 0%, #d97706 100%);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 5px 0 #78350f, 0 8px 0 #000;
            color: #fff;
        }

        .pixel-btn-yellow:hover {
            transform: translateY(2px);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 3px 0 #78350f, 0 6px 0 #000;
            filter: brightness(1.1);
        }

        .pixel-btn-yellow:active {
            transform: translateY(5px);
            box-shadow: inset 0 2px 0 rgba(0,0,0,0.4), 0 0 0 #78350f, 0 3px 0 #000;
        }

        .pixel-btn-green {
            background: linear-gradient(to bottom, #34d399 0%, #059669 100%);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 5px 0 #064e3b, 0 8px 0 #000;
        }

        .pixel-btn-green:hover {
            transform: translateY(2px);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 3px 0 #064e3b, 0 6px 0 #000;
            filter: brightness(1.1);
        }

        .pixel-btn-green:active {
            transform: translateY(5px);
            box-shadow: inset 0 2px 0 rgba(0,0,0,0.4), 0 0 0 #064e3b, 0 3px 0 #000;
        }

        .pixel-btn-blue {
            background: linear-gradient(to bottom, #60a5fa 0%, #2563eb 100%);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 5px 0 #1e3a8a, 0 8px 0 #000;
        }

        .pixel-btn-blue:hover {
            transform: translateY(2px);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 3px 0 #1e3a8a, 0 6px 0 #000;
            filter: brightness(1.1);
        }

        .pixel-btn-blue:active {
            transform: translateY(5px);
            box-shadow: inset 0 2px 0 rgba(0,0,0,0.4), 0 0 0 #1e3a8a, 0 3px 0 #000;
        }

        .pixel-btn-red {
            background: linear-gradient(to bottom, #f87171 0%, #dc2626 100%);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 5px 0 #7f1d1d, 0 8px 0 #000;
        }

        .pixel-btn-red:hover {
            transform: translateY(2px);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 3px 0 #7f1d1d, 0 6px 0 #000;
        }

        .pixel-btn-purple {
            background: linear-gradient(to bottom, #c084fc 0%, #9333ea 100%);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 5px 0 #581c87, 0 8px 0 #000;
        }

        .pixel-btn-purple:hover {
            transform: translateY(2px);
            box-shadow: inset 0 3px 0 rgba(255,255,255,0.4), inset 0 -3px 0 rgba(0,0,0,0.3), 0 3px 0 #581c87, 0 6px 0 #000;
        }

        .pixel-btn-dark {
            background: linear-gradient(to bottom, #475569 0%, #1e293b 100%);
            box-shadow: inset 0 2px 0 rgba(255,255,255,0.2), inset 0 -2px 0 rgba(0,0,0,0.4), 0 4px 0 #0f172a, 0 6px 0 #000;
            color: #cbd5e1;
        }

        .pixel-btn-dark:hover {
            transform: translateY(2px);
            box-shadow: inset 0 2px 0 rgba(255,255,255,0.2), inset 0 -2px 0 rgba(0,0,0,0.4), 0 2px 0 #0f172a, 0 4px 0 #000;
            color: #fff;
        }

        @keyframes floatIdle {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(1deg); }
        }

        @keyframes pulseGlow {
            0%, 100% { opacity: 0.8; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.05); }
        }

        @keyframes shakeWrong {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-10px); }
            40%, 80% { transform: translateX(10px); }
        }

        @keyframes popUp {
            0% { transform: scale(0.7); opacity: 0; }
            80% { transform: scale(1.08); }
            100% { transform: scale(1); opacity: 1; }
        }

        .animate-float {
            animation: floatIdle 3.5s ease-in-out infinite;
        }

        .animate-pulse-glow {
            animation: pulseGlow 2s ease-in-out infinite;
        }

        .animate-shake {
            animation: shakeWrong 0.4s ease-in-out;
        }

        .animate-pop {
            animation: popUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        /* CUSTOM SCROLLBAR */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #0f172a;
        }
        ::-webkit-scrollbar-thumb {
            background: #4338ca;
            border-radius: 4px;
            border: 2px solid #000;
        }

        /* MASKED PIN INPUT */
        .pin-digit {
            font-family: 'Press Start 2P', cursive;
            background: #0f172a;
            border: 3px solid #3b82f6;
            box-shadow: inset 2px 2px 4px rgba(0,0,0,0.8);
            color: #fbbf24;
            text-align: center;
            font-size: 1.5rem;
            width: 3.2rem;
            height: 3.8rem;
            border-radius: 6px;
            outline: none;
            transition: all 0.15s ease;
        }
        .pin-digit:focus {
            border-color: #fbbf24;
            box-shadow: 0 0 12px rgba(251, 191, 36, 0.6);
            transform: scale(1.05);
        }

        /* PODIUM STYLING */
        .podium-1 {
            height: 140px;
            background: linear-gradient(to bottom, #f59e0b, #b45309);
            border: 3px solid #000;
            box-shadow: inset 2px 2px 0 rgba(255,255,255,0.4);
        }
        .podium-2 {
            height: 105px;
            background: linear-gradient(to bottom, #94a3b8, #475569);
            border: 3px solid #000;
            box-shadow: inset 2px 2px 0 rgba(255,255,255,0.4);
        }
        .podium-3 {
            height: 80px;
            background: linear-gradient(to bottom, #d97706, #78350f);
            border: 3px solid #000;
            box-shadow: inset 2px 2px 0 rgba(255,255,255,0.4);
        }

        /* CONFETTI CANVAS */
        #confettiCanvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            pointer-events: none;
            z-index: 90;
        }
    </style>
    <style>.pin-digit{width:clamp(2.2rem,11vw,3.2rem);height:3.4rem;font-size:clamp(.8rem,3vw,1.3rem)}.pixel-btn:disabled{opacity:.45;cursor:not-allowed}.hidden{display:none!important}</style>
    <link rel="stylesheet" href="/assets/fantasy.css?v=2.0.1">
</head>
<body class="min-h-screen flex flex-col justify-between selection:bg-yellow-400 selection:text-black">

    <div class="fantasy-world" aria-hidden="true">
        <div class="world-landscape"></div><div class="world-moon"></div>
        <div class="world-stars" id="worldStars"></div>
        <img class="world-cloud cloud-one" src="/assets/fantasy/cloud.png" alt="">
        <img class="world-cloud cloud-two" src="/assets/fantasy/cloud.png" alt="">
        <img class="world-cloud cloud-three" src="/assets/fantasy/cloud.png" alt="">
        <div class="world-fireflies" id="worldFireflies"></div>
        <img class="world-tree tree-left" src="/assets/fantasy/tree.png" alt=""><img class="world-tree tree-right" src="/assets/fantasy/tree.png" alt=""><div class="world-grass" id="worldGrass"></div>
    </div>
    <canvas id="confettiCanvas"></canvas>
    <div id="appToast" class="hidden fixed top-20 right-4 max-w-sm z-[120] bg-slate-900 border-2 border-amber-400 text-white p-4 rounded-lg shadow-xl text-xs"></div>

    <!-- TOP HEADER / STATUS BAR -->
    <header class="w-full max-w-6xl mx-auto px-4 pt-4 flex justify-between items-center z-20">
        <!-- Audio & Sound Controls (Left) -->
        <div class="flex items-center gap-2">
            <button aria-label="Aktifkan musik latar" aria-pressed="false" id="btnMusicToggle" onclick="soundEngine.toggleMusic()" class="pixel-btn pixel-btn-dark !p-2.5" title="Musik latar">
                <i aria-hidden="true" id="iconMusic" class="game-icon text-yellow-400 text-sm"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M8 3h13v4h-2v11h-2v2h-5v-2h-2v-4h2v-2h5V8h-7v12H8v2H3v-2H1v-4h2v-2h5z"/></svg></i>
            </button>
            <button aria-label="Efek suara" aria-pressed="true" id="btnSoundToggle" onclick="soundEngine.toggleSound()" class="pixel-btn pixel-btn-dark !p-2.5" title="Efek suara">
                <i aria-hidden="true" id="iconSound" class="game-icon text-emerald-400 text-sm"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M2 9h4V7h2V5h2V3h3v18h-3v-2H8v-2H6v-2H2zm14-3h2v2h2v8h-2v2h-2v-3h2V9h-2zm4-4h2v3h2v14h-2v3h-2v-5h2V7h-2z"/></svg></i>
            </button>
        </div>

        <!-- EduFight Mini Brand / Room Indicator -->
        <div id="serverStatus" class="hidden sm:flex items-center gap-2 bg-indigo-950/80 px-4 py-2 rounded-lg border-2 border-indigo-700 shadow-md">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="font-pixel text-[10px] text-indigo-200">SERVER ONLINE</span>
        </div>

        <!-- User Profile Pill (Right) -->
        <div onclick="showModal('modalProfile')" role="button" tabindex="0" aria-label="Buka profil pemain" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalProfile')}" id="userProfilePill" class="hidden cursor-pointer bg-slate-900 border-2 border-indigo-500 rounded-lg p-1.5 px-3 flex items-center gap-3 hover:border-yellow-400 transition shadow-lg">
            <div class="w-8 h-8 rounded bg-indigo-700 border border-indigo-400 flex items-center justify-center text-lg">
                <span id="userHeaderAvatar">🧙‍♂️</span>
            </div>
            <div class="text-left">
                <div class="flex items-center gap-2">
                    <span id="userHeaderName" class="font-bold text-xs text-yellow-300">RakaPintar</span>
                    <span id="userHeaderLevel" class="font-pixel text-[9px] bg-indigo-800 text-indigo-200 px-1.5 py-0.5 rounded">Lv.1</span>
                </div>
                <!-- XP Bar -->
                <div class="w-24 bg-slate-800 h-2 rounded-full overflow-hidden border border-slate-700 mt-1">
                    <div id="userHeaderXpBar" class="bg-gradient-to-r from-yellow-400 to-amber-500 h-full w-[70%] transition-all duration-500"></div>
                </div>
            </div>
        </div>
    </header>

    <main id="mainContainer" class="w-full max-w-4xl mx-auto px-4 py-6 flex-1 flex flex-col justify-center items-center z-10">


        <!-- AUTHENTICATION PAGE: OTP EMAIL + GOOGLE -->
        <section id="pageAuth" class="w-full max-w-md hidden animate-pop">
            <button onclick="navigateTo('pageLanding')" class="auth-back pixel-btn pixel-btn-dark mb-5"><i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M9 3h4v4H9v3h14v4H9v3h4v4H9v-3H6v-3H3v-4h3V7h3z"/></svg></i> KEMBALI</button><div class="text-center mb-6"><h1 class="font-pixel text-3xl text-yellow-400">EduFight</h1><p class="text-indigo-200 text-xs mt-3">Masuk untuk bertarung dengan teman!</p></div>
            <div class="pixel-box p-6 bg-slate-900 border-indigo-500 space-y-4">
                <h2 class="font-pixel text-xs text-center text-yellow-300">MASUK / DAFTAR</h2>
                <div id="authEmailFields" class="space-y-3">
                    <input type="text" id="authName" maxlength="80" autocomplete="name" placeholder="Nama pemain (untuk akun baru)" class="w-full bg-slate-950 border-2 border-indigo-600 rounded-lg p-3 text-sm text-white">
                    <input type="email" id="authEmail" autocomplete="email" placeholder="Email aktif" class="w-full bg-slate-950 border-2 border-indigo-600 rounded-lg p-3 text-sm text-white">
                    <button onclick="sendOtp()" id="authSendBtn" class="pixel-btn pixel-btn-yellow w-full py-3 text-[11px]">KIRIM KODE OTP</button>
                </div>
                <div id="authVerifyFields" class="hidden space-y-3">
                    <p class="text-xs text-indigo-300 text-center">Masukkan 6 angka OTP yang dikirim ke email.</p>
                    <input type="text" id="authCode" maxlength="6" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" placeholder="6 digit OTP" class="w-full bg-slate-950 border-2 border-yellow-500 rounded-lg p-3 text-center tracking-[0.6em] font-bold text-yellow-300">
                    <button onclick="verifyOtp()" class="pixel-btn pixel-btn-green w-full py-3 text-[11px]">VERIFIKASI & MASUK</button>
                    <button onclick="resetOtp()" class="text-xs text-indigo-300 w-full underline">Gunakan email lain / kirim ulang</button>
                </div>
                <div class="text-center text-[11px] text-slate-400">ATAU</div>
                <a href="/auth/google-start.php" class="pixel-btn pixel-btn-blue w-full py-3 text-[11px]"> <i aria-hidden="true" class="fab fa-google mr-2"></i> LANJUT DENGAN GOOGLE</a>
                <p class="text-[10px] text-slate-400 text-center">Akun dibuat otomatis setelah email berhasil diverifikasi.</p>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 1. LANDING PAGE PAGE                       -->
        <!-- ========================================== -->
        <section id="pageLanding" class="w-full flex flex-col items-center text-center animate-pop">

            <nav class="hero-menu" aria-label="Menu utama">
                <button onclick="showModal('modalHowToPlay')" class="pixel-btn pixel-btn-dark"><i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M7 1h10v2h4v4h2v10h-2v4h-4v2H7v-2H3v-4H1V7h2V3h4zm4 4v3h3V5zm-1 6v8h5v-2h-1v-6z"/></svg></i> CARA BERMAIN</button>
                <button onclick="showModal('modalSettings')" class="pixel-btn pixel-btn-dark"><i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M9 1h6v3h3V2h3v5h-2v3h4v5h-4v3h2v4h-4v-2h-3v3H9v-3H6v2H2v-4h2v-3H1v-5h3V7H2V3h4v2h3zm0 7v2H7v5h2v2h6v-2h2v-5h-2V8z"/></svg></i> PENGATURAN</button>
                <button onclick="openBadges()" class="pixel-btn pixel-btn-dark hero-badges"><i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M6 2h12v3h5v8h-2v2h-5v3h-2v3h5v2H5v-2h5v-3H8v-3H3v-2H1V5h5zm12 6v5h2V8zM4 8v5h2V8z"/></svg></i> KOLEKSI BADGE</button>
            </nav>
            <div class="hero-brand">
                <span class="hero-star" aria-hidden="true">★</span>
                <h1 class="hero-logo" aria-label="EduFight"><span>Edu</span><span>Fight</span></h1>
                <p class="hero-tagline">- Belajar Jadi Seru, Kuis Jadi Adu! -</p>
            </div>
            <div class="hero-party" role="img" aria-label="Petarung pedang, penyihir Quiz King, dan ninja siap berpetualang">
                <div class="hero-character warrior"></div>
                <div class="hero-character wizard"><span class="wizard-crown" aria-hidden="true">♛</span></div>
                <div class="hero-character ninja"></div>
            </div>
            <div class="hero-actions">
                <button onclick="navigateTo('pageAiQuiz')" class="pixel-btn pixel-btn-yellow"><i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M11 1h3v4h5v2h3v12h-3v3H5v-3H2V7h3V5h6zm-5 9v5h4v-5zm9 0v5h4v-5zm-5 8v2h5v-2z"/></svg></i><span>BUAT<br>KUIS AI</span></button>
                <button onclick="navigateTo('pageJoinRoom')" class="pixel-btn pixel-btn-green"><i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M4 3h11v2h6v16h-6v2H4zm11 5v10h3V8zM9 12v3h3v-3z"/></svg></i><span>GABUNG<br>ROOM</span></button>
            </div>
            <p class="hero-footnote">Pilih petualanganmu. Taklukkan setiap pertanyaan!</p>
        </section>


        <!-- ========================================== -->
        <!-- 2. BUAT KUIS DENGAN AI PAGE                -->
        <!-- ========================================== -->
        <section id="pageAiQuiz" class="w-full max-w-2xl hidden animate-pop">

            <!-- Page Header -->
            <div class="page-heading flex items-center justify-between mb-4">
                <button onclick="navigateTo('pageLanding')" class="pixel-btn pixel-btn-dark !py-2 !px-3 text-[10px]">
                    <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M9 3h4v4H9v3h14v4H9v3h4v4H9v-3H6v-3H3v-4h3V7h3z"/></svg></i> KEMBALI
                </button>
                <h2 class="font-pixel text-lg text-yellow-300 flex items-center gap-2">
                    <span>🤖</span> BUAT KUIS DENGAN AI
                </h2>
                <div class="w-16"></div>
            </div>

            <!-- Quiz Settings Form Card -->
            <div class="pixel-box p-6 bg-slate-900 border-indigo-600 space-y-5">

                <!-- Topic Input -->
                <div>
                    <label class="block font-pixel text-xs text-indigo-200 mb-2">
                        1. MASUKKAN TOPIK / MATERI PELAJARAN
                    </label>
                    <div class="relative">
                        <input type="text" id="aiTopicInput" 
                            placeholder="Contoh: Fotosintesis pada tumbuhan, Sejarah Proklamasi, Tata Surya..." 
                            class="w-full bg-slate-950 border-3 border-indigo-500 rounded-lg p-3 text-sm text-yellow-200 placeholder-slate-500 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/50 transition">
                        <button aria-label="Hapus topik" onclick="clearTopicInput()" class="absolute right-3 top-3 text-slate-500 hover:text-white">
                            <i aria-hidden="true" class="fas fa-times-circle"></i>
                        </button>
                    </div>

                    <!-- Topic Preset Chips -->
                    <div class="flex flex-wrap gap-2 mt-2.5">
                        <span class="text-[10px] text-slate-400 font-bold self-center">Rekomendasi:</span>
                        <button onclick="setTopic('Fotosintesis Tumbuhan')" class="text-[11px] bg-indigo-950 hover:bg-indigo-800 text-indigo-300 border border-indigo-700 px-2.5 py-1 rounded transition">🌱 Fotosintesis</button>
                        <button onclick="setTopic('Tata Surya & Planet')" class="text-[11px] bg-indigo-950 hover:bg-indigo-800 text-indigo-300 border border-indigo-700 px-2.5 py-1 rounded transition">🪐 Tata Surya</button>
                        <button onclick="setTopic('Sejarah Kemerdekaan RI')" class="text-[11px] bg-indigo-950 hover:bg-indigo-800 text-indigo-300 border border-indigo-700 px-2.5 py-1 rounded transition">🇮🇩 Sejarah RI</button>
                        <button onclick="setTopic('Bahasa Inggris: Tenses')" class="text-[11px] bg-indigo-950 hover:bg-indigo-800 text-indigo-300 border border-indigo-700 px-2.5 py-1 rounded transition">🇬🇧 English Tenses</button>
                        <button onclick="setTopic('Aljabar Dasar Matematika')" class="text-[11px] bg-indigo-950 hover:bg-indigo-800 text-indigo-300 border border-indigo-700 px-2.5 py-1 rounded transition">📐 Aljabar</button>
                    </div>
                </div>

                <!-- Difficulty Option -->
                <div>
                    <label class="block font-pixel text-xs text-indigo-200 mb-2">
                        2. TINGKAT KESULITAN
                    </label>
                    <div class="grid grid-cols-3 gap-3">
                        <button type="button" onclick="selectDifficulty('MUDAH')" id="btnDiffMUDAH" class="diff-btn pixel-btn pixel-btn-dark !py-3 flex flex-col items-center gap-1 border-2">
                            <span class="text-[10px]">MUDAH</span>
                            <span class="text-xs text-yellow-400">⭐</span>
                        </button>
                        <button type="button" onclick="selectDifficulty('SEDANG')" id="btnDiffSEDANG" class="diff-btn pixel-btn pixel-btn-yellow !py-3 flex flex-col items-center gap-1 border-2">
                            <span class="text-[10px]">SEDANG</span>
                            <span class="text-xs text-yellow-400">⭐⭐</span>
                        </button>
                        <button type="button" onclick="selectDifficulty('SULIT')" id="btnDiffSULIT" class="diff-btn pixel-btn pixel-btn-dark !py-3 flex flex-col items-center gap-1 border-2">
                            <span class="text-[10px]">SULIT</span>
                            <span class="text-xs text-yellow-400">⭐⭐⭐</span>
                        </button>
                    </div>
                </div>

                <!-- Question Count & Type Options -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-pixel text-xs text-indigo-200 mb-2">
                            3. JUMLAH SOAL
                        </label>
                        <select id="selectCount" class="w-full bg-slate-950 border-2 border-indigo-500 rounded-lg p-2.5 text-xs text-white focus:outline-none focus:border-yellow-400">
                            <option value="5" selected>5 Soal (Cepat)</option>
                            <option value="10">10 Soal (Standar)</option>
                            <option value="15">15 Soal (Tantangan)</option>
                            <option value="20">20 Soal (Maraton)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-pixel text-xs text-indigo-200 mb-2">
                            4. TIPE SOAL
                        </label>
                        <select id="selectType" class="w-full bg-slate-950 border-2 border-indigo-500 rounded-lg p-2.5 text-xs text-white focus:outline-none focus:border-yellow-400">
                            <option value="Pilihan Ganda">Pilihan Ganda (A, B, C, D)</option>
                            <option value="Benar / Salah">Benar / Salah</option>
                        </select>
                    </div>
                </div>

                <!-- Generate Quiz Button -->
                <div class="pt-2">
                    <button onclick="startAiQuizGeneration()" class="pixel-btn pixel-btn-yellow w-full py-4 text-sm flex items-center justify-center gap-2">
                        <span>🤖</span> BUAT KUIS DENGAN AI <span>⭐</span>
                    </button>
                </div>
            </div>

            <!-- Loading State Display -->
            <div id="aiLoadingBox" class="hidden pixel-box p-8 my-4 bg-indigo-950 text-center border-yellow-400 animate-pop">
                <div class="text-5xl animate-bounce mb-3">🤖</div>
                <h3 class="font-pixel text-base text-yellow-300 mb-2">AI SEDANG MEMBUAT SOAL...</h3>
                <p id="aiLoadingStatus" class="text-xs text-indigo-200 mb-4 font-mono">Menghubungkan ke Gemini AI Engine...</p>
                <!-- Animated Pixel Progress Bar -->
                <div class="w-full bg-slate-900 border-2 border-black rounded-full h-4 overflow-hidden p-0.5">
                    <div id="aiProgressBar" class="bg-gradient-to-r from-yellow-400 via-emerald-400 to-cyan-400 h-full w-[10%] rounded-full transition-all duration-300"></div>
                </div>
            </div>

            <!-- Generated Quiz Preview Box -->
            <div id="quizPreviewBox" class="hidden pixel-box p-6 my-4 bg-slate-900 border-emerald-500 animate-pop">
                <div class="flex justify-between items-center mb-3 border-b border-slate-700 pb-2">
                    <span class="font-pixel text-xs text-emerald-400 flex items-center gap-1.5">
                        <i aria-hidden="true" class="fas fa-check-circle"></i> KUIS BERHASIL DIBUAT!
                    </span>
                    <span id="previewTopicTag" class="text-[10px] bg-emerald-950 text-emerald-300 border border-emerald-700 px-2 py-0.5 rounded font-bold"></span>
                </div>

                <div id="previewQuestionsList" class="space-y-3 max-h-56 overflow-y-auto pr-2 my-3">
                    <!-- Dynamic preview items inserted via JS -->
                </div>

                <div class="reward-actions flex gap-3 pt-2">
                    <button onclick="startAiQuizGeneration()" class="pixel-btn pixel-btn-dark flex-1 py-3 text-xs">
                        <i aria-hidden="true" class="fas fa-sync-alt mr-1"></i> RE-GENERATE
                    </button>
                    <button onclick="createRoomFromQuiz()" class="pixel-btn pixel-btn-green flex-1 py-3 text-xs">
                        <i aria-hidden="true" class="game-icon mr-1"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M5 2h3v2h3v2h3v2h3v2h3v4h-3v2h-3v2h-3v2H8v2H5z"/></svg></i> BUAT ROOM & LOBBY
                    </button>
                </div>
            </div>
        </section>


        <!-- ========================================== -->
        <!-- 3. HALAMAN GABUNG ROOM                     -->
        <!-- ========================================== -->
        <section id="pageJoinRoom" class="w-full max-w-md hidden animate-pop">

            <div class="page-heading flex items-center justify-between mb-4">
                <button onclick="navigateTo('pageLanding')" class="pixel-btn pixel-btn-dark !py-2 !px-3 text-[10px]">
                    <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M9 3h4v4H9v3h14v4H9v3h4v4H9v-3H6v-3H3v-4h3V7h3z"/></svg></i> KEMBALI
                </button>
                <h2 class="font-pixel text-lg text-emerald-400">GABUNG ROOM</h2>
                <div class="w-16"></div>
            </div>

            <div class="pixel-box p-6 bg-slate-900 border-emerald-600 text-center space-y-5">

                <!-- Character Avatar Lineup Artwork -->
                <div class="flex justify-center items-center gap-3 py-2">
                    <span class="text-3xl filter drop-shadow">🦊</span>
                    <span class="text-4xl filter drop-shadow animate-bounce">🤖</span>
                    <span class="text-3xl filter drop-shadow">👩‍🔬</span>
                </div>

                <div>
                    <h3 class="font-pixel text-xs text-indigo-200 mb-1">MASUKKAN KODE PIN ROOM</h3>
                    <p class="text-[11px] text-slate-400">Minta kode 6 karakter dari Host permainan</p>
                </div>

                <!-- 6 character room code inputs -->
                <div class="flex justify-center gap-1.5 sm:gap-2 my-4">
                    <input type="text" id="pin1" maxlength="1" class="pin-digit" onkeyup="handlePinInput(this, 'pin2', null)">
                    <input type="text" id="pin2" maxlength="1" class="pin-digit" onkeyup="handlePinInput(this, 'pin3', 'pin1')">
                    <input type="text" id="pin3" maxlength="1" class="pin-digit" onkeyup="handlePinInput(this, 'pin4', 'pin2')">
                    <input type="text" id="pin4" maxlength="1" class="pin-digit" onkeyup="handlePinInput(this, 'pin5', 'pin3')">
                    <input type="text" id="pin5" maxlength="1" class="pin-digit" onkeyup="handlePinInput(this, 'pin6', 'pin4')">
                    <input type="text" id="pin6" maxlength="1" class="pin-digit" onkeyup="handlePinInput(this, null, 'pin5')">
                </div>

                <!-- Error Message Alert Box -->
                <div id="joinErrorMsg" class="hidden text-xs text-rose-400 bg-rose-950/80 border border-rose-600 rounded p-2 animate-shake">
                    <i aria-hidden="true" class="fas fa-exclamation-triangle mr-1"></i> Kode tidak ditemukan. Periksa kembali kode dari host.
                </div>

                <!-- Big Join Button -->
                <button onclick="submitJoinRoom()" class="pixel-btn pixel-btn-green w-full py-3.5 text-xs flex items-center justify-center gap-2">
                    <i aria-hidden="true" class="fas fa-sign-in-alt text-base"></i> GABUNG ROOM
                </button>

                <div class="flex items-center gap-2 my-2">
                    <div class="flex-1 h-0.5 bg-slate-800"></div>
                    <span class="text-[10px] font-pixel text-slate-500">ATAU</span>
                    <div class="flex-1 h-0.5 bg-slate-800"></div>
                </div>

                <!-- QR Scanner Button -->
                <button onclick="openQrScannerModal()" class="pixel-btn pixel-btn-blue w-full py-3 text-xs flex items-center justify-center gap-2">
                    <i aria-hidden="true" class="fas fa-qrcode text-base"></i> SCAN QR CODE
                </button>
            </div>
        </section>


        <!-- ========================================== -->
        <!-- 4. LOBBY PEMAIN PAGE                       -->
        <!-- ========================================== -->
        <section id="pageLobby" class="w-full max-w-3xl hidden animate-pop">

            <div class="pixel-box p-6 bg-slate-900 border-indigo-600">

                <!-- Lobby Room Top Info -->
                <div class="flex flex-col sm:flex-row justify-between items-center border-b-2 border-indigo-900/80 pb-4 gap-4">
                    <div>
                        <span class="font-pixel text-[10px] text-indigo-400 block mb-1">LOBBY MULTIPLAYER</span>
                        <div class="flex items-center gap-3">
                            <span class="room-code font-pixel text-2xl text-yellow-300 tracking-wider bg-indigo-950 border-2 border-yellow-500 px-3 py-1 rounded">
                                <small class="room-code-label">KODE ROOM</small><span id="lobbyRoomCodeDisplay">ABCD12</span>
                            </span>
                            <button onclick="copyRoomCode()" class="pixel-btn pixel-btn-dark !p-2 text-xs" title="Copy Code">
                                <i aria-hidden="true" class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Countdown Box -->
                    <div class="text-center sm:text-right">
                        <div class="font-pixel text-[9px] text-slate-400 mb-1">STATUS LOBBY:</div>
                        <div class="lobby-wait font-pixel text-xl text-emerald-400 bg-slate-950 px-4 py-1.5 rounded border border-emerald-600 flex items-center gap-2">
                            <i aria-hidden="true" class="fas fa-stopwatch animate-spin"></i>
                            <span id="lobbyCountdown">--:--</span>
                        </div>
                    </div>
                </div>

                <!-- Status Bar -->
                <div class="lobby-status flex justify-between items-center my-4 bg-indigo-950/60 p-2.5 rounded border border-indigo-800">
                    <div class="flex items-center gap-2 text-xs text-indigo-200">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                        <span id="lobbyHostStatusText">Host sedang bersiap memulai permainan...</span>
                    </div>
                    <div class="font-pixel text-xs text-yellow-400">
                        Pemain: <span id="lobbyPlayerCount">1</span> / 20
                    </div>
                </div>

                <!-- Players Grid List -->
                <div id="lobbyPlayerGrid" class="grid grid-cols-2 sm:grid-cols-4 gap-3 my-4 max-h-64 overflow-y-auto pr-1">
                    <!-- Dynamic player cards rendered via JS -->
                </div>

                <!-- Lobby Action Buttons -->
                <div class="flex flex-col sm:flex-row justify-between gap-3 pt-3 border-t border-slate-800">
                    <button onclick="shareRoom()" class="pixel-btn pixel-btn-purple text-xs py-3 flex-1 flex items-center justify-center gap-2">
                        <i aria-hidden="true" class="fas fa-share-alt"></i> BAGIKAN LINK ROOM
                    </button>
                    <button id="hostStartBtn" onclick="forceStartQuizGame()" class="pixel-btn pixel-btn-yellow text-xs py-3 flex-1 flex items-center justify-center gap-2">
                        <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M5 2h3v2h3v2h3v2h3v2h3v4h-3v2h-3v2h-3v2H8v2H5z"/></svg></i> MULAI SEKARANG!
                    </button>
                </div>

            </div>
        </section>


        <!-- ========================================== -->
        <!-- 5. HALAMAN KUIS BERLANGSUNG                -->
        <!-- ========================================== -->
        <section id="pageQuiz" class="w-full max-w-3xl hidden animate-pop">

            <!-- Quiz HUD Bar (Lives, Progress, Timer) -->
            <div class="grid grid-cols-3 gap-2 mb-4 items-center">
                <!-- Lives Left -->
                <div class="pixel-box-dark p-2 flex items-center gap-1.5 justify-center">
                    <span class="font-pixel text-[10px] text-slate-400 mr-1">NYAWA:</span>
                    <div id="quizLivesContainer" class="flex gap-1 text-rose-500 text-sm">
                        <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 3h6v3h6V3h6v3h3v9h-3v3h-3v3h-3v3H9v-3H6v-3H3v-3H0V6h3z"/></svg></i>
                        <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 3h6v3h6V3h6v3h3v9h-3v3h-3v3h-3v3H9v-3H6v-3H3v-3H0V6h3z"/></svg></i>
                        <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 3h6v3h6V3h6v3h3v9h-3v3h-3v3h-3v3H9v-3H6v-3H3v-3H0V6h3z"/></svg></i>
                    </div>
                </div>

                <!-- Soal Progress -->
                <div class="pixel-box-dark p-2 text-center">
                    <span id="quizProgressText" class="font-pixel text-xs text-yellow-300">SOAL 1 / 10</span>
                </div>

                <!-- Timer -->
                <div class="pixel-box-dark p-2 flex items-center gap-2 justify-center">
                    <i aria-hidden="true" class="fas fa-clock text-amber-400 text-sm"></i>
                    <span id="quizTimerText" class="font-pixel text-sm text-emerald-400">15s</span>
                </div>
            </div>

            <!-- Quiz Timer Bar Indicator -->
            <div class="w-full bg-slate-950 border-2 border-black h-3 rounded-full overflow-hidden mb-4">
                <div id="quizTimerProgressBar" class="bg-emerald-400 h-full w-full transition-all duration-100"></div>
            </div>

            <!-- Question Card Box -->
            <div class="pixel-box p-6 bg-slate-900 border-indigo-600 mb-4 min-h-[160px] flex flex-col justify-center relative">
                <div class="quiz-category absolute -top-3 left-4 bg-indigo-800 text-indigo-200 border border-indigo-400 text-[10px] font-pixel px-2.5 py-0.5 rounded">
                    <span id="quizCategoryBadge">GEOGRAFI</span>
                </div>

                <h2 id="quizQuestionText" class="font-semibold text-lg sm:text-xl text-white text-center mt-2 leading-relaxed">
                    Mana yang merupakan pusat pertumbuhan (growth center) utama di Indonesia bagian barat?
                </h2>

                <!-- Hint Alert Display -->
                <div id="quizHintDisplay" class="hidden mt-3 p-2 bg-amber-950/80 border border-amber-500 rounded text-center text-xs text-yellow-200 animate-pop">
                    <i aria-hidden="true" class="fas fa-lightbulb text-yellow-400 mr-1"></i> <span id="quizHintText"></span>
                </div>
            </div>

            <!-- Answer Options Grid (4 Colorful Buttons) -->
            <div id="quizOptionsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-5">
                <button onclick="handleSelectAnswer(0)" id="optBtn0" class="quiz-opt-btn pixel-btn pixel-btn-red text-left !justify-start !p-4 text-xs sm:text-sm">
                    <span class="font-pixel text-amber-200 mr-2">A.</span> <span id="optText0">Medan</span>
                </button>
                <button onclick="handleSelectAnswer(1)" id="optBtn1" class="quiz-opt-btn pixel-btn pixel-btn-blue text-left !justify-start !p-4 text-xs sm:text-sm">
                    <span class="font-pixel text-cyan-200 mr-2">B.</span> <span id="optText1">Palembang</span>
                </button>
                <button onclick="handleSelectAnswer(2)" id="optBtn2" class="quiz-opt-btn pixel-btn pixel-btn-yellow text-left !justify-start !p-4 text-xs sm:text-sm">
                    <span class="font-pixel text-yellow-100 mr-2">C.</span> <span id="optText2">Jakarta</span>
                </button>
                <button onclick="handleSelectAnswer(3)" id="optBtn3" class="quiz-opt-btn pixel-btn pixel-btn-green text-left !justify-start !p-4 text-xs sm:text-sm">
                    <span class="font-pixel text-emerald-100 mr-2">D.</span> <span id="optText3">Surabaya</span>
                </button>
            </div>

            <!-- Power-Ups Toolbar -->
            <div class="powerup-toolbar pixel-box-dark p-3 flex justify-between items-center bg-slate-900 border-indigo-800">
                <span class="font-pixel text-[10px] text-indigo-300">POWER-UPS:</span>
                <div class="flex gap-2">
                    <button onclick="usePowerUp('5050')" id="pwBtn5050" class="pixel-btn pixel-btn-purple !py-2 !px-3 text-[10px]" title="Eliminasi 2 Jawaban Salah">
                        ⚡ 50:50
                    </button>
                    <button onclick="usePowerUp('hint')" id="pwBtnHint" class="pixel-btn pixel-btn-purple !py-2 !px-3 text-[10px]" title="Tampilkan Petunjuk">
                        💡 HINT
                    </button>
                    <button onclick="usePowerUp('time')" id="pwBtnTime" class="pixel-btn pixel-btn-purple !py-2 !px-3 text-[10px]" title="Tambah 10 Detik">
                        ⏳ +10s
                    </button>
                </div>
            </div>

            <!-- Feedback Answer Pop-up Banner -->
            <div id="quizFeedbackOverlay" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div id="quizFeedbackCard" class="pixel-box p-6 max-w-sm w-full text-center bg-slate-900 border-yellow-400 animate-pop">
                    <div id="feedbackIcon" class="text-6xl mb-2">🎉</div>
                    <h3 id="feedbackTitle" class="font-pixel text-xl text-yellow-300 mb-1">BENAR!</h3>
                    <p id="feedbackSub" class="text-xs text-indigo-200 mb-3">+120 Poin (Bonus Kecepatan)</p>
                    <div id="feedbackExplanation" class="text-xs bg-slate-950 p-3 rounded border border-slate-700 text-slate-300 mb-4 text-left">
                        Explanation...
                    </div>
                    <button onclick="closeFeedbackAndNext()" class="pixel-btn pixel-btn-yellow w-full py-3 text-xs">
                        TUTUP & TUNGGU SOAL BERIKUTNYA
                    </button>
                </div>
            </div>
        </section>


        <!-- ========================================== -->
        <!-- 6. LEADERBOARD PAGE                        -->
        <!-- ========================================== -->
        <section id="pageLeaderboard" class="w-full max-w-2xl hidden animate-pop">

            <div class="pixel-box p-6 bg-slate-900 border-amber-500">

                <div class="text-center mb-4">
                    <h2 class="font-pixel text-xl text-yellow-300 flex items-center justify-center gap-2">
                        <span>🏆</span> LEADERBOARD <span>🏆</span>
                    </h2>
                    <p class="text-[11px] text-indigo-300 font-mono mt-1">Leaderboard diperbarui secara real-time!</p>
                </div>

                <!-- Tabs -->
                <div class="flex border-b-2 border-indigo-900 mb-4">
                    <button onclick="switchLeaderboardTab('peringkat')" id="lbTabPeringkat" class="flex-1 py-2 font-pixel text-xs text-yellow-400 border-b-2 border-yellow-400">
                        PERINGKAT UTAMA
                    </button>
                    <button onclick="switchLeaderboardTab('skorsaya')" id="lbTabSkorSaya" class="flex-1 py-2 font-pixel text-xs text-slate-400 hover:text-white">
                        SKOR SAYA
                    </button>
                </div>

                <!-- Top 3 Podium Visual Display -->
                <div id="lbPodiumView" class="flex justify-center items-end gap-3 my-6 pt-4 border-b border-indigo-900/60 pb-4">
                    <!-- 2nd Place -->
                    <div class="flex flex-col items-center">
                        <span class="text-2xl">🥷</span>
                        <span id="p2Name" class="font-bold text-[11px] text-slate-300 mt-1">SmartBoy</span>
                        <span id="p2Score" class="font-pixel text-[10px] text-yellow-400">980</span>
                        <div class="podium-2 w-20 rounded-t flex items-center justify-center font-pixel text-lg text-slate-200">
                            2
                        </div>
                    </div>

                    <!-- 1st Place -->
                    <div class="flex flex-col items-center">
                        <span class="text-sm text-yellow-400 animate-bounce"><i aria-hidden="true" class="fas fa-crown"></i></span>
                        <span class="text-3xl">🧙‍♂️</span>
                        <span id="p1Name" class="font-bold text-xs text-yellow-300 mt-1">RakaPintar</span>
                        <span id="p1Score" class="font-pixel text-xs text-yellow-400">1,250</span>
                        <div class="podium-1 w-24 rounded-t flex items-center justify-center font-pixel text-xl text-yellow-200">
                            1
                        </div>
                    </div>

                    <!-- 3rd Place -->
                    <div class="flex flex-col items-center">
                        <span class="text-2xl">🦊</span>
                        <span id="p3Name" class="font-bold text-[11px] text-amber-200 mt-1">GeografiPro</span>
                        <span id="p3Score" class="font-pixel text-[10px] text-yellow-400">870</span>
                        <div class="podium-3 w-20 rounded-t flex items-center justify-center font-pixel text-lg text-amber-300">
                            3
                        </div>
                    </div>
                </div>

                <!-- Leaderboard Table List -->
                <div id="lbListContainer" class="space-y-2 max-h-60 overflow-y-auto pr-1">
                    <!-- Dynamic ranking rows -->
                </div>

                <!-- Action Button -->
                <div class="mt-5 pt-3 border-t border-slate-800">
                    <button onclick="navigateTo('pageResult')" class="pixel-btn pixel-btn-yellow w-full py-3.5 text-xs flex items-center justify-center gap-2">
                        LIHAT HASIL AKHIR <i aria-hidden="true" class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </section>


        <!-- ========================================== -->
        <!-- 7. HASIL AKHIR & PODIUM PAGE               -->
        <!-- ========================================== -->
        <section id="pageResult" class="w-full max-w-2xl hidden animate-pop">

            <div class="pixel-box p-6 bg-slate-900 border-yellow-400 text-center">

                <div class="mb-4">
                    <h1 class="font-pixel text-2xl sm:text-3xl text-yellow-300 mb-1">
                        PERMAINAN SELESAI! 🎉
                    </h1>
                    <p class="text-xs text-indigo-200">Selamat atas perjuangan luar biasamu!</p>
                </div>

                <!-- Podium Highlight -->
                <div class="result-highlight pixel-box-gold p-4 my-4 flex items-center justify-around">
                    <div class="text-left">
                        <span class="font-pixel text-[9px] text-amber-200 block mb-1">POSISI AKHIR KAMU</span>
                        <div class="flex items-center gap-2">
                            <span id="resultUserRankBadge" class="font-pixel text-2xl text-yellow-300">🥇 JUARA 1</span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="font-pixel text-[9px] text-amber-200 block mb-1">TOTAL SKOR</span>
                        <span id="resultUserScore" class="font-pixel text-2xl text-emerald-400">1,250</span>
                    </div>
                </div>

                <!-- Quick Stats Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 my-4">
                    <div class="pixel-box-dark p-3">
                        <span class="text-[10px] text-slate-400 block font-pixel">BENAR</span>
                        <span id="statCorrectCount" class="font-pixel text-base text-emerald-400">8 / 10</span>
                    </div>
                    <div class="pixel-box-dark p-3">
                        <span class="text-[10px] text-slate-400 block font-pixel">SALAH</span>
                        <span id="statWrongCount" class="font-pixel text-base text-rose-400">2</span>
                    </div>
                    <div class="pixel-box-dark p-3">
                        <span class="text-[10px] text-slate-400 block font-pixel">AKURASI</span>
                        <span id="statAccuracy" class="font-pixel text-base text-cyan-300">80%</span>
                    </div>
                    <div class="pixel-box-dark p-3">
                        <span class="text-[10px] text-slate-400 block font-pixel">RATA-RATA</span>
                        <span id="statAvgTime" class="font-pixel text-base text-yellow-300">4.2s</span>
                    </div>
                </div>

                <!-- Result Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 pt-2">
                    <button onclick="showModal('modalResultDetail')" class="pixel-btn pixel-btn-blue flex-1 py-3 text-xs">
                        <i aria-hidden="true" class="fas fa-list-alt mr-1"></i> LIHAT DETAIL
                    </button>
                    <button onclick="navigateTo('pageReward')" class="pixel-btn pixel-btn-yellow flex-1 py-3 text-xs">
                        <i aria-hidden="true" class="fas fa-gift mr-1"></i> KLAIM REWARD
                    </button>
                    <button onclick="restartQuizFlow()" class="pixel-btn pixel-btn-green flex-1 py-3 text-xs">
                        <i aria-hidden="true" class="fas fa-redo mr-1"></i> MAIN LAGI
                    </button>
                </div>
            </div>
        </section>


        <!-- ========================================== -->
        <!-- 8. REWARD & BADGE PAGE                     -->
        <!-- ========================================== -->
        <section id="pageReward" class="w-full max-w-md hidden animate-pop">

            <div class="pixel-box p-6 bg-slate-900 border-amber-400 text-center space-y-4">

                <div>
                    <h2 class="font-pixel text-2xl text-yellow-300">SELAMAT! 🎉</h2>
                    <p class="text-xs text-indigo-200 mt-1">Kamu mendapatkan badge baru!</p>
                </div>

                <!-- Unlocked Badge Highlight Box -->
                <div class="pixel-box-gold p-6 my-4 flex flex-col items-center justify-center animate-pulse-glow">
                    <span id="rewardBadgeIcon" class="text-6xl mb-2 filter drop-shadow-[0_4px_0_#000]">🏆</span>
                    <h3 id="rewardBadgeName" class="font-pixel text-base text-yellow-200 mb-1">BADGE</h3>
                    <p id="rewardBadgeDesc" class="text-xs text-amber-100 max-w-xs font-medium">Terus bermain untuk membuka badge!</p>
                    <div class="mt-3 bg-amber-950 border border-amber-400 px-3 py-1 rounded font-pixel text-xs text-yellow-300">
                        <span id="rewardBadgeXP">REWARD XP</span>
                    </div>
                </div>

                <!-- XP Bar Update Animation -->
                <div class="bg-slate-950 p-3 rounded-lg border border-indigo-800">
                    <div class="reward-xp-label flex justify-between font-pixel text-[10px] text-indigo-300 mb-1">
                        <span>XP PROGRESS</span>
                        <span id="rewardXpText">0 / 500 XP</span>
                    </div>
                    <div class="w-full bg-slate-900 border border-slate-700 h-3 rounded-full overflow-hidden">
                        <div id="rewardXpBar" class="bg-gradient-to-r from-yellow-400 to-amber-500 h-full w-[0%] transition-all duration-1000"></div>
                    </div>
                </div>

                <div class="reward-actions flex gap-3 pt-2">
                    <button onclick="showModal('modalProfile')" class="pixel-btn pixel-btn-purple flex-1 py-3 text-xs">
                        KOLEKSI BADGE
                    </button>
                    <button onclick="navigateTo('pageLanding')" class="pixel-btn pixel-btn-green flex-1 py-3 text-xs">
                        KEMBALI KE LOBBY
                    </button>
                </div>
            </div>
        </section>

    </main>


    <!-- ========================================== -->
    <!-- MODALS SECTION                             -->
    <!-- ========================================== -->


    <!-- 1. CARA BERMAIN MODAL -->
    <div id="modalHowToPlay" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pixel-box p-6 max-w-lg w-full bg-slate-900 border-indigo-500 animate-pop">
            <div class="flex justify-between items-center mb-4 border-b border-indigo-800 pb-2">
                <h3 class="font-pixel text-sm text-yellow-300 flex items-center gap-2">
                    <i aria-hidden="true" class="fas fa-book"></i> CARA BERMAIN EDUFIGHT
                </h3>
                <button aria-label="Tutup" onclick="closeModal('modalHowToPlay')" class="text-slate-400 hover:text-white">
                    <i aria-hidden="true" class="game-icon text-lg"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 2h3v3h3v3h3V5h3V2h3v3h-3v3h-3v3h3v3h3v3h-3v-3h-3v-3H9v3H6v3H3v-3h3v-3h3V8H6V5H3z"/></svg></i>
                </button>
            </div>

            <div class="space-y-3 text-xs text-slate-200">
                <div class="flex items-start gap-3 bg-indigo-950 p-2.5 rounded border border-indigo-800">
                    <span class="font-pixel text-yellow-400 text-sm">1.</span>
                    <p><b>Buat atau Gabung Room:</b> Gunakan AI untuk membuat kuis topik apapun atau gabung room menggunakan kode PIN 4 digit.</p>
                </div>
                <div class="flex items-start gap-3 bg-indigo-950 p-2.5 rounded border border-indigo-800">
                    <span class="font-pixel text-yellow-400 text-sm">2.</span>
                    <p><b>Jawab Pertanyaan:</b> Pilih jawaban yang benar sebelum waktu habis. Kecepatan menjawab memberikan bonus skor!</p>
                </div>
                <div class="flex items-start gap-3 bg-indigo-950 p-2.5 rounded border border-indigo-800">
                    <span class="font-pixel text-yellow-400 text-sm">3.</span>
                    <p><b>Gunakan Power-Ups:</b> Manfaatkan bantuan 50:50, Hint petunjuk, atau +10 Detik untuk membantumu menjawab soal sulit.</p>
                </div>
                <div class="flex items-start gap-3 bg-indigo-950 p-2.5 rounded border border-indigo-800">
                    <span class="font-pixel text-yellow-400 text-sm">4.</span>
                    <p><b>Jadilah Juara & Kumpulkan Badge:</b> Raih skor tertinggi, puncaki Leaderboard, dan buka badge kuis langka!</p>
                </div>
            </div>

            <div class="mt-5 text-right">
                <button onclick="closeModal('modalHowToPlay')" class="pixel-btn pixel-btn-yellow py-2.5 px-6 text-xs">
                    PAHAM! <i aria-hidden="true" class="fas fa-thumbs-up ml-1"></i>
                </button>
            </div>
        </div>
    </div>


    <!-- 2. PENGATURAN MODAL -->
    <div id="modalSettings" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pixel-box p-6 max-w-md w-full bg-slate-900 border-indigo-500 animate-pop">
            <div class="flex justify-between items-center mb-4 border-b border-indigo-800 pb-2">
                <h3 class="font-pixel text-sm text-yellow-300 flex items-center gap-2">
                    <i aria-hidden="true" class="game-icon"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M9 1h6v3h3V2h3v5h-2v3h4v5h-4v3h2v4h-4v-2h-3v3H9v-3H6v2H2v-4h2v-3H1v-5h3V7H2V3h4v2h3zm0 7v2H7v5h2v2h6v-2h2v-5h-2V8z"/></svg></i> PENGATURAN GAME
                </h3>
                <button aria-label="Tutup" onclick="closeModal('modalSettings')" class="text-slate-400 hover:text-white">
                    <i aria-hidden="true" class="game-icon text-lg"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 2h3v3h3v3h3V5h3V2h3v3h-3v3h-3v3h3v3h3v3h-3v-3h-3v-3H9v3H6v3H3v-3h3v-3h3V8H6V5H3z"/></svg></i>
                </button>
            </div>

            <div class="space-y-4 text-xs">
                <!-- Music Toggle -->
                <div class="flex items-center justify-between bg-indigo-950 p-3 rounded border border-indigo-800">
                    <span>Musik Latar (BGM)</span>
                    <button onclick="soundEngine.toggleMusic()" id="settingMusicBtn" class="pixel-btn pixel-btn-green !py-1 !px-3 text-[10px]">
                        OFF
                    </button>
                </div>

                <!-- Sound FX Toggle -->
                <div class="flex items-center justify-between bg-indigo-950 p-3 rounded border border-indigo-800">
                    <span>Efek Suara (SFX)</span>
                    <button onclick="soundEngine.toggleSound()" id="settingSoundBtn" class="pixel-btn pixel-btn-green !py-1 !px-3 text-[10px]">
                        ON
                    </button>
                </div>

                <!-- Volume Slider -->
                <div class="bg-indigo-950 p-3 rounded border border-indigo-800">
                    <div class="flex justify-between mb-1">
                        <span>Master Volume</span>
                        <span id="volumeVal">80%</span>
                    </div>
                    <input id="masterVolume" aria-label="Volume utama" type="range" min="0" max="100" value="80" oninput="updateVolume(this.value)" class="w-full accent-yellow-400 cursor-pointer">
                </div>
            </div>

            <div class="mt-5 text-right">
                <button onclick="closeModal('modalSettings')" class="pixel-btn pixel-btn-yellow py-2.5 px-6 text-xs">
                    SIMPAN
                </button>
            </div>
        </div>
    </div>


    <!-- 3. PROFILE & BADGES MODAL -->
    <div id="modalProfile" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pixel-box p-6 max-w-lg w-full bg-slate-900 border-yellow-400 animate-pop max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 border-b border-indigo-800 pb-2">
                <h3 class="font-pixel text-sm text-yellow-300 flex items-center gap-2">
                    <i aria-hidden="true" class="fas fa-user-shield"></i> PROFIL & BADGE
                </h3>
                <button aria-label="Tutup" onclick="closeModal('modalProfile')" class="text-slate-400 hover:text-white">
                    <i aria-hidden="true" class="game-icon text-lg"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 2h3v3h3v3h3V5h3V2h3v3h-3v3h-3v3h3v3h3v3h-3v-3h-3v-3H9v3H6v3H3v-3h3v-3h3V8H6V5H3z"/></svg></i>
                </button>
            </div>

            <!-- Profile Header Card -->
            <div class="pixel-box-gold p-4 mb-4 flex items-center gap-4">
                <div class="w-14 h-14 bg-indigo-900 border-2 border-yellow-400 rounded-lg flex items-center justify-center text-3xl">
                    🧙‍♂️
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-2">
                        <input type="text" id="profileNameInput" value="" onchange="updatePlayerName(this.value)" 
                            class="bg-amber-950 text-yellow-200 font-bold text-sm border border-amber-500 rounded px-2 py-0.5 focus:outline-none">
                        <span id="profileLevel" class="font-pixel text-[9px] bg-indigo-800 text-indigo-200 px-2 py-0.5 rounded">Lv.1</span>
                    </div>
                    <p class="text-[11px] text-amber-200 mt-1"><span id="profileTitle">Gelar: Pemula</span></p>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-3 gap-2 text-center mb-4">
                <div class="pixel-box-dark p-2">
                    <span class="text-[9px] text-slate-400 font-pixel block">TOTAL KUIS</span>
                    <span id="profileTotalQuizzes" class="font-pixel text-sm text-yellow-400">0</span>
                </div>
                <div class="pixel-box-dark p-2">
                    <span class="text-[9px] text-slate-400 font-pixel block">KEMENANGAN</span>
                    <span id="profileWins" class="font-pixel text-sm text-emerald-400">0</span>
                </div>
                <div class="pixel-box-dark p-2">
                    <span class="text-[9px] text-slate-400 font-pixel block">AKURASI</span>
                    <span id="profileAccuracy" class="font-pixel text-sm text-cyan-300">0%</span>
                </div>
            </div>

            <!-- Badges Collection Grid -->
            <div>
                <h4 class="font-pixel text-xs text-indigo-200 mb-2">KOLEKSI BADGE</h4>
                <div id="modalBadgesList" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <!-- Dynamic badges rendered via JS -->
                </div>
            </div>

            <div class="mt-5 flex justify-between items-center">
                <button onclick="logoutEduFight()" class="pixel-btn pixel-btn-red py-2.5 px-4 text-xs">LOGOUT</button>
                <button onclick="closeModal('modalProfile')" class="pixel-btn pixel-btn-yellow py-2.5 px-6 text-xs">
                    TUTUP
                </button>
            </div>
        </div>
    </div>


    <!-- 4. QR SCANNER SIMULATION MODAL -->
    <div id="modalQrScanner" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pixel-box p-6 max-w-sm w-full bg-slate-900 border-cyan-500 text-center animate-pop">
            <h3 class="font-pixel text-sm text-cyan-300 mb-2">SCAN QR CODE ROOM</h3>
            <p class="text-xs text-slate-400 mb-4">Arahkan kamera ke QR Code milik Host</p>

            <!-- Retro Camera Viewfinder Frame -->
            <video id="qrVideo" playsinline muted autoplay class="w-56 h-56 object-cover mx-auto border-4 border-cyan-500 rounded-lg bg-black"></video>

            <p class="text-[11px] text-emerald-400 mt-2 font-mono">Izinkan kamera di browser. QR berisi link room EduFight.</p>

            <div class="mt-4">
                <p id="qrStatusText" class="text-[10px] text-yellow-300 mb-3">Memulai kamera...</p>
                <button onclick="closeModal('modalQrScanner')" class="pixel-btn pixel-btn-dark w-full py-2 text-xs">
                    BATAL
                </button>
            </div>
        </div>
    </div>


    <!-- 5. RESULT DETAIL STATS MODAL -->
    <div id="modalResultDetail" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pixel-box p-6 max-w-lg w-full bg-slate-900 border-indigo-500 animate-pop">
            <div class="flex justify-between items-center mb-4 border-b border-indigo-800 pb-2">
                <h3 class="font-pixel text-sm text-yellow-300 flex items-center gap-2">
                    <i aria-hidden="true" class="fas fa-analytics"></i> DETAIL STATISTIK JAWABAN
                </h3>
                <button aria-label="Tutup" onclick="closeModal('modalResultDetail')" class="text-slate-400 hover:text-white">
                    <i aria-hidden="true" class="game-icon text-lg"><svg width="24" height="24" viewBox="0 0 24 24" focusable="false" shape-rendering="crispEdges"><path fill="currentColor" d="M3 2h3v3h3v3h3V5h3V2h3v3h-3v3h-3v3h3v3h3v3h-3v-3h-3v-3H9v3H6v3H3v-3h3v-3h3V8H6V5H3z"/></svg></i>
                </button>
            </div>

            <div id="detailAnswersReviewList" class="space-y-2.5 max-h-72 overflow-y-auto pr-1 text-xs">
                <!-- Dynamic answer review cards -->
            </div>

            <div class="mt-4 text-right">
                <button onclick="closeModal('modalResultDetail')" class="pixel-btn pixel-btn-yellow py-2.5 px-6 text-xs">
                    TUTUP
                </button>
            </div>
        </div>
    </div>


    <script src="https://js.pusher.com/8.4.0/pusher.min.js" defer></script>
    <script src="/assets/fantasy.js?v=2.0.1" defer></script>
    <script src="/assets/edufight.js?v=2.0-fantasy" defer></script>
</body>
</html>