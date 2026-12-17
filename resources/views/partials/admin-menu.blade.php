{{--
    Daftar menu Admin — SATU sumber untuk semua halaman admin
    (dipakai layouts.admin-layout dan layouts.sidebar), agar menu selalu sama.
--}}
@php
    $menuKelas = 'group flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-150';
    $menuAktif = 'bg-[#F59E0B] font-bold text-slate-950 shadow-lg shadow-amber-500/20';
    $menuBiasa = 'font-medium text-slate-300 hover:bg-white/[0.06] hover:text-white';

    $badgeKelas = 'ml-auto inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold leading-4 text-white shadow-sm';
    $badgeAktifKelas = 'ml-auto inline-flex min-w-[20px] items-center justify-center rounded-full bg-slate-950 px-1.5 py-0.5 text-[10px] font-bold leading-4 text-amber-400';

    $adminPending = app(\App\Services\AdminPendingService::class)->ringkasan();

    $adminGroups = [
        [
            'judul' => 'Utama & Monitoring',
            'items' => [
                [
                    'route' => 'admin.dashboard',
                    'aktif' => ['admin.dashboard'],
                    'label' => 'Dashboard Utama',
                    'ikon'  => 'grid',
                ],
                [
                    'route' => 'admin.attendance',
                    'aktif' => ['admin.attendance*'],
                    'label' => 'Rekap Absensi & Logbook',
                    'ikon'  => 'clipboard',
                ],
                [
                    'route' => 'admin.logbooks',
                    'aktif' => ['admin.logbooks*'],
                    'label' => 'Monitoring Logbook',
                    'ikon'  => 'book',
                ],
            ],
        ],
        [
            'judul' => 'Pengguna & Organisasi',
            'items' => [
                [
                    'route'       => 'admin.users',
                    'aktif'       => ['admin.users*', 'admin.interns.*'],
                    'label'       => 'Manajemen Pengguna',
                    'ikon'        => 'users',
                    'badge_count' => $adminPending['pendaftar'] ?? 0,
                    'badge_title' => 'Pendaftar baru menunggu persetujuan',
                ],
                [
                    'route' => 'admin.divisions',
                    'aktif' => ['admin.divisions*'],
                    'label' => 'Penempatan & Divisi',
                    'ikon'  => 'layers',
                ],
                [
                    'route'       => 'admin.feedbacks',
                    'aktif'       => ['admin.feedbacks*'],
                    'label'       => 'Saran & Masukan',
                    'ikon'        => 'message',
                    'badge_count' => $adminPending['saran_baru'] ?? 0,
                    'badge_title' => 'Saran & masukan baru belum ditanggapi',
                ],
            ],
        ],
        [
            'judul' => 'Konfigurasi Sistem',
            'items' => [
                [
                    'route' => 'admin.locations',
                    'aktif' => ['admin.locations*'],
                    'label' => 'Lokasi Absensi',
                    'ikon'  => 'pin',
                ],
                [
                    'route' => 'admin.holidays',
                    'aktif' => ['admin.holidays*'],
                    'label' => 'Kalender Hari Libur',
                    'ikon'  => 'calendar',
                ],
                [
                    'route' => 'admin.settings',
                    'aktif' => ['admin.settings*'],
                    'label' => 'Pengaturan Sistem',
                    'ikon'  => 'sliders',
                ],
            ],
        ],
    ];

    $khususAdmin = strtolower((string) auth()->user()?->role) === 'admin';
@endphp

<nav class="space-y-5" aria-label="Menu Administrator">
    @foreach ($adminGroups as $group)
        @php
            $itemsTersedia = array_values(array_filter(
                $group['items'],
                fn (array $item) => Route::has($item['route'])
            ));
        @endphp

        @continue(empty($itemsTersedia))

        <div>
            <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                {{ $group['judul'] }}
            </p>

            <div class="space-y-1">
                @foreach ($itemsTersedia as $menu)
                    @php
                        $sedangAktif = request()->routeIs(...$menu['aktif']);
                        $jumlahBadge = (int) ($menu['badge_count'] ?? 0);
                    @endphp

                    <a
                        href="{{ route($menu['route']) }}"
                        class="{{ $menuKelas }} {{ $sedangAktif ? $menuAktif : $menuBiasa }}"
                    >
                        @switch($menu['ikon'])
                            @case('grid')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                                @break
                            @case('clipboard')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                                @break
                            @case('book')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                                @break
                            @case('users')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                @break
                            @case('layers')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                                @break
                            @case('message')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                @break
                            @case('pin')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                @break
                            @case('calendar')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                @break
                            @case('sliders')
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="2" y1="14" x2="6" y2="14"/><line x1="10" y1="8" x2="14" y2="8"/><line x1="18" y1="16" x2="22" y2="16"/></svg>
                                @break
                        @endswitch

                        <span class="truncate">{{ $menu['label'] }}</span>

                        @if ($jumlahBadge > 0)
                            <span
                                class="{{ $sedangAktif ? $badgeAktifKelas : $badgeKelas }}"
                                title="{{ $menu['badge_title'] ?? '' }}"
                            >
                                {{ $jumlahBadge }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- ZONA BAHAYA: RESET DATA (khusus role admin) --}}
    @if ($khususAdmin && Route::has('admin.reset-data.view'))
        @php($resetAktif = request()->routeIs('admin.reset-data*'))
        <div class="border-t border-white/10 pt-3">
            <a
                href="{{ route('admin.reset-data.view') }}"
                class="{{ $menuKelas }} {{ $resetAktif ? 'bg-rose-500 font-bold text-white shadow-lg shadow-rose-500/25' : 'font-medium text-rose-300 hover:bg-rose-500/10 hover:text-rose-200' }}"
            >
                <svg class="h-[18px] w-[18px] shrink-0 opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>Reset Data</span>
            </a>
        </div>
    @endif
</nav>