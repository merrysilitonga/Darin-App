@extends('layouts.admin-layout')

{{--
    Rekap Absensi & Logbook — Admin.
    Variabel dari AdminController::attendance():
    $attendances, $logbooks, $leaveRequests, $divisions, $mentors,
    $stats, $workdayStats, $workdayPeriodLabel,
    $search, $month, $divisionId, $mentorId, $statusFilter, $perPage
--}}

@section('content')
@php
    $formatJam = fn ($time) => $time ? \Illuminate\Support\Carbon::parse($time)->format('H:i') : null;
    $statusFilter = $statusFilter ?? '';

    $isPaginatedAttendance = $attendances instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $isPaginatedLeave = $leaveRequests instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $isPaginatedLogbook = $logbooks instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    if ($isPaginatedAttendance) {
        $attendances->fragment('seksi-absensi');
    }
    if ($isPaginatedLeave) {
        $leaveRequests->fragment('seksi-izin');
    }
    if ($isPaginatedLogbook) {
        $logbooks->fragment('seksi-logbook');
    }

    $leaveBadge = [
        'Menunggu' => 'bg-amber-50 text-amber-700',
        'Disetujui' => 'bg-emerald-50 text-emerald-700',
        'Ditolak' => 'bg-red-50 text-red-600',
    ];

    $logbookBadge = [
        'Menunggu' => 'bg-amber-50 text-amber-700',
        'Disetujui' => 'bg-emerald-50 text-emerald-700',
        'Ditolak' => 'bg-red-50 text-red-600',
        'Draft' => 'bg-gray-100 text-gray-600',
    ];

    $labelStatusAbsen = [
        '' => 'Semua status',
        'Hadir' => 'Tepat Waktu',
        'Terlambat' => 'Terlambat',
        'Dinas Luar' => 'Dinas Luar',
        'Belum Pulang' => 'Belum Absen Pulang',
    ];

    $adaFilterAktif = $search !== ''
        || $month !== ''
        || filled($divisionId)
        || filled($mentorId)
        || $statusFilter !== '';

    $queryTanpaStatus = array_filter([
        'search' => $search !== '' ? $search : null,
        'month' => $month !== '' ? $month : null,
        'division_id' => filled($divisionId) ? $divisionId : null,
        'mentor_id' => filled($mentorId) ? $mentorId : null,
        'per_page' => $perPage,
    ], fn ($v) => $v !== null && $v !== '');

    // Ekspor membawa filter aktif, tapi tidak membawa pagination.
    $exportQuery = array_filter(
        request()->only(['search', 'month', 'division_id', 'mentor_id']),
        fn ($value) => $value !== null && $value !== ''
    );
@endphp

