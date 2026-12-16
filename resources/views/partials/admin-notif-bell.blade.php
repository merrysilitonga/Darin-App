{{-- Tombol lonceng & dropdown notifikasi tindakan Admin --}}
@php
    $adminPending = app(\App\Services\AdminPendingService::class)->ringkasan();
    $totalTindakan = $adminPending['total'];
    $adaInfoBerakhir = $adminPending['segera_berakhir'] > 0;
@endphp

<div class="relative" data-admin-notif-wrap data-tanpa-animasi>
    <button
        type="button"
        data-admin-notif-toggle
        aria-expanded="false"
        aria-haspopup="true"
        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition {{ $totalTindakan > 0
            ? 'border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100'
            : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}"
    >
        <svg class="h-4 w-4 shrink-0 {{ $totalTindakan > 0 ? 'text-amber-600' : 'text-gray-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        @if ($totalTindakan > 0)
            <span class="hidden sm:inline">{{ $totalTindakan }} Tindakan</span>
            <span class="rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white">
                {{ $totalTindakan }}
            </span>
        @else
            <span class="hidden sm:inline">Tidak ada tindakan</span>
            @if ($adaInfoBerakhir)
                <span class="h-2 w-2 rounded-full bg-amber-400" title="Ada masa magang segera berakhir"></span>
            @endif
        @endif
    </button>

    {{-- DROPDOWN NOTIFIKASI --}}
    <div
        data-admin-notif-menu
        class="absolute right-0 z-50 mt-2 hidden w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl"
    >
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/80 px-4 py-3">
            <p class="text-xs font-extrabold text-gray-800">Notifikasi Admin</p>
            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $totalTindakan > 0 ? 'bg-amber-100 text-amber-800' : 'bg-gray-200 text-gray-600' }}">
                {{ $totalTindakan }} menunggu
            </span>
        </div>

        <div class="divide-y divide-gray-100 text-xs">
            @if ($adminPending['pendaftar'] > 0 && Route::has('admin.users'))
                <a href="{{ route('admin.users') }}#pendaftar-baru" class="flex items-start justify-between gap-3 px-4 py-3.5 transition hover:bg-amber-50/60">
                    <div>
                        <p class="font-bold text-gray-900">Pendaftar Baru Menunggu</p>
                        <p class="mt-0.5 text-[11px] leading-4 text-gray-500">
                            Tetapkan lokasi, mentor, dan periode agar mahasiswa bisa login.
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-red-500 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $adminPending['pendaftar'] }}
                    </span>
                </a>
            @endif

            @if ($adminPending['saran_baru'] > 0 && Route::has('admin.feedbacks'))
                <a href="{{ route('admin.feedbacks', ['status' => \App\Models\Feedback::STATUS_NEW]) }}" class="flex items-start justify-between gap-3 px-4 py-3.5 transition hover:bg-amber-50/60">
                    <div>
                        <p class="font-bold text-gray-900">Saran &amp; Masukan Baru</p>
                        <p class="mt-0.5 text-[11px] leading-4 text-gray-500">
                            Masukan atau kendala peserta yang belum ditanggapi Admin.
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-red-500 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $adminPending['saran_baru'] }}
                    </span>
                </a>
            @endif

            @if ($adminPending['penempatan_belum_lengkap'] > 0 && Route::has('admin.users'))
                <a href="{{ route('admin.users', ['role' => 'magang']) }}#daftar-pengguna" class="flex items-start justify-between gap-3 px-4 py-3.5 transition hover:bg-amber-50/60">
                    <div>
                        <p class="font-bold text-gray-900">Penempatan Belum Lengkap</p>
                        <p class="mt-0.5 text-[11px] leading-4 text-gray-500">
                            Mahasiswa aktif belum memiliki lokasi kantor, mentor, atau periode magang.
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $adminPending['penempatan_belum_lengkap'] }}
                    </span>
                </a>
            @endif

            @if ($adaInfoBerakhir && Route::has('admin.users'))
                <a href="{{ route('admin.users', ['role' => 'magang']) }}#daftar-pengguna" class="flex items-start justify-between gap-3 bg-blue-50/40 px-4 py-3.5 transition hover:bg-blue-50">
                    <div>
                        <p class="font-bold text-blue-900">Magang Berakhir ≤ 7 Hari</p>
                        <p class="mt-0.5 text-[11px] leading-4 text-blue-700/80">
                            Pengingat sebelum akun peserta otomatis masuk mode baca-saja.
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $adminPending['segera_berakhir'] }}
                    </span>
                </a>
            @endif

            @if ($totalTindakan === 0 && !$adaInfoBerakhir)
                <div class="px-4 py-6 text-center">
                    <p class="font-bold text-gray-700">Semua Beres</p>
                    <p class="mt-1 text-[11px] text-gray-400">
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