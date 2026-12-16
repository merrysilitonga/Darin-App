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

    $ringkasan = array_merge([
        'total' => $isPaginated ? $logbooks->total() : $logbooks->count(),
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
        <a
            href="{{ route('admin.logbooks', $queryDasarKartu) }}#daftar-logbook"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-[#ffc107] {{ $statusFilter === '' ? 'border-[#ffc107] ring-2 ring-[#ffc107]/25' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Total Logbook ({{ $periodeLabel }})</p>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ $ringkasan['total'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Draft peserta tidak ditampilkan.</p>
        </a>

        <a
            href="{{ route('admin.logbooks', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Menunggu' ? null : 'Menunggu'])) }}#daftar-logbook"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-blue-400 {{ $statusFilter === 'Menunggu' ? 'border-blue-400 ring-2 ring-blue-200' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Menunggu</p>
            <p class="mt-3 text-3xl font-bold text-blue-600">{{ $ringkasan['menunggu'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Menunggu pemeriksaan Mentor.</p>
        </a>

        <a
            href="{{ route('admin.logbooks', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Disetujui' ? null : 'Disetujui'])) }}#daftar-logbook"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-emerald-400 {{ $statusFilter === 'Disetujui' ? 'border-emerald-400 ring-2 ring-emerald-200' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Disetujui</p>
            <p class="mt-3 text-3xl font-bold text-emerald-600">{{ $ringkasan['disetujui'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Sudah disetujui Mentor.</p>
        </a>

        <a
            href="{{ route('admin.logbooks', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Ditolak' ? null : 'Ditolak'])) }}#daftar-logbook"
            class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-red-400 {{ $statusFilter === 'Ditolak' ? 'border-red-400 ring-2 ring-red-200' : 'border-gray-100' }}"
        >
            <p class="text-xs font-medium text-slate-500">Perlu Revisi</p>
            <p class="mt-3 text-3xl font-bold text-red-600">{{ $ringkasan['ditolak'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Dikembalikan untuk revisi.</p>
        </a>
    </section>

    {{-- FILTER QUERY (?bulan=...&divisi=...&mentor=...&status=...&q=...) --}}
    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Filter Monitoring Logbook</h3>
                <p class="mt-0.5 text-xs text-slate-500">Tampilkan logbook berdasarkan bulan, divisi, mentor, status, atau kata kunci.</p>
            </div>
            <span class="w-fit rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600">
                Mode Baca · Persetujuan dilakukan oleh Mentor
            </span>
        </div>

        <form
            id="filterLogbookForm"
            method="GET"
            action="{{ route('admin.logbooks') }}"
            class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12"
        >
            <div class="xl:col-span-2">
                <label for="filter-bulan" class="mb-1.5 block text-xs font-bold text-slate-600">Bulan</label>
                <input
                    type="month"
                    id="filter-bulan"
                    name="bulan"
                    value="{{ $bulan }}"
                    required
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-200"
                >
            </div>

            <div class="xl:col-span-2">
                <label for="filter-divisi" class="mb-1.5 block text-xs font-bold text-slate-600">Divisi</label>
                <select
                    id="filter-divisi"
                    name="divisi"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-200"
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
                <label for="filter-mentor" class="mb-1.5 block text-xs font-bold text-slate-600">Mentor</label>
                <select
                    id="filter-mentor"
                    name="mentor"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-200"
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
                <label for="filter-status" class="mb-1.5 block text-xs font-bold text-slate-600">Status</label>
                <select
                    id="filter-status"
                    name="status"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-200"
                >
                    @foreach ($labelStatus as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-4">
                <label for="filter-cari" class="mb-1.5 block text-xs font-bold text-slate-600">Cari Topik / Deskripsi / Peserta / NIM</label>
                <div class="flex gap-2">
                    <input
                        type="search"
                        id="filter-cari"
                        name="q"
                        value="{{ $cari }}"
                        maxlength="100"
                        placeholder="Ketik kata kunci lalu tekan Enter..."
                        class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-700 outline-none transition focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-200"
                    >
                    <button
                        type="submit"
                        class="shrink-0 rounded-xl bg-[#ffc107] px-4 py-2.5 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                    >
                        Cari
                    </button>
                    @if ($adaFilterTambahan)
                        <a
                            href="{{ route('admin.logbooks') }}"
                            class="inline-flex shrink-0 items-center rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    {{-- TABEL LOGBOOK (PAGING 10/HALAMAN + MODAL PREVIEW) --}}
    <section id="daftar-logbook" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-bold text-slate-800">Daftar Aktivitas Logbook</h3>
                @if ($statusFilter !== '' && isset($labelStatus[$statusFilter]))
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                        {{ $labelStatus[$statusFilter] }}
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($isPaginated && $logbooks->total() > 0)
                    <span class="text-xs text-slate-400">
                        Menampilkan {{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }}
                    </span>
                @endif
                <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700">
                    Total: {{ $logbooks->total() }} Data
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-slate-50">
                        <th class="whitespace-nowrap px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-slate-500">Tanggal</th>
                        <th class="whitespace-nowrap px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-slate-500">Peserta &amp; Divisi</th>
                        <th class="whitespace-nowrap px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-slate-500">Mentor</th>
                        <th class="min-w-[240px] px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-slate-500">Topik &amp; Deskripsi</th>
                        <th class="whitespace-nowrap px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="whitespace-nowrap px-6 py-4 text-right text-[10px] font-bold uppercase tracking-wider text-slate-500">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($logbooks as $log)
                        @php
                            $statusColor = match ($log->status) {
                                'Disetujui' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                                'Ditolak' => 'bg-red-50 text-red-600 border-red-200',
                                'Menunggu' => 'bg-blue-50 text-blue-600 border-blue-200',
                                default => 'bg-gray-50 text-gray-600 border-gray-200',
                            };
                        @endphp
                        <tr class="transition hover:bg-amber-50/30">
                            <td class="whitespace-nowrap px-6 py-4 align-top">
                                <span class="text-xs font-semibold text-slate-700">
                                    {{ $log->date ? \Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('d M Y') : '-' }}
                                </span>
                                @if ($log->submitted_at)
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{ $log->submitted_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                    </p>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-top">
                                <p class="text-xs font-bold text-slate-800">{{ $log->user?->name ?? 'User Dihapus' }}</p>
                                <p class="mt-1 text-[11px] text-slate-500">{{ $log->user?->division?->name ?? 'Tanpa Divisi' }}</p>
                                @if ($log->user?->nim)
                                    <p class="mt-0.5 text-[11px] text-slate-400">NIM: {{ $log->user->nim }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 align-top">
                                <p class="text-xs font-medium text-slate-700">{{ $log->user?->mentor?->name ?? '-' }}</p>
                            </td>
                            <td class="max-w-md px-6 py-4 align-top">
                                <p class="mb-1 text-xs font-bold text-slate-800">{{ $log->topic ?: 'Kegiatan Magang' }}</p>
                                <p class="line-clamp-2 break-words text-[11px] leading-relaxed text-slate-600">
                                    {{ \Illuminate\Support\Str::limit($log->description, 120) }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-center align-top">
                                <span class="inline-flex rounded-lg border px-2.5 py-1 text-[11px] font-semibold {{ $statusColor }}">
                                    {{ $log->status === 'Ditolak' ? 'Perlu Revisi' : $log->status }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right align-top">
                                <button
                                    type="button"
                                    data-preview-open="logbook-{{ $log->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-amber-400 hover:bg-amber-50"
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
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="mb-3 text-3xl">📝</div>
                                @if ($divisiFilter !== '' || $mentorFilter !== null || $statusFilter !== '' || $cari !== '')
                                    <p class="text-sm font-bold text-slate-700">Tidak ada logbook sesuai filter pada {{ $periodeLabel }}.</p>
                                    <a
                                        href="{{ route('admin.logbooks', ['bulan' => $bulan]) }}"
                                        class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                                    >
                                        Tampilkan Semua Logbook Bulan Ini
                                    </a>
                                @else
                                    <p class="text-sm font-medium text-slate-500">Belum ada logbook yang diisi pada bulan ini.</p>
                                @endif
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
            <nav aria-label="Navigasi halaman monitoring logbook" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-slate-500">
                    Halaman <span class="font-bold text-slate-800">{{ $logbooks->currentPage() }}</span>
                    dari <span class="font-bold text-slate-800">{{ $logbooks->lastPage() }}</span>
                    ({{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} logbook)
                </p>

                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($logbooks->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                    @else
                        <a href="{{ $logbooks->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100">Sebelumnya</a>
                    @endif

                    @if ($awalHal > 1)
                        <a href="{{ $logbooks->url(1) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100">1</a>
                        @if ($awalHal > 2)
                            <span class="px-1 text-xs text-slate-400">…</span>
                        @endif
                    @endif

                    @foreach ($logbooks->getUrlRange($awalHal, $akhirHal) as $nomor => $url)
                        @if ($nomor === $logbooks->currentPage())
                            <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100">{{ $nomor }}</a>
                        @endif
                    @endforeach

                    @if ($akhirHal < $logbooks->lastPage())
                        @if ($akhirHal < $logbooks->lastPage() - 1)
                            <span class="px-1 text-xs text-slate-400">…</span>
                        @endif
                        <a href="{{ $logbooks->url($logbooks->lastPage()) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100">{{ $logbooks->lastPage() }}</a>
                    @endif

                    @if ($logbooks->hasMorePages())
                        <a href="{{ $logbooks->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100">Berikutnya</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>

    {{-- MODAL PREVIEW LOGBOOK (READ-ONLY, MAKS 10 PER HALAMAN) --}}
    @foreach ($logbooks as $log)
        @php
            $statusColor = match ($log->status) {
                'Disetujui' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                'Ditolak' => 'bg-red-50 text-red-600 border-red-200',
                'Menunggu' => 'bg-blue-50 text-blue-600 border-blue-200',
                default => 'bg-gray-50 text-gray-600 border-gray-200',
            };
        @endphp

        <div
            id="modal-preview-logbook-{{ $log->id }}"
            data-preview-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-preview-logbook-{{ $log->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Logbook Peserta</span>
                            <span class="inline-flex rounded-lg border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusColor }}">
                                {{ $log->status === 'Ditolak' ? 'Perlu Revisi' : $log->status }}
                            </span>
                        </div>
                        <h4 id="judul-preview-logbook-{{ $log->id }}" class="mt-1 break-words text-base font-bold text-slate-800">
                            {{ $log->topic ?: 'Kegiatan Magang' }}
                        </h4>
                    </div>

                    <button
                        type="button"
                        data-preview-close
                        aria-label="Tutup preview"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-slate-500 transition hover:bg-gray-100 hover:text-slate-800"
                    >
                        ✕
                    </button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-100 bg-slate-50 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p class="font-semibold text-slate-400">Peserta Magang</p>
                            <p class="mt-1 font-bold text-slate-800">{{ $log->user?->name ?? 'User Dihapus' }}</p>
                            <p class="mt-0.5 text-slate-500">NIM: {{ $log->user?->nim ?? '-' }}</p>
                            <p class="mt-0.5 text-slate-500">Divisi: {{ $log->user?->division?->name ?? 'Tanpa Divisi' }}</p>
                            <p class="mt-0.5 text-slate-500">Mentor: {{ $log->user?->mentor?->name ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="font-semibold text-slate-400">Waktu Kegiatan</p>
                            <p class="mt-1 font-bold text-slate-800">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('l, d F Y') : '-' }}
                            </p>
                            @if ($log->submitted_at)
                                <p class="mt-0.5 text-slate-500">
                                    Dikirim: {{ $log->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                            @if ($log->reviewed_at)
                                <p class="mt-0.5 text-slate-500">
                                    Diperiksa: {{ $log->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-4">
                        <p class="text-xs font-bold text-slate-500">Deskripsi Pekerjaan Harian</p>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $log->description }}</p>
                    </div>

                    @if ($log->mentor_feedback)
                        <div class="rounded-xl border border-red-100 bg-red-50 p-4">
                            <p class="text-xs font-bold text-red-800">Catatan Revisi Mentor</p>
                            <p class="mt-1.5 whitespace-pre-line break-words text-xs leading-6 text-red-700">{{ $log->mentor_feedback }}</p>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                    @if ($log->user && \Illuminate\Support\Facades\Route::has('admin.interns.recap'))
                        <a href="{{ route('admin.interns.recap', $log->user->id) }}" class="text-xs font-bold text-amber-700 hover:underline">
                            Buka Rekap Peserta →
                        </a>
                    @else
                        <span></span>
                    @endif

                    <button
                        type="button"
                        data-preview-close
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-gray-100"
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

            // Kontrol buka/tutup modal preview logbook.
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