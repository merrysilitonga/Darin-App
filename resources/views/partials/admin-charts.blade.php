{{--
    Grafik dashboard admin.
    Variabel: $adminCharts (array dari App\Services\AdminChartService, diisi View Composer).
--}}
@php
    $grafik = get_defined_vars()['adminCharts'] ?? null;

    $bgWarna = [
        'hadir'     => 'bg-emerald-500',
        'terlambat' => 'bg-[#F59E0B]',
        'izin'      => 'bg-sky-500',
        'alfa'      => 'bg-rose-500',
        'belum'     => 'bg-slate-300',
    ];

    $label = [
        'hadir'     => 'Tepat waktu',
        'terlambat' => 'Terlambat',
        'izin'      => 'Izin/Sakit',
        'alfa'      => 'Alfa',
        'belum'     => 'Belum absen',
    ];

    $aksenRingkasan = [
        'hadir'     => ['bar' => 'bg-emerald-500', 'teks' => 'text-emerald-600'],
        'terlambat' => ['bar' => 'bg-[#F59E0B]',   'teks' => 'text-amber-600'],
        'izin'      => ['bar' => 'bg-sky-500',     'teks' => 'text-sky-600'],
        'belum'     => ['bar' => 'bg-slate-300',   'teks' => 'text-slate-600'],
    ];

    $hariIni = null;
    $trendMax = 1;
    $tanggalAwalTren = null;
    $trendItems = [];
    $divisionItems = [];

    if (is_array($grafik)) {
        $hariIni = $grafik['today'] ?? null;
        $trendMax = max(1, (int) ($grafik['trendMax'] ?? 1));
        $tanggalAwalTren = $grafik['trend'][0]['date'] ?? null;

        foreach ($grafik['trend'] ?? [] as $hari) {
            $judul = $hari['date']->locale('id')->translatedFormat('D, d M Y');

            if ($hari['off']) {
                $judul .= ' — ' . $hari['off'];
            } else {
                $judul .= " — Aktif {$hari['active']}: tepat waktu {$hari['hadir']}, terlambat {$hari['terlambat']}, izin/sakit {$hari['izin']}, "
                    . ($hari['is_today'] ? "belum absen {$hari['belum']}" : "alfa {$hari['alfa']}")
                    . ($hari['rate'] !== null ? " ({$hari['rate']}% hadir)" : '');
            }

            $segmen = [];
            if (!$hari['off']) {
                foreach (['hadir', 'terlambat', 'izin', 'alfa', 'belum'] as $kunci) {
                    if (($hari[$kunci] ?? 0) > 0) {
                        $tinggi = round($hari[$kunci] / $trendMax * 100, 2);
                        $segmen[] = [
                            'bg'    => $bgWarna[$kunci],
                            'style' => "height: {$tinggi}%",
                        ];
                    }
                }
            }

            $hari['judul'] = $judul;
            $hari['segmen'] = $segmen;
            $trendItems[] = $hari;
        }

        foreach ($grafik['divisions'] ?? [] as $divisi) {
            $rate = (float) ($divisi['rate'] ?? 0);
            $lebar = min(100, max(0, $rate));

            if ($rate >= 90) {
                $divisi['bgBatang'] = 'bg-emerald-500';
                $divisi['badgeRate'] = 'bg-emerald-50 text-emerald-700 ring-emerald-200';
            } elseif ($rate >= 75) {
                $divisi['bgBatang'] = 'bg-[#F59E0B]';
                $divisi['badgeRate'] = 'bg-amber-50 text-amber-800 ring-amber-200';
            } else {
                $divisi['bgBatang'] = 'bg-rose-500';
                $divisi['badgeRate'] = 'bg-rose-50 text-rose-700 ring-rose-200';
            }

            $divisi['styleBatang'] = "width: {$lebar}%";
            $divisionItems[] = $divisi;
        }
    }
@endphp

