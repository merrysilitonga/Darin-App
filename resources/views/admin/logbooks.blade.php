@extends('layouts.admin-layout')

@section('title', 'Monitoring Logbook Lintas Unit')
@section('page_title', 'Monitoring Logbook Peserta')
@section('page_subtitle', 'Pantau seluruh aktivitas harian peserta magang dari berbagai divisi.')

@section('content')
@php
    $divisions = $divisions ?? collect();
    $mentors = $mentors ?? collect();
    $divisiFilter = $divisiFilter ?? '';
    $mentorFilter = $mentorFilter ?? null;
    $statusFilter = $statusFilter ?? '';
    $cari = $cari ?? '';

    $isPaginated = $logbooks instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    if ($isPaginated) {
        $logbooks->fragment('daftar-logbook');
    }

    $totalData = $isPaginated ? $logbooks->total() : $logbooks->count();

    $ringkasan = array_merge([
        'total' => $totalData,
        'menunggu' => 0,
        'disetujui' => 0,
        'ditolak' => 0,
    ], $ringkasan ?? []);

    $bulanSekarang = \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m');
    $periodeLabel = \Carbon\Carbon::createFromFormat('!Y-m', $bulan, 'Asia/Jakarta')
        ->locale('id')
        ->translatedFormat('F Y');

    $adaFilterTambahan = $divisiFilter !== ''
        || $mentorFilter !== null
        || $statusFilter !== ''
        || $cari !== ''
        || $bulan !== $bulanSekarang;

    $queryDasarKartu = array_filter([
        'bulan' => $bulan,
        'divisi' => $divisiFilter !== '' ? $divisiFilter : null,
        'mentor' => $mentorFilter,
        'q' => $cari !== '' ? $cari : null,
    ], fn ($v) => $v !== null && $v !== '');

    $labelStatus = [
        '' => 'Semua Status',
        'Menunggu' => 'Menunggu',
        'Disetujui' => 'Disetujui',
        'Ditolak' => 'Perlu Revisi',
    ];
@endphp

