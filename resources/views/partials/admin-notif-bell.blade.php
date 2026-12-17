{{-- Tombol lonceng & dropdown notifikasi tindakan Admin --}}
@php
    $adminPending = app(\App\Services\AdminPendingService::class)->ringkasan();
    $totalTindakan = (int) ($adminPending['total'] ?? 0);
    $adaInfoBerakhir = (int) ($adminPending['segera_berakhir'] ?? 0) > 0;
@endphp

<div class="relative" data-admin-notif-wrap data-tanpa-animasi>
    <button
        type="button"
        data-admin-notif-toggle
        aria-expanded="false"
        aria-haspopup="true"
        class="inline-flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-xs font-bold shadow-2xs transition {{ $totalTindakan > 0
            ? 'border-amber-300 bg-amber-50 text-amber-950 hover:bg-amber-100'
            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50' }}"
    >
        <span class="relative flex h-4 w-4 shrink-0 items-center justify-center" aria-hidden="true">
            <svg class="h-4 w-4 {{ $totalTindakan > 0 ? 'text-amber-600' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
            </svg>
            @if ($totalTindakan > 0)
                <span class="absolute -right-0.5 -top-0.5 flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-rose-500"></span>
                </span>
            @elseif ($adaInfoBerakhir)
                <span class="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-[#F59E0B]" title="Ada masa magang segera berakhir"></span>
            @endif
        </span>

        @if ($totalTindakan > 0)
            <span class="hidden tabular-nums sm:inline">{{ $totalTindakan }} Tindakan</span>
            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white tabular-nums shadow-xs">
                {{ $totalTindakan }}
            </span>
        @else
            <span class="hidden sm:inline">Tidak ada tindakan</span>
        @endif
    </button>

    {{-- DROPDOWN NOTIFIKASI --}}
    <div
        data-admin-notif-menu
        class="absolute right-0 z-50 mt-2 hidden w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl"
    >
        {{-- Header Dropdown (Basalt–Emas) --}}
        <div class="flex items-center justify-between border-b border-white/10 bg-[#0B0F17] px-4 py-3 text-white">
            <p class="text-xs font-extrabold tracking-wide text-white">Notifikasi Admin</p>
            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold tabular-nums {{ $totalTindakan > 0
                ? 'bg-[#F59E0B]/20 text-amber-300 ring-1 ring-inset ring-amber-400/30'
                : 'bg-white/10 text-slate-300' }}">
                {{ $totalTindakan }} menunggu
            </span>
        </div>

        <div class="divide-y divide-slate-100 text-xs">
            @if ($adminPending['pendaftar'] > 0 && Route::has('admin.users'))
                <a href="{{ route('admin.users') }}#pendaftar-baru" class="group flex items-start justify-between gap-3 px-4 py-3.5 transition hover:bg-amber-50/70">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                        </span>
                        <div>
                            <p class="font-bold text-slate-900 group-hover:text-amber-900">Pendaftar Baru Menunggu</p>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">
                                Tetapkan lokasi, mentor, dan periode agar mahasiswa bisa login.
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">
                        {{ $adminPending['pendaftar'] }}
                    </span>
                </a>
            @endif

            @if ($adminPending['saran_baru'] > 0 && Route::has('admin.feedbacks'))
                <a href="{{ route('admin.feedbacks', ['status' => \App\Models\Feedback::STATUS_NEW]) }}" class="group flex items-start justify-between gap-3 px-4 py-3.5 transition hover:bg-amber-50/70">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </span>
                        <div>
                            <p class="font-bold text-slate-900 group-hover:text-amber-900">Saran &amp; Masukan Baru</p>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">
                                Masukan atau kendala peserta yang belum ditanggapi Admin.
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">
                        {{ $adminPending['saran_baru'] }}
                    </span>
                </a>
            @endif

            @if ($adminPending['penempatan_belum_lengkap'] > 0 && Route::has('admin.users'))
                <a href="{{ route('admin.users', ['role' => 'magang']) }}#daftar-pengguna" class="group flex items-start justify-between gap-3 px-4 py-3.5 transition hover:bg-amber-50/70">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200/80">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div>
                            <p class="font-bold text-slate-900 group-hover:text-amber-900">Penempatan Belum Lengkap</p>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">
                                Mahasiswa aktif belum memiliki lokasi kantor, mentor, atau periode magang.
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-[#F59E0B] px-2 py-0.5 text-[10px] font-bold text-slate-950 tabular-nums">
                        {{ $adminPending['penempatan_belum_lengkap'] }}
                    </span>
                </a>
            @endif

            @if ($adaInfoBerakhir && Route::has('admin.users'))
                <a href="{{ route('admin.users', ['role' => 'magang']) }}#daftar-pengguna" class="group flex items-start justify-between gap-3 bg-sky-50/45 px-4 py-3.5 transition hover:bg-sky-50">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <div>
                            <p class="font-bold text-sky-950">Magang Berakhir &le; 7 Hari</p>
                            <p class="mt-0.5 text-[11px] leading-4 text-sky-800/80">
                                Pengingat sebelum akun peserta otomatis masuk mode baca-saja.
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-sky-600 px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">
                        {{ $adminPending['segera_berakhir'] }}
                    </span>
                </a>
            @endif

            @if ($totalTindakan === 0 && !$adaInfoBerakhir)
                <div class="flex flex-col items-center px-4 py-7 text-center">
                    <span class="mb-2.5 flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                    <p class="font-bold text-slate-800">Semua Beres</p>
                    <p class="mt-1 text-[11px] leading-4 text-slate-400">
                        Tidak ada pendaftar baru, saran masuk, atau penempatan yang menunggu.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

@once
    <script>
        (function () {
            if (window.__darinAdminNotifBound) return;
            window.__darinAdminNotifBound = true;

            const tutupSemua = function () {
                document.querySelectorAll('[data-admin-notif-wrap]').forEach(function (wrap) {
                    const menu = wrap.querySelector('[data-admin-notif-menu]');
                    const btn = wrap.querySelector('[data-admin-notif-toggle]');
                    if (menu) menu.classList.add('hidden');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                });
            };

            document.addEventListener('click', function (e) {
                const toggle = e.target.closest('[data-admin-notif-toggle]');
                if (toggle) {
                    e.stopPropagation();
                    const wrap = toggle.closest('[data-admin-notif-wrap]');
                    const menu = wrap ? wrap.querySelector('[data-admin-notif-menu]') : null;
                    if (!menu) return;

                    const sedangBuka = !menu.classList.contains('hidden');
                    tutupSemua();

                    if (!sedangBuka) {
                        menu.classList.remove('hidden');
                        toggle.setAttribute('aria-expanded', 'true');
                    }
                    return;
                }

                if (!e.target.closest('[data-admin-notif-menu]')) {
                    tutupSemua();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    tutupSemua();
                }
            });
        })();
    </script>
@endonce