@extends('layouts.darin-auth')

@section('title', 'Daftar Akun Mentor')
@section('lebarKartu', 'max-w-[640px]')
@section('judulError', 'Pendaftaran akun mentor belum berhasil.')

@section('judul')
    Pendaftaran Akun<br>
    <span class="bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#B45309] bg-clip-text text-transparent">Mentor DARIN</span>
@endsection

@section('isi')
    <p class="mb-6 text-[13px] leading-relaxed text-white/65">
        Lengkapi data pembimbing di bawah ini untuk membuat akun Mentor baru.
    </p>

    <form
        id="register-form"
        action="{{ route('mentor.register.process') }}"
        method="POST"
        enctype="multipart/form-data"
        data-darin-form
        autocomplete="off"
        class="space-y-4"
    >
        @csrf

        <x-darin.field
            name="name"
            label="Nama Lengkap & Gelar"
            icon="user"
            :value="old('name')"
            required
            autofocus
            maxlength="255"
            placeholder="Masukkan nama lengkap dan gelar"
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-darin.field
                name="nip"
                label="NIP"
                icon="id-card"
                :value="old('nip')"
                maxlength="50"
                placeholder="Masukkan NIP"
            />

            <x-darin.field
                name="phone"
                label="No. Telepon / WhatsApp"
                type="tel"
                icon="phone"
                :value="old('phone')"
                maxlength="30"
                placeholder="Contoh: 08123456789"
            />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-darin.field
                name="division"
                label="Divisi"
                icon="map-pin"
                :value="old('division')"
                maxlength="255"
                placeholder="Contoh: Teknologi Informasi"
            />

            <x-darin.field
                name="position"
                label="Jabatan"
                icon="book"
                :value="old('position')"
                maxlength="255"
                placeholder="Contoh: Supervisor"
            />
        </div>

        <x-darin.field
            name="email"
            label="Alamat Email Aktif"
            type="email"
            icon="mail"
            :value="old('email')"
            required
            maxlength="255"
            autocomplete="off"
            placeholder="nama@esdm.go.id"
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-darin.field
                name="password"
                label="Kata Sandi"
                type="password"
                icon="lock"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
            />

            <x-darin.field
                name="password_confirmation"
                label="Konfirmasi Kata Sandi"
                type="password"
                icon="lock"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
            />
        </div>

        <div class="pt-2">
            <button
                type="submit"
                class="group relative flex w-full cursor-pointer items-center justify-center gap-3 rounded-full bg-gradient-to-br from-[#F59E0B] to-[#D97706] py-4 pl-7 pr-6 text-[15px] font-bold text-[#0B0F17] shadow-[0_10px_30px_-10px_rgba(245,158,11,0.5)] transition-all duration-300 hover:-translate-y-0.5 hover:shadow-[0_15px_40px_-10px_rgba(245,158,11,0.6)] active:translate-y-0 disabled:cursor-wait disabled:opacity-70 disabled:hover:translate-y-0"
            >
                <span class="relative z-10" data-teks>Daftar Sebagai Mentor</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-black/15 backdrop-blur-md transition-transform duration-300 group-hover:translate-x-0.5">
                    <x-darin.icon name="arrow-right" :size="16" />
                </span>
                <span class="pointer-events-none absolute inset-0 rounded-full bg-white opacity-0 transition-opacity duration-300 group-hover:opacity-10"></span>
            </button>
        </div>
    </form>

    <div class="mt-6 border-t border-white/10 pt-5 text-center">
        <a
            href="{{ route('admin.users') }}"
            class="inline-flex items-center gap-2 text-[13px] font-semibold text-[#FBBF24] transition-colors hover:text-[#F59E0B]"
        >
            <x-darin.icon name="arrow-left" :size="14" />
            Kembali ke Manajemen Pengguna
        </a>
    </div>
@endsection