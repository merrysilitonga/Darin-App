<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Persetujuan Izin - DARIN</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #fcfbf9;
        }
    </style>
<!-- DARIN MENTOR TYPOGRAPHY FIX -->

</head>

<body class="text-gray-800">

@php
    $students = $students ?? collect();
    $mahasiswaFilter = $mahasiswaFilter ?? null;
    $bulanFilter = $bulanFilter ?? '';
    $statusFilter = $statusFilter ?? '';
    $jenisFilter = $jenisFilter ?? '';
    $cari = $cari ?? '';

    $isPaginatedIzin = $requests instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $isPaginatedDinas = $dinasList instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $isPaginatedKoreksi = $corrections instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    if ($isPaginatedDinas) {
        $dinasList->fragment('seksi-dinas');
    }
    if ($isPaginatedKoreksi) {
        $corrections->fragment('seksi-koreksi');
    }
    if ($isPaginatedIzin) {
        $requests->fragment('seksi-izin');
    }

    $ringkasanIzin = array_merge([
        'total' => $isPaginatedIzin ? $requests->total() : collect($requests)->count(),
        'menunggu' => collect($requests)->where('status', 'Menunggu')->count(),
        'disetujui' => collect($requests)->where('status', 'Disetujui')->count(),
        'ditolak' => collect($requests)->where('status', 'Ditolak')->count(),
    ], $ringkasanIzin ?? []);

    $ringkasanDinas = array_merge([
        'total' => $isPaginatedDinas ? $dinasList->total() : collect($dinasList)->count(),
        'menunggu' => collect($dinasList)->where('dinas_status', 'Menunggu')->count(),
        'disetujui' => collect($dinasList)->where('dinas_status', 'Disetujui')->count(),
        'ditolak' => collect($dinasList)->where('dinas_status', 'Ditolak')->count(),
    ], $ringkasanDinas ?? []);

    $ringkasanKoreksi = array_merge([
        'total' => $isPaginatedKoreksi ? $corrections->total() : collect($corrections)->count(),
        'menunggu' => collect($corrections)->where('status', 'Menunggu')->count(),
        'disetujui' => collect($corrections)->where('status', 'Disetujui')->count(),
        'ditolak' => collect($corrections)->where('status', 'Ditolak')->count(),
    ], $ringkasanKoreksi ?? []);

    $adaFilterAktif = $mahasiswaFilter !== null
        || $bulanFilter !== ''
        || $statusFilter !== ''
        || $jenisFilter !== ''
        || $cari !== '';

    $urlHalaman = request()->url();

    $queryDasarKartu = array_filter([
        'mahasiswa' => $mahasiswaFilter,
        'bulan' => $bulanFilter !== '' ? $bulanFilter : null,
        'jenis' => $jenisFilter !== '' ? $jenisFilter : null,
        'q' => $cari !== '' ? $cari : null,
    ], fn ($v) => $v !== null && $v !== '');

    $buatUrlFilter = function (array $params) use ($urlHalaman): string {
        $bersih = array_filter($params, fn ($v) => $v !== null && $v !== '');
        return $bersih === [] ? $urlHalaman : $urlHalaman . '?' . http_build_query($bersih);
    };

    $totalMenungguSemua = $ringkasanIzin['menunggu'] + $ringkasanDinas['menunggu'] + $ringkasanKoreksi['menunggu'];
    $tampilSeksiDinas = ($isPaginatedDinas ? $dinasList->total() : collect($dinasList)->count()) > 0
        || ($adaFilterAktif && $ringkasanDinas['total'] > 0);
    $tampilSeksiKoreksi = ($isPaginatedKoreksi ? $corrections->total() : collect($corrections)->count()) > 0
        || ($adaFilterAktif && $ringkasanKoreksi['total'] > 0);
@endphp

