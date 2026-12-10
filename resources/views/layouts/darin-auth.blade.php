{{--
    Kerangka halaman tamu DARIN (daftar, lupa password, reset password),
    selaras dengan tampilan halaman login (LoginHeroDarin.tsx).

    Bagian yang diisi halaman:
    - @section('title')       judul tab browser
    - @section('judul')       judul besar (HTML boleh, mis. <br>)
    - @section('lebarKartu')  kelas lebar kolom, mis. max-w-[640px] (bawaan max-w-[460px])
    - @section('isi')         isi kartu (form)
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') — DARIN | Kementerian ESDM</title>
    @vite(['resources/css/app.css'])
    <style>
        @keyframes darin-naik {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .darin-naik { animation: darin-naik .6s cubic-bezier(.25, .1, .25, 1) both; }
        @media (prefers-reduced-motion: reduce) { .darin-naik { animation: none; } }
    </style>
</head>
<body class="antialiased bg-[#0B0F17] font-sans text-white">
    {{-- Latar: foto tambang + gradasi basalt ke emas mineral + kontur topografi --}}
    <div class="fixed inset-0 z-0" aria-hidden="true">
        <img
            src="https://images.unsplash.com/photo-1776012203102-a024822685cc?q=80&w=1920&auto=format&fit=crop"
            alt=""
            class="absolute inset-0 w-full h-full object-cover"
            referrerpolicy="no-referrer"
        >
        <div class="absolute inset-0 bg-gradient-to-br from-[#0B0F17]/90 via-[#0F172A]/75 to-[#451a03]/60"></div>
        <div class="absolute -top-40 -right-40 w-[600px] h-[600px] rounded-full bg-[#F59E0B]/15 blur-[120px]"></div>
        <svg class="absolute inset-0 w-full h-full opacity-[0.12]" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none">
            @for ($i = 0; $i < 8; $i++)
                <ellipse cx="1150" cy="760" rx="{{ 140 + $i * 95 }}" ry="{{ 80 + $i * 60 }}" transform="rotate(-12 1150 760)" stroke="#F59E0B" stroke-width="1"/>
            @endfor
            @for ($i = 0; $i < 5; $i++)
                <ellipse cx="180" cy="120" rx="{{ 90 + $i * 80 }}" ry="{{ 50 + $i * 45 }}" transform="rotate(18 180 120)" stroke="#D97706" stroke-width="1"/>
            @endfor
        </svg>
    </div>

    <div class="relative z-10 min-h-screen flex flex-col">
        {{-- Navbar --}}
        <div class="pt-8 w-full flex justify-center px-5 md:px-[60px]">
            <nav class="flex items-center justify-between w-full max-w-[1200px] p-2 pl-8 bg-white/5 backdrop-blur-xl border border-white/10 rounded-full shadow-[0_8px_32px_rgba(0,0,0,0.3)]">
                <a href="{{ route('login') }}" class="flex items-center gap-2">
                    <x-darin.icon name="gem" :size="18" class="text-[#F59E0B]" />
                    <span class="text-white text-[17px] font-extrabold tracking-[0.18em]">DARIN</span>
                </a>
                <div class="flex items-center gap-6">
                    <span class="hidden sm:block text-white/70 text-[13px] font-medium">
                        Kementerian Energi dan Sumber Daya Mineral
                    </span>
                    <span class="bg-white/10 text-white px-5 py-2 rounded-full text-[13px] font-bold border border-white/10 whitespace-nowrap">
                        Portal Magang
                    </span>
                </div>
            </nav>
        </div>

        {{-- Konten --}}
        <main class="flex-1 flex justify-center px-5 md:px-[60px] pt-14 pb-16">
            <div class="w-full @yield('lebarKartu', 'max-w-[460px]')">
                <div class="text-center lg:text-left">
                    <div class="darin-naik inline-flex items-center gap-2 px-4 py-1.5 mb-6 rounded-full bg-[#F59E0B]/10 border border-[#F59E0B]/30 text-[#FBBF24] text-[12px] font-semibold tracking-wide" style="animation-delay:.05s">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
                        Kementerian ESDM • Portal Magang
                    </div>

                    <h1 class="darin-naik text-white text-[36px] md:text-[48px] font-extrabold leading-[1.05] tracking-[-0.02em] mb-8" style="animation-delay:.1s">
                        @yield('judul')
                    </h1>
                </div>

                <div class="darin-naik w-full p-5 md:p-6 rounded-[24px] bg-white/[0.06] backdrop-blur-xl border border-white/15 shadow-[0_20px_60px_rgba(0,0,0,0.35)]" style="animation-delay:.3s">
                    @if (session('status'))
                        <div role="status" class="mb-4 px-4 py-3 rounded-2xl bg-emerald-500/10 border border-emerald-400/30 text-emerald-200 text-[13px] flex gap-2.5">
                            <x-darin.icon name="check" class="shrink-0 mt-0.5" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mb-5 px-4 py-3 rounded-2xl bg-red-500/10 border border-red-400/30 text-red-200 text-[13px] flex gap-2.5">
                            <x-darin.icon name="alert" class="shrink-0 mt-0.5" />
                            <div>
                                @hasSection('judulError')
                                    <p class="font-semibold mb-1">@yield('judulError')</p>
                                @endif
                                <ul class="space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    @yield('isi')
                </div>
            </div>
        </main>
    </div>

    <script>
        // Tombol mata: tampilkan/sembunyikan kata sandi.
        document.querySelectorAll('[data-toggle-password]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                var input = document.getElementById(tombol.dataset.togglePassword);
                var terlihat = input.type === 'password';
                input.type = terlihat ? 'text' : 'password';
                tombol.querySelector('[data-ikon="terbuka"]').classList.toggle('hidden', !terlihat);
                tombol.querySelector('[data-ikon="tertutup"]').classList.toggle('hidden', terlihat);
                var label = terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
                tombol.setAttribute('aria-label', label);
                tombol.setAttribute('title', label);
            });
        });

        // Tombol kirim: status memproses agar tidak terkirim dua kali.
        document.querySelectorAll('form[data-darin-form]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var tombol = form.querySelector('[type="submit"]');
                if (!tombol) return;
                tombol.disabled = true;
                var teks = tombol.querySelector('[data-teks]');
                if (teks) teks.textContent = 'Memproses...';
            });
        });
    </script>
</body>
</html>
