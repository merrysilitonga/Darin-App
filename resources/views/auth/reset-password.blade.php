<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - DARIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-[#191712] text-white flex items-center justify-center min-h-screen p-4 overflow-y-auto">

    <div class="w-full max-w-md bg-white text-gray-800 rounded-3xl shadow-2xl overflow-hidden relative border border-white/5 my-8">

        <div class="h-3 w-full" style="background: repeating-linear-gradient(45deg, #ffc107, #ffc107 15px, #191712 15px, #191712 30px);"></div>

        <div class="p-8">
            <div class="flex flex-col items-center mb-6">
                <img src="{{ asset('images/logo-esdm.png') }}" alt="Logo Kementerian ESDM" class="mb-3 h-20 w-auto">
                <h1 class="text-3xl font-extrabold tracking-wider text-black">DARIN</h1>
                <p class="text-xs text-gray-500 mt-1">Buat password baru untuk {{ $email }}</p>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-100 border border-red-200 text-red-600 text-xs rounded-xl text-center font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Password Baru</label>
                    @include('partials.input-password', ['id' => 'password', 'name' => 'password', 'placeholder' => 'Contoh: Magang#2026', 'kelas' => 'w-full px-4 py-3 bg-[#fdfdfd] border border-gray-200 rounded-xl text-sm text-gray-800 focus:outline-none focus:border-[#ffc107] focus:ring-1 focus:ring-[#ffc107] transition'])
                    <p class="mt-1.5 text-[11px] leading-5 text-gray-400">{{ \App\Support\AturanPassword::PETUNJUK }}</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Konfirmasi Password Baru</label>
                    @include('partials.input-password', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'placeholder' => 'Ulangi password baru', 'kelas' => 'w-full px-4 py-3 bg-[#fdfdfd] border border-gray-200 rounded-xl text-sm text-gray-800 focus:outline-none focus:border-[#ffc107] focus:ring-1 focus:ring-[#ffc107] transition'])
                </div>

                <button type="submit" class="w-full py-3.5 bg-[#ffc107] hover:bg-[#e0ac06] text-black font-extrabold rounded-xl shadow-lg shadow-[#ffc107]/20 transition mt-2">
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>

</body>
</html>