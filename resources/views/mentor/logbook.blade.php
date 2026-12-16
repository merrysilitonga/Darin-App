@extends('layouts.mentor-layout')

@section('title', 'Validasi Logbook')
@section('page_title', 'Validasi Logbook & Aktivitas Harian')
@section('page_subtitle', 'Tinjau laporan harian mahasiswa bimbingan dan berikan persetujuan atau catatan revisi.')

@section('content')

@php
    $students = $students ?? collect();
    $mahasiswaFilter = $mahasiswaFilter ?? null;
    $bulanFilter = $bulanFilter ?? '';
    $statusFilter = $statusFilter ?? '';
    $cari = $cari ?? '';

    $isPaginated = $logbooks instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    $totalLogbooks = $ringkasan['total'] ?? ($isPaginated ? $logbooks->total() : collect($logbooks ?? [])->count());
    $pendingCount = $ringkasan['menunggu'] ?? 0;
    $approvedCount = $ringkasan['disetujui'] ?? 0;
    $rejectedCount = $ringkasan['ditolak'] ?? 0;
    $totalMenungguSemua = $totalMenungguSemua ?? $pendingCount;

    $adaFilterAktif = $mahasiswaFilter !== null || $bulanFilter !== '' || $statusFilter !== '' || $cari !== '';

    $queryDasarKartu = array_filter([
        'mahasiswa' => $mahasiswaFilter,
        'bulan' => $bulanFilter !== '' ? $bulanFilter : null,
        'q' => $cari !== '' ? $cari : null,
    ], fn ($v) => $v !== null && $v !== '');

    $labelStatus = [
        '' => 'Semua Status',
        'Menunggu' => 'Menunggu Pemeriksaan',
        'Disetujui' => 'Disetujui',
        'Ditolak' => 'Perlu Revisi',
    ];
@endphp