<div class="space-y-6">

    {{-- HEADER --}}
    <div>
        <p class="text-sm font-semibold uppercase tracking-wider text-amber-600">
            Monitoring Kehadiran
        </p>
        <h1 class="mt-1 text-2xl font-extrabold text-gray-900">
            Rekap Absensi &amp; Logbook
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Pantau kehadiran, pengajuan izin/sakit, dan logbook seluruh mahasiswa magang.
        </p>
    </div>

    {{-- NOTIFIKASI --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- FILTER QUERY (langsung dimuat saat pilihan berubah; kolom cari: tekan Enter / pindah kolom) --}}
    <form
        id="form-filter-admin"
        method="GET"
        action="{{ route('admin.attendance') }}"
        class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-6"
    >
        <div class="lg:col-span-2">
            <label for="search" class="mb-1 block text-xs font-bold text-gray-600">Cari Nama / Email</label>
            <input
                id="search"
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Ketik nama/email, lalu tekan Enter"
                class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            >
        </div>

        <div>
            <label for="month" class="mb-1 block text-xs font-bold text-gray-600">Bulan</label>
            <input
                id="month"
                type="month"
                name="month"
                value="{{ $month }}"
                class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            >
            <p class="mt-1 text-[11px] text-gray-400">Kosong = seluruh masa magang.</p>
        </div>

        <div>
            <label for="division_id" class="mb-1 block text-xs font-bold text-gray-600">Divisi</label>
            <select
                id="division_id"
                name="division_id"
                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            >
                <option value="">Semua divisi</option>
                @foreach ($divisions as $division)
                    <option value="{{ $division->id }}" @selected((string) $divisionId === (string) $division->id)>
                        {{ $division->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="mentor_id" class="mb-1 block text-xs font-bold text-gray-600">Mentor</label>
            <select
                id="mentor_id"
                name="mentor_id"
                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            >
                <option value="">Semua mentor</option>
                @foreach ($mentors as $mentor)
                    <option value="{{ $mentor->id }}" @selected((string) $mentorId === (string) $mentor->id)>
                        {{ $mentor->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="mb-1 block text-xs font-bold text-gray-600">Status Absensi</label>
            <select
                id="status"
                name="status"
                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            >
                @foreach ($labelStatusAbsen as $nilai => $teks)
                    <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $teks }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-6 lg:justify-end">
            <div class="mr-auto">
                <label for="per_page" class="mb-1 block text-xs font-bold text-gray-600">Baris per halaman</label>
                <select
                    id="per_page"
                    name="per_page"
                    class="rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-amber-500"
                >
                    @foreach ([10, 25, 50, 100] as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            @if ($adaFilterAktif)
                <a
                    href="{{ route('admin.attendance', ['per_page' => $perPage]) }}"
                    class="inline-flex items-center justify-center rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-bold text-gray-600 transition hover:bg-gray-50"
                >
                    Hapus Filter
                </a>
            @endif

            {{-- Cadangan jika JavaScript mati --}}
            <noscript>
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-[#ffc107] px-5 py-2.5 text-sm font-bold text-[#191712]"
                >
                    Tampilkan
                </button>
            </noscript>
        </div>
    </form>

    {{-- RINGKASAN HARI KERJA EFEKTIF --}}
    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
        <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-end">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Ringkasan Hari Kerja Efektif</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Periode: {{ $workdayPeriodLabel }} &middot; {{ $workdayStats['students'] }} mahasiswa
                    &middot; {{ $workdayStats['holiday_dates'] }} tanggal libur aktif dikecualikan
                </p>
            </div>
            <p class="text-[11px] text-gray-400">Sabtu, Minggu, dan hari libur tidak dihitung.</p>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach ([
                ['Hari Kerja Efektif', $workdayStats['effective_workdays'], 'text-gray-900'],
                ['Hadir', $workdayStats['attendance_days'], 'text-emerald-600'],
                ['Izin', $workdayStats['leave_days'], 'text-blue-600'],
                ['Sakit', $workdayStats['sick_days'], 'text-purple-600'],
                ['Alpa', $workdayStats['alpha_days'], 'text-red-600'],
            ] as [$label, $value, $color])
                <div class="rounded-xl bg-gray-50 p-4">
                    <p class="text-xs font-medium text-gray-500">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-extrabold {{ $color }}">{{ $value }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- STATISTIK RECORD INTERAKTIF --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <a
            href="{{ route('admin.attendance', $queryTanpaStatus) }}#seksi-absensi"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-amber-400 {{ $statusFilter === '' ? 'border-amber-300 ring-2 ring-amber-200/50' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-gray-500">Record Absensi</p>
            <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $stats['total'] }}</p>
            <p class="mt-1 text-xs text-gray-400">{{ $stats['mahasiswa'] }} mahasiswa</p>
        </a>

        <a
            href="{{ route('admin.attendance', array_merge($queryTanpaStatus, ['status' => $statusFilter === 'Terlambat' ? null : 'Terlambat'])) }}#seksi-absensi"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-amber-400 {{ $statusFilter === 'Terlambat' ? 'border-amber-400 ring-2 ring-amber-200' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-gray-500">Tepat Waktu / Terlambat</p>
            <p class="mt-2 text-3xl font-extrabold">
                <span class="text-emerald-600">{{ $stats['hadir'] }}</span>
                <span class="text-gray-300">/</span>
                <span class="text-amber-600">{{ $stats['terlambat'] }}</span>
            </p>
            <p class="mt-1 text-xs text-gray-400">Klik untuk saring terlambat</p>
        </a>

        <a
            href="#seksi-izin"
            class="block rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:border-amber-400"
        >
            <p class="text-xs font-medium text-gray-500">Pengajuan Izin/Sakit</p>
            <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $stats['leave_total'] }}</p>
            <p class="mt-1 text-xs text-gray-400">
                {{ $stats['leave_approved'] }} disetujui &middot; {{ $stats['leave_pending'] }} menunggu &middot; {{ $stats['leave_rejected'] }} ditolak
            </p>
        </a>

        <a
            href="#seksi-logbook"
            class="block rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:border-amber-400"
        >
            <p class="text-xs font-medium text-gray-500">Logbook</p>
            <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $stats['logbook'] }}</p>
            <p class="mt-1 text-xs text-gray-400">{{ $stats['logbook_menunggu'] }} menunggu review</p>
        </a>
    </div>

    {{-- ================================================================= --}}
    {{-- 1. TABEL DATA ABSENSI (PAGING + MODAL PREVIEW + EKSPOR)           --}}
    {{-- ================================================================= --}}
    <section id="seksi-absensi" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold text-gray-800">Data Absensi</h2>
                    @if ($statusFilter !== '' && isset($labelStatusAbsen[$statusFilter]))
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                            {{ $labelStatusAbsen[$statusFilter] }}
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500">
                    Satu baris per mahasiswa per tanggal (masuk &amp; pulang digabung).
                    Ekspor berisi seluruh {{ $stats['total'] }} record hasil filter.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($isPaginatedAttendance && $attendances->total() > 0)
                    <span class="mr-1 text-xs text-gray-400">
                        {{ $attendances->firstItem() }}–{{ $attendances->lastItem() }} dari {{ $attendances->total() }}
                    </span>
                @endif
                <a
                    href="{{ route('admin.attendance.export-csv', $exportQuery) }}"
                    class="inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100"
                >
                    Ekspor Excel (CSV)
                </a>
                <a
                    href="{{ route('admin.attendance.export-pdf', $exportQuery) }}"
                    class="inline-flex items-center rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 transition hover:bg-red-100"
                >
                    Ekspor PDF
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Masuk</th>
                        <th class="px-4 py-3">Pulang</th>
                        <th class="px-4 py-3">Lokasi &amp; Jarak</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Foto &amp; Preview</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($attendances as $attendance)
                        <tr class="align-top transition hover:bg-amber-50/30">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                {{ $attendance->date?->locale('id')->translatedFormat('D, d M Y') ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-800">{{ $attendance->user?->name ?? 'Akun terhapus' }}</p>
                                <p class="text-xs text-gray-400">{{ $attendance->user?->division?->name ?? 'Tanpa divisi' }}</p>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <p class="font-semibold text-gray-800">{{ $formatJam($attendance->clock_in) ?? '-' }}</p>
                                @if ($attendance->work_location)
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold {{ $attendance->work_location === 'Dinas Luar' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $attendance->work_location }}
                                    </span>
                                    @if ($attendance->tujuanDinas())
                                        <span class="mt-1 block max-w-[12rem] whitespace-normal text-[11px] text-gray-500">{{ $attendance->tujuanDinas() }}</span>
                                    @endif
                                    @include('partials.status-dinas', ['absen' => $attendance])
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($attendance->clock_out)
                                    <p class="font-semibold text-gray-800">{{ $formatJam($attendance->clock_out) }}</p>
                                    <p class="text-[11px] text-emerald-600">Lengkap</p>
                                @else
                                    <p class="text-gray-400">-</p>
                                    <p class="text-[11px] text-amber-600">{{ $attendance->keteranganPulangKosong() }}</p>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-xs text-gray-600">
                                <p>{{ $attendance->location_name ?? '-' }}</p>
                                <p class="text-gray-400">
                                    Masuk: {{ $attendance->distance_meters !== null ? $attendance->distance_meters . ' m' : '-' }}
                                    @if ($attendance->clock_out)
                                        &middot; Pulang: {{ $attendance->clock_out_distance_meters !== null ? $attendance->clock_out_distance_meters . ' m' : '-' }}
                                    @endif
                                </p>
                                @if ($attendance->latitude !== null && $attendance->longitude !== null)
                                    <a
                                        href="https://www.google.com/maps?q={{ $attendance->latitude }},{{ $attendance->longitude }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-blue-600 hover:underline"
                                    >Lihat peta</a>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($attendance->status === 'Hadir')
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Tepat Waktu</span>
                                @elseif ($attendance->status === 'Terlambat')
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">Terlambat</span>
                                @else
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-[11px] font-bold text-gray-600">{{ $attendance->status ?? '-' }}</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right text-xs">
                                <div class="flex flex-col items-end gap-1.5">
                                    <button
                                        type="button"
                                        data-preview-open="absen-{{ $attendance->id }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:border-amber-400 hover:bg-amber-50"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        Preview
                                    </button>

                                    <div class="flex items-center gap-2 text-[11px]">
                                        @if ($attendance->photo_path)
                                            <a
                                                href="{{ route('admin.attendance.photo', $attendance) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="font-semibold text-blue-600 hover:underline"
                                            >Masuk</a>
                                        @endif
                                        @if ($attendance->clock_out_photo_path)
                                            <a
                                                href="{{ route('admin.attendance.photo', ['attendance' => $attendance, 'type' => 'pulang']) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="font-semibold text-blue-600 hover:underline"
                                            >Pulang</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-gray-400">
                                Belum ada data absensi untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION ABSENSI --}}
        @if ($isPaginatedAttendance && $attendances->hasPages())
            @php
                $awalHalAbsen = max(1, $attendances->currentPage() - 2);
                $akhirHalAbsen = min($attendances->lastPage(), $attendances->currentPage() + 2);
            @endphp
            <nav aria-label="Navigasi halaman data absensi" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-500">
                    Halaman <span class="font-bold text-gray-800">{{ $attendances->currentPage() }}</span>
                    dari <span class="font-bold text-gray-800">{{ $attendances->lastPage() }}</span>
                    ({{ $attendances->firstItem() }}–{{ $attendances->lastItem() }} dari {{ $attendances->total() }} record)
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($attendances->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                    @else
                        <a href="{{ $attendances->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                    @endif

                    @if ($awalHalAbsen > 1)
                        <a href="{{ $attendances->url(1) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">1</a>
                        @if ($awalHalAbsen > 2)
                            <span class="px-1 text-xs text-gray-400">…</span>
                        @endif
                    @endif

                    @foreach ($attendances->getUrlRange($awalHalAbsen, $akhirHalAbsen) as $nomor => $url)
                        @if ($nomor === $attendances->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($akhirHalAbsen < $attendances->lastPage())
                        @if ($akhirHalAbsen < $attendances->lastPage() - 1)
                            <span class="px-1 text-xs text-gray-400">…</span>
                        @endif
                        <a href="{{ $attendances->url($attendances->lastPage()) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $attendances->lastPage() }}</a>
                    @endif

                    @if ($attendances->hasMorePages())
                        <a href="{{ $attendances->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>

    {{-- ================================================================= --}}
    {{-- 2. TABEL PENGAJUAN IZIN / SAKIT (PAGING + MODAL PREVIEW)          --}}
    {{-- ================================================================= --}}
    <section id="seksi-izin" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Pengajuan Izin &amp; Sakit</h2>
                <p class="mt-1 text-xs text-gray-500">Persetujuan dilakukan oleh mentor masing-masing mahasiswa.</p>
            </div>
            <span class="text-xs text-gray-500">
                @if ($isPaginatedLeave && $leaveRequests->total() > 0)
                    Menampilkan {{ $leaveRequests->firstItem() }}–{{ $leaveRequests->lastItem() }} dari {{ $leaveRequests->total() }} pengajuan
                @else
                    {{ $stats['leave_total'] }} pengajuan
                @endif
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Alasan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Diproses Oleh</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($leaveRequests as $leave)
                        <tr class="align-top transition hover:bg-amber-50/30">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-800">{{ $leave->user?->name ?? 'Akun terhapus' }}</p>
                                <p class="text-xs text-gray-400">Mentor: {{ $leave->user?->mentor?->name ?? '-' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $leave->request_type }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-600">
                                {{ $leave->start_date?->format('d M Y') ?? '-' }}
                                <span class="text-gray-400">s.d.</span>
                                {{ $leave->end_date?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="max-w-xs px-4 py-3">
                                <p class="line-clamp-2 break-words text-xs text-gray-600">{{ \Illuminate\Support\Str::limit($leave->reason, 90) }}</p>
                                @if ($leave->status === 'Ditolak' && $leave->review_notes)
                                    <p class="mt-1 line-clamp-1 break-words text-xs text-red-500">Catatan: {{ $leave->review_notes }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $leaveBadge[$leave->status] ?? 'bg-gray-100 text-gray-600' }}">
                                    {{ $leave->status }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-600">
                                {{ $leave->reviewer?->name ?? '-' }}
                                @if ($leave->reviewed_at)
                                    <p class="text-gray-400">{{ $leave->reviewed_at->format('d M Y H:i') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button
                                    type="button"
                                    data-preview-open="izin-{{ $leave->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:border-amber-400 hover:bg-amber-50"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    Preview
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-gray-400">
                                Belum ada pengajuan izin/sakit untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION IZIN / SAKIT --}}
        @if ($isPaginatedLeave && $leaveRequests->hasPages())
            @php
                $awalHalIzin = max(1, $leaveRequests->currentPage() - 2);
                $akhirHalIzin = min($leaveRequests->lastPage(), $leaveRequests->currentPage() + 2);
            @endphp
            <nav aria-label="Navigasi halaman pengajuan izin" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-500">
                    Halaman <span class="font-bold text-gray-800">{{ $leaveRequests->currentPage() }}</span>
                    dari <span class="font-bold text-gray-800">{{ $leaveRequests->lastPage() }}</span>
                    ({{ $leaveRequests->firstItem() }}–{{ $leaveRequests->lastItem() }} dari {{ $leaveRequests->total() }} pengajuan)
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($leaveRequests->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                    @else
                        <a href="{{ $leaveRequests->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                    @endif

                    @if ($awalHalIzin > 1)
                        <a href="{{ $leaveRequests->url(1) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">1</a>
                        @if ($awalHalIzin > 2)
                            <span class="px-1 text-xs text-gray-400">…</span>
                        @endif
                    @endif

                    @foreach ($leaveRequests->getUrlRange($awalHalIzin, $akhirHalIzin) as $nomor => $url)
                        @if ($nomor === $leaveRequests->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($akhirHalIzin < $leaveRequests->lastPage())
                        @if ($akhirHalIzin < $leaveRequests->lastPage() - 1)
                            <span class="px-1 text-xs text-gray-400">…</span>
                        @endif
                        <a href="{{ $leaveRequests->url($leaveRequests->lastPage()) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $leaveRequests->lastPage() }}</a>
                    @endif

                    @if ($leaveRequests->hasMorePages())
                        <a href="{{ $leaveRequests->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>

    {{-- ================================================================= --}}
    {{-- 3. TABEL LOGBOOK (PAGING + MODAL PREVIEW)                         --}}
    {{-- ================================================================= --}}
    <section id="seksi-logbook" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Logbook</h2>
                <p class="mt-1 text-xs text-gray-500">Klik Preview untuk membaca isi laporan harian mahasiswa secara lengkap.</p>
            </div>
            <span class="text-xs text-gray-500">
                @if ($isPaginatedLogbook && $logbooks->total() > 0)
                    Menampilkan {{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} logbook
                @else
                    {{ $stats['logbook'] }} logbook
                @endif
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Topik</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logbooks as $logbook)
                        <tr class="align-top transition hover:bg-amber-50/30">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $logbook->date?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-800">{{ $logbook->user?->name ?? 'Akun terhapus' }}</p>
                                <p class="text-xs text-gray-400">{{ $logbook->user?->division?->name ?? 'Tanpa divisi' }}</p>
                            </td>
                            <td class="max-w-md px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $logbook->topic ?? '-' }}</p>
                                <p class="mt-0.5 line-clamp-2 break-words text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($logbook->description, 110) }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $logbookBadge[$logbook->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ $logbook->status ?? '-' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button
                                    type="button"
                                    data-preview-open="logbook-{{ $logbook->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:border-amber-400 hover:bg-amber-50"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    Preview
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-gray-400">
                                Belum ada logbook untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION LOGBOOK --}}
        @if ($isPaginatedLogbook && $logbooks->hasPages())
            @php
                $awalHalLog = max(1, $logbooks->currentPage() - 2);
                $akhirHalLog = min($logbooks->lastPage(), $logbooks->currentPage() + 2);
            @endphp
            <nav aria-label="Navigasi halaman logbook" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-500">
                    Halaman <span class="font-bold text-gray-800">{{ $logbooks->currentPage() }}</span>
                    dari <span class="font-bold text-gray-800">{{ $logbooks->lastPage() }}</span>
                    ({{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} logbook)
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($logbooks->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                    @else
                        <a href="{{ $logbooks->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                    @endif

                    @if ($awalHalLog > 1)
                        <a href="{{ $logbooks->url(1) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">1</a>
                        @if ($awalHalLog > 2)
                            <span class="px-1 text-xs text-gray-400">…</span>
                        @endif
                    @endif

                    @foreach ($logbooks->getUrlRange($awalHalLog, $akhirHalLog) as $nomor => $url)
                        @if ($nomor === $logbooks->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($akhirHalLog < $logbooks->lastPage())
                        @if ($akhirHalLog < $logbooks->lastPage() - 1)
                            <span class="px-1 text-xs text-gray-400">…</span>
                        @endif
                        <a href="{{ $logbooks->url($logbooks->lastPage()) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $logbooks->lastPage() }}</a>
                    @endif

                    @if ($logbooks->hasMorePages())
                        <a href="{{ $logbooks->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>

    {{-- ================================================================= --}}
    {{-- MODAL PREVIEW DATA ABSENSI (LAZY-LOAD SELFIE)                     --}}
    {{-- ================================================================= --}}
    @foreach ($attendances as $attendance)
        <div
            id="modal-preview-absen-{{ $attendance->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-absen-{{ $attendance->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Data Absensi</span>
                            @if ($attendance->status === 'Hadir')
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">Tepat Waktu</span>
                            @elseif ($attendance->status === 'Terlambat')
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">Terlambat</span>
                            @else
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-bold text-gray-600">{{ $attendance->status ?? '-' }}</span>
                            @endif
                        </div>
                        <h3 id="judul-preview-absen-{{ $attendance->id }}" class="mt-1 text-base font-extrabold text-gray-900">
                            {{ $attendance->user?->name ?? 'Akun terhapus' }}
                        </h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            {{ $attendance->date?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}
                            &middot; {{ $attendance->user?->division?->name ?? 'Tanpa divisi' }}
                        </p>
                    </div>
                    <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p class="font-semibold text-gray-400">Waktu Absensi</p>
                            <p class="mt-1 text-gray-700">Masuk: <span class="font-bold text-emerald-700">{{ $formatJam($attendance->clock_in) ? $formatJam($attendance->clock_in) . ' WIB' : '-' }}</span></p>
                            <p class="mt-0.5 text-gray-700">
                                Pulang:
                                @if ($attendance->clock_out)
                                    <span class="font-bold text-blue-700">{{ $formatJam($attendance->clock_out) }} WIB</span>
                                @else
                                    <span class="font-semibold text-amber-600">{{ $attendance->keteranganPulangKosong() }}</span>
                                @endif
                            </p>
                            <p class="mt-0.5 text-gray-500">Mentor: {{ $attendance->user?->mentor?->name ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="font-semibold text-gray-400">Lokasi &amp; Metode Kerja</p>
                            <p class="mt-1 font-bold text-gray-800">{{ $attendance->location_name ?? '-' }}</p>
                            <p class="mt-0.5 text-gray-600">
                                Jarak masuk: {{ $attendance->distance_meters !== null ? $attendance->distance_meters . ' m' : '-' }}
                                @if ($attendance->clock_out)
                                    &middot; pulang: {{ $attendance->clock_out_distance_meters !== null ? $attendance->clock_out_distance_meters . ' m' : '-' }}
                                @endif
                            </p>
                            @if ($attendance->latitude !== null && $attendance->longitude !== null)
                                <a href="https://www.google.com/maps?q={{ $attendance->latitude }},{{ $attendance->longitude }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block font-semibold text-blue-600 hover:underline">
                                    Buka Koordinat di Google Maps
                                </a>
                            @endif
                        </div>
                    </div>

                    @if ($attendance->work_location === 'Dinas Luar' || $attendance->notes)
                        <div class="rounded-xl border border-gray-100 bg-white p-4 text-xs">
                            <p class="font-bold text-gray-500">Keterangan / Dinas Luar</p>
                            @if ($attendance->tujuanDinas())
                                <p class="mt-1.5 font-semibold text-gray-800">{{ $attendance->tujuanDinas() }}</p>
                            @else
                                <p class="mt-1.5 text-gray-700">{{ $attendance->notes }}</p>
                            @endif

                            @if ($attendance->work_location === 'Dinas Luar')
                                <div class="mt-2">
                                    @include('partials.status-dinas', ['absen' => $attendance])
                                </div>
                                @if ($attendance->dinasReviewer)
                                    <p class="mt-1.5 text-[11px] text-gray-500">
                                        Diproses {{ $attendance->dinasReviewer->name }}
                                        @if ($attendance->dinas_review_notes) &middot; Catatan: {{ $attendance->dinas_review_notes }} @endif
                                    </p>
                                @endif
                            @endif
                        </div>
                    @endif

                    {{-- FOTO SELFIE (LAZY LOAD) --}}
                    @if ($attendance->photo_path || $attendance->clock_out_photo_path)
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @if ($attendance->photo_path)
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                    <div class="mb-2 flex items-center justify-between text-xs">
                                        <span class="font-bold text-gray-700">Selfie Masuk</span>
                                        <a href="{{ route('admin.attendance.photo', $attendance) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-600 hover:underline">Buka penuh</a>
                                    </div>
                                    <img
                                        data-lazy-src="{{ route('admin.attendance.photo', $attendance) }}"
                                        alt="Selfie masuk {{ $attendance->user?->name ?? 'Mahasiswa' }}"
                                        class="h-48 w-full rounded-lg border border-gray-200 bg-white object-cover"
                                    >
                                </div>
                            @endif

                            @if ($attendance->clock_out_photo_path)
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                    <div class="mb-2 flex items-center justify-between text-xs">
                                        <span class="font-bold text-gray-700">Selfie Pulang</span>
                                        <a href="{{ route('admin.attendance.photo', ['attendance' => $attendance, 'type' => 'pulang']) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-600 hover:underline">Buka penuh</a>
                                    </div>
                                    <img
                                        data-lazy-src="{{ route('admin.attendance.photo', ['attendance' => $attendance, 'type' => 'pulang']) }}"
                                        alt="Selfie pulang {{ $attendance->user?->name ?? 'Mahasiswa' }}"
                                        class="h-48 w-full rounded-lg border border-gray-200 bg-white object-cover"
                                    >
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                    <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">Tutup</button>
                </div>
            </div>
        </div>
    @endforeach

    {{-- ================================================================= --}}
    {{-- MODAL PREVIEW PENGAJUAN IZIN / SAKIT                              --}}
    {{-- ================================================================= --}}
    @foreach ($leaveRequests as $leave)
        <div
            id="modal-preview-izin-{{ $leave->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-izin-{{ $leave->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Pengajuan {{ $leave->request_type }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $leaveBadge[$leave->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $leave->status }}</span>
                        </div>
                        <h3 id="judul-preview-izin-{{ $leave->id }}" class="mt-1 text-base font-extrabold text-gray-900">
                            {{ $leave->user?->name ?? 'Akun terhapus' }}
                        </h3>
                    </div>
                    <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p class="font-semibold text-gray-400">Mahasiswa &amp; Mentor</p>
                            <p class="mt-1 font-bold text-gray-800">{{ $leave->user?->name ?? 'Akun terhapus' }}</p>
                            <p class="mt-0.5 text-gray-500">Divisi: {{ $leave->user?->division?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-gray-500">Mentor: {{ $leave->user?->mentor?->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-400">Jenis &amp; Periode</p>
                            <p class="mt-1 font-bold text-gray-800">{{ $leave->request_type }}</p>
                            <p class="mt-0.5 text-gray-700">
                                {{ $leave->start_date?->format('d M Y') ?? '-' }} s.d. {{ $leave->end_date?->format('d M Y') ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-4">
                        <p class="text-xs font-bold text-gray-500">Alasan Pengajuan</p>
                        <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-gray-700">{{ $leave->reason }}</p>
                    </div>

                    @if ($leave->review_notes)
                        <div class="rounded-xl border border-red-100 bg-red-50 p-4">
                            <p class="text-xs font-bold text-red-800">Catatan Mentor</p>
                            <p class="mt-1.5 whitespace-pre-line break-words text-xs leading-relaxed text-red-700">{{ $leave->review_notes }}</p>
                        </div>
                    @endif

                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs text-gray-600">
                        <p>Diproses oleh: <span class="font-bold text-gray-800">{{ $leave->reviewer?->name ?? 'Belum diproses' }}</span></p>
                        @if ($leave->reviewed_at)
                            <p class="mt-1">Waktu keputusan: <span class="font-semibold">{{ $leave->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span></p>
                        @endif
                    </div>
                </div>

                <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                    <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">Tutup</button>
                </div>
            </div>
        </div>
    @endforeach

    {{-- ================================================================= --}}
    {{-- MODAL PREVIEW LOGBOOK                                             --}}
    {{-- ================================================================= --}}
    @foreach ($logbooks as $logbook)
        <div
            id="modal-preview-logbook-{{ $logbook->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-logbook-{{ $logbook->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Logbook</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $logbookBadge[$logbook->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ $logbook->status ?? '-' }}
                            </span>
                        </div>
                        <h3 id="judul-preview-logbook-{{ $logbook->id }}" class="mt-1 break-words text-base font-extrabold text-gray-900">
                            {{ $logbook->topic ?: 'Kegiatan Magang' }}
                        </h3>
                    </div>
                    <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p class="font-semibold text-gray-400">Mahasiswa</p>
                            <p class="mt-1 font-bold text-gray-800">{{ $logbook->user?->name ?? 'Akun terhapus' }}</p>
                            <p class="mt-0.5 text-gray-500">Divisi: {{ $logbook->user?->division?->name ?? 'Tanpa divisi' }}</p>
                            <p class="mt-0.5 text-gray-500">Mentor: {{ $logbook->user?->mentor?->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-400">Tanggal Kegiatan</p>
                            <p class="mt-1 font-bold text-gray-800">{{ $logbook->date?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}</p>
                            @if ($logbook->submitted_at)
                                <p class="mt-0.5 text-gray-500">Dikirim: {{ $logbook->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-4">
                        <p class="text-xs font-bold text-gray-500">Deskripsi Pekerjaan Harian</p>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-gray-700">{{ $logbook->description }}</p>
                    </div>

                    @if ($logbook->mentor_feedback)
                        <div class="rounded-xl border border-red-100 bg-red-50 p-4">
                            <p class="text-xs font-bold text-red-800">Catatan Revisi Mentor</p>
                            <p class="mt-1.5 whitespace-pre-line break-words text-xs leading-relaxed text-red-700">{{ $logbook->mentor_feedback }}</p>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                    <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">Tutup</button>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        (function () {
            const form = document.getElementById('form-filter-admin');

            // Hasil langsung dimuat saat Bulan/Divisi/Mentor/Status/Baris diganti.
            if (form) {
                form.addEventListener('change', function (event) {
                    if (event.target.matches('input, select')) {
                        form.submit();
                    }
                });
            }

            const searchInput = document.getElementById('search');
            if (searchInput && form) {
                searchInput.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        form.submit();
                    }
                });
            }

            // Kontrol modal preview + lazy-load foto selfie.
            const bukaModal = function (kunci) {
                const modal = document.getElementById('modal-preview-' + kunci);
                if (!modal) return;

                modal.querySelectorAll('[data-lazy-src]').forEach(function (el) {
                    if (!el.getAttribute('src')) {
                        el.setAttribute('src', el.getAttribute('data-lazy-src'));
                    }
                });

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            const tutupSemuaModal = function () {
                document.querySelectorAll('[data-preview-modal]').forEach(function (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                });
                document.body.classList.remove('overflow-hidden');
            };

            document.querySelectorAll('[data-preview-open]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    bukaModal(btn.getAttribute('data-preview-open'));
                });
            });

            document.querySelectorAll('[data-preview-close]').forEach(function (btn) {
                btn.addEventListener('click', tutupSemuaModal);
            });

            document.querySelectorAll('[data-preview-modal]').forEach(function (modal) {
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        tutupSemuaModal();
                    }
                });
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    tutupSemuaModal();
                }
            });
        })();
    </script>

</div>
@endsection