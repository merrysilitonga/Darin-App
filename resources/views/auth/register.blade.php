<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun - DARIN</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .role-option {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            min-height: 145px;
            padding: 16px;
            border: 1.5px solid #e5e7eb;
            border-radius: 16px;
            background: #ffffff;
            color: #374151;
            text-align: left;
            transition: all .2s ease;
        }

        .role-option:hover {
            border-color: #e8bd36;
            background: #fffdf6;
            transform: translateY(-2px);
        }

        .role-option[aria-pressed="true"] {
            border-color: #ffc107;
            background: #fffbeb;
            box-shadow: 0 0 0 2px rgba(255, 193, 7, .12);
        }

        .role-option:focus-visible {
            outline: 3px solid rgba(255, 193, 7, .45);
            outline-offset: 3px;
        }

        .role-icon {
            display: flex;
            width: 42px;
            height: 42px;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #f3f4f6;
            font-size: 21px;
        }

        .role-option[aria-pressed="true"] .role-icon {
            background: #ffc107;
            color: #191712;
        }

        .role-check {
            position: absolute;
            top: 12px;
            right: 12px;
            display: flex;
            width: 20px;
            height: 20px;
            align-items: center;
            justify-content: center;
            border: 1px solid #d1d5db;
            border-radius: 50%;
            color: transparent;
            font-size: 12px;
        }

        .role-option[aria-pressed="true"] .role-check {
            border-color: #191712;
            background: #191712;
            color: #ffc107;
        }

        .form-input {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-radius: 11px;
            background: #fdfdfd;
            padding: 12px 14px;
            color: #1f2937;
            font-size: 13px;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-input:focus {
            border-color: #ffc107;
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 193, 7, .15);
        }

        .form-input:disabled {
            cursor: not-allowed;
            background: #f3f4f6;
            color: #9ca3af;
        }

        .field-label {
            display: block;
            margin-bottom: 7px;
            color: #374151;
            font-size: 12px;
            font-weight: 700;
        }

        [hidden] {
            display: none !important;
        }
    </style>
</head>