<div class="flex min-h-screen">

    @include('layouts.sidebar')

    <main class="min-w-0 flex-1 p-5 md:p-10">

        {{-- HEADER --}}
        <header class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-2xl font-extrabold">
                    Persetujuan Izin dan Sakit
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Periksa dan proses pengajuan izin, dinas luar, serta koreksi jam pulang mahasiswa bimbingan.
                </p>

                <div class="mt-3 h-1 w-16 rounded-full bg-amber-400"></div>
            </div>

            @if (!$assignmentMissing)
                <span class="inline-flex w-fit items-center rounded-full px-3.5 py-1.5 text-xs font-bold {{ $totalMenungguSemua > 0 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-500' }}">
                    {{ $totalMenungguSemua }} Menunggu Persetujuan
                </span>
            @endif
        </header>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="mb-2 font-bold text-red-700">
                    Terjadi kesalahan:
                </p>

                @foreach ($errors->all() as $error)
                    <p class="text-sm text-red-600">
                        {{ $error }}
                    </p>
                @endforeach
            </div>
        @endif

        {{-- BELUM ADA MAHASISWA BIMBINGAN --}}
        @if ($assignmentMissing)

            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6">
                <h2 class="font-bold text-amber-800">
                    Belum Ada Mahasiswa Bimbingan
                </h2>

                <p class="mt-2 text-sm text-amber-700">
                    Hubungi Admin untuk menetapkan mahasiswa bimbingan pada akun
                    Mentor sebelum memproses pengajuan mahasiswa.
                </p>
            </div>

        @else

            {{-- FILTER QUERY TERPADU (?mahasiswa=...&bulan=...&status=...&jenis=...&q=...) --}}
            <section class="mb-6 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <form
                    id="form-filter-izin-mentor"
                    action="{{ $urlHalaman }}"
                    method="GET"
                    class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12"
                >
                    <div class="xl:col-span-3">
                        <label for="filter-mahasiswa" class="mb-1.5 block text-xs font-bold text-gray-600">
                            Mahasiswa Bimbingan
                        </label>
                        <select
                            id="filter-mahasiswa"
                            name="mahasiswa"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 outline-none transition focus:border-amber-400 focus:bg-white"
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
                        <label for="filter-bulan" class="mb-1.5 block text-xs font-bold text-gray-600">
                            Bulan
                        </label>
                        <input
                            type="month"
                            id="filter-bulan"
                            name="bulan"
                            value="{{ $bulanFilter }}"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 outline-none transition focus:border-amber-400 focus:bg-white"
                        >
                    </div>

                    <div class="xl:col-span-2">
                        <label for="filter-status" class="mb-1.5 block text-xs font-bold text-gray-600">
                            Status
                        </label>
                        <select
                            id="filter-status"
                            name="status"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 outline-none transition focus:border-amber-400 focus:bg-white"
                        >
                            <option value="">Semua Status</option>
                            <option value="Menunggu" @selected($statusFilter === 'Menunggu')>Menunggu</option>
                            <option value="Disetujui" @selected($statusFilter === 'Disetujui')>Disetujui</option>
                            <option value="Ditolak" @selected($statusFilter === 'Ditolak')>Ditolak</option>
                        </select>
                    </div>

                    <div class="xl:col-span-2">
                        <label for="filter-jenis" class="mb-1.5 block text-xs font-bold text-gray-600">
                            Jenis Surat
                        </label>
                        <select
                            id="filter-jenis"
                            name="jenis"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 outline-none transition focus:border-amber-400 focus:bg-white"
                        >
                            <option value="">Izin &amp; Sakit</option>
                            <option value="Izin" @selected($jenisFilter === 'Izin')>Izin</option>
                            <option value="Sakit" @selected($jenisFilter === 'Sakit')>Sakit</option>
                        </select>
                    </div>

                    <div class="xl:col-span-3">
                        <label for="filter-cari" class="mb-1.5 block text-xs font-bold text-gray-600">
                            Cari Alasan / Tujuan / Nama
                        </label>
                        <div class="flex gap-2">
                            <input
                                type="search"
                                id="filter-cari"
                                name="q"
                                value="{{ $cari }}"
                                maxlength="100"
                                placeholder="Kata kunci..."
                                class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 outline-none transition focus:border-amber-400 focus:bg-white"
                            >
                            <button
                                type="submit"
                                class="shrink-0 rounded-xl bg-[#ffc107] px-4 py-2.5 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                            >
                                Cari
                            </button>
                            @if ($adaFilterAktif)
                                <a
                                    href="{{ $urlHalaman }}"
                                    class="shrink-0 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                                >
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </section>

            {{-- STATISTIK INTERAKTIF (klik kartu untuk filter cepat) --}}
            <section class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">

                <a
                    href="{{ $buatUrlFilter($queryDasarKartu) }}"
                    class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-amber-400 {{ $statusFilter === '' ? 'border-amber-400 ring-2 ring-amber-200/60' : 'border-gray-100' }}"
                >
                    <p class="text-xs font-semibold text-gray-500">Total Pengajuan Izin</p>
                    <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $ringkasanIzin['total'] }}</p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Dinas: {{ $ringkasanDinas['total'] }} · Koreksi: {{ $ringkasanKoreksi['total'] }}
                    </p>
                </a>

                <a
                    href="{{ $buatUrlFilter(array_merge($queryDasarKartu, ['status' => $statusFilter === 'Menunggu' ? null : 'Menunggu'])) }}"
                    class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-amber-400 {{ $statusFilter === 'Menunggu' ? 'border-amber-400 ring-2 ring-amber-200' : 'border-amber-100' }}"
                >
                    <p class="text-xs font-semibold text-gray-500">Menunggu</p>
                    <p class="mt-2 text-3xl font-extrabold text-amber-600">{{ $ringkasanIzin['menunggu'] }}</p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Dinas: {{ $ringkasanDinas['menunggu'] }} · Koreksi: {{ $ringkasanKoreksi['menunggu'] }}
                    </p>
                </a>

                <a
                    href="{{ $buatUrlFilter(array_merge($queryDasarKartu, ['status' => $statusFilter === 'Disetujui' ? null : 'Disetujui'])) }}"
                    class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-green-400 {{ $statusFilter === 'Disetujui' ? 'border-green-400 ring-2 ring-green-200' : 'border-green-100' }}"
                >
                    <p class="text-xs font-semibold text-gray-500">Disetujui</p>
                    <p class="mt-2 text-3xl font-extrabold text-green-600">{{ $ringkasanIzin['disetujui'] }}</p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Dinas: {{ $ringkasanDinas['disetujui'] }} · Koreksi: {{ $ringkasanKoreksi['disetujui'] }}
                    </p>
                </a>

                <a
                    href="{{ $buatUrlFilter(array_merge($queryDasarKartu, ['status' => $statusFilter === 'Ditolak' ? null : 'Ditolak'])) }}"
                    class="block rounded-2xl border bg-white p-5 shadow-sm transition hover:border-red-400 {{ $statusFilter === 'Ditolak' ? 'border-red-400 ring-2 ring-red-200' : 'border-red-100' }}"
                >
                    <p class="text-xs font-semibold text-gray-500">Ditolak</p>
                    <p class="mt-2 text-3xl font-extrabold text-red-600">{{ $ringkasanIzin['ditolak'] }}</p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Dinas: {{ $ringkasanDinas['ditolak'] }} · Koreksi: {{ $ringkasanKoreksi['ditolak'] }}
                    </p>
                </a>

            </section>

            {{-- ================================================================= --}}
            {{-- 1. PERSETUJUAN DINAS LUAR (TABEL + PREVIEW + PAGING 10/HALAMAN)   --}}
            {{-- ================================================================= --}}
            @if ($tampilSeksiDinas)
                <section id="seksi-dinas" class="mb-8 scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                    <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-5 sm:flex-row sm:items-center md:px-6">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-extrabold text-gray-900">Persetujuan Dinas Luar</h2>
                                @if ($ringkasanDinas['menunggu'] > 0)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                        {{ $ringkasanDinas['menunggu'] }} menunggu
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-gray-500">
                                Peserta absen dari luar kantor karena dinas. Klik Preview untuk memeriksa selfie, lokasi GPS, dan tujuan dinas.
                            </p>
                        </div>

                        <span class="text-xs text-gray-500">
                            @if ($isPaginatedDinas && $dinasList->total() > 0)
                                Menampilkan {{ $dinasList->firstItem() }}–{{ $dinasList->lastItem() }} dari {{ $dinasList->total() }} data
                            @else
                                0 data
                            @endif
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5">Mahasiswa</th>
                                    <th class="px-5 py-3.5">Tanggal &amp; Jam</th>
                                    <th class="px-5 py-3.5">Tujuan Dinas</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 text-sm">
                                @forelse ($dinasList as $absen)
                                    @php
                                        $kelasStatusDinas = match ($absen->dinas_status) {
                                            'Disetujui' => 'bg-green-100 text-green-700',
                                            'Ditolak' => 'bg-red-100 text-red-700',
                                            default => 'bg-amber-100 text-amber-700',
                                        };
                                        $labelStatusDinas = $absen->dinas_status === 'Menunggu' ? 'Menunggu Persetujuan' : $absen->dinas_status;
                                        $tanggalDinas = \Carbon\Carbon::parse($absen->getRawOriginal('date'))->locale('id')->translatedFormat('l, d M Y');
                                    @endphp

                                    <tr class="align-top transition hover:bg-amber-50/30">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="font-bold text-gray-800">{{ $absen->user?->name ?? 'Mahasiswa' }}</p>
                                            <p class="mt-0.5 text-[11px] text-gray-400">NIM: {{ $absen->user?->nim ?? '-' }}</p>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="text-xs font-semibold text-gray-700">{{ $tanggalDinas }}</p>
                                            <p class="mt-1 text-[11px] text-gray-500">
                                                Masuk <span class="font-semibold">{{ substr((string) $absen->clock_in, 0, 5) ?: '-' }}</span> ·
                                                Pulang <span class="font-semibold">{{ $absen->clock_out ? substr((string) $absen->clock_out, 0, 5) : 'belum' }}</span>
                                            </p>
                                        </td>

                                        <td class="max-w-sm px-5 py-4">
                                            <p class="font-semibold text-gray-800">{{ \Illuminate\Support\Str::limit($absen->tujuanDinas() ?? '-', 80) }}</p>
                                            <p class="mt-1 text-[11px] text-gray-400">
                                                @if ($absen->distance_meters !== null)
                                                    {{ number_format($absen->distance_meters, 0, ',', '.') }} m dari kantor
                                                @else
                                                    GPS tercatat
                                                @endif
                                            </p>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $kelasStatusDinas }}">
                                                {{ $labelStatusDinas }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <button
                                                type="button"
                                                data-preview-open="dinas-{{ $absen->id }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $absen->dinas_status === 'Menunggu'
                                                    ? 'bg-[#ffc107] text-[#191712] shadow-sm hover:bg-amber-400'
                                                    : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                                {{ $absen->dinas_status === 'Menunggu' ? 'Preview & Validasi' : 'Preview' }}
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-10 text-center text-xs text-gray-500">
                                            Tidak ada data Dinas Luar yang sesuai dengan filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION DINAS LUAR --}}
                    @if ($isPaginatedDinas && $dinasList->hasPages())
                        <nav aria-label="Navigasi halaman Dinas Luar" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center md:px-6">
                            <p class="text-xs text-gray-500">
                                Halaman <span class="font-bold text-gray-800">{{ $dinasList->currentPage() }}</span>
                                dari <span class="font-bold text-gray-800">{{ $dinasList->lastPage() }}</span>
                                ({{ $dinasList->firstItem() }}–{{ $dinasList->lastItem() }} dari {{ $dinasList->total() }} data)
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($dinasList->onFirstPage())
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                                @else
                                    <a href="{{ $dinasList->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                                @endif

                                @foreach ($dinasList->getUrlRange(1, $dinasList->lastPage()) as $nomor => $url)
                                    @if ($nomor === $dinasList->currentPage())
                                        <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                                    @else
                                        <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                                    @endif
                                @endforeach

                                @if ($dinasList->hasMorePages())
                                    <a href="{{ $dinasList->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                                @else
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                                @endif
                            </div>
                        </nav>
                    @endif
                </section>
            @endif

            {{-- ================================================================= --}}
            {{-- 2. KOREKSI ABSEN PULANG (TABEL + PREVIEW + PAGING 10/HALAMAN)     --}}
            {{-- ================================================================= --}}
            @if ($tampilSeksiKoreksi)
                <section id="seksi-koreksi" class="mb-8 scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                    <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-5 sm:flex-row sm:items-center md:px-6">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-extrabold text-gray-900">Koreksi Absen Pulang</h2>
                                @if ($ringkasanKoreksi['menunggu'] > 0)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                        {{ $ringkasanKoreksi['menunggu'] }} menunggu
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-gray-500">
                                Peserta yang lupa absen pulang mengajukan jam pulang sebenarnya. Jika disetujui, jam pulang dicatat pada absensinya.
                            </p>
                        </div>

                        <span class="text-xs text-gray-500">
                            @if ($isPaginatedKoreksi && $corrections->total() > 0)
                                Menampilkan {{ $corrections->firstItem() }}–{{ $corrections->lastItem() }} dari {{ $corrections->total() }} koreksi
                            @else
                                0 koreksi
                            @endif
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5">Mahasiswa</th>
                                    <th class="px-5 py-3.5">Tanggal &amp; Jam</th>
                                    <th class="px-5 py-3.5">Alasan Koreksi</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 text-sm">
                                @forelse ($corrections as $koreksi)
                                    @php
                                        $kelasStatusKoreksi = match ($koreksi->status) {
                                            'Disetujui' => 'bg-green-100 text-green-700',
                                            'Ditolak' => 'bg-red-100 text-red-700',
                                            default => 'bg-amber-100 text-amber-700',
                                        };
                                        $tanggalAbsen = $koreksi->attendance
                                            ? \Carbon\Carbon::parse($koreksi->attendance->getRawOriginal('date'))->locale('id')->translatedFormat('l, d M Y')
                                            : '-';
                                    @endphp

                                    <tr class="align-top transition hover:bg-amber-50/30">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="font-bold text-gray-800">{{ $koreksi->user?->name ?? 'Mahasiswa' }}</p>
                                            <p class="mt-0.5 text-[11px] text-gray-400">NIM: {{ $koreksi->user?->nim ?? '-' }}</p>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="text-xs font-semibold text-gray-700">{{ $tanggalAbsen }}</p>
                                            <p class="mt-1 text-[11px] text-gray-500">
                                                Masuk <span class="font-semibold">{{ substr((string) $koreksi->attendance?->clock_in, 0, 5) ?: '-' }}</span> ·
                                                Pulang diajukan <span class="font-semibold text-blue-700">{{ $koreksi->jamPulang() }}</span>
                                            </p>
                                        </td>

                                        <td class="max-w-sm px-5 py-4 text-xs leading-5 text-gray-600">
                                            {{ \Illuminate\Support\Str::limit($koreksi->reason, 90) }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $kelasStatusKoreksi }}">
                                                {{ $koreksi->status }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <button
                                                type="button"
                                                data-preview-open="koreksi-{{ $koreksi->id }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $koreksi->status === 'Menunggu'
                                                    ? 'bg-[#ffc107] text-[#191712] shadow-sm hover:bg-amber-400'
                                                    : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                                {{ $koreksi->status === 'Menunggu' ? 'Preview & Validasi' : 'Preview' }}
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-10 text-center text-xs text-gray-500">
                                            Tidak ada koreksi absen pulang yang sesuai dengan filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION KOREKSI PULANG --}}
                    @if ($isPaginatedKoreksi && $corrections->hasPages())
                        <nav aria-label="Navigasi halaman Koreksi Absen Pulang" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center md:px-6">
                            <p class="text-xs text-gray-500">
                                Halaman <span class="font-bold text-gray-800">{{ $corrections->currentPage() }}</span>
                                dari <span class="font-bold text-gray-800">{{ $corrections->lastPage() }}</span>
                                ({{ $corrections->firstItem() }}–{{ $corrections->lastItem() }} dari {{ $corrections->total() }} koreksi)
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($corrections->onFirstPage())
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                                @else
                                    <a href="{{ $corrections->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                                @endif

                                @foreach ($corrections->getUrlRange(1, $corrections->lastPage()) as $nomor => $url)
                                    @if ($nomor === $corrections->currentPage())
                                        <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                                    @else
                                        <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                                    @endif
                                @endforeach

                                @if ($corrections->hasMorePages())
                                    <a href="{{ $corrections->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                                @else
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                                @endif
                            </div>
                        </nav>
                    @endif
                </section>
            @endif

            {{-- ================================================================= --}}
            {{-- 3. DAFTAR PENGAJUAN IZIN & SAKIT (TABEL + PREVIEW + PAGING 10)    --}}
            {{-- ================================================================= --}}
            <section id="seksi-izin" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-5 sm:flex-row sm:items-center md:px-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-extrabold text-gray-900">Daftar Pengajuan Izin &amp; Sakit</h2>
                            @if ($statusFilter !== '')
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                    Status: {{ $statusFilter }}
                                </span>
                            @endif
                            @if ($jenisFilter !== '')
                                <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800">
                                    {{ $jenisFilter }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Klik Preview untuk membaca alasan lengkap dan melihat surat pendukung sebelum menyetujui atau menolak.
                        </p>
                    </div>

                    <span class="text-xs text-gray-500">
                        @if ($isPaginatedIzin && $requests->total() > 0)
                            Menampilkan {{ $requests->firstItem() }}–{{ $requests->lastItem() }} dari {{ $requests->total() }} pengajuan
                        @else
                            0 pengajuan
                        @endif
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                <th class="px-5 py-3.5">Mahasiswa</th>
                                <th class="px-5 py-3.5">Jenis &amp; Periode</th>
                                <th class="px-5 py-3.5">Alasan Pengajuan</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm">
                            @forelse ($requests as $item)
                                @php
                                    $status = $item->status ?? 'Menunggu';
                                    $statusClass = match ($status) {
                                        'Disetujui' => 'bg-green-100 text-green-700',
                                        'Ditolak' => 'bg-red-100 text-red-700',
                                        default => 'bg-amber-100 text-amber-700',
                                    };
                                    $jenisClass = $item->request_type === 'Sakit'
                                        ? 'bg-violet-50 text-violet-700'
                                        : 'bg-blue-50 text-blue-700';
                                @endphp

                                <tr class="align-top transition hover:bg-amber-50/30">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="font-bold text-gray-800">{{ $item->user?->name ?? 'Mahasiswa' }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">NIM: {{ $item->user?->nim ?? '-' }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">
                                            Diajukan {{ $item->created_at ? $item->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $jenisClass }}">
                                            {{ $item->request_type }}
                                        </span>
                                        <p class="mt-1.5 text-xs font-semibold text-gray-700">
                                            {{ $item->start_date ? $item->start_date->format('d M Y') : '-' }}
                                            -
                                            {{ $item->end_date ? $item->end_date->format('d M Y') : '-' }}
                                        </p>
                                    </td>

                                    <td class="max-w-sm px-5 py-4 text-xs leading-5 text-gray-600">
                                        {{ \Illuminate\Support\Str::limit($item->reason, 95) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClass }}">
                                            {{ $status }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <button
                                            type="button"
                                            data-preview-open="izin-{{ $item->id }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $status === 'Menunggu'
                                                ? 'bg-[#ffc107] text-[#191712] shadow-sm hover:bg-amber-400'
                                                : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}"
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
                                    <td colspan="5" class="px-6 py-14 text-center">
                                        @if ($adaFilterAktif)
                                            <h3 class="font-extrabold text-gray-800">Tidak Ada Pengajuan Sesuai Filter</h3>
                                            <p class="mt-2 text-xs text-gray-500">
                                                Coba ubah mahasiswa, bulan, status, jenis surat, atau kata kunci pencarian.
                                            </p>
                                            <a
                                                href="{{ $urlHalaman }}"
                                                class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-bold text-[#191712] transition hover:bg-amber-400"
                                            >
                                                Tampilkan Semua Data
                                            </a>
                                        @else
                                            <div class="text-4xl">📋</div>
                                            <h3 class="mt-3 font-extrabold text-gray-800">Belum Ada Pengajuan Izin</h3>
                                            <p class="mt-2 text-sm text-gray-500">
                                                Pengajuan mahasiswa bimbingan Anda akan muncul di halaman ini.
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION IZIN & SAKIT --}}
                @if ($isPaginatedIzin && $requests->hasPages())
                    <nav aria-label="Navigasi halaman Pengajuan Izin" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center md:px-6">
                        <p class="text-xs text-gray-500">
                            Halaman <span class="font-bold text-gray-800">{{ $requests->currentPage() }}</span>
                            dari <span class="font-bold text-gray-800">{{ $requests->lastPage() }}</span>
                            ({{ $requests->firstItem() }}–{{ $requests->lastItem() }} dari {{ $requests->total() }} pengajuan)
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($requests->onFirstPage())
                                <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                            @else
                                <a href="{{ $requests->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                            @endif

                            @foreach ($requests->getUrlRange(1, $requests->lastPage()) as $nomor => $url)
                                @if ($nomor === $requests->currentPage())
                                    <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                                @else
                                    <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                                @endif
                            @endforeach

                            @if ($requests->hasMorePages())
                                <a href="{{ $requests->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                            @else
                                <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                            @endif
                        </div>
                    </nav>
                @endif
            </section>

            {{-- ================================================================= --}}
            {{-- MODAL PREVIEW DINAS LUAR                                          --}}
            {{-- ================================================================= --}}
            @foreach ($dinasList as $absen)
                @php
                    $kelasStatusDinas = match ($absen->dinas_status) {
                        'Disetujui' => 'bg-green-100 text-green-700',
                        'Ditolak' => 'bg-red-100 text-red-700',
                        default => 'bg-amber-100 text-amber-700',
                    };
                    $labelStatusDinas = $absen->dinas_status === 'Menunggu' ? 'Menunggu Persetujuan' : $absen->dinas_status;
                    $tanggalDinas = \Carbon\Carbon::parse($absen->getRawOriginal('date'))->locale('id')->translatedFormat('l, d M Y');
                @endphp

                <div
                    id="modal-preview-dinas-{{ $absen->id }}"
                    data-preview-modal
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="judul-preview-dinas-{{ $absen->id }}"
                    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
                >
                    <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                        <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Dinas Luar</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $kelasStatusDinas }}">{{ $labelStatusDinas }}</span>
                                </div>
                                <h3 id="judul-preview-dinas-{{ $absen->id }}" class="mt-1 text-base font-extrabold text-gray-900">
                                    {{ $absen->user?->name ?? 'Mahasiswa' }}
                                </h3>
                            </div>
                            <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                        </div>

                        <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                            <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                                <div>
                                    <p class="font-semibold text-gray-400">Tanggal &amp; Waktu</p>
                                    <p class="mt-1 font-bold text-gray-800">{{ $tanggalDinas }}</p>
                                    <p class="mt-0.5 text-gray-600">
                                        Masuk <span class="font-semibold">{{ substr((string) $absen->clock_in, 0, 5) ?: '-' }}</span> ·
                                        Pulang <span class="font-semibold">{{ $absen->clock_out ? substr((string) $absen->clock_out, 0, 5) : 'belum' }}</span>
                                    </p>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-400">Lokasi GPS Masuk</p>
                                    <p class="mt-1 font-semibold text-gray-800">{{ $absen->latitude }}, {{ $absen->longitude }}</p>
                                    @if ($absen->distance_meters !== null)
                                        <p class="mt-0.5 text-gray-500">{{ number_format($absen->distance_meters, 0, ',', '.') }} m dari kantor</p>
                                    @endif
                                    @if ($absen->latitude !== null && $absen->longitude !== null)
                                        <a href="https://www.google.com/maps?q={{ $absen->latitude }},{{ $absen->longitude }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block font-semibold text-blue-600 hover:underline">
                                            Buka di Google Maps
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-100 bg-white p-4">
                                <p class="text-xs font-bold text-gray-500">Tujuan / Keterangan Dinas</p>
                                <p class="mt-1.5 whitespace-pre-line text-sm font-semibold text-gray-800">{{ $absen->tujuanDinas() ?? '-' }}</p>
                            </div>

                            {{-- PREVIEW SELFIE DINAS LUAR --}}
                            @if ($absen->photo_path || $absen->clock_out_photo_path)
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    @if ($absen->photo_path)
                                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                            <div class="mb-2 flex items-center justify-between text-xs">
                                                <span class="font-bold text-gray-700">Selfie Masuk</span>
                                                <a href="{{ route('mentor.dinas.photo', $absen->id) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-600 hover:underline">Lihat selfie masuk</a>
                                            </div>
                                            <img
                                                data-lazy-src="{{ route('mentor.dinas.photo', $absen->id) }}"
                                                alt="Selfie masuk {{ $absen->user?->name ?? 'Mahasiswa' }}"
                                                class="h-48 w-full rounded-lg border border-gray-200 bg-white object-cover"
                                            >
                                        </div>
                                    @endif

                                    @if ($absen->clock_out_photo_path)
                                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                            <div class="mb-2 flex items-center justify-between text-xs">
                                                <span class="font-bold text-gray-700">Selfie Pulang</span>
                                                <a href="{{ route('mentor.dinas.photo', ['id' => $absen->id, 'type' => 'pulang']) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-600 hover:underline">Lihat selfie pulang</a>
                                            </div>
                                            <img
                                                data-lazy-src="{{ route('mentor.dinas.photo', ['id' => $absen->id, 'type' => 'pulang']) }}"
                                                alt="Selfie pulang {{ $absen->user?->name ?? 'Mahasiswa' }}"
                                                class="h-48 w-full rounded-lg border border-gray-200 bg-white object-cover"
                                            >
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($absen->dinas_status !== 'Menunggu')
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs text-gray-600">
                                    <p>
                                        Diproses oleh <span class="font-bold text-gray-800">{{ $absen->dinasReviewer?->name ?? '-' }}</span>,
                                        {{ $absen->dinas_reviewed_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    </p>
                                    @if ($absen->dinas_review_notes)
                                        <p class="mt-1.5 text-red-700"><span class="font-bold">Catatan:</span> {{ $absen->dinas_review_notes }}</p>
                                    @endif
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 md:grid-cols-2">
                                    <form
                                        action="{{ route('mentor.dinas.approve', $absen->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Setujui Dinas Luar ini?')"
                                        class="flex flex-col justify-between rounded-xl border border-green-100 bg-green-50/40 p-4"
                                    >
                                        @csrf
                                        <p class="mb-3 text-xs leading-5 text-gray-600">
                                            Pastikan selfie, koordinat GPS, dan tujuan dinas sudah sesuai.
                                        </p>
                                        <button type="submit" class="w-full rounded-xl bg-green-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-green-700">
                                            Setujui Dinas Luar
                                        </button>
                                    </form>

                                    <form
                                        action="{{ route('mentor.dinas.reject', $absen->id) }}"
                                        method="POST"
                                        class="space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4"
                                    >
                                        @csrf
                                        <div>
                                            <label for="dinas_review_notes_{{ $absen->id }}" class="mb-1.5 block text-xs font-bold text-gray-700">
                                                Alasan Penolakan <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="dinas_review_notes_{{ $absen->id }}"
                                                type="text"
                                                name="dinas_review_notes"
                                                required
                                                maxlength="2000"
                                                placeholder="Alasan penolakan"
                                                aria-label="Alasan penolakan Dinas Luar"
                                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-400 focus:ring-2 focus:ring-red-100"
                                            >
                                        </div>
                                        <button type="submit" class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-700">
                                            Tolak Dinas Luar
                                        </button>
                                    </form>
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
            {{-- MODAL PREVIEW KOREKSI ABSEN PULANG                                --}}
            {{-- ================================================================= --}}
            @foreach ($corrections as $koreksi)
                @php
                    $kelasStatusKoreksi = match ($koreksi->status) {
                        'Disetujui' => 'bg-green-100 text-green-700',
                        'Ditolak' => 'bg-red-100 text-red-700',
                        default => 'bg-amber-100 text-amber-700',
                    };
                    $tanggalAbsen = $koreksi->attendance
                        ? \Carbon\Carbon::parse($koreksi->attendance->getRawOriginal('date'))->locale('id')->translatedFormat('l, d M Y')
                        : '-';
                @endphp

                <div
                    id="modal-preview-koreksi-{{ $koreksi->id }}"
                    data-preview-modal
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="judul-preview-koreksi-{{ $koreksi->id }}"
                    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
                >
                    <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                        <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Koreksi Jam Pulang</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $kelasStatusKoreksi }}">{{ $koreksi->status }}</span>
                                </div>
                                <h3 id="judul-preview-koreksi-{{ $koreksi->id }}" class="mt-1 text-base font-extrabold text-gray-900">
                                    {{ $koreksi->user?->name ?? 'Mahasiswa' }}
                                </h3>
                            </div>
                            <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                        </div>

                        <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                            <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                                <div>
                                    <p class="font-semibold text-gray-400">Tanggal Absensi</p>
                                    <p class="mt-1 font-bold text-gray-800">{{ $tanggalAbsen }}</p>
                                    <p class="mt-0.5 text-gray-500">NIM: {{ $koreksi->user?->nim ?? '-' }}</p>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-400">Perbandingan Jam</p>
                                    <p class="mt-1 text-gray-700">Jam Masuk: <span class="font-bold">{{ substr((string) $koreksi->attendance?->clock_in, 0, 5) ?: '-' }} WIB</span></p>
                                    <p class="mt-0.5 text-blue-700">Jam Pulang Diajukan: <span class="font-bold">{{ $koreksi->jamPulang() }} WIB</span></p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-100 bg-white p-4">
                                <p class="text-xs font-bold text-gray-500">Alasan Lupa Absen Pulang</p>
                                <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $koreksi->reason }}</p>
                            </div>

                            @if ($koreksi->status !== 'Menunggu')
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs text-gray-600">
                                    <p>
                                        Diproses oleh <span class="font-bold text-gray-800">{{ $koreksi->reviewer?->name ?? '-' }}</span>,
                                        {{ $koreksi->reviewed_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    </p>
                                    @if ($koreksi->review_notes)
                                        <p class="mt-1.5 text-red-700"><span class="font-bold">Catatan:</span> {{ $koreksi->review_notes }}</p>
                                    @endif
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 md:grid-cols-2">
                                    <form
                                        action="{{ route('mentor.corrections.approve', $koreksi->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Setujui koreksi jam pulang ini?')"
                                        class="flex flex-col justify-between rounded-xl border border-green-100 bg-green-50/40 p-4"
                                    >
                                        @csrf
                                        <p class="mb-3 text-xs leading-5 text-gray-600">
                                            Jam pulang {{ $koreksi->jamPulang() }} WIB akan otomatis tercatat pada absensi mahasiswa.
                                        </p>
                                        <button type="submit" class="w-full rounded-xl bg-green-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-green-700">
                                            Setujui Koreksi
                                        </button>
                                    </form>

                                    <form
                                        action="{{ route('mentor.corrections.reject', $koreksi->id) }}"
                                        method="POST"
                                        class="space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4"
                                    >
                                        @csrf
                                        <div>
                                            <label for="koreksi_review_notes_{{ $koreksi->id }}" class="mb-1.5 block text-xs font-bold text-gray-700">
                                                Alasan Penolakan <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="koreksi_review_notes_{{ $koreksi->id }}"
                                                type="text"
                                                name="review_notes"
                                                required
                                                maxlength="2000"
                                                placeholder="Alasan penolakan"
                                                aria-label="Alasan penolakan koreksi"
                                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-400 focus:ring-2 focus:ring-red-100"
                                            >
                                        </div>
                                        <button type="submit" class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-700">
                                            Tolak Koreksi
                                        </button>
                                    </form>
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
            {{-- MODAL PREVIEW PENGAJUAN IZIN & SAKIT + PREVIEW SURAT PENDUKUNG    --}}
            {{-- ================================================================= --}}
            @foreach ($requests as $item)
                @php
                    $status = $item->status ?? 'Menunggu';
                    $statusClass = match ($status) {
                        'Disetujui' => 'bg-green-100 text-green-700',
                        'Ditolak' => 'bg-red-100 text-red-700',
                        default => 'bg-amber-100 text-amber-700',
                    };
                    $dokumenUrl = route('mentor.leave-requests.document', $item->id);
                    $dokumenInlineUrl = $dokumenUrl . '?inline=1';
                    $extDokumen = strtolower(pathinfo((string) $item->document_path, PATHINFO_EXTENSION));
                    $adalahGambar = in_array($extDokumen, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                    $adalahPdf = $extDokumen === 'pdf';
                    $tanggalTetapAbsen = $item->status === 'Disetujui' ? $item->tanggalTetapAbsen() : collect();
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
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Pengajuan {{ $item->request_type }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $statusClass }}">{{ $status }}</span>
                                </div>
                                <h3 id="judul-preview-izin-{{ $item->id }}" class="mt-1 break-words text-base font-extrabold text-gray-900">
                                    {{ $item->user?->name ?? 'Mahasiswa' }}
                                </h3>
                            </div>
                            <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                        </div>

                        <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                            <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                                <div>
                                    <p class="font-semibold text-gray-400">Identitas Mahasiswa</p>
                                    <p class="mt-1 font-bold text-gray-800">{{ $item->user?->name ?? 'Mahasiswa' }}</p>
                                    <p class="mt-0.5 text-gray-500">NIM: {{ $item->user?->nim ?? '-' }}</p>
                                    <p class="mt-0.5 text-gray-400">
                                        Diajukan: {{ $item->created_at ? $item->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-400">Jenis &amp; Periode Izin</p>
                                    <p class="mt-1 font-bold text-gray-800">{{ $item->request_type }}</p>
                                    <p class="mt-0.5 font-semibold text-gray-700">
                                        {{ $item->start_date ? $item->start_date->format('d M Y') : '-' }}
                                        -
                                        {{ $item->end_date ? $item->end_date->format('d M Y') : '-' }}
                                    </p>
                                </div>
                            </div>

                            @if ($tanggalTetapAbsen->isNotEmpty())
                                <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                                    Tetap absen (Dinas Luar/hadir) pada
                                    {{ $tanggalTetapAbsen->map(fn ($t) => \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d M Y'))->implode(', ') }},
                                    sehingga tanggal tersebut tidak dihitung {{ strtolower($item->request_type) }}.
                                </p>
                            @endif

                            {{-- ALASAN PENGAJUAN --}}
                            <div class="rounded-xl border border-gray-100 bg-white p-4">
                                <p class="text-xs font-bold text-gray-500">Alasan Pengajuan</p>
                                <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $item->reason }}</p>
                            </div>

                            {{-- PREVIEW & UNDUH SURAT PENDUKUNG --}}
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-gray-700">Surat Pendukung</p>
                                    <div class="flex flex-wrap items-center gap-3 text-xs">
                                        <a href="{{ $dokumenInlineUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-gray-600 hover:text-gray-900 hover:underline">
                                            Buka di Tab Baru
                                        </a>
                                        <a href="{{ $dokumenUrl }}" class="inline-flex items-center gap-1 font-bold text-blue-600 hover:text-blue-800 hover:underline">
                                            📄 Unduh Surat Pendukung
                                        </a>
                                    </div>
                                </div>

                                @if ($item->document_path)
                                    @if ($adalahGambar)
                                        <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 bg-white">
                                            <img
                                                data-lazy-src="{{ $dokumenInlineUrl }}"
                                                alt="Surat pendukung {{ $item->user?->name ?? 'Mahasiswa' }}"
                                                class="max-h-72 w-full object-contain"
                                            >
                                        </div>
                                    @elseif ($adalahPdf)
                                        <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 bg-white">
                                            <iframe
                                                data-lazy-src="{{ $dokumenInlineUrl }}"
                                                title="Preview surat pendukung {{ $item->user?->name ?? 'Mahasiswa' }}"
                                                class="h-72 w-full"
                                            ></iframe>
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs text-gray-500">
                                            Pratinjau langsung tidak tersedia untuk format file ini. Gunakan tombol Unduh Surat Pendukung di atas.
                                        </p>
                                    @endif
                                @else
                                    <p class="mt-2 text-xs text-gray-400">Tidak ada dokumen surat pendukung.</p>
                                @endif
                            </div>

                            {{-- CATATAN PENOLAKAN --}}
                            @if ($item->review_notes)
                                <div class="rounded-xl border border-red-100 bg-red-50 p-4">
                                    <p class="text-xs font-bold text-red-800">Catatan Penolakan</p>
                                    <p class="mt-1.5 whitespace-pre-line text-xs leading-relaxed text-red-700">{{ $item->review_notes }}</p>
                                </div>
                            @endif

                            {{-- FORM PERSETUJUAN / RIWAYAT KEPUTUSAN --}}
                            @if ($status === 'Menunggu')
                                <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 md:grid-cols-2">
                                    <form
                                        action="{{ route('mentor.leave-requests.approve', $item->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menyetujui pengajuan ini?')"
                                        class="flex flex-col justify-between rounded-xl border border-green-100 bg-green-50/40 p-4"
                                    >
                                        @csrf
                                        <p class="mb-3 text-xs leading-5 text-gray-600">
                                            Pastikan periode, alasan, dan surat pendukung sudah sesuai sebelum menyetujui.
                                        </p>
                                        <button type="submit" class="w-full rounded-xl bg-green-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-green-700">
                                            ✓ Setujui Pengajuan
                                        </button>
                                    </form>

                                    <form
                                        action="{{ route('mentor.leave-requests.reject', $item->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menolak pengajuan ini?')"
                                        class="space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4"
                                    >
                                        @csrf
                                        <div>
                                            <label for="review_notes_{{ $item->id }}" class="mb-1.5 block text-xs font-bold text-gray-700">
                                                Alasan Penolakan <span class="text-red-500">*</span>
                                            </label>
                                            <textarea
                                                id="review_notes_{{ $item->id }}"
                                                name="review_notes"
                                                rows="3"
                                                maxlength="2000"
                                                required
                                                placeholder="Jelaskan alasan penolakan..."
                                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-400 focus:ring-2 focus:ring-red-100"
                                            >{{ old('review_notes') }}</textarea>
                                        </div>
                                        <button type="submit" class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-700">
                                            ✕ Tolak Pengajuan
                                        </button>
                                    </form>
                                </div>
                            @else
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs text-gray-600">
                                    <p>
                                        Diproses oleh:
                                        <span class="font-bold text-gray-800">{{ $item->reviewer?->name ?? '-' }}</span>
                                    </p>
                                    <p class="mt-1">
                                        Waktu keputusan:
                                        <span class="font-semibold">
                                            {{ $item->reviewed_at ? $item->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                                        </span>
                                    </p>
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
                    const form = document.getElementById('form-filter-izin-mentor');

                    // Auto-submit saat dropdown atau bulan diubah.
                    ['filter-mahasiswa', 'filter-bulan', 'filter-status', 'filter-jenis'].forEach(function (id) {
                        const el = document.getElementById(id);
                        if (el && form) {
                            el.addEventListener('change', function () {
                                form.submit();
                            });
                        }
                    });

                    // Buka modal preview & muat gambar/PDF hanya saat modal dibuka.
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

        @endif

        <footer class="mt-10 text-center text-xs text-gray-400">
            DARIN · Sistem Presensi Geospasial Terintegrasi ESDM
        </footer>

    </main>

</div>

</body>
</html>