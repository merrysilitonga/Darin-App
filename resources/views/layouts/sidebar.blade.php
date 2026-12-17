{{-- resources/views/layouts/sidebar.blade.php --}}

@php
    $currentUser = Auth::user();
    $role = strtolower(trim((string) ($currentUser->role ?? '')));

    $isMentor = $role === 'mentor';
    $isAdmin = in_array($role, ['admin', 'hr'], true);
    $isStudent = in_array($role, ['magang', 'intern'], true);

    $menuItemClass = 'group flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-150';
    $activeClass = 'bg-[#F59E0B] font-bold text-slate-950 shadow-lg shadow-amber-500/20';
    $inactiveClass = 'font-medium text-slate-300 hover:bg-white/[0.06] hover:text-white';

    // Badge mentor (diisi View Composer di AppServiceProvider).
    $mentorPending = $mentorPending ?? ['logbook' => 0, 'leave' => 0, 'koreksi' => 0, 'dinas' => 0, 'total' => 0, 'overdue' => 0];
    $jumlahPengajuan = ($mentorPending['leave'] ?? 0) + ($mentorPending['koreksi'] ?? 0) + ($mentorPending['dinas'] ?? 0);

    $badgeClass = 'ml-auto inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold leading-4 text-white shadow-sm';
    $badgeActiveClass = 'ml-auto inline-flex min-w-[20px] items-center justify-center rounded-full bg-slate-950 px-1.5 py-0.5 text-[10px] font-bold leading-4 text-amber-400';

    $homeRoute = $isMentor
        ? route('mentor.dashboard')
        : ($isAdmin ? route('admin.dashboard') : route('dashboard.magang'));
@endphp

{{--
    Responsif:
    - Layar besar (>= 1024px): sidebar tampil di kiri.
    - HP / tablet (< 1024px): top bar + drawer sidebar, ditambah Bottom Bar khusus Mahasiswa.
--}}
<style>
    @media (max-width: 1023.98px) {
        body {
            padding-top: 56px;
            @if ($isStudent)
                padding-bottom: 72px;
            @endif
        }
    }
</style>

{{-- MOBILE TOP BAR --}}
<div class="fixed inset-x-0 top-0 z-30 flex h-14 items-center justify-between border-b border-white/10 bg-[#0B0F17]/95 px-4 text-white backdrop-blur-md shadow-md lg:hidden">
    <button
        type="button"
        data-sidebar-buka
        aria-controls="darin-sidebar"
        aria-expanded="false"
        aria-label="Buka menu"
        class="flex h-10 w-10 items-center justify-center rounded-xl text-xl leading-none text-slate-200 transition hover:bg-white/10 hover:text-white"
    >
        ☰
    </button>

    <a href="{{ $homeRoute }}" class="flex items-center gap-2.5 font-extrabold tracking-[0.14em] text-white">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/5 p-1 ring-1 ring-white/10">
            <img src="{{ asset('images/logo-esdm-ikon.png') }}" alt="Logo Kementerian ESDM" class="h-full w-full object-contain">
        </span>
        <span>DARIN</span>
    </a>

    <a
        href="{{ route('profil') }}"
        aria-label="Profil"
        class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-full border border-amber-400/60 bg-slate-800 text-xs font-bold text-amber-300"
    >
        @if ($currentUser && $currentUser->photo)
            <img src="{{ asset('storage/' . $currentUser->photo) }}" alt="Foto {{ $currentUser->name }}" class="h-full w-full object-cover">
        @else
            {{ strtoupper(substr($currentUser->name ?? 'P', 0, 1)) }}
        @endif
    </a>
</div>

{{-- OVERLAY MOBILE --}}
<div data-sidebar-latar class="fixed inset-0 z-40 hidden bg-slate-950/65 backdrop-blur-xs lg:hidden"></div>

{{-- SIDEBAR UTAMA (BASALT + TOPOGRAFI EMAS) --}}
<aside
    id="darin-sidebar"
    class="darin-sidebar-bg fixed inset-y-0 left-0 z-50 flex w-72 shrink-0 -translate-x-full flex-col justify-between overflow-y-auto border-r border-white/10 bg-[#0B0F17] p-5 text-white shadow-2xl transition-transform duration-200 lg:static lg:z-auto lg:translate-x-0"
