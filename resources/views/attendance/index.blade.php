<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Absensi Harian - DARIN</title>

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

        button:disabled {
            cursor: not-allowed;
        }

        video,
        #previewFoto {
            background: #0B0F17;
        }
    </style>
</head>

<body class="min-h-screen bg-[#F8FAFC] text-sm text-slate-700 antialiased">

<div class="flex min-h-screen">

    {{-- SIDEBAR DARIN --}}
    @include('layouts.sidebar')

    @php
        $attendanceComplete = $attendance && $attendance->clock_out;
        $clockInFormatted = ($attendance && $attendance->clock_in)
            ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i')
            : null;
        $clockOutFormatted = ($attendance && $attendance->clock_out)
            ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i')
            : null;
    @endphp

    {{-- KONTEN UTAMA --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 md:px-8 md:py-8 lg:px-10">

            {{-- HEADER & JAM REALTIME --}}
            <header class="mb-6 border-b border-slate-200/80 pb-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                            Portal Mahasiswa &middot; Kementerian ESDM
                        </div>

                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 md:text-3xl">
                            Portal Absensi Harian
                        </h1>

                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                            Lakukan absensi harian dengan verifikasi foto selfie dan lokasi GPS.
                        </p>
                    </div>

                    {{-- KARTU JAM DIGITAL --}}
                    <div class="flex shrink-0 items-center gap-3 self-start rounded-2xl border border-white/10 bg-[#0B0F17] px-4 py-3 text-white shadow-md sm:self-auto">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F59E0B]/15 text-[#F59E0B]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </div>
                        <div class="leading-tight">
                            <p id="jamRealtime" class="text-lg font-extrabold tracking-tight text-white tabular-nums">
                                {{ $now->format('H:i:s') }} <span class="text-xs font-bold text-[#F59E0B]">WIB</span>
                            </p>
                            <p class="mt-0.5 text-[11px] font-medium text-slate-400">
                                {{ $now->translatedFormat('l, d M Y') }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- TIMELINE PROGRES ABSENSI HARI INI --}}
                <div class="mt-5 grid grid-cols-3 gap-2.5 sm:gap-4">
                    {{-- Step 1: Masuk --}}
                    <div class="rounded-2xl border px-3.5 py-3 {{ $attendance ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70' }}">
                        <div class="flex items-center gap-2">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-extrabold {{ $attendance ? 'bg-emerald-600 text-white' : 'bg-[#F59E0B] text-slate-950' }}">
                                {{ $attendance ? '✓' : '1' }}
                            </span>
                            <span class="truncate text-[11px] font-bold uppercase tracking-wider {{ $attendance ? 'text-emerald-800' : 'text-amber-900' }}">
                                Absen Masuk
                            </span>
                        </div>
                        <p class="mt-1.5 text-sm font-extrabold tabular-nums {{ $attendance ? 'text-emerald-900' : 'text-slate-800' }}">
                            {{ $clockInFormatted ? $clockInFormatted . ' WIB' : ($todayLeave ? $todayLeave->request_type : 'Belum masuk') }}
                        </p>
                    </div>

                    {{-- Step 2: Metode --}}
                    <div class="rounded-2xl border px-3.5 py-3 {{ $attendance ? 'border-slate-200 bg-white' : 'border-slate-200/80 bg-white/70' }}">
                        <div class="flex items-center gap-2">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-extrabold {{ $attendance ? 'bg-slate-900 text-amber-400' : 'bg-slate-200 text-slate-500' }}">
                                2
                            </span>
                            <span class="truncate text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                Metode Kerja
                            </span>
                        </div>
                        <p class="mt-1.5 truncate text-sm font-extrabold text-slate-900">
                            @if($attendance)
                                {{ $attendance->work_location ?: 'WFO / Kantor' }}
                            @elseif($isFriday)
                                Jumat (WFO/WFA)
                            @else
                                WFO / Dinas Luar
                            @endif
                        </p>
                    </div>

                    {{-- Step 3: Pulang --}}
                    <div class="rounded-2xl border px-3.5 py-3 {{ $attendanceComplete ? 'border-emerald-200 bg-emerald-50/70' : ($attendance ? 'border-amber-200 bg-amber-50/70' : 'border-slate-200/80 bg-white/70') }}">
                        <div class="flex items-center gap-2">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-extrabold {{ $attendanceComplete ? 'bg-emerald-600 text-white' : ($attendance ? 'bg-[#F59E0B] text-slate-950' : 'bg-slate-200 text-slate-500') }}">
                                {{ $attendanceComplete ? '✓' : '3' }}
                            </span>
                            <span class="truncate text-[11px] font-bold uppercase tracking-wider {{ $attendanceComplete ? 'text-emerald-800' : ($attendance ? 'text-amber-900' : 'text-slate-500') }}">
                                Absen Pulang
                            </span>
                        </div>
                        <p class="mt-1.5 text-sm font-extrabold tabular-nums {{ $attendanceComplete ? 'text-emerald-900' : 'text-slate-800' }}">
                            {{ $clockOutFormatted ? $clockOutFormatted . ' WIB' : ($attendance ? 'Menunggu pulang' : '-') }}
                        </p>
                    </div>
                </div>
            </header>

            {{-- PESAN SUKSES --}}
            @if(session('success'))
                <div
                    role="status"
                    class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-2xs"
                >
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            {{-- PESAN ERROR --}}
            @if(session('error'))
                <div
                    role="alert"
                    class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-2xs"
                >
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            {{-- VALIDASI (error form izin tampil di dalam form izin sendiri) --}}
            @if($errors->any() && old('_form') !== 'izin')
                <div
                    role="alert"
                    class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-800 shadow-2xs"
                >
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div>
                        <p class="mb-1.5 font-bold">Terjadi kesalahan:</p>
                        <ul class="list-inside list-disc space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- PENGAJUAN IZIN / SAKIT: di atas agar langsung terlihat tanpa scroll --}}
            @include('partials.form-izin')

            {{-- INFO HARI LIBUR --}}
            @include('partials.holiday-info')

            {{-- SECTION ABSENSI --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2" id="section-absen">

                {{-- KOLOM 1: KAMERA DAN FORM ABSENSI --}}
                <section class="darin-card flex flex-col items-center p-5 sm:p-6">

                    <div class="mb-5 flex w-full items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <h2 class="flex items-center gap-2.5 text-base font-bold text-slate-900">
                            <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-[#0B0F17] text-xs font-extrabold text-[#F59E0B]">1</span>
                            <span>
                                {{ $attendanceComplete
                                    ? 'Absensi Hari Ini Selesai'
                                    : ($attendance
                                        ? 'Ambil Selfie untuk Absen Pulang'
                                        : 'Ambil Selfie') }}
                            </span>
                        </h2>

                        @if(!$attendanceComplete && ($attendance || $canClockInLocation))
                            <span id="badgeKameraMode" class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                                Kamera Aktif
                            </span>
                        @endif
                    </div>

                    {{-- ABSENSI SUDAH LENGKAP --}}
                    @if($attendanceComplete)

                        <div class="mx-auto flex aspect-[3/4] w-full max-w-sm flex-col items-center justify-center rounded-2xl border border-emerald-200 bg-gradient-to-b from-emerald-50 to-white p-6 text-center text-emerald-800">
                            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 shadow-inner">
                                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            </div>

                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-emerald-700">
                                Selesai
                            </span>

                            <p class="mt-3 text-base font-extrabold text-slate-900">
                                Anda sudah absen hari ini
                            </p>

                            <div class="mt-5 grid w-full grid-cols-2 gap-3">
                                <div class="rounded-xl border border-emerald-200/80 bg-white p-3">
                                    <p class="text-[11px] font-semibold text-slate-400">Jam masuk</p>
                                    <p class="mt-1 text-base font-extrabold text-emerald-700 tabular-nums">
                                        {{ $clockInFormatted ?? '-' }} WIB
                                    </p>
                                </div>
                                <div class="rounded-xl border border-emerald-200/80 bg-white p-3">
                                    <p class="text-[11px] font-semibold text-slate-400">Jam pulang</p>
                                    <p class="mt-1 text-base font-extrabold text-emerald-700 tabular-nums">
                                        {{ $clockOutFormatted ?? '-' }} WIB
                                    </p>
                                </div>
                            </div>
                        </div>

                    {{-- LOKASI KANTOR BELUM TERSEDIA --}}
                    @elseif(!$attendance && !$canClockInLocation)

                        <div class="w-full rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            </div>

                            <h3 class="mt-3 text-base font-bold text-amber-950">
                                Lokasi Kantor Belum Tersedia
                            </h3>

                            <p class="mt-2 text-sm leading-6 text-amber-800">
                                Akun Anda belum ditetapkan ke lokasi kantor yang aktif.
                                Hubungi Admin/HR agar lokasi dan radius absensi ditetapkan
                                sebelum melakukan absensi masuk.
                            </p>
                        </div>

                    {{-- KAMERA DAN FORM ABSENSI --}}
                    @else

                        {{-- AREA KAMERA --}}
                        <div class="relative mx-auto mb-4 aspect-[3/4] w-full max-w-sm overflow-hidden rounded-2xl border-2 border-slate-900 bg-[#0B0F17] shadow-lg">

                            <video
                                id="video"
                                autoplay
                                playsinline
                                muted
                                class="absolute inset-0 h-full w-full object-cover"
                                style="transform:scaleX(-1);"
                            ></video>

                            {{-- PRATINJAU FOTO --}}
                            <img
                                id="previewFoto"
                                src=""
                                alt="Pratinjau foto selfie absensi"
                                class="absolute inset-0 hidden h-full w-full object-contain"
                            >

                            {{-- Bingkai panduan wajah tipis --}}
                            <div class="pointer-events-none absolute inset-4 rounded-xl border border-white/15" aria-hidden="true">
                                <span class="absolute left-0 top-0 h-5 w-5 rounded-tl-xl border-l-2 border-t-2 border-[#F59E0B]"></span>
                                <span class="absolute right-0 top-0 h-5 w-5 rounded-tr-xl border-r-2 border-t-2 border-[#F59E0B]"></span>
                                <span class="absolute bottom-0 left-0 h-5 w-5 rounded-bl-xl border-b-2 border-l-2 border-[#F59E0B]"></span>
                                <span class="absolute bottom-0 right-0 h-5 w-5 rounded-br-xl border-b-2 border-r-2 border-[#F59E0B]"></span>
                            </div>

                            <canvas id="canvas" class="hidden"></canvas>
                        </div>

                        {{-- PESAN KAMERA --}}
                        <p
                            id="pesanKamera"
                            class="mb-3 hidden w-full rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700"
                        ></p>

                        {{-- PESAN PRATINJAU --}}
                        <div
                            id="panelPesanFoto"
                            class="mb-4 hidden w-full rounded-2xl border border-amber-200 bg-amber-50 p-4"
                        >
                            <p
                                id="judulFoto"
                                class="text-sm font-bold text-amber-900"
                            >
                                Periksa Foto Selfie
                            </p>

                            <p
                                id="pesanFoto"
                                class="mt-1 text-xs text-amber-800"
                            >
                                Pastikan wajah terlihat jelas sebelum mengirim absensi.
                            </p>
                        </div>

                        {{-- FORM ABSENSI --}}
                        <form
                            id="formAbsen"
                            action="{{ $attendance ? route('absen.checkout') : route('absen.store') }}"
                            method="POST"
                            enctype="multipart/form-data"
                            class="w-full"
                        >
                            @csrf

                            {{-- LATITUDE --}}
                            <input type="hidden" name="latitude" id="inpLat">

                            {{-- LONGITUDE --}}
                            <input type="hidden" name="longitude" id="inpLng">

                            {{-- FOTO SELFIE --}}
                            <input
                                type="file"
                                name="photo"
                                id="photoInput"
                                accept="image/jpeg"
                                class="hidden"
                            >

                            {{-- METODE KERJA HARI INI: Jumat WFO/WFA/Dinas Luar, hari lain Kantor/Dinas Luar --}}
                            @if(!$attendance)
                                @php
                                    $metodeLama = old('work_location');
                                    // Hari Izin/Sakit disetujui: hanya boleh absen sebagai Dinas Luar.
                                    $dinasDipilih = $metodeLama === 'Dinas Luar' || (bool) $todayLeave;
                                @endphp

                                @if($todayLeave)
                                    <div class="mb-4 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
                                        <p class="font-bold">Hari Ini Anda Tercatat {{ $todayLeave->request_type }}</p>
                                        <p class="mt-1 text-xs leading-5 text-indigo-800">
                                            Pengajuan {{ strtolower($todayLeave->request_type) }}
                                            {{ \Carbon\Carbon::parse($todayLeave->getRawOriginal('start_date'))->locale('id')->translatedFormat('d M Y') }}
                                            &ndash;
                                            {{ \Carbon\Carbon::parse($todayLeave->getRawOriginal('end_date'))->locale('id')->translatedFormat('d M Y') }}
                                            sudah disetujui. Anda tidak perlu absen. Jika ternyata tetap bertugas di luar kantor,
                                            absen sebagai Dinas Luar dan tunggu persetujuan Mentor.
                                        </p>
                                    </div>
                                @endif

                                <div id="panelMetodeKerja" class="mb-4 rounded-2xl border {{ $dinasDipilih ? 'border-indigo-200 bg-indigo-50/70' : 'border-slate-200 bg-slate-50/80' }} p-4 transition-colors">

                                    <label
                                        for="work_location"
                                        class="mb-2.5 block text-xs font-bold uppercase tracking-wider text-slate-600"
                                    >
                                        {{ $isFriday ? 'Metode Kerja Hari Jumat' : 'Metode Kerja Hari Ini' }}
                                    </label>

                                    {{-- Segmented Pill Selector (sinkron 2-arah dengan <select id="work_location">) --}}
                                    <div class="relative">
                                        <div
                                            id="segmentedMetode"
                                            class="grid {{ $todayLeave ? 'grid-cols-1' : ($isFriday ? 'grid-cols-3' : 'grid-cols-2') }} gap-1.5 rounded-xl border border-slate-200 bg-white p-1 shadow-2xs"
                                            role="group"
                                            aria-label="Pilihan metode kerja"
                                        >
                                            @if(!$todayLeave)
                                                @if($isFriday)
                                                    <button
                                                        type="button"
                                                        data-metode-btn="WFO"
                                                        class="rounded-lg px-3 py-2 text-xs font-bold transition"
                                                    >
                                                        WFO
                                                    </button>
                                                    <button
                                                        type="button"
                                                        data-metode-btn="WFA"
                                                        class="rounded-lg px-3 py-2 text-xs font-bold transition"
                                                    >
                                                        WFA
                                                    </button>
                                                @else
                                                    <button
                                                        type="button"
                                                        data-metode-btn=""
                                                        class="rounded-lg px-3 py-2 text-xs font-bold transition"
                                                    >
                                                        WFO (Kantor)
                                                    </button>
                                                @endif
                                            @endif

                                            <button
                                                type="button"
                                                data-metode-btn="Dinas Luar"
                                                class="rounded-lg px-3 py-2 text-xs font-bold transition"
                                            >
                                                Dinas Luar
                                            </button>
                                        </div>

                                        {{-- Select asli tetap ada untuk validasi native, form submit, dan Feature Test --}}
                                        <select
                                            id="work_location"
                                            name="work_location"
                                            @if($isFriday || $todayLeave) required @endif
                                            tabindex="-1"
                                            aria-hidden="true"
                                            class="pointer-events-none absolute inset-0 h-full w-full opacity-0"
                                        >
                                            @if($todayLeave)
                                                {{-- Hari izin: hanya Dinas Luar --}}
                                            @elseif($isFriday)
                                                <option value="">Pilih metode kerja</option>
                                                <option value="WFO" @selected($metodeLama === 'WFO')>WFO - Bekerja di kantor (wajib dalam radius)</option>
                                                <option value="WFA" @selected($metodeLama === 'WFA')>WFA - Bekerja dari lokasi lain</option>
                                            @else
                                                <option value="">Di Kantor (wajib dalam radius)</option>
                                            @endif
                                            <option value="Dinas Luar" @selected($dinasDipilih)>Dinas Luar - Ditugaskan di luar kantor</option>
                                        </select>
                                    </div>

                                    {{-- Tujuan dinas: wajib bila Dinas Luar dipilih --}}
                                    <div id="kolomTujuanDinas" class="{{ $dinasDipilih ? '' : 'hidden' }} mt-3.5">
                                        <label for="tujuan_dinas" class="mb-1.5 block text-xs font-bold text-indigo-950">
                                            Tujuan / Keterangan Dinas <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            id="tujuan_dinas"
                                            name="tujuan_dinas"
                                            value="{{ old('tujuan_dinas') }}"
                                            maxlength="255"
                                            @if($dinasDipilih) required @endif
                                            placeholder="Contoh: Rapat di Dinas ESDM Jawa Barat, Bandung"
                                            class="w-full rounded-xl border border-indigo-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                        >
                                    </div>

                                    <p class="mt-2.5 text-xs leading-5 text-slate-600">
                                        @if($isFriday)
                                            WFO diverifikasi dengan radius kantor. WFA dan Dinas Luar tidak dibatasi radius,
                                            tetapi koordinat GPS tetap disimpan sebagai bukti.
                                        @else
                                            Pilih Dinas Luar hanya jika Anda ditugaskan di luar kantor. Absen tidak dibatasi radius,
                                            tetapi koordinat GPS dan tujuan dinas tercatat dan dapat dilihat Mentor.
                                        @endif
                                    </p>

                                    @error('work_location')
                                        <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror

                                    @error('tujuan_dinas')
                                        <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror

                                </div>
                            @endif

                            {{-- AMBIL FOTO --}}
                            <button
                                type="button"
                                id="btnAmbil"
                                disabled
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#F59E0B] py-3.5 text-sm font-bold text-slate-950 shadow-lg shadow-amber-500/20 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                                <span>Ambil Foto</span>
                            </button>

                            {{-- ULANGI / GUNAKAN FOTO --}}
                            <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <button
                                    type="button"
                                    id="btnUlangi"
                                    class="hidden w-full rounded-xl bg-slate-900 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
                                >
                                    Ulangi Foto
                                </button>

                                <button
                                    type="button"
                                    id="btnGunakan"
                                    class="hidden w-full rounded-xl bg-emerald-600 py-3 text-sm font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700"
                                >
                                    Gunakan Foto
                                </button>
                            </div>

                            {{-- KIRIM ABSENSI --}}
                            <button
                                type="button"
                                id="btnKirim"
                                disabled
                                class="mt-3 hidden w-full rounded-xl bg-emerald-600 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:opacity-50"
                            >
                                Kirim Absensi
                            </button>

                        </form>

                        <p class="mt-4 text-center text-xs text-slate-400">
                            Foto hanya dikirim setelah Anda menyetujui hasil pratinjau.
                        </p>

                    @endif

                </section>

                {{-- KOLOM 2: VERIFIKASI LOKASI & STATUS KEHADIRAN --}}
                <section class="darin-card flex flex-col justify-between p-5 sm:p-6">

                    <div>
                        @php
                            // Absen pulang memakai lokasi yang tercatat saat absen masuk.
                            $lokasiPusat = $attendance?->location ?? $location;
                            // GPS dipantau selama masih ada absensi yang bisa dilakukan hari ini.
                            $pantauGps = (!$attendance && $canClockInLocation) || ($attendance && !$attendance->clock_out);
                        @endphp

                        <div class="mb-5 flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <h2 class="flex items-center gap-2.5 text-base font-bold text-slate-900">
                                <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-emerald-100 text-xs font-extrabold text-emerald-700">2</span>
                                <span>Verifikasi Lokasi</span>
                            </h2>

                            @if($pantauGps && $lokasiPusat)
                                <button
                                    type="button"
                                    id="btnSegarkanGps"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-900"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                                    <span>Segarkan GPS</span>
                                </button>
                            @endif
                        </div>

                        {{-- KARTU VERIFIKASI LOKASI --}}
                        <div class="mb-6 rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4 text-sm">

                            @if($lokasiPusat)

                                {{-- PUSAT MAGANG --}}
                                <div class="flex flex-col gap-2 border-b border-slate-200/80 pb-3 sm:flex-row sm:items-center sm:justify-between">
                                    <span class="text-xs font-semibold text-slate-500">Pusat Magang</span>
                                    <span class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-right text-xs text-slate-700 sm:max-w-[70%]">
                                        <span class="font-bold text-slate-900">{{ $lokasiPusat->name }}</span>
                                        <span class="block font-mono text-[11px] text-slate-500 sm:inline">({{ $lokasiPusat->latitude }}, {{ $lokasiPusat->longitude }})</span>
                                    </span>
                                </div>

                                @if($pantauGps)
                                    {{-- STATUS GPS --}}
                                    <div class="flex items-center justify-between gap-4 border-b border-slate-200/80 py-3">
                                        <span class="text-xs font-semibold text-slate-500">Status GPS</span>
                                        <span id="statusRadius" class="rounded-full bg-slate-200 px-3 py-1 text-xs font-bold text-slate-600">
                                            Menunggu GPS...
                                        </span>
                                    </div>

                                    {{-- JARAK KE PUSAT --}}
                                    <div class="flex items-center justify-between gap-4 border-b border-slate-200/80 py-3">
                                        <span class="text-xs font-semibold text-slate-500">Jarak ke Pusat</span>
                                        <span id="jarakGPS" class="text-right font-extrabold text-slate-900 tabular-nums">-</span>
                                    </div>
                                @endif

                                {{-- BATAS DIIZINKAN --}}
                                <div class="flex items-center justify-between gap-4 {{ $pantauGps ? 'border-b border-slate-200/80' : '' }} py-3">
                                    <span class="text-xs font-semibold text-slate-500">Batas Diizinkan</span>
                                    <span class="font-bold text-slate-900 tabular-nums">{{ number_format((int) $lokasiPusat->radius_meters, 0, ',', '.') }} meter</span>
                                </div>

                                @if($pantauGps)
                                    {{-- AKURASI GPS --}}
                                    <div class="flex items-center justify-between gap-4 border-b border-slate-200/80 py-3">
                                        <span class="text-xs font-semibold text-slate-500">Akurasi GPS</span>
                                        <span id="akurasiGPS" class="text-right text-xs font-semibold text-slate-500 tabular-nums">
                                            Menunggu GPS...
                                        </span>
                                    </div>

                                    {{-- POSISI ANDA --}}
                                    <div class="pt-3">
                                        <div class="flex items-center justify-between gap-4">
                                            <span class="text-xs font-semibold text-slate-500">Posisi Anda</span>
                                            <span id="koordinatGPS" class="max-w-[65%] break-all text-right font-mono text-xs text-slate-600">
                                                Mendeteksi lokasi...
                                            </span>
                                        </div>
                                        <a
                                            id="linkPetaGPS"
                                            href="#"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mt-1.5 hidden text-right text-xs font-semibold text-sky-600 hover:underline"
                                        >
                                            Lihat di Google Maps &rarr;
                                        </a>
                                    </div>

                                    <div id="peringatanAkurasi" class="mt-3 hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">
                                        <p class="font-bold">Lokasi kurang akurat</p>
                                        <p class="mt-1 text-amber-800">
                                            Perangkat ini memperkirakan lokasi dengan selisih <span data-akurasi-teks class="font-bold"></span>,
                                            sehingga jarak ke kantor bisa tidak sesuai. Ini biasa terjadi di laptop/komputer yang tidak memiliki GPS.
                                            Gunakan HP dengan GPS aktif untuk absensi.
                                        </p>
                                    </div>
                                @endif

                            @else

                                <p class="text-xs leading-5 text-slate-500">
                                    Lokasi penempatan belum ditetapkan. Hubungi Admin/HR.
                                </p>

                            @endif

                        </div>

                        {{-- STATUS SUDAH ABSEN --}}
                        @if($attendance)

                            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4">
                                <p class="mb-1 flex items-center gap-2 text-sm font-bold text-emerald-900">
                                    Status Absensi: {{ $attendance->status }}
                                </p>

                                <p class="text-xs leading-relaxed text-emerald-800">
                                    {{ $attendance->notes ?? 'Absensi berhasil dicatat.' }}
                                </p>

                                @if($attendance->work_location === 'Dinas Luar')
                                    <div class="mt-2 flex flex-col">
                                        @include('partials.status-dinas', ['absen' => $attendance])
                                    </div>
                                    @if(!$attendance->clock_out)
                                        <p class="mt-2 text-xs text-emerald-800">Absen pulang tetap wajib dilakukan di akhir hari, dari lokasi dinas.</p>
                                    @endif
                                @endif
                            </div>

                        @elseif($todayLeave)

                            <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/80 p-4">
                                <p class="mb-1 text-sm font-bold text-indigo-900">
                                    Status: {{ $todayLeave->request_type }} (Disetujui)
                                </p>
                                <p class="text-xs leading-relaxed text-indigo-800">
                                    Tidak perlu absen hari ini. Jika tetap bertugas, absen sebagai Dinas Luar (menunggu persetujuan Mentor).
                                </p>
                            </div>

                        @else

                            <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50/80 p-4">
                                <p class="mb-1 text-sm font-bold text-amber-950">
                                    Status Absensi
                                </p>
                                <p class="text-xs leading-relaxed text-amber-800">
                                    Ambil foto, periksa hasilnya, lalu kirim absensi
                                    untuk mencatat kehadiran Anda.
                                </p>
                            </div>

                        @endif

                        {{-- INFORMASI KEHADIRAN --}}
                        <div class="divide-y divide-slate-100 rounded-2xl border border-slate-100 bg-white px-4 text-sm text-slate-600">

                            {{-- TANGGAL --}}
                            <div class="flex justify-between gap-4 py-2.5">
                                <span class="text-xs text-slate-400">Tanggal</span>
                                <span class="text-right text-xs font-semibold text-slate-800 sm:text-sm">{{ $now->translatedFormat('l, d F Y') }}</span>
                            </div>

                            {{-- NAMA --}}
                            <div class="flex justify-between gap-4 py-2.5">
                                <span class="text-xs text-slate-400">Nama</span>
                                <span class="text-right text-xs font-semibold text-slate-800 sm:text-sm">{{ $user->name ?? 'Pengguna' }}</span>
                            </div>

                            {{-- EMAIL --}}
                            <div class="flex justify-between gap-4 py-2.5">
                                <span class="text-xs text-slate-400">Email</span>
                                <span class="break-all text-right text-xs font-semibold text-slate-800 sm:text-sm">{{ $user->email ?? '-' }}</span>
                            </div>

                            {{-- JAM MASUK --}}
                            <div class="flex justify-between gap-4 py-2.5">
                                <span class="text-xs text-slate-400">Jam Masuk</span>
                                <span class="font-bold text-slate-900 tabular-nums">
                                    {{ $attendance && $attendance->clock_in
                                        ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i:s')
                                        : '-' }}
                                </span>
                            </div>

                            {{-- JAM PULANG --}}
                            <div class="flex justify-between gap-4 py-2.5">
                                <span class="text-xs text-slate-400">Jam Pulang</span>
                                <span class="font-bold text-slate-900 tabular-nums">
                                    {{ $attendance && $attendance->clock_out
                                        ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i:s')
                                        : ($todayLeave ? 'Tidak perlu (' . $todayLeave->request_type . ')' : 'Belum absen pulang') }}
                                </span>
                            </div>

                            {{-- JARAK TERCATAT SAAT MASUK / PULANG --}}
                            @if($attendance)
                                <div class="flex justify-between gap-4 py-2.5">
                                    <span class="text-xs text-slate-400">Jarak Saat Masuk</span>
                                    <span class="font-bold text-slate-900 tabular-nums">
                                        {{ $attendance->distance_meters !== null ? $attendance->distance_meters . ' m' : '-' }}
                                    </span>
                                </div>

                                @if($attendance->clock_out)
                                    <div class="flex justify-between gap-4 py-2.5">
                                        <span class="text-xs text-slate-400">Jarak Saat Pulang</span>
                                        <span class="font-bold text-slate-900 tabular-nums">
                                            {{ $attendance->clock_out_distance_meters !== null ? $attendance->clock_out_distance_meters . ' m' : '-' }}
                                        </span>
                                    </div>
                                @endif
                            @endif

                        </div>

                    </div>

                    {{-- INFORMASI STATUS AKHIR --}}
                    <div class="mt-6">

                        @if($attendanceComplete)

                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                                <p class="font-bold">Absensi Hari Ini Lengkap</p>
                                <p class="mt-1 text-xs leading-5 text-emerald-800">
                                    Foto dan koordinat GPS masuk serta pulang telah tercatat.
                                </p>
                            </div>

                        @elseif($attendance)

                            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                                <p class="font-bold">Absensi Pulang Belum Tercatat</p>
                                <p class="mt-1 text-xs leading-5 text-amber-800">
                                    Ambil selfie baru dan izinkan GPS pada panel sebelah kiri
                                    untuk melakukan absensi pulang setelah jadwal tersedia.
                                </p>
                            </div>

                        @elseif(!$todayLeave)

                            <p class="text-xs leading-5 text-slate-400">
                                Setelah absensi masuk tercatat, Anda dapat melakukan
                                absensi pulang menggunakan selfie dan GPS terbaru.
                            </p>

                        @endif

                    </div>

                </section>

            </div>

        </main>

        <footer class="mt-auto border-t border-slate-200/80 bg-white/60 px-6 py-4">
            <p class="text-center text-xs leading-5 text-slate-400">
                DARIN &middot; Sistem Presensi Geospasial Terintegrasi ESDM
            </p>
        </footer>
    </div>

</div>

{{-- JAM REALTIME HEADER --}}
<script>
    (function () {
        const jamEl = document.getElementById('jamRealtime');
        if (!jamEl) return;

        function perbaruiJam() {
            const waktu = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(new Date()).replace(/\./g, ':');

            jamEl.innerHTML = waktu + ' <span class="text-xs font-bold text-[#F59E0B]">WIB</span>';
        }

        perbaruiJam();
        setInterval(perbaruiJam, 1000);
    })();
</script>

{{-- JAVASCRIPT KAMERA, FOTO, DAN GPS --}}
<script>
    @if((!$attendance && $canClockInLocation) || ($attendance && !$attendance->clock_out))

        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const previewFoto = document.getElementById('previewFoto');
        const photoInput = document.getElementById('photoInput');

        const btnAmbil = document.getElementById('btnAmbil');
        const btnUlangi = document.getElementById('btnUlangi');
        const btnGunakan = document.getElementById('btnGunakan');
        const btnKirim = document.getElementById('btnKirim');
        const btnSegarkanGps = document.getElementById('btnSegarkanGps');
        const badgeKameraMode = document.getElementById('badgeKameraMode');

        const formAbsen = document.getElementById('formAbsen');

        // Status GPS ditampilkan di satu tempat: badge "Status GPS" pada kartu Verifikasi Lokasi.
        const gpsText = {
            set textContent(teks) {
                tampilkanStatusGps(teks);
            },
        };
        const gpsDot = { className: '' };

        const koordinatGPS = document.getElementById('koordinatGPS');
        const linkPetaGPS = document.getElementById('linkPetaGPS');

        const pesanKamera = document.getElementById('pesanKamera');
        const panelPesanFoto = document.getElementById('panelPesanFoto');
        const pesanFoto = document.getElementById('pesanFoto');

        @php
            // Absen pulang memakai lokasi yang tercatat saat absen masuk.
            $geoLocation = $attendance?->location ?? $location;
        @endphp

        // Titik lokasi & radius untuk pengecekan awal di browser.
        // Server tetap melakukan validasi ulang (sumber kebenaran).
        const geofence = @js($geoLocation ? [
            'lat' => (float) $geoLocation->latitude,
            'lng' => (float) $geoLocation->longitude,
            'radius' => (int) $geoLocation->radius_meters,
            'name' => $geoLocation->name,
        ] : null);

        // Absen pulang tidak dibatasi radius untuk WFA (hari Jumat) dan Dinas Luar.
        const clockOutWfa = @js((bool) ($attendance && (($isFriday && $attendance->work_location === 'WFA') || $attendance->work_location === 'Dinas Luar')));
        const clockOutDinas = @js((bool) ($attendance && $attendance->work_location === 'Dinas Luar'));

        const jarakGPS = document.getElementById('jarakGPS');
        const statusRadius = document.getElementById('statusRadius');
        const akurasiGPS = document.getElementById('akurasiGPS');
        const peringatanAkurasi = document.getElementById('peringatanAkurasi');
        const workLocationSelect = document.getElementById('work_location');
        const panelMetodeKerja = document.getElementById('panelMetodeKerja');
        const metodeButtons = document.querySelectorAll('[data-metode-btn]');

        // Di atas angka ini (meter), lokasi dianggap kurang akurat dan peserta diberi peringatan.
        const BATAS_AKURASI_METER = 100;

        // Posisi GPS terakhir yang berhasil dibaca (dipakai ulang saat Kirim agar tidak timeout).
        const UMUR_POSISI_SEGAR_MS = 30000;      // <= 30 detik: langsung dipakai.
        const UMUR_POSISI_CADANGAN_MS = 300000;  // <= 5 menit: cadangan jika GPS baru timeout.
        let posisiTerakhir = null;

        function simpanPosisiTerakhir(position) {
            posisiTerakhir = {
                coords: {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy,
                },
                waktu: Date.now(),
            };
        }

        function posisiTerakhirBerumurPaling(batasMs) {
            return posisiTerakhir !== null && (Date.now() - posisiTerakhir.waktu) <= batasMs
                ? posisiTerakhir
                : null;
        }

        let cameraStream = null;
        let cameraReady = false;
        let gpsReady = false;
        let photoApproved = false;
        let previewUrl = null;
        let submitting = false;
        let lastDistance = null;

        // Sinkronisasi tampilan Segmented Pill dengan <select id="work_location">.
        function sinkronPillMetode() {
            if (!workLocationSelect || !metodeButtons.length) return;
            const nilai = workLocationSelect.value;

            metodeButtons.forEach(btn => {
                const target = btn.getAttribute('data-metode-btn');
                const aktif = target === nilai;

                btn.className = 'rounded-lg px-3 py-2 text-xs font-bold transition ' + (
                    aktif
                        ? (target === 'Dinas Luar'
                            ? 'bg-indigo-600 text-white shadow-sm'
                            : (target === 'WFA'
                                ? 'bg-sky-600 text-white shadow-sm'
                                : 'bg-[#0B0F17] text-[#F59E0B] shadow-sm'))
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                );
            });

            if (panelMetodeKerja) {
                const dinas = nilai === 'Dinas Luar';
                panelMetodeKerja.classList.toggle('border-indigo-200', dinas);
                panelMetodeKerja.classList.toggle('bg-indigo-50/70', dinas);
                panelMetodeKerja.classList.toggle('border-slate-200', !dinas);
                panelMetodeKerja.classList.toggle('bg-slate-50/80', !dinas);
            }
        }

        metodeButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                if (!workLocationSelect) return;
                workLocationSelect.value = btn.getAttribute('data-metode-btn');
                workLocationSelect.dispatchEvent(new Event('change'));
            });
        });

        sinkronPillMetode();

        // Jarak great-circle (meter) dengan formula Haversine — sama dengan perhitungan server.
        function distanceInMeters(lat1, lng1, lat2, lng2) {
            const toRad = deg => deg * Math.PI / 180;
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const a = Math.sin(dLat / 2) ** 2
                + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
            const clamped = Math.min(1, Math.max(0, a));

            return Math.round(6371000 * 2 * Math.atan2(Math.sqrt(clamped), Math.sqrt(1 - clamped)));
        }

        // True jika absen tidak dibatasi radius (WFA hari Jumat atau Dinas Luar).
        function isWfaSelected() {
            return clockOutWfa || (workLocationSelect !== null && ['WFA', 'Dinas Luar'].includes(workLocationSelect.value));
        }

        function isDinasSelected() {
            return clockOutDinas || (workLocationSelect !== null && workLocationSelect.value === 'Dinas Luar');
        }

        // True jika posisi boleh dipakai absen (dalam radius, WFA, atau lokasi tidak diketahui -> serahkan ke server).
        function isPositionAllowed() {
            if (!geofence || lastDistance === null || isWfaSelected()) {
                return true;
            }

            return lastDistance <= geofence.radius;
        }

        function updateDistance(latitude, longitude) {
            if (!geofence) {
                return;
            }

            lastDistance = distanceInMeters(latitude, longitude, geofence.lat, geofence.lng);

            if (!jarakGPS) {
                return;
            }

            // [teks badge, warna badge, warna angka jarak]
            const tampilan = isWfaSelected()
                ? (isDinasSelected()
                    ? ['Dinas Luar — tanpa batas radius', 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-200', 'text-indigo-700']
                    : ['WFA — tanpa batas radius', 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-200', 'text-sky-700'])
                : (lastDistance <= geofence.radius
                    ? ['Sesuai Radius', 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200', 'text-slate-900']
                    : ['Di Luar Radius', 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200', 'text-rose-600']);

            jarakGPS.textContent = lastDistance.toLocaleString('id-ID') + ' meter';
            jarakGPS.className = 'text-right font-extrabold tabular-nums ' + tampilan[2];

            if (statusRadius) {
                statusRadius.textContent = tampilan[0];
                statusRadius.className = 'rounded-full px-3 py-1 text-xs font-bold ' + tampilan[1];
            }
        }

        // Badge Status GPS: "Mencari lokasi..." / pesan gagal (merah).
        function tampilkanStatusGps(teks) {
            if (!statusRadius || /Terdeteksi/.test(teks)) {
                return;
            }

            const mencari = teks === 'Mencari lokasi...';

            statusRadius.textContent = teks;
            statusRadius.className = 'rounded-full px-3 py-1 text-xs font-bold '
                + (mencari ? 'bg-slate-200 text-slate-600' : 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200');
        }

        // Menampilkan perkiraan ketelitian lokasi (coords.accuracy, dalam meter).
        function tampilkanAkurasi(accuracy) {
            if (!akurasiGPS || !Number.isFinite(accuracy)) {
                return;
            }

            const meter = Math.round(accuracy);
            const teks = meter >= 1000
                ? '±' + (meter / 1000).toFixed(1).replace('.', ',') + ' km'
                : '±' + meter + ' m';
            const kurangAkurat = meter > BATAS_AKURASI_METER;

            akurasiGPS.textContent = teks + (kurangAkurat ? ' — kurang akurat' : ' — baik');
            akurasiGPS.className = 'text-right text-xs font-semibold tabular-nums ' + (kurangAkurat ? 'text-amber-600' : 'text-emerald-600');

            if (peringatanAkurasi) {
                peringatanAkurasi.querySelector('[data-akurasi-teks]').textContent = teks;
                peringatanAkurasi.classList.toggle('hidden', !kurangAkurat);
            }
        }

        // Memperbarui tombol berdasarkan kondisi kamera, GPS, foto, dan radius.
        function updateButtons() {
            btnAmbil.disabled = !(cameraReady && gpsReady);
            btnKirim.disabled = !(photoApproved && gpsReady && isPositionAllowed());
        }

        if (workLocationSelect) {
            workLocationSelect.addEventListener('change', function () {
                sinkronPillMetode();

                // Kolom tujuan dinas hanya tampil (dan wajib) saat Dinas Luar dipilih.
                const kolomTujuan = document.getElementById('kolomTujuanDinas');
                const inputTujuan = document.getElementById('tujuan_dinas');

                if (kolomTujuan && inputTujuan) {
                    const dinas = workLocationSelect.value === 'Dinas Luar';
                    kolomTujuan.classList.toggle('hidden', !dinas);
                    inputTujuan.required = dinas;
                }

                const lat = parseFloat(document.getElementById('inpLat').value);
                const lng = parseFloat(document.getElementById('inpLng').value);

                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    updateDistance(lat, lng);
                }

                updateButtons();
            });
        }

        if (btnSegarkanGps) {
            btnSegarkanGps.addEventListener('click', function () {
                getGPS();
            });
        }

        // Menampilkan kesalahan kamera.
        function showCameraError(message) {
            pesanKamera.textContent = message;
            pesanKamera.classList.remove('hidden');
        }

        // Menghentikan seluruh track kamera.
        function stopCamera() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => {
                    track.stop();
                });
            }

            cameraStream = null;
            video.srcObject = null;
            cameraReady = false;

            updateButtons();
        }

        // Membersihkan URL pratinjau foto.
        function clearPreviewUrl() {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
        }

        // Mengaktifkan kamera perangkat.
        async function startCamera() {
            if (
                !navigator.mediaDevices ||
                !navigator.mediaDevices.getUserMedia
            ) {
                showCameraError(
                    'Browser tidak mendukung kamera. Gunakan Chrome atau Edge melalui localhost.'
                );

                return;
            }

            btnAmbil.disabled = true;

            try {
                pesanKamera.classList.add('hidden');

                cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'user'
                    },
                    audio: false
                });

                const metadataReady = new Promise(resolve => {
                    if (video.readyState >= 1) {
                        resolve();
                    } else {
                        video.addEventListener(
                            'loadedmetadata',
                            resolve,
                            { once: true }
                        );
                    }
                });

                video.srcObject = cameraStream;

                await metadataReady;
                await video.play();

                cameraReady =
                    video.videoWidth > 0 &&
                    video.videoHeight > 0;

                if (badgeKameraMode) {
                    badgeKameraMode.innerHTML = '<span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span> Kamera Aktif';
                }

                if (!cameraReady) {
                    showCameraError(
                        'Kamera belum siap. Silakan coba kembali.'
                    );
                }

            } catch (error) {
                stopCamera();

                showCameraError(
                    'Kamera gagal diakses. Izinkan akses kamera di browser, lalu muat ulang halaman.'
                );
            }

            updateButtons();
        }

        // Menampilkan koordinat GPS dan tautan Google Maps.
        function tampilkanKoordinat(latitude, longitude) {
            if (koordinatGPS) {
                koordinatGPS.textContent =
                    latitude.toFixed(7) + ', ' +
                    longitude.toFixed(7);
            }

            if (linkPetaGPS) {
                linkPetaGPS.href =
                    'https://www.google.com/maps?q=' +
                    latitude + ',' + longitude;

                linkPetaGPS.classList.remove('hidden');
                linkPetaGPS.classList.add('block');
            }
        }

        // Mengambil lokasi perangkat untuk tampilan awal.
        function getGPS() {
            if (!navigator.geolocation) {
                gpsText.textContent = 'Browser tidak mendukung GPS';

                if (koordinatGPS) {
                    koordinatGPS.textContent = 'GPS tidak didukung';
                }

                gpsDot.className = 'h-2 w-2 rounded-full bg-rose-500';

                return;
            }

            gpsReady = false;
            updateButtons();

            gpsText.textContent = 'Mencari lokasi...';

            gpsDot.className = 'h-2 w-2 animate-pulse rounded-full bg-amber-500';

            if (koordinatGPS) {
                koordinatGPS.textContent = 'Mendeteksi lokasi...';
            }

            navigator.geolocation.getCurrentPosition(

                position => {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;

                    document.getElementById('inpLat').value = latitude;
                    document.getElementById('inpLng').value = longitude;

                    tampilkanKoordinat(latitude, longitude);
                    tampilkanAkurasi(position.coords.accuracy);
                    updateDistance(latitude, longitude);
                    simpanPosisiTerakhir(position);

                    gpsText.textContent = 'GPS Terdeteksi';

                    gpsDot.className = 'h-2 w-2 rounded-full bg-emerald-500';

                    gpsReady = true;

                    updateButtons();
                },

                error => {
                    gpsReady = false;

                    if (error.code === 1) {
                        gpsText.textContent = 'Akses GPS ditolak';

                        if (koordinatGPS) {
                            koordinatGPS.textContent = 'Izinkan akses lokasi';
                        }

                    } else if (error.code === 3) {
                        gpsText.textContent = 'GPS timeout';

                        if (koordinatGPS) {
                            koordinatGPS.textContent = 'Waktu deteksi habis';
                        }

                    } else {
                        gpsText.textContent = 'GPS gagal terdeteksi';

                        if (koordinatGPS) {
                            koordinatGPS.textContent = 'Lokasi belum terdeteksi';
                        }
                    }

                    if (linkPetaGPS) {
                        linkPetaGPS.classList.add('hidden');
                        linkPetaGPS.classList.remove('block');
                    }

                    gpsDot.className = 'h-2 w-2 rounded-full bg-rose-500';

                    updateButtons();
                },

                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                }

            );
        }

        // AMBIL FOTO UNTUK PRATINJAU.
        btnAmbil.addEventListener('click', function () {

            if (!cameraReady || !gpsReady) {
                alert(
                    'Pastikan kamera dan GPS sudah siap sebelum mengambil foto.'
                );

                return;
            }

            if (!video.videoWidth || !video.videoHeight) {
                alert(
                    'Kamera belum siap. Silakan tunggu beberapa detik.'
                );

                return;
            }

            btnAmbil.disabled = true;
            btnAmbil.textContent = 'Memproses foto...';

            // Membatasi dimensi gambar agar ukuran file tidak terlalu besar.
            const sourceWidth = video.videoWidth;
            const sourceHeight = video.videoHeight;

            const scale = Math.min(
                1,
                1600 / Math.max(sourceWidth, sourceHeight)
            );

            canvas.width = Math.round(sourceWidth * scale);
            canvas.height = Math.round(sourceHeight * scale);

            const context = canvas.getContext('2d');

            if (!context) {
                btnAmbil.textContent = 'Ambil Foto';

                updateButtons();

                alert('Foto gagal diproses. Silakan coba lagi.');

                return;
            }

            // Menyesuaikan arah foto selfie dengan pratinjau kamera.
            context.save();
            context.translate(canvas.width, 0);
            context.scale(-1, 1);

            context.drawImage(
                video,
                0,
                0,
                canvas.width,
                canvas.height
            );

            context.restore();

            canvas.toBlob(blob => {

                if (!blob) {
                    btnAmbil.textContent = 'Ambil Foto';

                    updateButtons();

                    alert('Foto gagal dibuat. Silakan coba lagi.');

                    return;
                }

                try {
                    const photoFile = new File(
                        [blob],
                        'selfie.jpg',
                        {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        }
                    );

                    const transfer = new DataTransfer();

                    transfer.items.add(photoFile);
                    photoInput.files = transfer.files;

                    clearPreviewUrl();

                    previewUrl = URL.createObjectURL(blob);
                    previewFoto.src = previewUrl;

                    // Kamera dihentikan ketika pengguna memeriksa foto.
                    stopCamera();

                    video.classList.add('hidden');
                    previewFoto.classList.remove('hidden');

                    if (badgeKameraMode) {
                        badgeKameraMode.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Pratinjau Foto';
                    }

                    btnAmbil.classList.add('hidden');

                    btnUlangi.classList.remove('hidden');
                    btnGunakan.classList.remove('hidden');
                    btnKirim.classList.add('hidden');

                    btnUlangi.textContent = 'Ulangi Foto';

                    photoApproved = false;

                    panelPesanFoto.classList.remove('hidden');

                    pesanFoto.textContent =
                        'Periksa hasil foto. Pilih Ulangi Foto jika kurang sesuai, atau Gunakan Foto jika sudah benar.';

                    panelPesanFoto.className =
                        'mb-4 w-full rounded-2xl border border-amber-200 bg-amber-50 p-4';

                    pesanFoto.className =
                        'mt-1 text-xs text-amber-800';

                    btnAmbil.textContent = 'Ambil Foto';

                    updateButtons();

                } catch (error) {

                    btnAmbil.textContent = 'Ambil Foto';

                    showCameraError(
                        'Foto gagal disiapkan. Silakan coba lagi.'
                    );

                    startCamera();
                }

            }, 'image/jpeg', 0.82);

        });

        // ULANGI FOTO.
        btnUlangi.addEventListener('click', function () {

            photoInput.value = '';
            photoApproved = false;

            clearPreviewUrl();

            previewFoto.src = '';

            previewFoto.classList.add('hidden');
            video.classList.remove('hidden');

            btnUlangi.classList.add('hidden');
            btnGunakan.classList.add('hidden');
            btnKirim.classList.add('hidden');

            btnAmbil.classList.remove('hidden');
            btnAmbil.textContent = 'Ambil Foto';
            btnAmbil.disabled = true;

            panelPesanFoto.classList.add('hidden');

            startCamera();
        });

        // GUNAKAN FOTO.
        btnGunakan.addEventListener('click', function () {

            if (!photoInput.files || !photoInput.files.length) {
                alert('Ambil foto terlebih dahulu.');

                return;
            }

            if (!gpsReady) {
                alert(
                    'Lokasi GPS belum tersedia. Tunggu sampai GPS terdeteksi.'
                );

                return;
            }

            photoApproved = true;

            btnGunakan.classList.add('hidden');

            // Foto tetap dapat diganti sebelum dikirim.
            btnUlangi.textContent = 'Ganti Foto';
            btnUlangi.classList.remove('hidden');

            btnKirim.classList.remove('hidden');

            panelPesanFoto.className =
                'mb-4 w-full rounded-2xl border border-emerald-200 bg-emerald-50 p-4';

            pesanFoto.textContent =
                'Foto sudah dipilih. Periksa kembali sebelum mengirim absensi.';

            pesanFoto.className =
                'mt-1 text-xs text-emerald-800';

            updateButtons();
        });

        // KIRIM ABSENSI DENGAN GPS TERBARU.
        btnKirim.addEventListener('click', function () {

            if (submitting) {
                return;
            }

            if (!photoApproved) {
                alert(
                    'Silakan ambil dan setujui foto terlebih dahulu.'
                );

                return;
            }

            if (!photoInput.files || !photoInput.files.length) {
                alert(
                    'Foto belum tersedia. Silakan ambil foto kembali.'
                );

                return;
            }

            // Memeriksa field wajib sebelum mengirim.
            if (!formAbsen.reportValidity()) {
                return;
            }

            if (!navigator.geolocation) {
                alert(
                    'Browser tidak mendukung GPS. Gunakan browser yang mendukung lokasi.'
                );

                return;
            }

            const originalButtonText = btnKirim.textContent;

            btnKirim.disabled = true;
            btnKirim.textContent = 'Memperbarui GPS...';

            // Memvalidasi posisi lalu mengirim form absensi.
            function kirimDenganPosisi(position) {

                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;

                if (
                    !Number.isFinite(latitude) ||
                    !Number.isFinite(longitude)
                ) {
                    btnKirim.disabled = false;
                    btnKirim.textContent = originalButtonText;

                    alert(
                        'Koordinat GPS tidak valid. Silakan coba kembali.'
                    );

                    return;
                }

                // Memperbarui koordinat yang akan dikirim.
                document.getElementById('inpLat').value = latitude;
                document.getElementById('inpLng').value = longitude;

                tampilkanKoordinat(latitude, longitude);
                tampilkanAkurasi(position.coords.accuracy);
                updateDistance(latitude, longitude);

                // Posisi yang dipakai ulang tidak dihitung sebagai bacaan baru.
                if (position !== posisiTerakhir) {
                    simpanPosisiTerakhir(position);
                }

                gpsReady = true;

                gpsText.textContent = 'GPS Terbaru Terdeteksi';

                gpsDot.className = 'h-2 w-2 rounded-full bg-emerald-500';

                // Tolak lebih awal jika posisi terbaru di luar radius (server tetap memvalidasi ulang).
                if (!isPositionAllowed()) {
                    btnKirim.textContent = originalButtonText;
                    updateButtons();

                    alert(
                        'Posisi Anda ' + lastDistance + ' meter dari ' + geofence.name +
                        ', di luar radius ' + geofence.radius + ' meter. Mendekatlah ke lokasi lalu coba lagi.'
                    );

                    return;
                }

                // Validasi ulang seluruh field form.
                if (!formAbsen.reportValidity()) {
                    btnKirim.disabled = false;

                    updateButtons();

                    return;
                }

                // Mencegah pengiriman ganda melalui browser.
                submitting = true;

                btnKirim.disabled = true;
                btnKirim.textContent = 'Mengirim Absensi...';

                formAbsen.submit();
            }

            // Posisi dari pemantauan GPS yang masih segar dipakai langsung.
            const posisiSegar = posisiTerakhirBerumurPaling(UMUR_POSISI_SEGAR_MS);

            if (posisiSegar) {
                kirimDenganPosisi(posisiSegar);

                return;
            }

            // Jika tidak ada, ambil posisi baru tepat sebelum mengirim ke server.
            navigator.geolocation.getCurrentPosition(

                kirimDenganPosisi,

                function (error) {

                    // Timeout tetapi masih ada posisi yang baru terbaca: pakai itu (server tetap memvalidasi jarak).
                    const posisiCadangan = posisiTerakhirBerumurPaling(UMUR_POSISI_CADANGAN_MS);

                    if (error.code === 3 && posisiCadangan) {
                        kirimDenganPosisi(posisiCadangan);

                        return;
                    }

                    btnKirim.disabled = false;
                    btnKirim.textContent = originalButtonText;

                    let pesan = 'Lokasi GPS gagal diperbarui.';

                    if (error.code === 1) {
                        pesan =
                            'Akses lokasi ditolak. Izinkan browser menggunakan lokasi perangkat.';

                        gpsText.textContent = 'Akses GPS ditolak';

                    } else if (error.code === 2) {
                        pesan =
                            'Lokasi perangkat tidak tersedia. Periksa GPS perangkat.';

                        gpsText.textContent = 'GPS tidak tersedia';

                    } else if (error.code === 3) {
                        pesan =
                            'Pengambilan GPS melewati batas waktu. Silakan coba kembali.';

                        gpsText.textContent = 'GPS timeout';
                    }

                    alert(
                        pesan +
                        '\nAbsensi belum dikirim. Silakan coba kembali.'
                    );
                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: UMUR_POSISI_SEGAR_MS
                }

            );
        });

        // Pantau posisi terus-menerus agar jarak & tombol Kirim ikut berubah saat pengguna bergerak.
        let gpsWatchId = null;

        function startGpsWatch() {
            if (!navigator.geolocation || gpsWatchId !== null) {
                return;
            }

            gpsWatchId = navigator.geolocation.watchPosition(
                position => {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;

                    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                        return;
                    }

                    document.getElementById('inpLat').value = latitude;
                    document.getElementById('inpLng').value = longitude;

                    tampilkanKoordinat(latitude, longitude);
                    tampilkanAkurasi(position.coords.accuracy);
                    updateDistance(latitude, longitude);
                    simpanPosisiTerakhir(position);

                    gpsReady = true;
                    updateButtons();
                },
                () => {
                    // Kegagalan watch tidak fatal; status awal tetap dari getGPS().
                },
                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 5000
                }
            );
        }

        function stopGpsWatch() {
            if (gpsWatchId !== null) {
                navigator.geolocation.clearWatch(gpsWatchId);
                gpsWatchId = null;
            }
        }

        // AKTIFKAN KAMERA DAN GPS.
        startCamera();
        getGPS();
        startGpsWatch();

        // Hentikan kamera & GPS jika halaman ditinggalkan.
        window.addEventListener('pagehide', function () {
            stopCamera();
            stopGpsWatch();
        });

    @endif
</script>

</body>
</html>