<div class="space-y-5">

    {{-- NOTIFIKASI --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4">
            <p class="mb-2 text-sm font-semibold text-red-700">
                Logbook belum dapat diproses:
            </p>

            @foreach ($errors->all() as $error)
                <p class="text-xs leading-5 text-red-600">
                    {{ $error }}
                </p>
            @endforeach
        </div>
    @endif

    {{-- HEADER INFORMASI --}}
    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">

            <div>
                <h3 class="text-sm font-semibold leading-6 text-slate-700">
                    Daftar Logbook Masuk
                </h3>

                <p class="mt-1 text-xs font-normal leading-5 text-slate-500">
                    Tinjau laporan kegiatan harian mahasiswa bimbingan melalui tombol Preview,
                    kemudian berikan persetujuan atau catatan revisi.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                {{ $totalMenungguSemua }} Menunggu Pemeriksaan
            </span>

        </div>

    </section>

    {{-- KONDISI BELUM ADA MAHASISWA BIMBINGAN --}}
    @if ($assignmentMissing)

        <section class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-12 text-center">

            <h3 class="text-sm font-semibold text-amber-800">
                Belum Ada Mahasiswa Bimbingan
            </h3>

            <p class="mx-auto mt-2 max-w-lg text-xs leading-6 text-amber-700">
                Belum ada mahasiswa yang ditugaskan kepada akun Mentor ini.
                Silakan hubungi Admin untuk mengatur penugasan mahasiswa.
            </p>

        </section>

    @else

        {{-- FILTER QUERY (?mahasiswa=...&bulan=...&status=...&q=...) --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <form
                id="form-filter-logbook-mentor"
                action="{{ route('mentor.logbook') }}"
                method="GET"
                class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12"
            >
                <div class="xl:col-span-3">
                    <label for="filter-mahasiswa" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Mahasiswa Bimbingan
                    </label>
                    <select
                        id="filter-mahasiswa"
                        name="mahasiswa"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-700 outline-none transition focus:border-[#ffc107] focus:bg-white"
                    >
                        <option value="">Semua Mahasiswa ({{ $students->count() }})</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected((int) $mahasiswaFilter === (int) $student->id)>
                                {{ $student->name }}{{ $student->nim ? ' (' . $student->nim . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="filter-bulan" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Bulan Kegiatan
                    </label>
                    <input
                        type="month"
                        id="filter-bulan"
                        name="bulan"
                        value="{{ $bulanFilter }}"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-700 outline-none transition focus:border-[#ffc107] focus:bg-white"
                    >
                </div>

                <div class="xl:col-span-2">
                    <label for="filter-status" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Status Validasi
                    </label>
                    <select
                        id="filter-status"
                        name="status"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-700 outline-none transition focus:border-[#ffc107] focus:bg-white"
                    >
                        @foreach ($labelStatus as $nilai => $teks)
                            <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>
                                {{ $teks }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-3">
                    <label for="filter-cari" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Cari Topik / Aktivitas / NIM
                    </label>
                    <input
                        type="search"
                        id="filter-cari"
                        name="q"
                        value="{{ $cari }}"
                        maxlength="100"
                        placeholder="Ketik kata kunci lalu tekan Enter..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-700 outline-none transition focus:border-[#ffc107] focus:bg-white"
                    >
                </div>

                <div class="flex items-end gap-2 xl:col-span-2">
                    <button
                        type="submit"
                        class="flex-1 rounded-xl bg-[#ffc107] px-4 py-2.5 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                    >
                        Cari
                    </button>

                    @if ($adaFilterAktif)
                        <a
                            href="{{ route('mentor.logbook') }}"
                            class="rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- STATISTIK INTERAKTIF (klik kartu untuk filter cepat) --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            {{-- TOTAL LOGBOOK --}}
            <a
                href="{{ route('mentor.logbook', $queryDasarKartu) }}"
                class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-[#ffc107] {{ $statusFilter === '' ? 'border-[#ffc107] ring-2 ring-[#ffc107]/25' : 'border-gray-100' }}"
            >
                <p class="text-xs font-medium text-slate-500">
                    Total Logbook Masuk
                </p>

                <h3 class="mt-3 text-3xl font-semibold text-slate-700">
                    {{ $totalLogbooks }}
                </h3>

                <p class="mt-1 text-xs text-slate-400">
                    Seluruh logbook yang sudah dikirim atau diproses.
                </p>
            </a>

            {{-- MENUNGGU --}}
            <a
                href="{{ route('mentor.logbook', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Menunggu' ? null : 'Menunggu'])) }}"
                class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-amber-400 {{ $statusFilter === 'Menunggu' ? 'border-amber-400 ring-2 ring-amber-200' : 'border-amber-100' }}"
            >
                <p class="text-xs font-medium text-slate-500">
                    Menunggu
                </p>

                <h3 class="mt-3 text-3xl font-semibold text-amber-600">
                    {{ $pendingCount }}
                </h3>

                <p class="mt-1 text-xs text-slate-400">
                    Menunggu pemeriksaan Mentor.
                </p>
            </a>

            {{-- DISETUJUI --}}
            <a
                href="{{ route('mentor.logbook', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Disetujui' ? null : 'Disetujui'])) }}"
                class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-emerald-400 {{ $statusFilter === 'Disetujui' ? 'border-emerald-400 ring-2 ring-emerald-200' : 'border-emerald-100' }}"
            >
                <p class="text-xs font-medium text-slate-500">
                    Disetujui
                </p>

                <h3 class="mt-3 text-3xl font-semibold text-emerald-600">
                    {{ $approvedCount }}
                </h3>

                <p class="mt-1 text-xs text-slate-400">
                    Logbook yang sudah disetujui.
                </p>
            </a>

            {{-- DITOLAK --}}
            <a
                href="{{ route('mentor.logbook', array_merge($queryDasarKartu, ['status' => $statusFilter === 'Ditolak' ? null : 'Ditolak'])) }}"
                class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-red-400 {{ $statusFilter === 'Ditolak' ? 'border-red-400 ring-2 ring-red-200' : 'border-red-100' }}"
            >
                <p class="text-xs font-medium text-slate-500">
                    Perlu Revisi
                </p>

                <h3 class="mt-3 text-3xl font-semibold text-red-600">
                    {{ $rejectedCount }}
                </h3>

                <p class="mt-1 text-xs text-slate-400">
                    Logbook yang pernah ditolak.
                </p>
            </a>

        </section>

        {{-- TABEL DAFTAR LOGBOOK + TOMBOL PREVIEW --}}
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

            <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm font-semibold text-slate-700">
                        Daftar Aktivitas Mahasiswa
                    </h3>

                    @if ($statusFilter !== '')
                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                            {{ $labelStatus[$statusFilter] ?? $statusFilter }}
                        </span>
                    @endif
                </div>

                <span class="text-xs text-slate-500">
                    @if ($isPaginated && $logbooks->total() > 0)
                        Menampilkan {{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} logbook
                    @else
                        0 logbook ditemukan
                    @endif
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3.5">Mahasiswa</th>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Topik &amp; Ringkasan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse ($logbooks as $logbook)
                            @php
                                $status = $logbook->status;

                                $statusClass = match ($status) {
                                    'Menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Ditolak' => 'bg-red-50 text-red-700 border-red-200',
                                    default => 'bg-gray-100 text-gray-600 border-gray-200',
                                };

                                $studentName = $logbook->user?->name ?? 'Mahasiswa';

                                $initials = collect(preg_split('/\s+/', trim($studentName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp

                            <tr class="align-top transition hover:bg-amber-50/30">
                                {{-- MAHASISWA --}}
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-xs font-bold text-amber-800">
                                            {{ $initials ?: 'M' }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-800">{{ $studentName }}</p>
                                            <p class="text-[11px] text-slate-400">
                                                NIM: {{ $logbook->user?->nim ?? '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- TANGGAL --}}
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="text-xs font-semibold text-slate-700">
                                        {{ $logbook->date?->translatedFormat('D, d M Y') ?? '-' }}
                                    </p>
                                    @if ($logbook->submitted_at)
                                        <p class="mt-1 text-[11px] text-slate-400">
                                            Dikirim {{ $logbook->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        </p>
                                    @endif
                                </td>

                                {{-- TOPIK & RINGKASAN --}}
                                <td class="max-w-md px-5 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $logbook->topic ?: 'Kegiatan Magang' }}
                                    </p>
                                    <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">
                                        {{ \Illuminate\Support\Str::limit($logbook->description, 110) }}
                                    </p>
                                </td>

                                {{-- STATUS --}}
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-full border px-3 py-1 text-[11px] font-semibold {{ $statusClass }}">
                                        @if ($status === 'Menunggu')
                                            Menunggu Pemeriksaan
                                        @elseif ($status === 'Disetujui')
                                            Disetujui
                                        @elseif ($status === 'Ditolak')
                                            Perlu Revisi
                                        @else
                                            {{ $status }}
                                        @endif
                                    </span>
                                </td>

                                {{-- AKSI PREVIEW --}}
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <button
                                        type="button"
                                        data-preview-open="{{ $logbook->id }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $status === 'Menunggu'
                                            ? 'bg-[#ffc107] text-[#191712] shadow-sm hover:bg-amber-400'
                                            : 'border border-gray-200 bg-white text-slate-700 hover:bg-gray-50' }}"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        {{ $status === 'Menunggu' ? 'Preview & Validasi' : 'Preview' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    @if ($adaFilterAktif)
                                        <h3 class="text-sm font-semibold text-slate-700">
                                            Tidak Ada Logbook Sesuai Filter
                                        </h3>

                                        <p class="mx-auto mt-2 max-w-lg text-xs leading-6 text-slate-500">
                                            Coba ubah pilihan mahasiswa, bulan, status, atau kata kunci pencarian.
                                        </p>

                                        <a
                                            href="{{ route('mentor.logbook') }}"
                                            class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                                        >
                                            Tampilkan Semua Logbook
                                        </a>
                                    @else
                                        <h3 class="text-sm font-semibold text-slate-700">
                                            Belum Ada Logbook Masuk
                                        </h3>

                                        <p class="mx-auto mt-2 max-w-lg text-xs leading-6 text-slate-500">
                                            Belum ada logbook yang dikirimkan oleh mahasiswa bimbingan Anda.
                                            Logbook yang sudah dikirim akan muncul di halaman ini.
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION (PAGING 10 BARIS / HALAMAN) --}}
            @if ($isPaginated && $logbooks->hasPages())
                <nav
                    aria-label="Navigasi halaman logbook"
                    class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6"
                >
                    <p class="text-xs text-slate-500">
                        Halaman <span class="font-bold text-slate-800">{{ $logbooks->currentPage() }}</span>
                        dari <span class="font-bold text-slate-800">{{ $logbooks->lastPage() }}</span>
                        ({{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} logbook)
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($logbooks->onFirstPage())
                            <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">
                                Sebelumnya
                            </span>
                        @else
                            <a
                                href="{{ $logbooks->previousPageUrl() }}"
                                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100"
                            >
                                Sebelumnya
                            </a>
                        @endif

                        @foreach ($logbooks->getUrlRange(1, $logbooks->lastPage()) as $nomor => $url)
                            @if ($nomor === $logbooks->currentPage())
                                <span
                                    aria-current="page"
                                    class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm"
                                >
                                    {{ $nomor }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100"
                                >
                                    {{ $nomor }}
                                </a>
                            @endif
                        @endforeach

                        @if ($logbooks->hasMorePages())
                            <a
                                href="{{ $logbooks->nextPageUrl() }}"
                                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-gray-100"
                            >
                                Berikutnya
                            </a>
                        @else
                            <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">
                                Berikutnya
                            </span>
                        @endif
                    </div>
                </nav>
            @endif

        </section>

        {{-- MODAL PREVIEW LOGBOOK MAHASISWA (maksimal 10 per halaman) --}}
        @foreach ($logbooks as $logbook)
            @php
                $status = $logbook->status;
                $studentName = $logbook->user?->name ?? 'Mahasiswa';
                $statusClass = match ($status) {
                    'Menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Ditolak' => 'bg-red-50 text-red-700 border-red-200',
                    default => 'bg-gray-100 text-gray-600 border-gray-200',
                };
            @endphp

            <div
                id="modal-preview-logbook-{{ $logbook->id }}"
                data-preview-modal
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-preview-{{ $logbook->id }}"
                class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
            >
                <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">

                    {{-- HEADER MODAL --}}
                    <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">
                                    Preview Logbook Mahasiswa
                                </span>
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusClass }}">
                                    @if ($status === 'Menunggu')
                                        Menunggu Pemeriksaan
                                    @elseif ($status === 'Disetujui')
                                        Disetujui
                                    @elseif ($status === 'Ditolak')
                                        Perlu Revisi
                                    @else
                                        {{ $status }}
                                    @endif
                                </span>
                            </div>

                            <h4 id="judul-preview-{{ $logbook->id }}" class="mt-1 break-words text-base font-bold text-slate-800">
                                {{ $logbook->topic ?: 'Kegiatan Magang' }}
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

                    {{-- ISI MODAL --}}
                    <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">

                        {{-- INFO MAHASISWA & TANGGAL --}}
                        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-100 bg-slate-50 p-4 text-xs sm:grid-cols-2">
                            <div>
                                <p class="font-semibold text-slate-400">Nama Mahasiswa</p>
                                <p class="mt-0.5 font-bold text-slate-800">{{ $studentName }}</p>
                                <p class="mt-0.5 text-slate-500">NIM: {{ $logbook->user?->nim ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="font-semibold text-slate-400">Tanggal Kegiatan</p>
                                <p class="mt-0.5 font-bold text-slate-800">
                                    {{ $logbook->date?->translatedFormat('l, d F Y') ?? '-' }}
                                </p>
                                @if ($logbook->submitted_at)
                                    <p class="mt-0.5 text-slate-500">
                                        Dikirim: {{ $logbook->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- DESKRIPSI LENGKAP --}}
                        <div class="rounded-xl border border-gray-100 bg-white p-4">
                            <p class="text-xs font-semibold text-slate-500">
                                Deskripsi Pekerjaan Harian
                            </p>
                            <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $logbook->description }}</p>
                        </div>

                        {{-- CATATAN REVISI JIKA DITOLAK --}}
                        @if ($status === 'Ditolak' && $logbook->mentor_feedback)
                            <div class="rounded-xl border border-red-100 bg-red-50 p-4">
                                <p class="text-xs font-semibold text-red-800">
                                    Catatan Revisi Mentor
                                </p>
                                <p class="mt-2 whitespace-pre-line break-words text-xs leading-6 text-red-700">{{ $logbook->mentor_feedback }}</p>
                            </div>
                        @endif

                        {{-- WAKTU PEMERIKSAAN --}}
                        @if ($status === 'Disetujui' && $logbook->reviewed_at)
                            <p class="text-xs text-emerald-700">
                                Logbook telah diperiksa pada
                                {{ $logbook->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
                            </p>
                        @elseif ($status === 'Ditolak' && $logbook->reviewed_at)
                            <p class="text-xs text-slate-500">
                                Pemeriksaan terakhir:
                                {{ $logbook->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
                            </p>
                        @endif

                        {{-- FORM VALIDASI MENTOR (KHUSUS STATUS MENUNGGU) --}}
                        @if ($status === 'Menunggu')
                            <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 md:grid-cols-2">
                                {{-- SETUJUI --}}
                                <form
                                    action="{{ route('mentor.logbook.approve', $logbook->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menyetujui logbook mahasiswa ini?')"
                                    class="flex flex-col justify-between rounded-xl border border-emerald-100 bg-emerald-50/40 p-4"
                                >
                                    @csrf
                                    <p class="mb-3 text-xs leading-5 text-slate-600">
                                        Pastikan isi laporan kegiatan telah sesuai sebelum menyetujui.
                                    </p>
                                    <button
                                        type="submit"
                                        class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-700"
                                    >
                                        Setujui Logbook
                                    </button>
                                </form>

                                {{-- TOLAK / REVISI --}}
                                <form
                                    action="{{ route('mentor.logbook.reject', $logbook->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin meminta revisi logbook ini?')"
                                    class="space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4"
                                >
                                    @csrf
                                    <div>
                                        <label
                                            for="mentor_feedback_{{ $logbook->id }}"
                                            class="mb-1.5 block text-xs font-semibold text-slate-700"
                                        >
                                            Catatan Revisi Mentor
                                            <span class="text-red-500">*</span>
                                        </label>
                                        <textarea
                                            id="mentor_feedback_{{ $logbook->id }}"
                                            name="mentor_feedback"
                                            rows="3"
                                            maxlength="2000"
                                            required
                                            placeholder="Jelaskan bagian yang perlu diperbaiki oleh mahasiswa..."
                                            class="w-full resize-y rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs leading-5 text-slate-700 outline-none transition focus:border-amber-400 focus:ring-2 focus:ring-amber-100"
                                        ></textarea>
                                    </div>
                                    <button
                                        type="submit"
                                        class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-red-700"
                                    >
                                        Tolak dan Minta Revisi
                                    </button>
                                </form>
                            </div>
                        @endif

                    </div>

                    {{-- FOOTER MODAL --}}
                    <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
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
                const form = document.getElementById('form-filter-logbook-mentor');

                // Auto-submit saat filter dropdown atau bulan diubah.
                ['filter-mahasiswa', 'filter-bulan', 'filter-status'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el && form) {
                        el.addEventListener('change', function () {
                            form.submit();
                        });
                    }
                });

                // Kontrol buka/tutup modal preview logbook.
                const bukaModal = function (id) {
                    const modal = document.getElementById('modal-preview-logbook-' + id);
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

    @endif

</div>
@endsection