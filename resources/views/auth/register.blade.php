@extends('layouts.darin-auth')

@section('title', 'Daftar Akun')

@section('judul')
    Daftar <span class="bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#B45309] bg-clip-text text-transparent">Magang</span>
@endsection

@section('lebarKartu', 'max-w-[640px]')

@section('isi')
    <p class="mb-6 text-white/70 text-[14px] leading-6">
        Buat akun mahasiswa untuk menggunakan sistem DARIN. Akun akan diperiksa admin sebelum bisa dipakai.
    </p>

    <form action="{{ route('register') }}" method="POST" enctype="multipart/form-data" class="space-y-5" data-darin-form>
        @csrf
        <input type="hidden" name="role" value="magang">

        <x-darin.field
            name="name" label="Nama Lengkap" icon="user"
            :value="old('name')" required autocomplete="name"
            placeholder="Masukkan nama lengkap"
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <x-darin.field
                name="nim" label="NIM" icon="id-card"
                :value="old('nim')" required
                placeholder="Nomor Induk Mahasiswa"
            />

            <x-darin.field
                name="phone" label="No. HP / WhatsApp" icon="phone" type="tel"
                :value="old('phone')" required autocomplete="tel"
                placeholder="Contoh: 08123456789"
            />

            <x-darin.field
                name="university" label="Asal Universitas" icon="school"
                :value="old('university')" required
                placeholder="Singkatan / nama kampus"
            />

            <x-darin.field
                name="domicile" label="Domisili" icon="map-pin"
                :value="old('domicile')" required
                placeholder="Kota asal, contoh: Bekasi"
            />
        </div>

        <x-darin.field
            name="study_program" label="Program Studi" icon="book"
            :value="old('study_program')" required
            placeholder="Contoh: Teknik Informatika"
        />

        <x-darin.field
            name="photo" label="Foto Profil (Opsional)" icon="image" type="file"
            accept="image/jpeg,image/png,image/webp"
            help="JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB."
        />

        <x-darin.field
            name="email" label="Alamat Email Aktif" icon="mail" type="email"
            :value="old('email')" required autocomplete="email"
            placeholder="Masukkan email aktif"
        />

        <x-darin.field
            name="password" label="Password" icon="lock" type="password"
            required autocomplete="new-password" id="password"
            placeholder="Contoh: Magang#2026"
            help="Minimal 8 karakter, berisi huruf besar, huruf kecil, angka, dan simbol."
        />

        <x-darin.field
            name="password_confirmation" label="Konfirmasi Password" icon="lock" type="password"
            required autocomplete="new-password" id="password_confirmation"
            placeholder="Masukkan kembali password"
        />

        <button
            type="submit"
            class="group relative w-full flex items-center justify-center gap-3 bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-[#0B0F17] pl-7 pr-6 py-4 rounded-full text-[15px] font-bold transition-all duration-300 cursor-pointer shadow-[0_10px_30px_-10px_rgba(245,158,11,0.5)] hover:shadow-[0_15px_40px_-10px_rgba(245,158,11,0.6)] hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-70 disabled:cursor-wait disabled:hover:translate-y-0"
        >
            <span data-teks>Daftar sebagai Mahasiswa Magang</span>
            <span class="w-8 h-8 bg-black/15 rounded-full flex items-center justify-center transition-transform duration-300 group-hover:rotate-12">
                <x-darin.icon name="arrow-right" />
            </span>
        </button>
    </form>

    <p class="mt-6 text-center text-white/60 text-[13px]">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="text-[#FBBF24] font-semibold hover:text-[#F59E0B] transition-colors">Login di sini</a>
    </p>
@endsection