<div class="space-y-6">

    {{-- KARTU STATISTIK INTERAKTIF (klik kartu untuk filter status cepat) --}}
    <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        {{-- TOTAL LOGBOOK --}}
        <a
            href="{{ route('admin.logbooks', $queryDasarKartu) }}#daftar-logbook"
            class="darin-card group relative block overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md {{ $statusFilter === '' ? 'border-[#F59E0B] ring-2 ring-[#F59E0B]/25' : 'hover:border-amber-300' }}"
        >
            <div class="absolute inset-y-0 left-0 w-1 bg-[#0B0F17]"></div>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Total Logbook ({{ $periodeLabel }})
                </p>
                <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 sm:flex">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-extrabold text-slate-900 tabular-nums">{{ $ringkasan['total'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Draft peserta tidak ditampilkan.</p>
        </a>

        {{-- MENUNGGU --}}
        <a
            href="{{ route('admin.logbooks', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Menunggu' ? null : 'Menunggu'])) }}#daftar-logbook"
            class="darin-card group relative block overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md {{ $statusFilter === 'Menunggu' ? 'border-amber-400 ring-2 ring-amber-200' : 'hover:border-amber-300' }}"
        >
            <div class="absolute inset-y-0 left-0 w-1 bg-[#F59E0B]"></div>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu</p>
                <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 sm:flex">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-extrabold text-amber-600 tabular-nums">{{ $ringkasan['menunggu'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Menunggu pemeriksaan Mentor.</p>
        </a>

        {{-- DISETUJUI --}}
        <a
            href="{{ route('admin.logbooks', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Disetujui' ? null : 'Disetujui'])) }}#daftar-logbook"
            class="darin-card group relative block overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md {{ $statusFilter === 'Disetujui' ? 'border-emerald-400 ring-2 ring-emerald-200' : 'hover:border-emerald-300' }}"
        >
            <div class="absolute inset-y-0 left-0 w-1 bg-emerald-500"></div>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Disetujui</p>
                <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 sm:flex">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-extrabold text-emerald-600 tabular-nums">{{ $ringkasan['disetujui'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Sudah disetujui Mentor.</p>
        </a>

        {{-- PERLU REVISI --}}
        <a
            href="{{ route('admin.logbooks', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Ditolak' ? null : 'Ditolak'])) }}#daftar-logbook"
            class="darin-card group relative block overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md {{ $statusFilter === 'Ditolak' ? 'border-rose-400 ring-2 ring-rose-200' : 'hover:border-rose-300' }}"
        >
            <div class="absolute inset-y-0 left-0 w-1 bg-rose-500"></div>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Perlu Revisi</p>
                <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 sm:flex">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-extrabold text-rose-600 tabular-nums">{{ $ringkasan['ditolak'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Dikembalikan untuk revisi.</p>
        </a>
    </section>

    {{-- FILTER QUERY (?bulan=...&divisi=...&mentor=...&status=...&q=...) --}}
    <section class="darin-card p-5 sm:p-6">
        <div class="mb-4 flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Filter Monitoring Logbook</h3>
                <p class="mt-0.5 text-xs text-slate-500">Tampilkan logbook berdasarkan bulan, divisi, mentor, status, atau kata kunci.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-semibold text-slate-600">
                <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <span>Mode Baca &middot; Persetujuan dilakukan oleh Mentor</span>
            </span>
        </div>

        <form
            id="filterLogbookForm"
            method="GET"
            action="{{ route('admin.logbooks') }}"
            class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12"
        >
            <div class="xl:col-span-2">
                <label for="filter-bulan" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Bulan</label>
                <input
                    type="month"
                    id="filter-bulan"
                    name="bulan"
                    value="{{ $bulan }}"
                    required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >
            </div>

            <div class="xl:col-span-2">
                <label for="filter-divisi" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Divisi</label>
                <select
                    id="filter-divisi"
                    name="divisi"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >
                    <option value="">Semua Divisi</option>
                    <option value="kosong" @selected($divisiFilter === 'kosong')>Tanpa Divisi</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division->id }}" @selected((string) $divisiFilter === (string) $division->id)>
                            {{ $division->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-2">
                <label for="filter-mentor" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Mentor</label>
                <select
                    id="filter-mentor"
                    name="mentor"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >
                    <option value="">Semua Mentor</option>
                    @foreach ($mentors as $mentor)
                        <option value="{{ $mentor->id }}" @selected((int) $mentorFilter === (int) $mentor->id)>
                            {{ $mentor->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-2">
                <label for="filter-status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</label>
                <select
                    id="filter-status"
                    name="status"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                >
                    @foreach ($labelStatus as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-4">
                <label for="filter-cari" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Cari Topik / Deskripsi / Peserta / NIM</label>
                <div class="flex gap-2">
                    <input
                        type="search"
                        id="filter-cari"
                        name="q"
                        value="{{ $cari }}"
                        maxlength="100"
                        placeholder="Ketik kata kunci lalu tekan Enter..."
                        class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs text-slate-800 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100"
                    >
                    <button
                        type="submit"
                        class="shrink-0 rounded-xl bg-[#F59E0B] px-4 py-2.5 text-xs font-bold text-slate-950 shadow-xs transition hover:bg-amber-400"
                    >
                        Cari
                    </button>
                    @if ($adaFilterTambahan)
                        <a
                            href="{{ route('admin.logbooks') }}"
                            class="inline-flex shrink-0 items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    {{-- TABEL LOGBOOK (PAGING 10/HALAMAN + SLIDE-OVER DRAWER PREVIEW) --}}
    <section id="daftar-logbook" class="darin-card scroll-mt-6 overflow-hidden">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-extrabold text-slate-900 sm:text-base">Daftar Aktivitas Logbook</h3>
                @if ($statusFilter !== '' && isset($labelStatus[$statusFilter]))
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 ring-1 ring-inset ring-amber-200">
                        {{ $labelStatus[$statusFilter] }}
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($isPaginated && $logbooks->total() > 0)
                    <span class="text-xs text-slate-400 tabular-nums">
                        Menampilkan {{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }}
                    </span>
                @endif
                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold text-slate-700 tabular-nums">
                    Total: {{ $totalData }} Data
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/80">
                        <th class="whitespace-nowrap px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Tanggal</th>
                        <th class="whitespace-nowrap px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Peserta &amp; Divisi</th>
                        <th class="whitespace-nowrap px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Mentor</th>
                        <th class="min-w-[240px] px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Topik &amp; Deskripsi</th>
                        <th class="whitespace-nowrap px-5 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="whitespace-nowrap px-5 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($logbooks as $log)
                        @php
                            $statusColor = match ($log->status) {
                                'Disetujui' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                'Ditolak'   => 'bg-rose-50 text-rose-700 ring-rose-200',
                                'Menunggu'  => 'bg-amber-50 text-amber-800 ring-amber-200',
                                default     => 'bg-slate-100 text-slate-600 ring-slate-200',
                            };
                        @endphp
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <span class="text-xs font-bold text-slate-800 tabular-nums">
                                    {{ $log->date ? \Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('d M Y') : '-' }}
                                </span>
                                @if ($log->submitted_at)
                                    <p class="mt-1 text-[11px] text-slate-400 tabular-nums">
                                        {{ $log->submitted_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 align-top">
                                <p class="text-xs font-bold text-slate-900">{{ $log->user?->name ?? 'User Dihapus' }}</p>
                                <p class="mt-0.5 text-[11px] font-medium text-slate-500">{{ $log->user?->division?->name ?? 'Tanpa Divisi' }}</p>
                                @if ($log->user?->nim)
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-400">NIM: {{ $log->user->nim }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <p class="text-xs font-medium text-slate-700">{{ $log->user?->mentor?->name ?? '-' }}</p>
                            </td>

                            <td class="max-w-md px-5 py-4 align-top">
                                <p class="mb-1 text-xs font-bold text-slate-900">{{ $log->topic ?: 'Kegiatan Magang' }}</p>
                                <p class="line-clamp-2 break-words text-xs leading-relaxed text-slate-500">
                                    {{ \Illuminate\Support\Str::limit($log->description, 120) }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-center align-top">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset {{ $statusColor }}">
                                    {{ $log->status === 'Ditolak' ? 'Perlu Revisi' : $log->status }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right align-top">
                                <button
                                    type="button"
                                    data-preview-open="logbook-{{ $log->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-900"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <span>Preview</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><line x1="8" y1="7" x2="16" y2="7"/><line x1="8" y1="11" x2="13" y2="11"/></svg>
                                    </div>

                                    @if ($divisiFilter !== '' || $mentorFilter !== null || $statusFilter !== '' || $cari !== '')
                                        <p class="text-sm font-bold text-slate-800">
                                            Tidak ada logbook sesuai filter pada {{ $periodeLabel }}.
                                        </p>
                                        <a
                                            href="{{ route('admin.logbooks', ['bulan' => $bulan]) }}"
                                            class="mt-4 inline-flex rounded-xl bg-[#F59E0B] px-4 py-2 text-xs font-bold text-slate-950 shadow-xs transition hover:bg-amber-400"
                                        >
                                            Tampilkan Semua Logbook Bulan Ini
                                        </a>
                                    @else
                                        <p class="text-sm font-bold text-slate-700">
                                            Belum ada logbook yang diisi pada bulan ini.
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Data logbook yang telah dikirim peserta akan otomatis muncul di sini.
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
        @if ($isPaginated && $logbooks->hasPages())
            @php
                $awalHal = max(1, $logbooks->currentPage() - 2);
                $akhirHal = min($logbooks->lastPage(), $logbooks->currentPage() + 2);
            @endphp
            <nav aria-label="Navigasi halaman monitoring logbook" class="flex flex-col justify-between gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <p class="text-xs text-slate-500 tabular-nums">
                    Halaman <span class="font-bold text-slate-900">{{ $logbooks->currentPage() }}</span>
                    dari <span class="font-bold text-slate-900">{{ $logbooks->lastPage() }}</span>
                    ({{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} logbook)
                </p>

                <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                    @if ($logbooks->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-300">Sebelumnya</span>
                    @else
                        <a href="{{ $logbooks->previousPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100">Sebelumnya</a>
                    @endif

                    @if ($awalHal > 1)
                        <a href="{{ $logbooks->url(1) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">1</a>
                        @if ($awalHal > 2)
                            <span class="px-1 text-xs text-slate-400">…</span>
                        @endif
                    @endif

                    @foreach ($logbooks->getUrlRange($awalHal, $akhirHal) as $nomor => $url)
                        @if ($nomor === $logbooks->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#0B0F17] px-3 py-1.5 text-xs font-extrabold text-[#F59E0B] shadow-xs">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($akhirHal < $logbooks->lastPage())
                        @if ($akhirHal < $logbooks->lastPage() - 1)
                            <span class="px-1 text-xs text-slate-400">…</span>
                        @endif
                        <a href="{{ $logbooks->url($logbooks->lastPage()) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">{{ $logbooks->lastPage() }}</a>
                    @endif

                    @if ($logbooks->hasMorePages())
                        <a href="{{ $logbooks->nextPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>

    {{-- SLIDE-OVER DRAWER PREVIEW LOGBOOK (READ-ONLY, MAKS 10 PER HALAMAN) --}}
    @foreach ($logbooks as $log)
        @php
            $statusBadgeDrawer = match ($log->status) {
                'Disetujui' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-400/30',
                'Ditolak'   => 'bg-rose-500/15 text-rose-300 ring-rose-400/30',
                'Menunggu'  => 'bg-amber-500/15 text-amber-300 ring-amber-400/30',
                default     => 'bg-white/10 text-slate-300 ring-white/20',
            };
        @endphp

        <div
            id="modal-preview-logbook-{{ $log->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-logbook-{{ $log->id }}"
            class="fixed inset-0 z-50 hidden justify-end bg-slate-950/60 backdrop-blur-xs"
        >
            <div class="flex h-full w-full max-w-xl flex-col bg-white shadow-2xl border-l border-slate-200">
                {{-- Header Drawer (Basalt–Emas) --}}
                <div class="flex items-start justify-between gap-4 border-b border-white/10 bg-[#0B0F17] px-5 py-5 text-white sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#F59E0B]">
                                Preview Logbook Peserta
                            </span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $statusBadgeDrawer }}">
                                {{ $log->status === 'Ditolak' ? 'Perlu Revisi' : $log->status }}
                            </span>
                        </div>
                        <h4 id="judul-preview-logbook-{{ $log->id }}" class="mt-1.5 break-words text-base font-extrabold text-white">
                            {{ $log->topic ?: 'Kegiatan Magang' }}
                        </h4>
                    </div>

                    <button
                        type="button"
                        data-preview-close
                        aria-label="Tutup preview"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-white/15 bg-white/5 text-slate-300 transition hover:bg-white/15 hover:text-white"
                    >
                        ✕
                    </button>
                </div>

                {{-- Body Drawer --}}
                <div class="flex-1 space-y-4 overflow-y-auto bg-[#F8FAFC] px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Peserta Magang</p>
                            <p class="mt-1 text-sm font-bold text-slate-900">{{ $log->user?->name ?? 'User Dihapus' }}</p>
                            <p class="mt-1 text-slate-500">NIM: <span class="font-mono text-slate-700">{{ $log->user?->nim ?? '-' }}</span></p>
                            <p class="mt-0.5 text-slate-500">Divisi: <span class="font-medium text-slate-700">{{ $log->user?->division?->name ?? 'Tanpa Divisi' }}</span></p>
                            <p class="mt-0.5 text-slate-500">Mentor: <span class="font-medium text-slate-700">{{ $log->user?->mentor?->name ?? '-' }}</span></p>
                        </div>

                        <div class="border-t border-slate-100 pt-3 sm:border-l sm:border-t-0 sm:pl-4 sm:pt-0">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Waktu Kegiatan</p>
                            <p class="mt-1 text-sm font-bold text-slate-900">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('l, d F Y') : '-' }}
                            </p>
                            @if ($log->submitted_at)
                                <p class="mt-1 text-slate-500 tabular-nums">
                                    Dikirim: {{ $log->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                            @if ($log->reviewed_at)
                                <p class="mt-0.5 text-slate-500 tabular-nums">
                                    Diperiksa: {{ $log->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Deskripsi Pekerjaan Harian</p>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $log->description }}</p>
                    </div>

                    @if ($log->mentor_feedback)
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4">
                            <p class="text-xs font-bold text-rose-900">Catatan Revisi Mentor</p>
                            <p class="mt-1.5 whitespace-pre-line break-words text-xs leading-6 text-rose-800">{{ $log->mentor_feedback }}</p>
                        </div>
                    @endif
                </div>

                {{-- Footer Drawer --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-white px-5 py-3.5 sm:px-6">
                    @if ($log->user && \Illuminate\Support\Facades\Route::has('admin.interns.recap'))
                        <a
                            href="{{ route('admin.interns.recap', $log->user->id) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 ring-1 ring-inset ring-amber-200 transition hover:bg-amber-100"
                        >
                            <span>Buka Rekap Peserta →</span>
                        </a>
                    @else
                        <span></span>
                    @endif

                    <button
                        type="button"
                        data-preview-close
                        class="rounded-xl bg-[#0B0F17] px-4 py-2 text-xs font-bold text-white transition hover:bg-slate-800"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        (function () {
            const form = document.getElementById('filterLogbookForm');

            // Auto-submit saat bulan, divisi, mentor, atau status diubah.
            ['filter-bulan', 'filter-divisi', 'filter-mentor', 'filter-status'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el && form) {
                    el.addEventListener('change', function () {
                        form.submit();
                    });
                }
            });

            // Kontrol buka/tutup Slide-Over Drawer preview logbook.
            const bukaModal = function (kunci) {
                const modal = document.getElementById('modal-preview-' + kunci);
                if (!modal) return;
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