>
    {{-- Garis kontur topografi tipis menyambung tema LoginHeroDarin --}}
    <svg
        class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.07]"
        viewBox="0 0 320 900"
        preserveAspectRatio="xMidYMid slice"
        fill="none"
        aria-hidden="true"
    >
        <ellipse cx="290" cy="110" rx="120" ry="75" transform="rotate(-18 290 110)" stroke="#F59E0B" stroke-width="1"/>
        <ellipse cx="290" cy="110" rx="185" ry="120" transform="rotate(-18 290 110)" stroke="#F59E0B" stroke-width="1"/>
        <ellipse cx="290" cy="110" rx="250" ry="165" transform="rotate(-18 290 110)" stroke="#F59E0B" stroke-width="1"/>
        <ellipse cx="20" cy="820" rx="110" ry="70" transform="rotate(15 20 820)" stroke="#D97706" stroke-width="1"/>
        <ellipse cx="20" cy="820" rx="175" ry="115" transform="rotate(15 20 820)" stroke="#D97706" stroke-width="1"/>
    </svg>

    <div class="relative z-10">
        {{-- BRAND --}}
        <a
            href="{{ $homeRoute }}"
            class="mb-6 flex items-center gap-3 px-1"
        >
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/[0.06] p-1.5 ring-1 ring-amber-400/25 shadow-inner">
                <img src="{{ asset('images/logo-esdm-ikon.png') }}" alt="Logo Kementerian ESDM" class="h-full w-full object-contain">
            </span>

            <div class="leading-tight">
                <span class="block text-lg font-extrabold tracking-[0.16em] text-white">
                    DARIN
                </span>
                <span class="block text-[10px] font-semibold uppercase tracking-widest text-amber-400/80">
                    Kementerian ESDM
                </span>
            </div>
        </a>

        {{-- PROFIL --}}
        <a
            href="{{ route('profil') }}"
            class="group mb-6 flex flex-col items-center rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-center backdrop-blur-sm transition hover:border-amber-400/40 hover:bg-white/[0.07]"
        >
            <span class="mb-2.5 rounded-full border border-amber-400/25 bg-amber-500/10 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-amber-300">
                PROFIL
            </span>

            <div class="mb-2.5 flex h-16 w-16 items-center justify-center overflow-hidden rounded-full border-2 border-[#F59E0B] bg-slate-800 shadow-md shadow-amber-500/10">
                @if ($currentUser && $currentUser->photo)
                    <img
                        src="{{ asset('storage/' . $currentUser->photo) }}"
                        alt="Foto {{ $currentUser->name }}"
                        class="h-full w-full object-cover"
                    >
                @else
                    <span class="text-xl font-bold text-amber-300">
                        {{ strtoupper(substr($currentUser->name ?? 'P', 0, 1)) }}
                    </span>
                @endif
            </div>

            <h3 class="line-clamp-1 text-sm font-bold text-white transition group-hover:text-amber-300">
                {{ $currentUser->name ?? 'Pengguna DARIN' }}
            </h3>

            <span class="mb-2 mt-1 rounded-full bg-[#F59E0B]/15 px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-amber-300">
                {{ strtoupper($role ?: 'PENGGUNA') }}
            </span>

            <span class="max-w-full break-words rounded-lg bg-black/35 px-2.5 py-1 text-[11px] text-slate-400">
                {{ $currentUser->university ?? $currentUser->position ?? 'Pengguna DARIN' }}
            </span>
        </a>

        {{-- MENU MAHASISWA --}}
        @if ($isStudent)
            <p class="mb-2.5 px-3 text-[11px] font-bold uppercase tracking-widest text-slate-500">
                Menu Mahasiswa
            </p>

            <nav class="space-y-1.5">
                <a
                    href="{{ route('dashboard.magang') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('dashboard.magang') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('absen') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('absen', 'absen.store', 'absen.checkout') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                    <span>Mulai Absen</span>
                </a>

                <a
                    href="{{ route('riwayat.absen') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('riwayat.absen', 'riwayat.export-*', 'izin.*', 'rekap.saya*') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Riwayat Absensi &amp; Izin</span>
                </a>

                <a
                    href="{{ route('logbook') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('logbook', 'logbook.*') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                    <span>Logbook Harian</span>
                </a>

                <a
                    href="{{ route('saran') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('saran', 'saran.*') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span>Saran &amp; Masukan</span>
                </a>
            </nav>

        {{-- MENU MENTOR --}}
        @elseif ($isMentor)
            <p class="mb-2.5 px-3 text-[11px] font-bold uppercase tracking-widest text-slate-500">
                Menu Mentor
            </p>

            <nav class="space-y-1.5">
                @php($isLogbookActive = request()->routeIs('mentor.logbook*'))
                @php($isLeaveActive = request()->routeIs('mentor.leave-requests*'))

                <a
                    href="{{ route('mentor.dashboard') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('mentor.dashboard') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('mentor.interns') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('mentor.interns') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Mahasiswa Bimbingan</span>
                </a>

                <a
                    href="{{ route('mentor.logbook') }}"
                    class="{{ $menuItemClass }} {{ $isLogbookActive ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Validasi Logbook</span>
                    @if ($mentorPending['logbook'] > 0)
                        <span class="{{ $isLogbookActive ? $badgeActiveClass : $badgeClass }}" title="Logbook menunggu validasi">
                            {{ $mentorPending['logbook'] }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('mentor.leave-requests') }}"
                    class="{{ $menuItemClass }} {{ $isLeaveActive ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Pengajuan Izin / Sakit</span>
                    @if ($jumlahPengajuan > 0)
                        <span class="{{ $isLeaveActive ? $badgeActiveClass : $badgeClass }}" title="Pengajuan menunggu persetujuan (izin, koreksi absen pulang & Dinas Luar)">
                            {{ $jumlahPengajuan }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('mentor.attendance') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('mentor.attendance') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Data Kehadiran</span>
                </a>

                <a
                    href="{{ route('mentor.assessment') }}"
                    class="{{ $menuItemClass }} {{ request()->routeIs('mentor.assessment') ? $activeClass : $inactiveClass }}"
                >
                    <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span>Penilaian Magang</span>
                </a>
            </nav>

        {{-- MENU ADMIN --}}
        @elseif ($isAdmin)
            {{-- Satu sumber menu admin (sudah memiliki judul grup sendiri) --}}
            @include('partials.admin-menu')

        @else
            <p class="rounded-xl border border-amber-500/25 bg-amber-500/10 p-4 text-sm text-amber-200">
                Role akun belum dikenali. Silakan hubungi administrator.
            </p>
        @endif
    </div>

    {{-- LOGOUT --}}
    <div class="relative z-10 mt-8 border-t border-white/10 pt-4">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button
                type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-xl border border-rose-500/20 bg-rose-500/10 py-2.5 text-sm font-semibold text-rose-400 transition hover:border-rose-500 hover:bg-rose-500 hover:text-white"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>

{{-- MOBILE BOTTOM NAVIGATION BAR (KHUSUS MAHASISWA — MOBILE FIRST) --}}
@if ($isStudent)
    <nav
        aria-label="Navigasi bawah mahasiswa"
        class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-slate-200 bg-white/95 px-2 py-1.5 backdrop-blur-md shadow-[0_-4px_16px_rgba(15,23,42,0.06)] lg:hidden"
    >
        <a
            href="{{ route('dashboard.magang') }}"
            class="flex flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[11px] font-semibold transition {{ request()->routeIs('dashboard.magang') ? 'text-amber-600' : 'text-slate-500 hover:text-slate-900' }}"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
            <span>Beranda</span>
        </a>

        <a
            href="{{ route('absen') }}"
            class="flex flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[11px] font-semibold transition {{ request()->routeIs('absen', 'absen.store', 'absen.checkout') ? 'text-amber-600' : 'text-slate-500 hover:text-slate-900' }}"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
            <span>Absen</span>
        </a>

        <a
            href="{{ route('logbook') }}"
            class="flex flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[11px] font-semibold transition {{ request()->routeIs('logbook', 'logbook.*') ? 'text-amber-600' : 'text-slate-500 hover:text-slate-900' }}"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
            <span>Logbook</span>
        </a>

        <a
            href="{{ route('riwayat.absen') }}"
            class="flex flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[11px] font-semibold transition {{ request()->routeIs('riwayat.absen', 'riwayat.export-*', 'izin.*', 'rekap.saya*') ? 'text-amber-600' : 'text-slate-500 hover:text-slate-900' }}"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>Riwayat</span>
        </a>
    </nav>
@endif

<script>
    (function () {
        // 1. Sidebar Mobile Drawer
        const sidebar = document.getElementById('darin-sidebar');
        const latar = document.querySelector('[data-sidebar-latar]');
        const tombol = document.querySelector('[data-sidebar-buka]');

        function tutupSidebar() {
            if (!sidebar || !latar || !tombol) return;
            sidebar.classList.add('-translate-x-full');
            latar.classList.add('hidden');
            tombol.setAttribute('aria-expanded', 'false');
        }

        if (sidebar && latar && tombol) {
            tombol.addEventListener('click', function () {
                sidebar.classList.remove('-translate-x-full');
                latar.classList.remove('hidden');
                tombol.setAttribute('aria-expanded', 'true');
            });

            latar.addEventListener('click', tutupSidebar);

            sidebar.querySelectorAll('a').forEach(function (tautan) {
                tautan.addEventListener('click', tutupSidebar);
            });
        }

        // 2. Global Helper untuk komponen drawer
        window.DarinDrawer = {
            open: function (id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.remove('hidden');
                el.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
            },
            close: function (id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.add('hidden');
                el.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('overflow-hidden');
            }
        };

        document.addEventListener('click', function (event) {
            const opener = event.target.closest('[data-drawer-open]');
            if (opener) {
                window.DarinDrawer.open(opener.getAttribute('data-drawer-open'));
                return;
            }
            const closer = event.target.closest('[data-drawer-close]');
            if (closer) {
                window.DarinDrawer.close(closer.getAttribute('data-drawer-close'));
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            tutupSidebar();
            document.querySelectorAll('[data-darin-drawer]:not(.hidden)').forEach(function (drawer) {
                window.DarinDrawer.close(drawer.id);
            });
        });
    })();
</script>

{{-- Efek animasi halaman (Motion untuk kartu & hover, GSAP untuk judul), berlaku di semua halaman yang memakai sidebar --}}
@include('partials.efek-ui')