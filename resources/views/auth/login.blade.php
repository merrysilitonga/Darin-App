<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DARIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-[#191712] text-white flex items-center justify-center min-h-screen p-4 overflow-y-auto">

    <!-- Container Utama Kartu Login -->
    <div class="w-full max-w-md bg-[#ffffff] text-gray-800 rounded-3xl shadow-2xl overflow-hidden relative border border-white/5 my-8">
        
        <!-- Aksen Garis Hazard Kuning-Hitam di Bagian Atas -->
        <div class="h-3 w-full" style="background: repeating-linear-gradient(45deg, #ffc107, #ffc107 15px, #191712 15px, #191712 30px);"></div>

        <div class="p-8">
            <!-- Logo & Brand -->
            <div class="flex flex-col items-center mb-6">
                <img src="{{ asset('images/logo-esdm.png') }}" alt="Logo Kementerian ESDM" class="mb-3 h-20 w-auto">
                <h1 class="text-3xl font-extrabold tracking-wider text-black">DARIN</h1>
                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mt-1 text-center">DIGITAL ATTENDANCE & REPORTING FOR INTERNSHIP</p>
                <p class="text-xs text-gray-500 mt-1">Silakan login untuk melanjutkan</p>
            </div>

            @if(session('status'))
                <div role="status" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 text-xs rounded-xl text-center font-medium">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Pesan Error / Validasi -->
            @if($errors->any())
                <div class="mb-4 p-3 bg-red-100 border border-red-200 text-red-600 text-xs rounded-xl text-center font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Form Login -->
            <form action="/login" method="POST" class="space-y-4">
                @csrf
                
                <!-- Input Email -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="Masukkan email" 
                        class="w-full px-4 py-3 bg-[#fdfdfd] border border-gray-200 rounded-xl text-sm text-gray-800 focus:outline-none focus:border-[#ffc107] focus:ring-1 focus:ring-[#ffc107] transition">
                </div>

                <!-- Input Password dengan Tombol Mata (Show/Hide) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password" name="password" id="password" required placeholder="Masukkan password" 
                            class="w-full px-4 py-3 bg-[#fdfdfd] border border-gray-200 rounded-xl text-sm text-gray-800 focus:outline-none focus:border-[#ffc107] focus:ring-1 focus:ring-[#ffc107] transition pr-10">
                        <button type="button" id="tombol-mata" onclick="togglePassword()" aria-label="Tampilkan password" title="Tampilkan password" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 focus:outline-none">
                            {{-- Mata tertutup: password tersembunyi --}}
                            <svg id="mata-tertutup" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A9.8 9.8 0 0112 5c5 0 9 4.5 10 7a13 13 0 01-3.2 4.3M6.6 6.6C4.4 8 2.8 10 2 12c1 2.5 5 7 10 7a9.7 9.7 0 004.4-1"/>
                            </svg>
                            {{-- Mata terbuka: password terlihat --}}
                            <svg id="mata-terbuka" xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12c1-2.5 5-7 10-7s9 4.5 10 7c-1 2.5-5 7-10 7S3 14.5 2 12z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                @include('partials.captcha-geser', ['formulir' => 'login'])

                <!-- Tombol Login -->
                <button type="submit" class="w-full py-3.5 bg-[#ffc107] hover:bg-[#e0ac06] text-black font-extrabold rounded-xl shadow-lg shadow-[#ffc107]/20 transition mt-2">
                    Login
                </button>
            </form>

            <!-- Tautan Tambahan -->
            <div class="text-center mt-6 space-y-2">
                <div>
                    <a href="{{ route('password.request') }}" class="text-xs text-gray-500 hover:text-gray-800 transition">Lupa Password?</a>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Belum punya akun magang? <a href="{{ route('register') }}" class="text-amber-600 font-bold hover:underline">Daftar di sini</a></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Script JavaScript -->
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const terlihat = passwordInput.type === 'password';
            const tombol = document.getElementById('tombol-mata');

            passwordInput.type = terlihat ? 'text' : 'password';

            // Mata terbuka = password terlihat, mata tertutup = password tersembunyi.
            document.getElementById('mata-terbuka').classList.toggle('hidden', !terlihat);
            document.getElementById('mata-tertutup').classList.toggle('hidden', terlihat);

            const label = terlihat ? 'Sembunyikan password' : 'Tampilkan password';
            tombol.setAttribute('aria-label', label);
            tombol.setAttribute('title', label);
        }
    </script>
</body>
</html>