<body class="min-h-screen overflow-y-auto bg-[#191712] px-4 py-8 text-gray-800 sm:py-12">

    <main class="mx-auto w-full max-w-2xl overflow-hidden rounded-3xl border border-white/10 bg-white shadow-2xl">

        {{-- IDENTITAS DARIN --}}
        <div
            class="h-2.5 w-full"
            style="background: repeating-linear-gradient(45deg, #ffc107, #ffc107 15px, #191712 15px, #191712 30px);"
        ></div>

        <div class="p-5 sm:p-9">

            {{-- HEADER --}}
            <header class="mb-8 text-center">
                <img src="{{ asset('images/logo-esdm.png') }}" alt="Logo Kementerian ESDM" class="mx-auto mb-3 h-20 w-auto">

                <h1 class="text-3xl font-extrabold tracking-wider text-[#191712]">
                    DARIN<span class="text-[#ffc107]">.</span>
                </h1>

                <p class="mt-2 text-[11px] font-bold uppercase tracking-[0.2em] text-gray-500">
                    Pendaftaran Akun
                </p>

                <p id="register-subtitle" class="mt-3 text-sm leading-6 text-gray-500">
                    Buat akun mahasiswa untuk menggunakan sistem DARIN.
                </p>
            </header>

            {{-- PESAN ERROR --}}
            @if ($errors->any())
                <div
                    role="alert"
                    class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
                >
                    <p class="mb-2 font-bold">
                        Pendaftaran belum berhasil.
                    </p>

                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- PESAN STATUS --}}
            @if (session('status'))
                <div
                    role="status"
                    class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700"
                >
                    {{ session('status') }}
                </div>
            @endif

            {{-- FORM PENDAFTARAN --}}
            <form
                id="register-form"
                action="{{ route('register') }}"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-5"
            >
                @csrf

                <input
                    type="hidden"
                    name="role"
                    id="role-input"
                    value="{{ old('role', 'magang') }}"
                >

                {{-- NAMA LENGKAP --}}
                <div>
                    <label
                        for="name"
                        id="label-name"
                        class="field-label"
                    >
                        Nama Lengkap
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        maxlength="255"
                        required
                        autocomplete="name"
                        placeholder="Masukkan nama lengkap"
                        class="form-input"
                    >

                    @error('name')
                        <p class="mt-1.5 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- DATA MAHASISWA MAGANG --}}
                <section id="fields-magang" class="space-y-5">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label for="nim" class="field-label">
                                NIM
                            </label>

                            <input
                                type="text"
                                id="nim"
                                name="nim"
                                value="{{ old('nim') }}"
                                maxlength="50"
                                placeholder="Nomor Induk Mahasiswa"
                                class="form-input magang-field"
                            >

                            @error('nim')
                                <p class="mt-1.5 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone-magang" class="field-label">
                                No. HP / WhatsApp
                            </label>

                            <input
                                type="tel"
                                id="phone-magang"
                                name="phone"
                                value="{{ old('phone') }}"
                                maxlength="30"
                                autocomplete="tel"
                                placeholder="Contoh: 08123456789"
                                class="form-input magang-field"
                            >

                            @error('phone')
                                <p class="mt-1.5 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="university" class="field-label">
                                Asal Universitas
                            </label>

                            <input
                                type="text"
                                id="university"
                                name="university"
                                value="{{ old('university') }}"
                                maxlength="255"
                                autocomplete="organization"
                                placeholder="Singkatan / nama kampus"
                                class="form-input magang-field"
                            >

                            @error('university')
                                <p class="mt-1.5 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="domicile" class="field-label">
                                Domisili
                            </label>

                            <input
                                type="text"
                                id="domicile"
                                name="domicile"
                                value="{{ old('domicile') }}"
                                required
                                maxlength="100"
                                autocomplete="address-level2"
                                placeholder="Kota asal, contoh: Bekasi"
                                class="form-input magang-field"
                            >

                            @error('domicile')
                                <p class="mt-1.5 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="study_program" class="field-label">
                            Program Studi
                        </label>

                        <input
                            type="text"
                            id="study_program"
                            name="study_program"
                            value="{{ old('study_program') }}"
                            maxlength="255"
                            placeholder="Contoh: Teknik Informatika"
                            class="form-input magang-field"
                        >

                        @error('study_program')
                            <p class="mt-1.5 text-xs text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="photo" class="field-label">
                            Foto Profil (Opsional)
                        </label>

                        <input
                            type="file"
                            id="photo"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                            class="form-input magang-field"
                        >

                        <p class="mt-1.5 text-[11px] leading-5 text-gray-400">
                            JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                        </p>

                        @error('photo')
                            <p class="mt-1.5 text-xs text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                </section>

                {{-- DATA MENTOR --}}


                {{-- EMAIL --}}
                <div>
                    <label for="email" class="field-label">
                        Alamat Email Aktif
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        maxlength="255"
                        required
                        autocomplete="email"
                        placeholder="Masukkan email aktif"
                        class="form-input"
                    >

                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- PASSWORD --}}
                <div>
                    <label for="password" class="field-label">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="form-input"
                    >

                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- KONFIRMASI PASSWORD --}}
                <div>
                    <label for="password_confirmation" class="field-label">
                        Konfirmasi Password
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Masukkan kembali password"
                        class="form-input"
                    >
                </div>

                @include('partials.captcha-geser', ['formulir' => 'register'])

                {{-- TOMBOL DAFTAR --}}
                <button
                    type="submit"
                    class="w-full rounded-xl bg-[#ffc107] px-5 py-4 text-sm font-extrabold text-black shadow-lg shadow-amber-100 transition hover:bg-[#e0ac06] focus:outline-none focus:ring-4 focus:ring-amber-200"
                >
                    Daftar sebagai
                    <span id="submit-role-text">Mahasiswa Magang</span>
                    <span aria-hidden="true"> →</span>
                </button>

                <p class="text-center text-[11px] leading-5 text-gray-400">
                    Setelah mendaftar, akun akan diperiksa dan disetujui Admin DARIN sebelum dapat digunakan.
                </p>

            </form>

            {{-- LINK LOGIN --}}
            <div class="mt-7 border-t border-gray-100 pt-6 text-center">
                <p class="text-sm text-gray-500">
                    Sudah punya akun?

                    <a
                        href="{{ route('login') }}"
                        class="font-extrabold text-amber-700 hover:underline"
                    >
                        Login di sini
                    </a>
                </p>
            </div>

        </div>
    </main>

    <footer class="mx-auto mt-6 max-w-2xl pb-3 text-center text-xs leading-5 text-gray-500">
        © {{ date('Y') }} DARIN — Sistem Presensi Geospasial Terintegrasi ESDM
    </footer>


</body>
</html>
