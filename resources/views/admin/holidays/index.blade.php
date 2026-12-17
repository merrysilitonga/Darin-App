@extends('layouts.admin-layout')

@section('title', 'Kalender Hari Libur')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <header class="border-b border-slate-200/80 pb-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="min-w-0">
                <div class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                    Pengelolaan Kalender &middot; Kementerian ESDM
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl">
                    Kalender Hari Libur
                </h1>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    Kelola tanggal libur nasional dan hari khusus ESDM untuk sistem DARIN.
                </p>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <a
                    href="#form-impor"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-slate-300 hover:bg-slate-50 sm:text-sm"
                >
                    <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <span>Impor CSV</span>
                </a>

                <a
                    href="#form-tambah"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#F59E0B] px-4 py-2.5 text-xs font-bold text-slate-950 shadow-lg shadow-amber-500/20 transition hover:bg-amber-400 sm:text-sm"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>+ Tambah Hari Libur</span>
                </a>
            </div>
        </div>
    </header>

    {{-- SINKRON OTOMATIS DARI INTERNET --}}
    <div class="flex flex-col gap-4 rounded-2xl border {{ $sinkronAktif ? 'border-emerald-200 bg-emerald-50/80' : 'border-slate-200 bg-slate-50' }} p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <div class="flex items-start gap-3.5 text-sm {{ $sinkronAktif ? 'text-emerald-950' : 'text-slate-700' }}">
            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $sinkronAktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
            </span>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-bold">
                        Libur nasional &amp; cuti bersama {{ $sinkronAktif ? 'diambil otomatis dari internet' : '(sinkron otomatis dimatikan)' }}
                    </p>
                    @if ($sinkronAktif)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @endif
                </div>

                <p class="mt-1 text-xs leading-5 {{ $sinkronAktif ? 'text-emerald-800' : 'text-slate-500' }}">
                    Sabtu &amp; Minggu otomatis libur. Tanggal merah Senin&ndash;Jumat diperbarui sekali sehari.
                    Libur khusus ESDM tetap ditambahkan manual.
                    @if ($sinkronTerakhir)
                        <span class="mt-1 block font-medium tabular-nums">
                            Terakhir: {{ \Carbon\Carbon::parse($sinkronTerakhir['waktu'])->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            &middot; {{ $sinkronTerakhir['berhasil'] ? 'berhasil' : 'gagal (memakai data yang sudah tersimpan)' }}
                        </span>
                    @else
                        <span class="mt-1 block font-medium">Belum pernah diambil.</span>
                    @endif
                </p>
            </div>
        </div>

        @if ($sinkronAktif)
            <form action="{{ route('admin.holidays.sinkron') }}" method="POST" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 sm:w-auto"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                    <span>Perbarui Sekarang</span>
                </button>
            </form>
        @endif
    </div>

    {{-- NOTIFIKASI --}}
    @if (session('success'))
        <div role="status" class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm font-medium text-emerald-800 shadow-2xs">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm font-medium text-rose-800 shadow-2xs">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-2xs">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div>
                <p class="mb-1.5 font-bold">Periksa kembali data yang dimasukkan:</p>
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- RINGKASAN KPI --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="darin-card relative overflow-hidden p-5">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#F59E0B]"></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Hari Libur</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{{ $totalHolidays }}</p>
                    <p class="mt-1 text-xs text-slate-400">Data pada tahun {{ $tahun }}</p>
                </div>
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
            </div>
        </div>

        <div class="darin-card relative overflow-hidden p-5">
            <div class="absolute inset-y-0 left-0 w-1 bg-emerald-500"></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Hari Libur Aktif</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-600 tabular-nums">{{ $activeHolidays }}</p>
                    <p class="mt-1 text-xs text-slate-400">Diberlakukan oleh sistem</p>
                </div>
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
        </div>

        <div class="darin-card relative overflow-hidden p-5">
            <div class="absolute inset-y-0 left-0 w-1 bg-slate-400"></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Hari Libur Nonaktif</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-500 tabular-nums">{{ $inactiveHolidays }}</p>
                    <p class="mt-1 text-xs text-slate-400">Tidak diberlakukan oleh sistem</p>
                </div>
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 ring-1 ring-slate-200/70">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                </div>
            </div>
        </div>
    </section>

    {{-- FORM TAMBAH --}}
    <section id="form-tambah" class="darin-card scroll-mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 class="text-base font-extrabold text-slate-900 sm:text-lg">Tambah Hari Libur</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                Isi satu tanggal, atau isi juga tanggal selesai untuk mencatat rentang
                (mis. cuti bersama). Tanggal yang sudah terdaftar otomatis dilewati.
            </p>
        </div>

        <form action="{{ route('admin.holidays.store') }}" method="POST" class="space-y-4 p-5 sm:p-6">
            @csrf

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                <div>
                    <label for="date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        id="date"
                        name="date"
                        value="{{ old('date') }}"
                        required
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >
                </div>

                <div>
                    <label for="end_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Tanggal Selesai <span class="font-normal normal-case tracking-normal text-slate-400">(opsional, maks. 31 hari)</span>
                    </label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="{{ old('end_date') }}"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >
                    <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600">
                        <input type="hidden" name="skip_weekend" value="0">
                        <input
                            type="checkbox"
                            name="skip_weekend"
                            value="1"
                            {{ old('skip_weekend', '1') == '1' ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400"
                        >
                        <span>Lewati Sabtu &amp; Minggu pada rentang tanggal</span>
                    </label>
                </div>

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Nama Hari Libur <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        maxlength="150"
                        required
                        placeholder="Contoh: Hari Kemerdekaan Republik Indonesia"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >
                </div>

                <div>
                    <label for="type" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Jenis Hari Libur <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="type"
                        name="type"
                        required
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >
                        <option value="Nasional" {{ old('type', 'Nasional') === 'Nasional' ? 'selected' : '' }}>
                            Libur Nasional
                        </option>
                        <option value="Khusus ESDM" {{ old('type') === 'Khusus ESDM' ? 'selected' : '' }}>
                            Libur Khusus ESDM
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Status Pemberlakuan
                    </label>

                    <div class="flex h-[42px] items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            id="is_active"
                            name="is_active"
                            value="1"
                            {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400"
                        >
                        <label for="is_active" class="cursor-pointer text-sm font-medium text-slate-700">
                            Aktifkan hari libur
                        </label>
                    </div>
                </div>

            </div>

            <div>
                <label for="description" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Keterangan
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="2000"
                    placeholder="Tambahkan keterangan apabila diperlukan..."
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                >{{ old('description') }}</textarea>
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-4">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#0B0F17] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800"
                >
                    <span>Simpan Hari Libur</span>
                </button>
            </div>
        </form>
    </section>

    {{-- IMPOR CSV --}}
    <section id="form-impor" class="darin-card scroll-mt-6 overflow-hidden">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-start sm:px-6">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 sm:text-lg">Impor Hari Libur dari CSV</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500 sm:text-sm">
                    Kolom: <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-700">tanggal;nama;jenis;keterangan;aktif</code>.
                    Tanggal format <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-700">YYYY-MM-DD</code> atau
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-700">DD/MM/YYYY</code>, jenis <b class="text-slate-700">Nasional</b> atau <b class="text-slate-700">Khusus ESDM</b>,
                    aktif <b class="text-slate-700">1</b>/<b class="text-slate-700">0</b> (kosong = aktif). Pemisah <b class="text-slate-700">;</b> atau <b class="text-slate-700">,</b>.
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    Jika ada baris yang salah, tidak ada data yang disimpan. Tanggal yang sudah terdaftar otomatis dilewati.
                </p>
            </div>

            <a
                href="{{ route('admin.holidays.template') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-bold text-amber-900 transition hover:bg-amber-100 sm:text-sm"
            >
                <svg class="h-4 w-4 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Unduh Template</span>
            </a>
        </div>

        <div class="p-5 sm:p-6">
            @if ($errors->import->any())
                <div role="alert" class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="mb-2 font-bold">Impor dibatalkan. Perbaiki baris berikut lalu unggah ulang:</p>
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->import->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                action="{{ route('admin.holidays.import') }}"
                method="POST"
                enctype="multipart/form-data"
                class="flex flex-col gap-3 sm:flex-row sm:items-center"
            >
                @csrf

                <input
                    type="file"
                    name="file"
                    accept=".csv,text/csv"
                    required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-700 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#0B0F17] file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-slate-800"
                >

                <button
                    type="submit"
                    class="shrink-0 rounded-xl bg-[#0B0F17] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800"
                >
                    Impor Data
                </button>
            </form>
        </div>
    </section>

    {{-- KALENDER BULANAN --}}
    <section id="kalender" class="darin-card scroll-mt-6 overflow-hidden">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 sm:text-lg">Kalender {{ $calendar['label'] }}</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                    Tampilan bulanan hari libur. Arahkan kursor ke tanggal untuk melihat keterangan.
                </p>
            </div>

            <div class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 p-1">
                @if ($calendar['prev'])
                    <a
                        href="{{ route('admin.holidays', $calendar['prev']) }}#kalender"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-sm font-bold text-slate-600 transition hover:bg-white hover:text-slate-900 hover:shadow-2xs"
                        aria-label="Bulan sebelumnya"
                    >‹</a>
                @endif

                <a
                    href="{{ route('admin.holidays') }}#kalender"
                    class="rounded-lg px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-white hover:text-slate-900 hover:shadow-2xs"
                >
                    Bulan ini
                </a>

                @if ($calendar['next'])
                    <a
                        href="{{ route('admin.holidays', $calendar['next']) }}#kalender"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-sm font-bold text-slate-600 transition hover:bg-white hover:text-slate-900 hover:shadow-2xs"
                        aria-label="Bulan berikutnya"
                    >›</a>
                @endif
            </div>
        </div>

        <div class="p-5 sm:p-6">
            <div class="overflow-x-auto">
                <div class="min-w-[640px]">
                    <div
                        class="mb-1.5 grid grid-cols-7 gap-1.5 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500"
                        style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px"
                    >
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $namaHari)
                            <div class="rounded-lg bg-slate-50 py-2 {{ $loop->index >= 5 ? 'text-rose-500' : '' }}">{{ $namaHari }}</div>
                        @endforeach
                    </div>

                    <div
                        class="grid grid-cols-7 gap-1.5"
                        style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px"
                    >
                        @foreach ($calendar['weeks'] as $week)
                            @foreach ($week as $cell)
                                @php
                                    $libur = $cell['holiday'];

                                    if (!$cell['in_month']) {
                                        $cellClass = 'border-slate-100 bg-slate-50/50 text-slate-300';
                                    } elseif ($libur && $libur->is_active) {
                                        $cellClass = $libur->type === 'Nasional'
                                            ? 'border-sky-200 bg-sky-50/90 text-sky-900'
                                            : 'border-indigo-200 bg-indigo-50/90 text-indigo-900';
                                    } elseif ($libur) {
                                        $cellClass = 'border-dashed border-slate-300 bg-slate-50 text-slate-500';
                                    } elseif ($cell['is_weekend']) {
                                        $cellClass = 'border-rose-100/80 bg-rose-50/40 text-rose-400';
                                    } else {
                                        $cellClass = 'border-slate-200/70 bg-white text-slate-700';
                                    }
                                @endphp

                                <div
                                    style="min-height:80px"
                                    class="min-h-[80px] rounded-xl border p-2 text-left text-xs transition {{ $cellClass }} {{ $cell['is_today'] ? 'ring-2 ring-[#F59E0B] ring-offset-1' : '' }}"
                                    @if ($libur && $cell['in_month'])
                                        title="{{ $libur->name }} ({{ $libur->type }}{{ $libur->is_active ? '' : ', nonaktif' }}){{ $libur->description ? ' — ' . $libur->description : '' }}"
                                    @endif
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold tabular-nums {{ $cell['is_today'] ? 'inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#0B0F17] text-[11px] text-[#F59E0B]' : '' }}">
                                            {{ $cell['date']->day }}
                                        </span>
                                    </div>

                                    @if ($libur && $cell['in_month'])
                                        <p class="mt-1.5 line-clamp-2 text-[11px] font-semibold leading-tight">
                                            {{ $libur->name }}
                                        </p>
                                        @unless ($libur->is_active)
                                            <p class="mt-0.5 text-[10px] font-bold uppercase text-slate-400">Nonaktif</p>
                                        @endunless
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- LEGENDA --}}
            <div class="mt-4 flex flex-wrap gap-4 text-xs font-medium text-slate-500">
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-sky-200 bg-sky-50"></span> Nasional</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-indigo-200 bg-indigo-50"></span> Khusus ESDM</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-dashed border-slate-300 bg-slate-50"></span> Nonaktif</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-rose-100 bg-rose-50"></span> Sabtu/Minggu</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded ring-2 ring-[#F59E0B]"></span> Hari ini</span>
            </div>

            {{-- RINGKASAN LIBUR BULAN INI --}}
            @if ($calendar['holidays']->isNotEmpty())
                <ul class="mt-4 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                    @foreach ($calendar['holidays'] as $libur)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full {{ !$libur->is_active ? 'bg-slate-300' : ($libur->type === 'Nasional' ? 'bg-sky-500' : 'bg-indigo-500') }}"></span>
                                <span class="font-semibold {{ $libur->is_active ? 'text-slate-800' : 'text-slate-400 line-through' }}">
                                    {{ $libur->name }}
                                </span>
                            </div>
                            <span class="text-xs font-medium text-slate-500 sm:text-sm">
                                {{ $libur->date->locale('id')->translatedFormat('l, d F Y') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-400 sm:text-sm">
                    Tidak ada hari libur tercatat pada bulan ini.
                </p>
            @endif
        </div>
    </section>

    {{-- FILTER DAN DAFTAR --}}
    <section class="darin-card overflow-hidden">

        <div class="border-b border-slate-100 p-5 sm:px-6">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 sm:text-lg">Daftar Hari Libur</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Daftar hari libur yang tercatat pada kalender DARIN.
                    </p>
                </div>

                <form
                    action="{{ route('admin.holidays') }}"
                    method="GET"
                    class="flex flex-col gap-2 sm:flex-row"
                >
                    <input
                        type="number"
                        name="tahun"
                        value="{{ $tahun }}"
                        min="2000"
                        max="2100"
                        placeholder="Tahun"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-800 tabular-nums outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 sm:w-28"
                    >

                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari hari libur..."
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 sm:w-56"
                    >

                    <button
                        type="submit"
                        class="rounded-xl bg-[#F59E0B] px-4 py-2 text-sm font-bold text-slate-950 shadow-xs transition hover:bg-amber-400"
                    >
                        Filter
                    </button>

                    <a
                        href="{{ route('admin.holidays') }}"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Reset
                    </a>
                </form>
            </div>
        </div>

        {{-- TABEL --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">

                <thead class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">No.</th>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Nama Hari Libur</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Keterangan</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">

                    @forelse ($holidays as $index => $holiday)
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="px-5 py-4 text-slate-400 tabular-nums">
                                {{ $holidays->firstItem() + $index }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-700 tabular-nums">
                                {{ $holiday->date->format('d-m-Y') }}
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-900">
                                    {{ $holiday->name }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                @if ($holiday->type === 'Nasional')
                                    <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-200">
                                        Nasional
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                        {{ $holiday->type }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                @if ($holiday->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500 ring-1 ring-inset ring-slate-200">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <td class="max-w-xs px-5 py-4 text-xs text-slate-500 sm:text-sm">
                                {{ $holiday->description ?: '-' }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    <details class="relative">
                                        <summary class="cursor-pointer list-none rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100">
                                            Edit
                                        </summary>

                                        <div class="absolute right-0 z-30 mt-2 w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-2xl sm:w-96">
                                            <div class="bg-[#0B0F17] px-4 py-3 text-white">
                                                <h3 class="text-sm font-bold text-white">Edit Hari Libur</h3>
                                                <p class="text-[11px] text-slate-400">Perbarui tanggal, jenis, atau status pemberlakuan.</p>
                                            </div>

                                            <form
                                                action="{{ route('admin.holidays.update', $holiday->id) }}"
                                                method="POST"
                                                class="space-y-3 p-4"
                                            >
                                                @csrf
                                                @method('PUT')

                                                <div>
                                                    <label class="mb-1 block text-xs font-bold text-slate-600">
                                                        Tanggal
                                                    </label>
                                                    <input
                                                        type="date"
                                                        name="date"
                                                        value="{{ $holiday->date->format('Y-m-d') }}"
                                                        required
                                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-800 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                                    >
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-xs font-bold text-slate-600">
                                                        Nama Hari Libur
                                                    </label>
                                                    <input
                                                        type="text"
                                                        name="name"
                                                        value="{{ $holiday->name }}"
                                                        maxlength="150"
                                                        required
                                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-800 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                                    >
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-xs font-bold text-slate-600">
                                                        Jenis
                                                    </label>
                                                    <select
                                                        name="type"
                                                        required
                                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                                    >
                                                        <option value="Nasional" {{ $holiday->type === 'Nasional' ? 'selected' : '' }}>
                                                            Libur Nasional
                                                        </option>
                                                        <option value="Khusus ESDM" {{ $holiday->type === 'Khusus ESDM' ? 'selected' : '' }}>
                                                            Libur Khusus ESDM
                                                        </option>
                                                    </select>
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-xs font-bold text-slate-600">
                                                        Keterangan
                                                    </label>
                                                    <textarea
                                                        name="description"
                                                        rows="3"
                                                        maxlength="2000"
                                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-800 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                                    >{{ $holiday->description }}</textarea>
                                                </div>

                                                <div class="flex items-center gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input
                                                        type="checkbox"
                                                        id="holiday-active-{{ $holiday->id }}"
                                                        name="is_active"
                                                        value="1"
                                                        {{ $holiday->is_active ? 'checked' : '' }}
                                                        class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400"
                                                    >
                                                    <label
                                                        for="holiday-active-{{ $holiday->id }}"
                                                        class="cursor-pointer text-xs font-medium text-slate-700"
                                                    >
                                                        Aktifkan hari libur
                                                    </label>
                                                </div>

                                                <button
                                                    type="submit"
                                                    class="w-full rounded-xl bg-[#0B0F17] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800"
                                                >
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form
                                        action="{{ route('admin.holidays.destroy', $holiday->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus data hari libur ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100"
                                        >
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-800">
                                        Belum ada data hari libur
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                                        Belum ada data yang sesuai dengan tahun atau pencarian yang dipilih.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($holidays->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $holidays->links() }}
            </div>
        @endif

    </section>

    <p class="text-xs leading-relaxed text-slate-400">
        Catatan: Data kalender hari libur dikelola oleh Admin/HR. Pastikan tanggal dan jenis hari libur
        sudah sesuai sebelum mengaktifkannya.
    </p>

</div>
@endsection