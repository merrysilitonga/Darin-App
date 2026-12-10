@extends('layouts.darin-auth')

@section('title', 'Lupa Kata Sandi')

@section('judul')
    Lupa Kata <span class="bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#B45309] bg-clip-text text-transparent">Sandi</span>
@endsection

@section('isi')
    <p class="mb-5 text-white/70 text-[14px] leading-6">
        Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.
    </p>

    <form action="{{ route('password.email') }}" method="POST" class="space-y-5" data-darin-form>
        @csrf

        <x-darin.field
            name="email" type="email" label="Email" icon="mail"
            :value="old('email')" required autofocus autocomplete="email"
            placeholder="nama@esdm.go.id"
        />

        <button
            type="submit"
            class="group relative w-full flex items-center justify-center gap-3 bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-[#0B0F17] pl-7 pr-6 py-4 rounded-full text-[15px] font-bold transition-all duration-300 cursor-pointer shadow-[0_10px_30px_-10px_rgba(245,158,11,0.5)] hover:shadow-[0_15px_40px_-10px_rgba(245,158,11,0.6)] hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-70 disabled:cursor-wait disabled:hover:translate-y-0"
        >
            <span data-teks>Kirim Tautan Reset</span>
            <span class="w-8 h-8 bg-black/15 rounded-full flex items-center justify-center transition-transform duration-300 group-hover:rotate-12">
                <x-darin.icon name="send" />
            </span>
        </button>
    </form>

    <a href="{{ route('login') }}" class="mt-5 flex items-center justify-center gap-2 text-white/60 text-[13px] hover:text-white transition-colors">
        <x-darin.icon name="arrow-left" :size="14" />
        Kembali ke halaman login
    </a>
@endsection
