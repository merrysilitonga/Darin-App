<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Portal Mentor - DARIN')</title>

    <meta name="theme-color" content="#0B0F17">
    <meta name="description" content="DARIN - Sistem Presensi Geospasial Terintegrasi ESDM">

    @vite(['resources/css/app.css'])

    <style>
        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        [x-cloak] {
            display: none !important;
        }
    </style>

    @stack('styles')
</head>

<body class="min-h-screen bg-[#F8FAFC] text-sm text-slate-700 antialiased">

    <div class="flex min-h-screen">

        {{-- Sidebar Mentor --}}
        @include('layouts.sidebar')

        {{-- Konten utama --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 md:px-8 md:py-8 lg:px-10">

                @php
                    $mentorPending = $mentorPending ?? [
                        'logbook' => 0,
                        'leave'   => 0,
                        'koreksi' => 0,
                        'dinas'   => 0,
                        'total'   => 0,
                        'overdue' => 0,
                    ];
                @endphp

                {{-- Header halaman --}}
                <header class="mb-7 border-b border-slate-200/80 pb-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                                Portal Mentor &middot; Kementerian ESDM
                            </div>

                            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl">
                                @yield('page_title', 'Portal Mentor')
                            </h1>

                            @hasSection('page_subtitle')
                                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-slate-500">
                                    @yield('page_subtitle')
                                </p>
                            @endif
                        </div>

                        {{-- Lonceng notifikasi tindakan menunggu --}}
                        <a
                            href="{{ route('mentor.dashboard') }}#tindakan-menunggu"
                            class="inline-flex shrink-0 items-center gap-2.5 self-start rounded-xl border px-3.5 py-2.5 text-xs font-semibold shadow-2xs transition
                            {{ $mentorPending['total'] > 0
                                ? 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50' }}"
                            title="Logbook &amp; pengajuan izin yang menunggu tindakan Anda"
                        >
                            <span class="relative flex h-5 w-5 items-center justify-center" aria-hidden="true">
                                <svg class="h-4 w-4 {{ $mentorPending['total'] > 0 ? 'text-amber-600' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                                </svg>
                                @if ($mentorPending['total'] > 0)
                                    <span class="absolute -right-0.5 -top-0.5 flex h-2 w-2">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                                        <span class="relative inline-flex h-2 w-2 rounded-full bg-rose-500"></span>
                                    </span>
                                @endif
                            </span>

                            <span class="tabular-nums">
                                @if ($mentorPending['total'] > 0)
                                    {{ $mentorPending['total'] }} menunggu tindakan
                                @else
                                    Tidak ada tindakan
                                @endif
                            </span>
                        </a>
                    </div>
                </header>

                {{-- Peringatan item yang tertunda terlalu lama --}}
                @if ($mentorPending['overdue'] > 0)
                    <div
                        role="status"
                        class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-2xs"
                    >
                        <div class="flex items-start gap-3">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <p>
                                <span class="font-bold">{{ $mentorPending['overdue'] }} logbook/pengajuan izin/koreksi</span>
                                sudah menunggu {{ \App\Services\MentorPendingService::OVERDUE_DAYS }} hari atau lebih.
                            </p>
                        </div>

                        <a
                            href="{{ route('mentor.dashboard') }}#tindakan-menunggu"
                            class="inline-flex items-center rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-rose-700"
                        >
                            Tinjau sekarang
                        </a>
                    </div>
                @endif

                {{-- Notifikasi berhasil --}}
                @if (session('success'))
                    <div
                        role="status"
                        aria-live="polite"
                        class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-2xs"
                    >
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                {{-- Notifikasi gagal --}}
                @if (session('error'))
                    <div
                        role="alert"
                        class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-2xs"
                    >
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="15" y1="9" x2="9" y2="15"/>
                            <line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                {{-- Pesan validasi --}}
                @if ($errors->any())
                    <div
                        role="alert"
                        class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-800 shadow-2xs"
                    >
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                        <div>
                            <p class="mb-1.5 font-bold">
                                Periksa kembali data yang Anda masukkan:
                            </p>
                            <ul class="list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- Konten setiap halaman Mentor --}}
                @yield('content')

            </main>

            {{-- Footer --}}
            <footer class="mt-auto border-t border-slate-200/80 bg-white/60 px-6 py-4">
                <p class="text-center text-xs leading-5 text-slate-400">
                    DARIN &middot; Sistem Presensi Geospasial Terintegrasi ESDM
                </p>
            </footer>
        </div>

    </div>

    {{-- Script tambahan dari halaman --}}
    @stack('scripts')

</body>
</html>