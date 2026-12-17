<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Portal Admin') - DARIN</title>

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

{{--
    Kerangka halaman admin memakai sidebar bersama (layouts.sidebar),
    seragam dengan portal mahasiswa & mentor (tema Hybrid Obsidian–Slate).
--}}
<body class="min-h-screen bg-[#F8FAFC] text-sm text-slate-700 antialiased">

    @php
        $adminPending = app(\App\Services\AdminPendingService::class)->ringkasan();
        $jumlahPendaftar = (int) ($adminPending['pendaftar'] ?? 0);
        $jumlahSaran = (int) ($adminPending['saran_baru'] ?? 0);
        $totalAdminPending = $jumlahPendaftar + $jumlahSaran;
    @endphp

    <div class="flex min-h-screen items-stretch">

        @include('layouts.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">
            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 md:px-8 md:py-8 lg:px-10">

                {{-- Header halaman (tampil otomatis untuk view yang mengisi @section('page_title')) --}}
                @hasSection('page_title')
                    <header class="mb-7 border-b border-slate-200/80 pb-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-800">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                                    Portal Admin &middot; Kementerian ESDM
                                </div>

                                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl">
                                    @yield('page_title')
                                </h1>

                                @hasSection('page_subtitle')
                                    <p class="mt-1.5 max-w-3xl text-sm leading-6 text-slate-500">
                                        @yield('page_subtitle')
                                    </p>
                                @endif
                            </div>

                            {{-- Lonceng notifikasi Admin (Pendaftar Baru & Saran Belum Ditanggapi) --}}
                            <div class="relative self-start" data-admin-notif>
                                <button
                                    type="button"
                                    data-admin-notif-toggle
                                    aria-expanded="false"
                                    aria-haspopup="true"
                                    class="inline-flex shrink-0 items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-xs font-semibold shadow-2xs transition
                                    {{ $totalAdminPending > 0
                                        ? 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50' }}"
                                    title="Notifikasi pendaftar baru dan saran masukan"
                                >
                                    <span class="relative flex h-5 w-5 items-center justify-center" aria-hidden="true">
                                        <svg class="h-4 w-4 {{ $totalAdminPending > 0 ? 'text-amber-600' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                                        </svg>
                                        @if ($totalAdminPending > 0)
                                            <span class="absolute -right-0.5 -top-0.5 flex h-2 w-2">
                                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                                                <span class="relative inline-flex h-2 w-2 rounded-full bg-rose-500"></span>
                                            </span>
                                        @endif
                                    </span>

                                    <span class="tabular-nums">
                                        @if ($totalAdminPending > 0)
                                            {{ $totalAdminPending }} perlu ditinjau
                                        @else
                                            Semua terkendali
                                        @endif
                                    </span>
                                </button>

                                {{-- Dropdown ringkasan notifikasi --}}
                                <div
                                    data-admin-notif-menu
                                    class="absolute right-0 z-30 mt-2 hidden w-72 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                                >
                                    <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                            Ringkasan Tindakan Admin
                                        </p>
                                    </div>

                                    <div class="divide-y divide-slate-100">
                                        @if (Route::has('admin.users'))
                                            <a
                                                href="{{ route('admin.users') }}"
                                                class="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-slate-50"
                                            >
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Persetujuan Pendaftar</p>
                                                    <p class="text-[11px] text-slate-500">Akun mahasiswa menunggu verifikasi</p>
                                                </div>
                                                <span class="inline-flex min-w-[24px] items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $jumlahPendaftar > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-500' }}">
                                                    {{ $jumlahPendaftar }}
                                                </span>
                                            </a>
                                        @endif

                                        @if (Route::has('admin.feedbacks'))
                                            <a
                                                href="{{ route('admin.feedbacks') }}"
                                                class="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-slate-50"
                                            >
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Saran &amp; Masukan Baru</p>
                                                    <p class="text-[11px] text-slate-500">Masukan peserta belum ditanggapi</p>
                                                </div>
                                                <span class="inline-flex min-w-[24px] items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $jumlahSaran > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                                                    {{ $jumlahSaran }}
                                                </span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </header>
                @endif

                @yield('content')

            </main>

            <footer class="mt-auto border-t border-slate-200/80 bg-white/60 px-6 py-4">
                <p class="text-center text-xs leading-5 text-slate-400">
                    DARIN &middot; Sistem Presensi Geospasial Terintegrasi ESDM
                </p>
            </footer>
        </div>

    </div>

    <script>
        (function () {
            const container = document.querySelector('[data-admin-notif]');
            if (!container) return;

            const toggle = container.querySelector('[data-admin-notif-toggle]');
            const menu = container.querySelector('[data-admin-notif-menu]');
            if (!toggle || !menu) return;

            function tutup() {
                menu.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            }

            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                const terbuka = !menu.classList.contains('hidden');
                if (terbuka) {
                    tutup();
                } else {
                    menu.classList.remove('hidden');
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });

            document.addEventListener('click', function (event) {
                if (!container.contains(event.target)) {
                    tutup();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    tutup();
                }
            });
        })();
    </script>

    @stack('scripts')

</body>
</html>