@extends('layouts.mentor-layout')

@section('title', 'Mentoring & Kehadiran - DARIN')
@section('page_title', 'Mentoring & Rekap Kehadiran')
@section('page_subtitle', 'Kelola pengajuan izin dan sakit serta pantau rekap kehadiran mahasiswa bimbingan.')

@section('content')

@php
    $cari = $cari ?? '';
    $statusFilter = $statusFilter ?? '';
    $rekapHalaman = $rekapHalaman ?? ($attendanceSummaries ?? []);

    $isPaginatedPending = $pendingRequests instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $isPaginatedRekap = $rekapHalaman instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    if ($isPaginatedPending) {
        $pendingRequests->fragment('seksi-pengajuan-izin');
    }
    if ($isPaginatedRekap) {
        $rekapHalaman->fragment('seksi-rekap-kehadiran');
    }

    $jumlahPendingTampil = $isPaginatedPending ? $pendingRequests->total() : $pendingRequests->count();
    $jumlahRekapTampil = $isPaginatedRekap ? $rekapHalaman->total() : count($rekapHalaman);
    $adaFilterTambahan = $cari !== '' || $statusFilter !== '';

    $labelFilterRekap = [
        '' => 'Semua Mahasiswa',
        'alpa' => 'Ada Alpa',
        'dinas' => 'Ada Dinas Luar',
        'izin_sakit' => 'Ada Izin / Sakit',
        'sempurna' => 'Hadir Penuh (Tanpa Alpa)',
    ];
@endphp