@if (is_array($grafik) && is_array($hariIni))
<section id="grafik-kehadiran" class="space-y-5">

    {{-- HEADER BAGIAN GRAFIK --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-base font-extrabold tracking-tight text-slate-900">
                Pemantauan Kehadiran Real-Time
            </h3>
            <p class="mt-0.5 text-xs text-slate-500">
                Ringkasan status hari ini, tren kehadiran harian, dan performa lintas divisi.
            </p>
        </div>

        @if ($hariIni['off'])
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                Hari ini bukan hari kerja ({{ $hariIni['off'] }}).
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                Hari Kerja Aktif
            </span>
        @endif
    </div>

    {{-- RINGKASAN HARI INI --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <div class="darin-card relative overflow-hidden p-4">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#0B0F17]"></div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                Peserta aktif hari ini
            </p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900 tabular-nums">
                {{ $hariIni['off'] ? '-' : $hariIni['active'] }}
            </p>
        </div>

        @foreach (['hadir', 'terlambat', 'izin', 'belum'] as $kunci)
            <div class="darin-card relative overflow-hidden p-4">
                <div class="absolute inset-y-0 left-0 w-1 {{ $aksenRingkasan[$kunci]['bar'] }}"></div>
                <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="inline-block h-2 w-2 shrink-0 rounded-full {{ $bgWarna[$kunci] }}"></span>
                    <span class="truncate">{{ $label[$kunci] }}</span>
                </p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums {{ $hariIni['off'] ? 'text-slate-400' : $aksenRingkasan[$kunci]['teks'] }}">
                    {{ $hariIni['off'] ? '-' : $hariIni[$kunci] }}
                </p>
            </div>
        @endforeach
    </div>

    {{-- DUA KARTU GRAFIK UTAMA --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

        {{-- TREN KEHADIRAN --}}
        <div class="darin-card flex min-w-0 flex-col overflow-hidden">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 sm:text-base">
                        Tren Kehadiran {{ $grafik['days'] }} Hari Terakhir
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Jumlah peserta per status setiap hari kerja. Arahkan kursor ke batang untuk detail.
                    </p>
                </div>

                <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600 tabular-nums">
                    {{ $grafik['days'] }} Hari
                </span>
            </div>

            <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                {{-- Area Batang Bertumpuk + Garis Panduan Tipis --}}
                <div class="relative">
                    <div class="pointer-events-none absolute inset-0 flex flex-col justify-between pb-0.5" aria-hidden="true">
                        <div class="border-t border-dashed border-slate-200/70"></div>
                        <div class="border-t border-dashed border-slate-200/70"></div>
                        <div class="border-t border-dashed border-slate-200/70"></div>
                        <div></div>
                    </div>

                    <div class="relative z-10 flex h-[190px] items-end gap-1 border-b border-slate-200 pb-0.5">
                        @foreach ($trendItems as $hari)
                            <div
                                title="{{ $hari['judul'] }}"
                                class="group flex h-full min-w-[4px] flex-1 flex-col-reverse overflow-hidden rounded-t-xs transition hover:opacity-85 {{ $hari['is_today'] ? 'ring-2 ring-[#F59E0B] ring-offset-1' : '' }}"
                            >
                                @if ($hari['off'])
                                    <div class="h-1.5 w-full rounded-t-xs bg-slate-200/80"></div>
                                @else
                                    @foreach ($hari['segmen'] as $seg)
                                        <div class="w-full {{ $seg['bg'] }}" @style([$seg['style']])></div>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Sumbu X & Legenda --}}
                <div>
                    <div class="mt-2 flex items-center justify-between text-[11px] font-medium text-slate-400 tabular-nums">
                        <span>{{ $tanggalAwalTren ? $tanggalAwalTren->locale('id')->translatedFormat('d M') : '' }}</span>
                        <span class="font-bold text-amber-700">Hari ini</span>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-3.5 text-xs font-medium text-slate-600">
                        @foreach (['hadir', 'terlambat', 'izin', 'alfa', 'belum'] as $kunci)
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-xs {{ $bgWarna[$kunci] }}"></span>
                                <span>{{ $label[$kunci] }}</span>
                            </span>
                        @endforeach
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-slate-200"></span>
                            <span>Libur/akhir pekan</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- KEHADIRAN PER DIVISI --}}
        <div class="darin-card flex min-w-0 flex-col overflow-hidden">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 sm:text-base">
                        Kehadiran per Divisi — {{ $grafik['monthLabel'] }}
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Persentase hari kerja peserta yang diisi absen masuk (bulan berjalan).
                    </p>
                </div>

                <span class="shrink-0 rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800 ring-1 ring-inset ring-amber-200">
                    {{ $grafik['monthLabel'] }}
                </span>
            </div>

            <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                <div class="space-y-4">
                    @forelse ($divisionItems as $divisi)
                        <div
                            title="{{ $divisi['present'] }} dari {{ $divisi['workdays'] }} hari kerja, {{ $divisi['interns'] }} peserta"
                            class="rounded-xl border border-slate-100 bg-slate-50/60 p-3 transition hover:border-slate-200 hover:bg-slate-50"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <span class="truncate text-sm font-bold text-slate-800">
                                    {{ $divisi['name'] }}
                                </span>
                                <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-extrabold tabular-nums ring-1 ring-inset {{ $divisi['badgeRate'] }}">
                                    {{ $divisi['rate'] }}%
                                </span>
                            </div>

                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                                <div
                                    class="h-full rounded-full transition-all duration-300 {{ $divisi['bgBatang'] }}"
                                    @style([$divisi['styleBatang']])
                                ></div>
                            </div>

                            <p class="mt-1.5 text-[11px] font-medium text-slate-400 tabular-nums">
                                {{ $divisi['interns'] }} peserta · {{ $divisi['present'] }}/{{ $divisi['workdays'] }} hari
                            </p>
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center py-10 text-center">
                            <div class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-500">Belum ada data kehadiran bulan ini.</p>
                        </div>
                    @endforelse
                </div>

                <p class="mt-4 border-t border-slate-100 pt-3 text-[11px] font-medium text-slate-400">
                    Hijau ≥ 90% · Kuning ≥ 75% · Merah &lt; 75%
                </p>
            </div>
        </div>

    </div>
</section>
@endif