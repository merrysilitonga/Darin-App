@extends('layouts.admin-layout')

@section('title', 'Dashboard Admin')

{{--
    Dashboard admin memakai layouts.admin-layout agar menu sama dengan
    halaman admin lain dan ada tombol menu (☰) di HP.
--}}

@section('content')
    @php
        $admin = auth()->user();
        $adminName = $admin->name ?? 'Administrator';

        $nameParts = preg_split('/\s+/', trim($adminName)) ?: [];
        $initials = '';

        foreach (array_slice($nameParts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        $isSuperAdmin = strtolower((string) ($admin->role ?? '')) === 'admin';
    @endphp

    <div class="space-y-6">

        {{-- TOPBAR --}}
        <header class="darin-card flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-6 sm:py-5">
            <div class="min-w-0">
                <div class="mb-1.5 inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                    Portal Admin &middot; Kementerian ESDM
                </div>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900 md:text-2xl">
                    Dashboard Administrator
                </h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                    Ringkasan pengelolaan sistem DARIN.
                </p>
            </div>

            <div class="flex items-center gap-3">
                @include('partials.admin-notif-bell')

                <div class="hidden h-8 w-px bg-slate-200 sm:block" aria-hidden="true"></div>

                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-sm font-bold text-slate-900">{{ $adminName }}</p>
                        <p class="text-xs font-medium text-slate-500">Administrator</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#0B0F17] text-sm font-extrabold text-[#F59E0B] ring-2 ring-amber-400/40 shadow-sm">
                        {{ $initials ?: 'A' }}
                    </div>
                </div>
            </div>
        </header>

        {{-- WELCOME BANNER (BASALT + TOPOGRAFI EMAS + STATUS AUTO-DEACTIVATION) --}}
        <section class="relative overflow-hidden rounded-3xl border border-white/10 bg-[#0B0F17] p-6 text-white shadow-xl md:p-8">
            {{-- Gradasi hangat mineral & kontur topografi (selaras dengan Login & Sidebar) --}}
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#0B0F17] via-[#111827] to-[#451a03]/65" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-[#F59E0B]/15 blur-3xl" aria-hidden="true"></div>
            <svg
                class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.12]"
                viewBox="0 0 900 280"
                preserveAspectRatio="xMidYMid slice"
                fill="none"
                aria-hidden="true"
            >
                <ellipse cx="780" cy="220" rx="120" ry="68" transform="rotate(-12 780 220)" stroke="#F59E0B" stroke-width="1"/>
                <ellipse cx="780" cy="220" rx="190" ry="110" transform="rotate(-12 780 220)" stroke="#F59E0B" stroke-width="1"/>
                <ellipse cx="780" cy="220" rx="260" ry="152" transform="rotate(-12 780 220)" stroke="#F59E0B" stroke-width="1"/>
                <ellipse cx="780" cy="220" rx="330" ry="194" transform="rotate(-12 780 220)" stroke="#D97706" stroke-width="1"/>
            </svg>

            <div class="relative z-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <h3 class="mb-2 text-xl font-extrabold tracking-tight text-[#F59E0B] md:text-2xl">
                        Selamat Datang, {{ $adminName }}!
                    </h3>
                    <p class="mb-5 text-sm leading-relaxed text-slate-300 md:text-base">
                        Kelola pengguna, divisi, dan pemantauan sistem DARIN.
                    </p>

                    <div class="inline-flex items-center gap-2 rounded-full border border-emerald-400/25 bg-emerald-500/10 px-3.5 py-1.5 backdrop-blur-xs">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                        </span>
                        <span class="text-xs font-semibold text-emerald-300">Auto-Deactivation Sistem Aktif</span>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    @if (Route::has('admin.users'))
                        <a
                            href="{{ route('admin.users') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#F59E0B] px-4 py-2.5 text-xs font-bold text-slate-950 shadow-lg shadow-amber-500/20 transition hover:bg-amber-400"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                            <span>Kelola Pengguna</span>
                        </a>
                    @endif

                    @if (Route::has('admin.attendance'))
                        <a
                            href="{{ route('admin.attendance') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-xs font-semibold text-white backdrop-blur-xs transition hover:border-amber-400/40 hover:bg-white/[0.12]"
                        >
                            <span>Rekap Absensi</span>
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- PENDAFTAR BARU MENUNGGU PERSETUJUAN --}}
        @if (($pendaftarBaru ?? 0) > 0)
            <a
                href="{{ route('admin.users') }}#pendaftar-baru"
                class="group flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-300/80 bg-amber-50/90 px-5 py-4 text-amber-950 shadow-2xs transition hover:border-amber-400 hover:bg-amber-100/80"
            >
                <div class="flex items-start gap-3.5">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><circle cx="19" cy="11" r="2"/><path d="M19 8v1"/><path d="M19 13v1"/></svg>
                    </span>
                    <span class="text-sm leading-relaxed">
                        <span class="font-extrabold">{{ $pendaftarBaru }} pendaftar baru</span>
                        menunggu persetujuan. Tetapkan lokasi, mentor, dan periode magang sebelum mereka bisa login.
                    </span>
                </div>

                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-amber-500 px-3.5 py-2 text-xs font-bold text-slate-950 shadow-xs transition group-hover:bg-amber-600 group-hover:text-white">
                    <span>Periksa</span>
                    <svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </span>
            </a>
        @endif

        {{-- KARTU STATISTIK --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- TOTAL PENGGUNA --}}
            <div class="darin-card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-y-0 left-0 w-1 bg-sky-500"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Pengguna</p>
                        <h3 class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ $totalUsers ?? 0 }}</h3>
                        <p class="mt-1 text-xs text-slate-400">Seluruh akun terdaftar</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                </div>
            </div>

            {{-- TOTAL DIVISI --}}
            <div class="darin-card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-y-0 left-0 w-1 bg-emerald-500"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Divisi</p>
                        <h3 class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ $totalDivisions ?? 0 }}</h3>
                        <p class="mt-1 text-xs text-slate-400">Unit penempatan aktif</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/></svg>
                    </div>
                </div>
            </div>

            {{-- PESERTA MAGANG --}}
            <div class="darin-card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-y-0 left-0 w-1 bg-[#F59E0B]"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Peserta Magang</p>
                        <h3 class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ $totalInterns ?? 0 }}</h3>
                        <p class="mt-1 text-xs text-slate-400">Mahasiswa &amp; peserta</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                    </div>
                </div>
            </div>

            {{-- TOTAL MENTOR --}}
            <div class="darin-card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-y-0 left-0 w-1 bg-indigo-500"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Mentor</p>
                        <h3 class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ $totalMentors ?? 0 }}</h3>
                        <p class="mt-1 text-xs text-slate-400">Pembimbing lapangan</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                    </div>
                </div>
            </div>
        </section>

        {{-- MENU PINTASAN APLIKASI --}}
        <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
            {{-- Monitoring Logbook --}}
            <a
                href="{{ Route::has('admin.logbooks') ? route('admin.logbooks') : route('admin.attendance') }}"
                class="darin-card group flex flex-col justify-between p-5 transition hover:-translate-y-0.5 hover:border-amber-400 hover:shadow-md"
            >
                <div>
                    <div class="mb-3.5 flex items-center justify-between">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition group-hover:bg-amber-50 group-hover:text-amber-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><line x1="8" y1="7" x2="16" y2="7"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                        </div>
                        <svg class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </div>
                    <h4 class="text-sm font-bold text-slate-900 sm:text-base">Monitoring Logbook</h4>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        Pantau catatan aktivitas harian peserta magang lintas divisi.
                    </p>
                </div>
            </a>

            {{-- Survei Kepuasan --}}
            <a
                href="{{ Route::has('admin.feedbacks') ? route('admin.feedbacks') : '#' }}"
                class="darin-card group flex flex-col justify-between p-5 transition hover:-translate-y-0.5 hover:border-amber-400 hover:shadow-md"
            >
                <div>
                    <div class="mb-3.5 flex items-center justify-between">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition group-hover:bg-sky-50 group-hover:text-sky-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="8" y1="9" x2="16" y2="9"/><line x1="8" y1="13" x2="13" y2="13"/></svg>
                        </div>
                        <svg class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </div>
                    <h4 class="text-sm font-bold text-slate-900 sm:text-base">Survei Kepuasan</h4>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        Lihat masukan dan penilaian peserta terhadap aplikasi.
                    </p>
                </div>
            </a>

            {{-- Danger Zone (khusus role admin; HR tidak punya akses Reset Data) --}}
            @if ($isSuperAdmin)
                <a
                    href="{{ Route::has('admin.reset-data.view') ? route('admin.reset-data.view') : '#' }}"
                    class="group flex flex-col justify-between rounded-2xl border border-rose-200 bg-rose-50/70 p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-rose-600 hover:bg-rose-600 hover:shadow-md"
                >
                    <div>
                        <div class="mb-3.5 flex items-center justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-600 transition group-hover:bg-white/15 group-hover:text-white">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            </div>
                            <svg class="h-4 w-4 text-rose-300 transition group-hover:translate-x-0.5 group-hover:text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </div>
                        <h4 class="text-sm font-bold text-rose-800 transition group-hover:text-white sm:text-base">
                            Danger Zone (Reset)
                        </h4>
                        <p class="mt-1 text-xs leading-relaxed text-rose-700/80 transition group-hover:text-rose-100">
                            Area pembersihan data saat pergantian periode magang.
                        </p>
                    </div>
                </a>
            @endif
        </section>

        {{-- GRAFIK KEHADIRAN --}}
        @include('partials.admin-charts')

    </div>
@endsection