<div class="space-y-6">

    {{-- NOTIFIKASI --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-1 font-bold">Terjadi kesalahan:</p>
            @foreach ($errors->all() as $error)
                <p class="text-xs leading-5">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- RINGKASAN INTERAKTIF --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <a
            href="{{ route('mentor.attendance', ['month' => $month]) }}#seksi-rekap-kehadiran"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-amber-400 {{ $statusFilter === '' && $cari === '' ? 'border-amber-400 ring-2 ring-amber-200/50' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Mahasiswa Bimbingan</p>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ $stats['students'] }}
            </p>
        </a>

        <a
            href="#seksi-pengajuan-izin"
            class="block rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:border-amber-400"
        >
            <p class="text-xs font-medium text-slate-500">Pengajuan Menunggu</p>
            <p class="mt-3 text-3xl font-bold text-amber-600">
                {{ $stats['pending_requests'] }}
            </p>
        </a>

        <a
            href="{{ route('mentor.attendance', array_filter(['month' => $month, 'q' => $cari !== '' ? $cari : null, 'filter' => $statusFilter === 'sempurna' ? null : 'sempurna'])) }}#seksi-rekap-kehadiran"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-emerald-400 {{ $statusFilter === 'sempurna' ? 'border-emerald-400 ring-2 ring-emerald-200' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Total Kehadiran</p>
            <p class="mt-3 text-3xl font-bold text-emerald-600">
                {{ $stats['hadir'] }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Termasuk status terlambat
            </p>
        </a>

        <a
            href="{{ route('mentor.attendance', array_filter(['month' => $month, 'q' => $cari !== '' ? $cari : null, 'filter' => $statusFilter === 'alpa' ? null : 'alpa'])) }}#seksi-rekap-kehadiran"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-red-400 {{ $statusFilter === 'alpa' ? 'border-red-400 ring-2 ring-red-200' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Total Ketidakhadiran</p>
            <p class="mt-3 text-3xl font-bold text-red-500">
                {{ $stats['alpa'] }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Hari kerja tanpa absensi atau izin sah
            </p>
        </a>

    </section>

    {{-- INFORMASI PENUGASAN --}}
    @if ($assignmentMissing)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="font-bold text-amber-800">
                Belum Ada Mahasiswa Bimbingan
            </p>
            <p class="mt-1 text-sm leading-6 text-amber-700">
                Saat ini belum ada mahasiswa magang yang ditugaskan kepada akun Mentor ini.
                Hubungi Admin untuk melakukan penugasan melalui Manajemen Pengguna.
            </p>
        </div>
    @endif

    {{-- BAGIAN 1: PENGAJUAN IZIN DAN SAKIT (MENUNGGU + PREVIEW + PAGING 10/HALAMAN) --}}
    <section id="seksi-pengajuan-izin" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

        <div class="flex flex-col justify-between gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center sm:p-6">

            <div>
                <h2 class="text-sm font-bold text-slate-800">
                    Pengajuan Izin &amp; Sakit
                </h2>

                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Pengajuan mahasiswa bimbingan yang masih menunggu persetujuan Mentor.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700">
                {{ $jumlahPendingTampil }} Pengajuan Menunggu
            </span>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full min-w-[900px] border-collapse text-left">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-4 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Mahasiswa
                        </th>

                        <th class="px-4 py-4 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Jenis
                        </th>

                        <th class="px-4 py-4 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Periode Izin
                        </th>

                        <th class="px-4 py-4 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Alasan
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Dokumen
                        </th>

                        <th class="px-4 py-4 text-right text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    @forelse ($pendingRequests as $item)

                        <tr class="align-top transition hover:bg-slate-50/70">

                            {{-- MAHASISWA --}}
                            <td class="min-w-44 px-4 py-4">
                                <p class="text-xs font-bold text-slate-800">
                                    {{ $item->user?->name ?? 'Pengguna tidak ditemukan' }}
                                </p>

                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $item->user?->nim ?? $item->user?->email ?? '-' }}
                                </p>
                            </td>

                            {{-- JENIS --}}
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($item->request_type === 'Sakit')
                                    <span class="inline-flex rounded-lg bg-blue-50 px-2.5 py-1.5 text-[11px] font-bold text-blue-700">
                                        Sakit
                                    </span>
                                @else
                                    <span class="inline-flex rounded-lg bg-violet-50 px-2.5 py-1.5 text-[11px] font-bold text-violet-700">
                                        {{ $item->request_type }}
                                    </span>
                                @endif
                            </td>

                            {{-- PERIODE --}}
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">
                                <p>{{ $item->start_date?->format('d M Y') ?? '-' }}</p>
                                <p class="mt-1 text-slate-400">s.d. {{ $item->end_date?->format('d M Y') ?? '-' }}</p>
                            </td>

                            {{-- ALASAN --}}
                            <td class="min-w-56 max-w-sm px-4 py-4">
                                <p class="break-words text-xs leading-5 text-slate-600">
                                    {{ \Illuminate\Support\Str::limit($item->reason, 90) }}
                                </p>
                            </td>

                            {{-- DOKUMEN --}}
                            <td class="whitespace-nowrap px-4 py-4 text-center">
                                @if ($item->document_path)
                                    <a
                                        href="{{ route('mentor.leave-requests.document', $item->id) }}"
                                        class="inline-flex rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-bold text-blue-700 transition hover:bg-blue-100"
                                    >
                                        Unduh Dokumen
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">Tidak tersedia</span>
                                @endif
                            </td>

                            {{-- AKSI PREVIEW & VALIDASI --}}
                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                <button
                                    type="button"
                                    data-preview-open="izin-{{ $item->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#ffc107] px-3.5 py-2 text-xs font-bold text-[#191712] shadow-sm transition hover:bg-amber-400"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    Preview &amp; Validasi
                                </button>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div class="text-3xl">📋</div>

                                <p class="mt-3 text-sm font-bold text-slate-700">
                                    Tidak Ada Pengajuan Menunggu
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    Pengajuan izin dan sakit mahasiswa bimbingan yang menunggu persetujuan akan muncul di sini.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION PENGAJUAN IZIN MENUNGGU --}}
        @if ($isPaginatedPending && $pendingRequests->hasPages())
            <nav aria-label="Navigasi halaman pengajuan menunggu" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <p class="text-xs text-slate-500">
                    Halaman <span class="font-bold text-slate-800">{{ $pendingRequests->currentPage() }}</span>
                    dari <span class="font-bold text-slate-800">{{ $pendingRequests->lastPage() }}</span>
                    ({{ $pendingRequests->firstItem() }}–{{ $pendingRequests->lastItem() }} dari {{ $pendingRequests->total() }} pengajuan)
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($pendingRequests->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                    @else
                        <a href="{{ $pendingRequests->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-gray-100">Sebelumnya</a>
                    @endif

                    @foreach ($pendingRequests->getUrlRange(1, $pendingRequests->lastPage()) as $nomor => $url)
                        @if ($nomor === $pendingRequests->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-gray-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($pendingRequests->hasMorePages())
                        <a href="{{ $pendingRequests->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-gray-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif

        <div class="border-t border-gray-100 bg-gray-50 px-5 py-3">
            <p class="text-[11px] text-slate-400">
                Data pengajuan diambil langsung dari database DARIN.
                Hanya pengajuan berstatus Menunggu yang ditampilkan.
            </p>
        </div>

    </section>

    {{-- BAGIAN 2: FILTER REKAP (QUERY ?month=...&filter=...&q=...) --}}
    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">

        <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-sm font-bold text-slate-800">
                    Rekapitulasi Absensi Bulanan
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Rekap mahasiswa bimbingan untuk periode {{ $monthLabel }}.
                </p>
            </div>

            @if ($month !== now('Asia/Jakarta')->format('Y-m'))
                <a
                    href="{{ route('mentor.attendance') }}"
                    class="w-fit rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-gray-50"
                >
                    Kembali ke Bulan Ini
                </a>
            @endif
        </div>

        {{-- Rekap langsung dimuat saat bulan/status dipilih (tanpa tombol Terapkan). --}}
        <form
            id="form-filter-bulan-mentor"
            action="{{ route('mentor.attendance') }}"
            method="GET"
            class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12"
        >

            <div class="xl:col-span-3">
                <label
                    for="attendance_month"
                    class="mb-1.5 block text-[10px] font-bold uppercase tracking-wide text-slate-500"
                >
                    Tampilkan Bulan
                </label>

                <input
                    type="month"
                    id="attendance_month"
                    name="month"
                    value="{{ $month }}"
                    required
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-xs outline-none focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >

                {{-- Cadangan jika JavaScript mati --}}
                <noscript>
                    <button type="submit" class="mt-2 rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-bold text-black">
                        Tampilkan
                    </button>
                </noscript>
            </div>

            <div class="xl:col-span-3">
                <label
                    for="attendance_filter"
                    class="mb-1.5 block text-[10px] font-bold uppercase tracking-wide text-slate-500"
                >
                    Filter Kehadiran
                </label>

                <select
                    id="attendance_filter"
                    name="filter"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-xs text-slate-700 outline-none focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >
                    @foreach ($labelFilterRekap as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>
                            {{ $teks }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-4">
                <label
                    for="attendance_search"
                    class="mb-1.5 block text-[10px] font-bold uppercase tracking-wide text-slate-500"
                >
                    Cari Nama / NIM / Divisi
                </label>

                <input
                    type="search"
                    id="attendance_search"
                    name="q"
                    value="{{ $cari }}"
                    maxlength="100"
                    placeholder="Ketik nama mahasiswa, NIM, atau divisi..."
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-700 outline-none focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >
            </div>

            <div class="flex items-end gap-2 xl:col-span-2">
                <button
                    type="submit"
                    class="flex-1 rounded-xl bg-[#ffc107] px-4 py-2.5 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                >
                    Cari
                </button>

                @if ($adaFilterTambahan)
                    <a
                        href="{{ route('mentor.attendance', ['month' => $month]) }}"
                        class="rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-gray-50"
                    >
                        Reset
                    </a>
                @endif
            </div>

        </form>

        <script>
            (function () {
                const form = document.getElementById('form-filter-bulan-mentor');
                const input = document.getElementById('attendance_month');
                const filterSelect = document.getElementById('attendance_filter');

                if (input && form) {
                    input.addEventListener('change', function () {
                        if (/^\d{4}-\d{2}$/.test(input.value)) {
                            form.submit();
                        }
                    });
                }

                if (filterSelect && form) {
                    filterSelect.addEventListener('change', function () {
                        form.submit();
                    });
                }
            })();
        </script>

    </section>

    {{-- BAGIAN 3: REKAP KEHADIRAN (TABEL + PREVIEW HARIAN + PAGING 10/HALAMAN) --}}
    <section id="seksi-rekap-kehadiran" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

        <div class="flex flex-col justify-between gap-2 border-b border-gray-100 p-5 sm:flex-row sm:items-center sm:p-6">

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-800">
                        Rekap Kehadiran Mahasiswa Bimbingan
                    </h2>

                    @if ($statusFilter !== '' && isset($labelFilterRekap[$statusFilter]))
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                            {{ $labelFilterRekap[$statusFilter] }}
                        </span>
                    @endif
                </div>

                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Data hadir, izin, sakit, dan alpa berdasarkan database absensi serta pengajuan yang telah disetujui.
                </p>
            </div>

            <span class="text-xs text-slate-500">
                @if ($isPaginatedRekap && $rekapHalaman->total() > 0)
                    Menampilkan {{ $rekapHalaman->firstItem() }}–{{ $rekapHalaman->lastItem() }} dari {{ $rekapHalaman->total() }} mahasiswa
                @else
                    {{ $jumlahRekapTampil }} mahasiswa
                @endif
            </span>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full min-w-[1020px] border-collapse text-left">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-4 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            No.
                        </th>

                        <th class="px-4 py-4 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Mahasiswa
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Hari Kerja
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-emerald-600">
                            Hadir (H)
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-violet-600">
                            Izin (I)
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-blue-600">
                            Sakit (S)
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-red-600">
                            Alpa (A)
                        </th>

                        <th class="px-4 py-4 text-center text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Kehadiran
                        </th>

                        <th class="px-4 py-4 text-right text-[10px] font-bold uppercase tracking-wide text-slate-400">
                            Detail
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    @forelse ($rekapHalaman as $row)

                        @php
                            $student = $row['student'];
                            $nomorBaris = $isPaginatedRekap
                                ? ($rekapHalaman->firstItem() ?? 1) + $loop->index
                                : $loop->iteration;
                        @endphp

                        <tr class="transition hover:bg-slate-50/70">

                            <td class="px-4 py-4 text-xs text-slate-400">
                                {{ $nomorBaris }}
                            </td>

                            <td class="min-w-52 px-4 py-4">

                                <p class="text-xs font-bold text-slate-800">
                                    {{ $student->name }}
                                </p>

                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $student->nim ?? $student->email }}
                                </p>

                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $student->division?->name ?? 'Divisi belum ditetapkan' }}
                                </p>

                                @if (!$row['valid_period'])
                                    <span class="mt-2 inline-flex rounded-full bg-red-50 px-2 py-1 text-[10px] font-bold text-red-600">
                                        Periode magang belum lengkap
                                    </span>
                                @endif

                            </td>

                            <td class="px-4 py-4 text-center text-xs font-medium text-slate-600">
                                {{ $row['effective_days'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-emerald-600">
                                {{ $row['hadir'] }}
                                @if (($row['dinas'] ?? 0) > 0)
                                    <span class="block text-[10px] font-medium text-amber-600">{{ $row['dinas'] }} Dinas Luar</span>
                                @endif
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-violet-600">
                                {{ $row['izin'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-blue-600">
                                {{ $row['sakit'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-red-500">
                                {{ $row['alpa'] }}
                            </td>

                            <td class="px-4 py-4 text-center">

                                <span class="inline-flex rounded-lg px-2.5 py-1.5 text-[11px] font-bold
                                    {{ $row['percentage'] >= 90
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : ($row['percentage'] >= 75
                                            ? 'bg-amber-50 text-amber-700'
                                            : 'bg-red-50 text-red-700') }}">
                                    {{ number_format($row['percentage'], 1, ',', '.') }}%
                                </span>

                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                <button
                                    type="button"
                                    data-preview-open="rekap-{{ $student->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:border-amber-400 hover:bg-amber-50"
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
                            <td colspan="9" class="px-5 py-12 text-center">
                                @if ($adaFilterTambahan)
                                    <p class="text-sm font-bold text-slate-700">
                                        Tidak Ada Mahasiswa Sesuai Filter
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        Coba ubah filter kehadiran atau kata kunci pencarian.
                                    </p>

                                    <a
                                        href="{{ route('mentor.attendance', ['month' => $month]) }}"
                                        class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                                    >
                                        Tampilkan Semua Mahasiswa
                                    </a>
                                @else
                                    <p class="text-sm font-bold text-slate-700">
                                        Belum Ada Rekap Kehadiran
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        Data mahasiswa bimbingan akan ditampilkan setelah penugasan Mentor tersedia.
                                    </p>
                                @endif
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                {{-- $attendanceSummaries berupa array (bukan Collection), jadi pakai count(). --}}
                @if (count($attendanceSummaries) > 0)
                    <tfoot class="border-t border-gray-200 bg-gray-50">
                        <tr>
                            <td colspan="2" class="px-4 py-4 text-xs font-bold text-slate-700">
                                Total seluruh mahasiswa
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-slate-700">
                                {{ $stats['effective_days'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-emerald-600">
                                {{ $stats['hadir'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-violet-600">
                                {{ $stats['izin'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-blue-600">
                                {{ $stats['sakit'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-red-500">
                                {{ $stats['alpa'] }}
                            </td>

                            <td class="px-4 py-4 text-center text-xs font-bold text-slate-500">
                                -
                            </td>

                            <td class="px-4 py-4 text-right text-xs font-bold text-slate-500">
                                -
                            </td>
                        </tr>
                    </tfoot>
                @endif

            </table>

        </div>

        {{-- PAGINATION REKAP KEHADIRAN --}}
        @if ($isPaginatedRekap && $rekapHalaman->hasPages())
            <nav aria-label="Navigasi halaman rekap kehadiran" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <p class="text-xs text-slate-500">
                    Halaman <span class="font-bold text-slate-800">{{ $rekapHalaman->currentPage() }}</span>
                    dari <span class="font-bold text-slate-800">{{ $rekapHalaman->lastPage() }}</span>
                    ({{ $rekapHalaman->firstItem() }}–{{ $rekapHalaman->lastItem() }} dari {{ $rekapHalaman->total() }} mahasiswa)
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($rekapHalaman->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                    @else
                        <a href="{{ $rekapHalaman->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-gray-100">Sebelumnya</a>
                    @endif

                    @foreach ($rekapHalaman->getUrlRange(1, $rekapHalaman->lastPage()) as $nomor => $url)
                        @if ($nomor === $rekapHalaman->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-gray-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($rekapHalaman->hasMorePages())
                        <a href="{{ $rekapHalaman->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-gray-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif

        <div class="border-t border-gray-100 bg-gray-50 px-5 py-4">
            <p class="text-[11px] leading-5 text-slate-400">
                H dihitung dari absensi berstatus Hadir dan Terlambat.
                I dan S hanya menghitung pengajuan yang Disetujui Mentor.
                Alpa merupakan hari kerja efektif yang belum memiliki absensi maupun pengajuan izin/sakit yang disetujui.
                Sabtu, Minggu, hari libur aktif, dan tanggal setelah hari ini tidak dihitung.
            </p>
        </div>

    </section>

    {{-- ===================================================================== --}}
    {{-- MODAL PREVIEW & VALIDASI PENGAJUAN IZIN MENUNGGU                      --}}
    {{-- ===================================================================== --}}
    @foreach ($pendingRequests as $item)
        @php
            $dokumenUrl = route('mentor.leave-requests.document', $item->id);
            $dokumenInlineUrl = $dokumenUrl . '?inline=1';
            $extDokumen = strtolower(pathinfo((string) $item->document_path, PATHINFO_EXTENSION));
            $adalahGambar = in_array($extDokumen, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
            $adalahPdf = $extDokumen === 'pdf';
        @endphp

        <div
            id="modal-preview-izin-{{ $item->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-izin-{{ $item->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">
                            Preview Pengajuan {{ $item->request_type }}
                        </span>
                        <h3 id="judul-preview-izin-{{ $item->id }}" class="mt-1 text-base font-bold text-slate-800">
                            {{ $item->user?->name ?? 'Pengguna tidak ditemukan' }}
                        </h3>
                    </div>
                    <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-slate-500 hover:bg-gray-100 hover:text-slate-800">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p class="font-semibold text-slate-400">Mahasiswa</p>
                            <p class="mt-1 font-bold text-slate-800">{{ $item->user?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-slate-500">{{ $item->user?->nim ?? $item->user?->email ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="font-semibold text-slate-400">Jenis &amp; Periode</p>
                            <p class="mt-1 font-bold text-slate-800">{{ $item->request_type }}</p>
                            <p class="mt-0.5 text-slate-600">
                                {{ $item->start_date?->format('d M Y') ?? '-' }} s.d. {{ $item->end_date?->format('d M Y') ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-4">
                        <p class="text-xs font-bold text-slate-500">Alasan Pengajuan</p>
                        <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $item->reason }}</p>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-slate-50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-slate-700">Surat Pendukung</span>
                            @if ($item->document_path)
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ $dokumenInlineUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-slate-600 hover:underline">Buka di Tab Baru</a>
                                    <a href="{{ $dokumenUrl }}" class="font-bold text-blue-600 hover:underline">Unduh Dokumen</a>
                                </div>
                            @endif
                        </div>

                        @if ($item->document_path)
                            @if ($adalahGambar)
                                <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 bg-white">
                                    <img data-lazy-src="{{ $dokumenInlineUrl }}" alt="Surat pendukung {{ $item->user?->name ?? 'Mahasiswa' }}" class="max-h-72 w-full object-contain">
                                </div>
                            @elseif ($adalahPdf)
                                <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 bg-white">
                                    <iframe data-lazy-src="{{ $dokumenInlineUrl }}" title="Preview surat pendukung" class="h-72 w-full"></iframe>
                                </div>
                            @else
                                <p class="mt-2 text-xs text-slate-500">Gunakan tombol Unduh Dokumen di atas untuk membuka file.</p>
                            @endif
                        @else
                            <p class="mt-2 text-xs text-slate-400">Dokumen tidak tersedia.</p>
                        @endif
                    </div>

                    {{-- FORM SETUJUI / TOLAK --}}
                    <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 md:grid-cols-2">
                        <form
                            action="{{ route('mentor.leave-requests.approve', $item->id) }}"
                            method="POST"
                            {{-- Js::from() meng-encode nilai sebagai literal JS (kutip di-hex-escape), mencegah XSS lewat nama pengguna. --}}
                            onsubmit="return confirm({{ Js::from('Setujui pengajuan ' . $item->request_type . ' dari ' . ($item->user?->name ?? '-') . '?') }})"
                            class="flex flex-col justify-between rounded-xl border border-emerald-100 bg-emerald-50/40 p-4"
                        >
                            @csrf
                            <p class="mb-3 text-xs leading-5 text-slate-600">
                                Pastikan alasan dan surat pendukung sudah sesuai sebelum menyetujui.
                            </p>
                            <button type="submit" class="w-full rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-600">
                                Setujui Pengajuan
                            </button>
                        </form>

                        <form
                            action="{{ route('mentor.leave-requests.reject', $item->id) }}"
                            method="POST"
                            class="space-y-2.5 rounded-xl border border-red-100 bg-red-50/50 p-4"
                        >
                            @csrf
                            <label for="review-notes-{{ $item->id }}" class="block text-xs font-bold text-red-700">
                                Alasan penolakan <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="review-notes-{{ $item->id }}"
                                name="review_notes"
                                rows="3"
                                maxlength="2000"
                                required
                                placeholder="Tuliskan alasan penolakan..."
                                class="w-full rounded-xl border border-red-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-400"
                            ></textarea>
                            <button
                                type="submit"
                                class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-700"
                                onclick="return confirm('Yakin menolak pengajuan ini?')"
                            >
                                Konfirmasi Penolakan
                            </button>
                        </form>
                    </div>
                </div>

                <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                    <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-gray-100">Tutup</button>
                </div>
            </div>
        </div>
    @endforeach

    {{-- ===================================================================== --}}
    {{-- MODAL PREVIEW RINCIAN KEHADIRAN HARIAN MAHASISWA                      --}}
    {{-- ===================================================================== --}}
    @foreach ($rekapHalaman as $row)
        @php
            $student = $row['student'];
            $dailyDetails = $row['daily_details'] ?? [];
        @endphp

        <div
            id="modal-preview-rekap-{{ $student->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-rekap-{{ $student->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">
                            Preview Kehadiran · {{ $monthLabel }}
                        </span>
                        <h3 id="judul-preview-rekap-{{ $student->id }}" class="mt-1 text-base font-bold text-slate-800">
                            {{ $student->name }}
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $student->nim ?? $student->email }} · {{ $student->division?->name ?? 'Divisi belum ditetapkan' }}
                        </p>
                    </div>
                    <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-slate-500 hover:bg-gray-100 hover:text-slate-800">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                    {{-- RINGKASAN MINI MAHASISWA --}}
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                        <div class="rounded-xl bg-slate-50 p-3 text-center">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Hari Kerja</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-700">{{ $row['effective_days'] }}</p>
                        </div>
                        <div class="rounded-xl bg-emerald-50/70 p-3 text-center">
                            <p class="text-[10px] font-bold uppercase text-emerald-600">Hadir</p>
                            <p class="mt-1 text-lg font-extrabold text-emerald-700">{{ $row['hadir'] }}</p>
                        </div>
                        <div class="rounded-xl bg-violet-50/70 p-3 text-center">
                            <p class="text-[10px] font-bold uppercase text-violet-600">Izin</p>
                            <p class="mt-1 text-lg font-extrabold text-violet-700">{{ $row['izin'] }}</p>
                        </div>
                        <div class="rounded-xl bg-blue-50/70 p-3 text-center">
                            <p class="text-[10px] font-bold uppercase text-blue-600">Sakit</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">{{ $row['sakit'] }}</p>
                        </div>
                        <div class="rounded-xl bg-red-50/70 p-3 text-center">
                            <p class="text-[10px] font-bold uppercase text-red-600">Alpa</p>
                            <p class="mt-1 text-lg font-extrabold text-red-600">{{ $row['alpa'] }}</p>
                        </div>
                        <div class="rounded-xl bg-amber-50/80 p-3 text-center">
                            <p class="text-[10px] font-bold uppercase text-amber-700">Persen</p>
                            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($row['percentage'], 1, ',', '.') }}%</p>
                        </div>
                    </div>

                    {{-- TABEL RINCIAN HARIAN --}}
                    <div class="overflow-hidden rounded-xl border border-gray-100">
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left text-xs">
                                <thead class="bg-gray-50 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                                    <tr>
                                        <th class="px-4 py-3">Tanggal</th>
                                        <th class="px-4 py-3">Jam Masuk – Pulang</th>
                                        <th class="px-4 py-3">Keterangan / Lokasi</th>
                                        <th class="px-4 py-3 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($dailyDetails as $detail)
                                        @php
                                            $badgeStatus = match ($detail['status']) {
                                                'Hadir' => 'bg-emerald-50 text-emerald-700',
                                                'Terlambat' => 'bg-amber-50 text-amber-700',
                                                'Izin' => 'bg-violet-50 text-violet-700',
                                                'Sakit' => 'bg-blue-50 text-blue-700',
                                                default => 'bg-red-50 text-red-600',
                                            };
                                        @endphp
                                        <tr class="align-top hover:bg-slate-50/70">
                                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">
                                                {{ \Carbon\Carbon::parse($detail['date'])->locale('id')->translatedFormat('D, d M Y') }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                                @if ($detail['clock_in'])
                                                    <span class="font-semibold text-emerald-700">{{ $detail['clock_in'] }}</span>
                                                    –
                                                    <span class="font-semibold text-blue-700">{{ $detail['clock_out'] ?? 'belum' }}</span>
                                                    WIB
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-slate-600">
                                                @if ($detail['work_location'])
                                                    <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">
                                                        {{ $detail['work_location'] }}
                                                    </span>
                                                    @if ($detail['work_location'] === 'Dinas Luar' && $detail['dinas_status'])
                                                        <span class="ml-1 text-[10px] font-semibold text-slate-500">({{ $detail['dinas_status'] }})</span>
                                                    @endif
                                                @endif

                                                @if ($detail['note'])
                                                    <p class="mt-0.5 break-words text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($detail['note'], 90) }}</p>
                                                @elseif (!$detail['work_location'])
                                                    <span class="text-slate-400">WFO / Kantor</span>
                                                @endif

                                                @if ($detail['latitude'] !== null && $detail['longitude'] !== null)
                                                    <a
                                                        href="https://www.google.com/maps?q={{ $detail['latitude'] }},{{ $detail['longitude'] }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="mt-1 inline-block text-[11px] font-semibold text-blue-600 hover:underline"
                                                    >
                                                        Lihat GPS
                                                    </a>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $badgeStatus }}">
                                                    {{ $detail['status'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-xs text-slate-400">
                                                Belum ada catatan hari kerja efektif pada periode {{ $monthLabel }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                    <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-gray-100">Tutup</button>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        (function () {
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