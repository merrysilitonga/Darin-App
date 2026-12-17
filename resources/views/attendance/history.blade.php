<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Riwayat Absensi &amp; Izin - DARIN</title>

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
    </style>
</head>

<body class="min-h-screen bg-[#F8FAFC] text-sm text-slate-700 antialiased">

<div class="flex min-h-screen">

    @include('layouts.sidebar')

    @php
        $penggunaAktif = Auth::user();
        $bulanDipilih = isset($periode) ? $periode->format('Y-m') : now('Asia/Jakarta')->format('Y-m');
        $bulanSekarang = now('Asia/Jakarta')->format('Y-m');
        $periodeLabel = isset($periode)
            ? $periode->translatedFormat('F Y')
            : now('Asia/Jakarta')->translatedFormat('F Y');

        $statusFilter = $statusFilter ?? '';
        $opsiStatus = [
            ''           => 'Semua Status',
            'hadir'      => 'Hadir (Tepat Waktu)',
            'terlambat'  => 'Terlambat',
            'dinas_luar' => 'Dinas Luar',
            'izin'       => 'Izin',
            'sakit'      => 'Sakit',
            'alfa'       => 'Alfa',
            'libur'      => 'Hari Libur',
        ];

        $ringkasan = array_merge([
            'hadir'     => 0,
            'terlambat' => 0,
            'izin'      => 0,
            'sakit'     => 0,
            'alfa'      => 0,
            'menunggu'  => 0,
        ], $ringkasan ?? []);

        $riwayat = $riwayat ?? [];
        $leaveRequests = $leaveRequests ?? collect();
        $isPaginated = $riwayat instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

        $kartuRingkasan = [
            'hadir'     => ['Tepat Waktu', 'text-emerald-600', 'bg-emerald-500', 'hadir'],
            'terlambat' => ['Terlambat', 'text-amber-600', 'bg-[#F59E0B]', 'terlambat'],
            'izin'      => ['Izin (disetujui)', 'text-sky-600', 'bg-sky-500', 'izin'],
            'sakit'     => ['Sakit (disetujui)', 'text-violet-600', 'bg-violet-500', 'sakit'],
            'alfa'      => ['Alfa', 'text-rose-600', 'bg-rose-500', 'alfa'],
            'menunggu'  => ['Izin Menunggu', 'text-slate-700', 'bg-slate-400', null],
        ];

        $namaPengguna = $penggunaAktif->name ?? 'Pengguna';
        $inisialPengguna = collect(preg_split('/\s+/', trim($namaPengguna)) ?: [])
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('') ?: 'P';
    @endphp

    <div class="flex min-w-0 flex-1 flex-col">
        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 md:px-8 md:py-8 lg:px-10">

            {{-- HEADER --}}
            <header class="mb-6 border-b border-slate-200/80 pb-6">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                            Portal Mahasiswa · Kementerian ESDM
                        </div>

                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl">
                            Riwayat Absensi &amp; Izin
                        </h1>

                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                            Catatan masuk, pulang, metode kerja, lokasi, serta status pengajuan izin/sakit.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a
                            href="{{ route('rekap.saya') }}"
                            title="Rekap kehadiran seluruh periode magang (untuk laporan akhir)"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#F59E0B] px-4 py-2.5 text-xs font-bold text-slate-950 shadow-lg shadow-amber-500/20 transition hover:bg-amber-400"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <span>Laporan Akhir Magang</span>
                        </a>

                        <a
                            href="{{ route('riwayat.export-pdf', ['bulan' => $bulanDipilih]) }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-slate-300 hover:bg-slate-50"
                        >
                            <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span>Unduh PDF</span>
                        </a>
                    </div>
                </div>
            </header>

            {{-- PESAN NOTIFIKASI --}}
            @if(session('success'))
                <div role="status" class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-2xs">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div role="alert" class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-2xs">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-800 shadow-2xs">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div>
                        <p class="mb-1 font-bold">Koreksi belum terkirim:</p>
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- INFORMASI USER & PERIODE --}}
            <section class="darin-card mb-6 p-5">
                <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#0B0F17] text-sm font-extrabold text-[#F59E0B] ring-2 ring-amber-400/30 shadow-sm">
                            {{ $inisialPengguna }}
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Peserta Magang
                            </span>
                            <h2 class="truncate text-base font-extrabold text-slate-900 sm:text-lg">
                                {{ $namaPengguna }}
                            </h2>
                            <p class="truncate text-xs text-slate-500">
                                {{ $penggunaAktif->email ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/80 px-4 py-2.5 md:block md:text-right">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            Periode Laporan
                        </span>
                        <span class="text-sm font-extrabold text-slate-900">
                            {{ $periodeLabel }}
                        </span>
                    </div>
                </div>
            </section>

            {{-- FILTER BULAN & STATUS (query URL ?bulan=...&status=...) --}}
            <section class="darin-card mb-6 p-5">
                <form
                    id="form-filter-bulan"
                    action="{{ route('riwayat.absen') }}"
                    method="GET"
                    class="flex flex-col gap-4 md:flex-row md:items-end"
                >
                    <div class="w-full md:w-60">
                        <label for="bulan" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Tampilkan Bulan
                        </label>

                        <input
                            type="month"
                            name="bulan"
                            id="bulan"
                            value="{{ $bulanDipilih }}"
                            @if (!empty($bulanPertama)) min="{{ $bulanPertama->format('Y-m') }}" @endif
                            @if (!empty($bulanTerakhir)) max="{{ $bulanTerakhir->format('Y-m') }}" @endif
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                        >
                    </div>

                    <div class="w-full md:w-64">
                        <label for="status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Filter Status Harian
                        </label>

                        <select
                            name="status"
                            id="status"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                        >
                            @foreach ($opsiStatus as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 md:ml-auto">
                        {{-- Cadangan jika JavaScript mati --}}
                        <noscript>
                            <button type="submit" class="rounded-xl bg-[#F59E0B] px-5 py-2.5 text-sm font-bold text-slate-950">
                                Tampilkan
                            </button>
                        </noscript>

                        @if ($statusFilter !== '')
                            <a
                                href="{{ route('riwayat.absen', ['bulan' => $bulanDipilih]) }}"
                                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-center text-xs font-bold text-amber-900 transition hover:bg-amber-100 sm:text-sm"
                            >
                                Reset Status
                            </a>
                        @endif

                        @if ($bulanDipilih !== $bulanSekarang)
                            <a
                                href="{{ route('riwayat.absen') }}"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-xs font-bold text-slate-600 transition hover:bg-slate-50 sm:text-sm"
                            >
                                Kembali ke Bulan Ini
                            </a>
                        @endif
                    </div>
                </form>

                @if (!empty($bulanPertama) && !empty($bulanTerakhir))
                    <p class="mt-3 text-xs text-slate-400">
                        Periode magang: {{ $bulanPertama->translatedFormat('F Y') }} – {{ $bulanTerakhir->translatedFormat('F Y') }}.
                        Tabel, ringkasan, dan unduhan mengikuti bulan yang dipilih.
                    </p>
                @endif
            </section>

            <script>
                // Halaman langsung memuat filter bulan/status saat dipilih (kembali ke halaman 1 otomatis).
                (function () {
                    const form = document.getElementById('form-filter-bulan');
                    const inputBulan = document.getElementById('bulan');
                    const selectStatus = document.getElementById('status');

                    if (inputBulan) {
                        inputBulan.addEventListener('change', function () {
                            if (/^\d{4}-\d{2}$/.test(inputBulan.value) && inputBulan.checkValidity()) {
                                form.submit();
                            }
                        });
                    }

                    if (selectStatus) {
                        selectStatus.addEventListener('change', function () {
                            form.submit();
                        });
                    }
                })();
            </script>

            {{-- RINGKASAN BULAN INI (INTERAKTIF KLIK FILTER) --}}
            <section class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                @foreach ($kartuRingkasan as $kunci => $kartu)
                    @php
                        $targetStatus = $kartu[3];
                        $sedangAktif = $targetStatus !== null && $statusFilter === $targetStatus;
                    @endphp

                    @if ($targetStatus !== null)
                        <a
                            href="{{ $sedangAktif
                                ? route('riwayat.absen', ['bulan' => $bulanDipilih])
                                : route('riwayat.absen', ['bulan' => $bulanDipilih, 'status' => $targetStatus]) }}"
                            title="{{ $sedangAktif ? 'Klik untuk tampilkan semua status' : 'Filter daftar harian: ' . $kartu[0] }}"
                            class="darin-card relative block overflow-hidden p-4 transition hover:-translate-y-0.5 hover:shadow-md {{ $sedangAktif ? 'border-[#F59E0B] ring-2 ring-[#F59E0B]/30' : 'hover:border-amber-300' }}"
                        >
                            <div class="absolute inset-y-0 left-0 w-1 {{ $kartu[2] }}"></div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $kartu[0] }}</p>
                            <p class="mt-1.5 text-2xl font-extrabold tabular-nums {{ $kartu[1] }}">{{ $ringkasan[$kunci] }}</p>
                        </a>
                    @else
                        <a
                            href="#riwayat-izin"
                            class="darin-card relative block overflow-hidden p-4 transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md"
                        >
                            <div class="absolute inset-y-0 left-0 w-1 {{ $kartu[2] }}"></div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $kartu[0] }}</p>
                            <p class="mt-1.5 text-2xl font-extrabold tabular-nums {{ $kartu[1] }}">{{ $ringkasan[$kunci] }}</p>
                        </a>
                    @endif
                @endforeach
            </section>

            {{-- TABEL RIWAYAT HARIAN --}}
            <section class="darin-card overflow-hidden">
                <div class="flex flex-col justify-between gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900 sm:text-base">
                            Daftar Riwayat Harian
                        </h3>

                        @if ($statusFilter !== '' && isset($opsiStatus[$statusFilter]))
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 ring-1 ring-inset ring-amber-200">
                                Filter: {{ $opsiStatus[$statusFilter] }}
                            </span>
                        @endif
                    </div>

                    <span class="text-xs text-slate-500 tabular-nums">
                        @if ($isPaginated)
                            Menampilkan {{ $riwayat->firstItem() ?? 0 }}–{{ $riwayat->lastItem() ?? 0 }} dari {{ $riwayat->total() }} hari ·
                        @endif
                        {{ ($attendances ?? collect())->count() }} absensi · {{ $ringkasan['izin'] + $ringkasan['sakit'] }} hari izin/sakit · {{ $ringkasan['alfa'] }} alfa
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3.5">Tanggal</th>
                                <th class="px-5 py-3.5">Jam Masuk</th>
                                <th class="px-5 py-3.5">Jam Pulang</th>
                                <th class="px-5 py-3.5">Metode Kerja</th>
                                <th class="px-5 py-3.5">Durasi</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">GPS</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white text-sm">
                            @forelse($riwayat as $baris)
                                @if (in_array($baris['jenis'], ['alfa', 'libur'], true))
                                    {{-- BARIS ALFA / LIBUR --}}
                                    <tr class="{{ $baris['jenis'] === 'alfa' ? 'bg-rose-50/40' : 'bg-slate-50/70' }}">
                                        <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-800 tabular-nums">
                                            {{ \Carbon\Carbon::parse($baris['tanggal'])->translatedFormat('D, d M Y') }}
                                        </td>
                                        <td colspan="4" class="px-5 py-4 text-xs text-slate-500">
                                            {{ $baris['keterangan'] ?? '' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $baris['jenis'] === 'alfa' ? 'bg-rose-50 text-rose-700 ring-rose-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                                {{ $baris['jenis'] === 'alfa' ? 'Alfa' : 'Libur' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-4 text-xs text-slate-400">-</td>
                                    </tr>
                                    @continue
                                @endif

                                @if ($baris['jenis'] === 'izin')
                                    @php
                                        $izin = $baris['leave'];
                                        $warnaIzin = match ($izin->status) {
                                            'Disetujui' => $izin->request_type === 'Sakit'
                                                ? 'bg-violet-50 text-violet-700 ring-violet-200'
                                                : 'bg-sky-50 text-sky-700 ring-sky-200',
                                            'Ditolak' => 'bg-rose-50 text-rose-700 ring-rose-200',
                                            default   => 'bg-amber-50 text-amber-800 ring-amber-200',
                                        };
                                    @endphp

                                    {{-- BARIS IZIN / SAKIT --}}
                                    <tr class="bg-sky-50/25 transition hover:bg-sky-50/55">
                                        <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-800 tabular-nums">
                                            {{ \Carbon\Carbon::parse($baris['tanggal'])->translatedFormat('D, d M Y') }}
                                        </td>
                                        <td colspan="4" class="px-5 py-4 text-slate-600">
                                            <span class="font-bold text-slate-800">{{ $izin->request_type }}</span>
                                            <span class="mx-1 text-slate-300">·</span>
                                            <span class="text-xs">{{ \Illuminate\Support\Str::limit($izin->reason, 70) }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $warnaIzin }}">
                                                {{ $izin->request_type }} · {{ $izin->status }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <a href="#izin-{{ $izin->id }}" class="text-xs font-bold text-sky-600 hover:text-sky-800 hover:underline">
                                                Lihat detail
                                            </a>
                                        </td>
                                    </tr>
                                    @continue
                                @endif

                                @php $attendance = $baris['attendance']; @endphp

                                <tr class="transition hover:bg-slate-50/80">

                                    {{-- TANGGAL --}}
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-bold text-slate-800 tabular-nums">
                                        {{ \Carbon\Carbon::parse($attendance->date)->translatedFormat('D, d M Y') }}
                                    </td>

                                    {{-- JAM MASUK --}}
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-bold text-emerald-700 tabular-nums">
                                        {{ $attendance->clock_in
                                            ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') . ' WIB'
                                            : '-' }}
                                    </td>

                                    {{-- JAM PULANG (+ koreksi jika lupa absen pulang) --}}
                                    @php
                                        $koreksi = $attendance->koreksiPulang;
                                        $tanggalLewat = substr((string) $attendance->getRawOriginal('date'), 0, 10) < now('Asia/Jakarta')->toDateString();
                                        $bolehKoreksi = !$attendance->clock_out && $attendance->clock_in && $tanggalLewat
                                            && !$user->isInternshipEnded()
                                            && (!$koreksi || $koreksi->status === 'Ditolak');
                                    @endphp
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-bold text-sky-700 tabular-nums">
                                        @if($attendance->clock_out)
                                            {{ \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') }} WIB
                                            @if($koreksi?->status === 'Disetujui')
                                                <span class="mt-0.5 block font-sans text-[11px] font-medium text-slate-400">(koreksi disetujui)</span>
                                            @endif
                                        @else
                                            <span class="font-semibold text-slate-500">{{ $attendance->keteranganPulangKosong() }}</span>

                                            @if($koreksi?->status === 'Menunggu')
                                                <span class="mt-1 block text-[11px] font-semibold text-amber-600">
                                                    Koreksi {{ $koreksi->jamPulang() }} menunggu Mentor
                                                </span>
                                            @elseif($koreksi?->status === 'Ditolak')
                                                <span class="mt-1 block max-w-[14rem] whitespace-normal text-[11px] font-semibold text-rose-600">
                                                    Koreksi ditolak: {{ $koreksi->review_notes }}
                                                </span>
                                            @endif

                                            @if($bolehKoreksi)
                                                <details class="mt-1.5" data-tanpa-animasi>
                                                    <summary class="cursor-pointer list-none text-[11px] font-bold text-sky-600 hover:text-sky-800 hover:underline">
                                                        {{ $koreksi ? 'Ajukan ulang koreksi' : 'Ajukan koreksi jam pulang' }}
                                                    </summary>

                                                    <form
                                                        method="POST"
                                                        action="{{ route('riwayat.koreksi-pulang', $attendance->id) }}"
                                                        class="mt-2 w-64 space-y-2.5 whitespace-normal rounded-2xl border border-slate-200 bg-white p-3.5 text-xs font-normal text-slate-700 shadow-lg"
                                                    >
                                                        @csrf

                                                        <label class="block">
                                                            <span class="mb-1 block text-[11px] font-bold text-slate-600">Jam pulang sebenarnya</span>
                                                            <input
                                                                type="time"
                                                                name="clock_out"
                                                                required
                                                                min="{{ substr((string) $attendance->clock_in, 0, 5) }}"
                                                                class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                                            >
                                                        </label>

                                                        <label class="block">
                                                            <span class="mb-1 block text-[11px] font-bold text-slate-600">Alasan</span>
                                                            <textarea
                                                                name="reason"
                                                                rows="2"
                                                                required
                                                                maxlength="1000"
                                                                placeholder="Contoh: lupa absen pulang karena rapat sampai sore"
                                                                class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                                            ></textarea>
                                                        </label>

                                                        <button
                                                            type="submit"
                                                            class="w-full rounded-xl bg-[#0B0F17] py-2 text-xs font-bold text-white transition hover:bg-slate-800"
                                                        >
                                                            Kirim ke Mentor
                                                        </button>
                                                    </form>
                                                </details>
                                            @endif
                                        @endif
                                    </td>

                                    {{-- METODE KERJA --}}
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        @if($attendance->work_location === 'WFA')
                                            <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-200">
                                                WFA
                                            </span>
                                        @elseif($attendance->work_location === 'WFO')
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                                                WFO
                                            </span>
                                        @elseif($attendance->work_location === 'Dinas Luar')
                                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                                Dinas Luar
                                            </span>
                                            @if($attendance->tujuanDinas())
                                                <span class="mt-1 block max-w-[14rem] whitespace-normal text-[11px] text-slate-500">
                                                    {{ $attendance->tujuanDinas() }}
                                                </span>
                                            @endif
                                            <div class="mt-1">
                                                @include('partials.status-dinas', ['absen' => $attendance])
                                            </div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    {{-- DURASI BEKERJA --}}
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-semibold text-slate-700 tabular-nums">
                                        @if($attendance->clock_in && $attendance->clock_out)
                                            @php
                                                $tanggalAbsensi = \Carbon\Carbon::parse($attendance->date)->format('Y-m-d');

                                                $masuk = \Carbon\Carbon::parse(
                                                    $tanggalAbsensi . ' ' . $attendance->clock_in,
                                                    'Asia/Jakarta'
                                                );

                                                $pulang = \Carbon\Carbon::parse(
                                                    $tanggalAbsensi . ' ' . $attendance->clock_out,
                                                    'Asia/Jakarta'
                                                );

                                                $totalMenit = max(0, $masuk->diffInMinutes($pulang, false));
                                                $jam = intdiv($totalMenit, 60);
                                                $menit = $totalMenit % 60;
                                            @endphp

                                            {{ $jam }} jam {{ $menit }} menit
                                        @else
                                            -
                                        @endif
                                    </td>

                                    {{-- STATUS KEHADIRAN --}}
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        @if($attendance->status === 'Hadir')
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                                Hadir
                                            </span>
                                        @elseif($attendance->status === 'Terlambat')
                                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                                                Terlambat
                                            </span>
                                        @elseif(in_array($attendance->status, ['Tidak Sah', 'Ditolak', 'Alfa'], true))
                                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200">
                                                {{ $attendance->status }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">
                                                {{ $attendance->status ?? 'Belum ada status' }}
                                            </span>
                                        @endif
                                    </td>

                                    {{-- STATUS GPS BERDASARKAN DATA --}}
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        @if($attendance->latitude !== null && $attendance->longitude !== null)
                                            <a
                                                href="https://www.google.com/maps?q={{ $attendance->latitude }},{{ $attendance->longitude }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200 transition hover:bg-emerald-100"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                                <span>Lihat lokasi</span>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500 ring-1 ring-inset ring-slate-200">
                                                GPS tidak tersedia
                                            </span>
                                        @endif
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-14 text-center">
                                        <div class="mx-auto flex max-w-sm flex-col items-center">
                                            <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            </div>

                                            @if ($statusFilter !== '')
                                                <p class="font-bold text-slate-800">
                                                    Tidak ada data untuk status "{{ $opsiStatus[$statusFilter] ?? $statusFilter }}"
                                                </p>

                                                <p class="mt-1 text-xs text-slate-400">
                                                    Coba pilih status lain atau tampilkan semua data pada bulan ini.
                                                </p>

                                                <a
                                                    href="{{ route('riwayat.absen', ['bulan' => $bulanDipilih]) }}"
                                                    class="mt-4 inline-flex rounded-xl bg-[#F59E0B] px-4 py-2 text-xs font-bold text-slate-950 shadow-xs transition hover:bg-amber-400"
                                                >
                                                    Tampilkan Semua Status
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">
                                                    Belum ada riwayat absensi atau izin
                                                </p>

                                                <p class="mt-1 text-xs text-slate-400">
                                                    Data pada periode ini akan tampil setelah Anda melakukan absensi atau mengajukan izin.
                                                </p>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION (PAGING 10 BARIS / HALAMAN) --}}
                @if ($isPaginated && $riwayat->hasPages())
                    <nav
                        aria-label="Navigasi halaman riwayat harian"
                        class="flex flex-col justify-between gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6"
                    >
                        <p class="text-xs text-slate-500 tabular-nums">
                            Halaman <span class="font-bold text-slate-900">{{ $riwayat->currentPage() }}</span>
                            dari <span class="font-bold text-slate-900">{{ $riwayat->lastPage() }}</span>
                            ({{ $riwayat->firstItem() }}–{{ $riwayat->lastItem() }} dari {{ $riwayat->total() }} hari)
                        </p>

                        <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                            @if ($riwayat->onFirstPage())
                                <span class="cursor-not-allowed rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-300">
                                    Sebelumnya
                                </span>
                            @else
                                <a
                                    href="{{ $riwayat->previousPageUrl() }}"
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100"
                                >
                                    Sebelumnya
                                </a>
                            @endif

                            @foreach ($riwayat->getUrlRange(1, $riwayat->lastPage()) as $nomor => $url)
                                @if ($nomor === $riwayat->currentPage())
                                    <span
                                        aria-current="page"
                                        class="rounded-lg bg-[#0B0F17] px-3 py-1.5 text-xs font-extrabold text-[#F59E0B] shadow-xs"
                                    >
                                        {{ $nomor }}
                                    </span>
                                @else
                                    <a
                                        href="{{ $url }}"
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100"
                                    >
                                        {{ $nomor }}
                                    </a>
                                @endif
                            @endforeach

                            @if ($riwayat->hasMorePages())
                                <a
                                    href="{{ $riwayat->nextPageUrl() }}"
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100"
                                >
                                    Berikutnya
                                </a>
                            @else
                                <span class="cursor-not-allowed rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-300">
                                    Berikutnya
                                </span>
                            @endif
                        </div>
                    </nav>
                @endif
            </section>

            <p class="mt-3 text-xs text-slate-400">
                Durasi di atas dihitung dari jam masuk hingga jam pulang, bukan pengurangan waktu istirahat.
            </p>

            {{-- PENGAJUAN IZIN / SAKIT --}}
            <section id="riwayat-izin" class="mt-8 scroll-mt-6">
                <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Pengajuan Izin / Sakit</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Pengajuan pada periode {{ isset($periode) ? $periode->translatedFormat('F Y') : '' }} beserta keputusan Mentor.
                        </p>
                    </div>

                    <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600 tabular-nums">
                        Total: {{ $leaveRequests->count() }} pengajuan
                    </span>
                </div>

                <div class="space-y-4">
                    @forelse ($leaveRequests as $item)
                        @php
                            $statusIzin = $item->status ?? 'Menunggu';
                            $kelasStatus = match ($statusIzin) {
                                'Disetujui' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                'Ditolak'   => 'bg-rose-50 text-rose-700 ring-rose-200',
                                default     => 'bg-amber-50 text-amber-800 ring-amber-200',
                            };
                            $aksenKiri = match ($statusIzin) {
                                'Disetujui' => 'bg-emerald-500',
                                'Ditolak'   => 'bg-rose-500',
                                default     => 'bg-[#F59E0B]',
                            };
                        @endphp

                        <article id="izin-{{ $item->id }}" class="darin-card relative scroll-mt-6 overflow-hidden p-5">
                            <div class="absolute inset-y-0 left-0 w-1 {{ $aksenKiri }}"></div>

                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-900 sm:text-base">
                                        {{ $item->request_type }}:
                                        {{ $item->start_date?->translatedFormat('d M Y') ?? '-' }}
                                        @if ($item->start_date && $item->end_date && !$item->start_date->equalTo($item->end_date))
                                            – {{ $item->end_date->translatedFormat('d M Y') }}
                                        @endif
                                    </h4>
                                    <p class="mt-1 text-xs text-slate-400 tabular-nums">
                                        Dikirim {{ $item->created_at ? $item->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                                    </p>
                                </div>

                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $kelasStatus }}">
                                    {{ $statusIzin }}
                                </span>
                            </div>

                            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $item->reason }}</p>

                            @php($tanggalTetapAbsen = $item->status === 'Disetujui' ? $item->tanggalTetapAbsen() : collect())
                            @if ($tanggalTetapAbsen->isNotEmpty())
                                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">
                                    Tetap absen (Dinas Luar/hadir) pada
                                    {{ $tanggalTetapAbsen->map(fn ($t) => \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d M Y'))->implode(', ') }},
                                    sehingga tanggal tersebut tidak dihitung {{ strtolower($item->request_type) }}.
                                </p>
                            @endif

                            @if ($statusIzin === 'Menunggu')
                                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs font-medium text-amber-900">
                                    Menunggu pemeriksaan Mentor.
                                </p>
                            @elseif ($statusIzin === 'Ditolak')
                                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm">
                                    <p class="text-xs font-bold uppercase tracking-wider text-rose-800">Catatan Penolakan</p>
                                    <p class="mt-1 whitespace-pre-line text-xs leading-5 text-rose-700 sm:text-sm">{{ $item->review_notes ?: 'Tidak ada catatan penolakan.' }}</p>
                                </div>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                                <span class="tabular-nums">
                                    @if (in_array($statusIzin, ['Disetujui', 'Ditolak'], true))
                                        Diproses oleh <span class="font-bold text-slate-800">{{ $item->reviewer->name ?? 'Mentor' }}</span>
                                        @if ($item->reviewed_at)
                                            · {{ $item->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        @endif
                                    @endif
                                </span>

                                <a
                                    href="{{ route('izin.download', $item->id) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-bold text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-900"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    <span>Unduh Surat Pendukung</span>
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="darin-card px-6 py-12 text-center">
                            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            </div>
                            <p class="font-bold text-slate-800">Tidak ada pengajuan izin/sakit pada periode ini</p>
                            <p class="mt-1 text-xs text-slate-500">Pengajuan izin/sakit dilakukan di halaman Mulai Absen.</p>
                            <a
                                href="{{ route('izin.create') }}"
                                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#0B0F17] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-slate-800"
                            >
                                <span>Buka Form Izin di Mulai Absen</span>
                            </a>
                        </div>
                    @endforelse
                </div>
            </section>

        </main>

        <footer class="mt-auto border-t border-slate-200/80 bg-white/60 px-6 py-4">
            <p class="text-center text-xs leading-5 text-slate-400">
                DARIN · Sistem Presensi Geospasial Terintegrasi ESDM
            </p>
        </footer>
    </div>

</div>

</body>
</html>