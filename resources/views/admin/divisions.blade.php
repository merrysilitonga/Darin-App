<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Penempatan &amp; Divisi - DARIN</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #fcfbf9;
        }

        .darin-card {
            border: 1px solid #eceef2;
            box-shadow: 0 2px 5px rgba(15, 23, 42, .035);
        }

        .darin-input {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #fff;
            padding: 9px 12px;
            font-size: 12px;
            color: #191712;
            transition: border-color .2s, box-shadow .2s;
        }

        .darin-input:focus {
            outline: none;
            border-color: #ffc107;
            box-shadow: 0 0 0 3px rgba(255, 193, 7, .15);
        }

        .darin-label {
            display: block;
            margin-bottom: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #374151;
        }

        [hidden] {
            display: none !important;
        }
    </style>
</head>

<body class="min-h-screen text-gray-800">

@php
    $isPaginated = $divisions instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    if ($isPaginated) {
        $divisions->fragment('divisi-terdaftar');
    }

    $cari = $cari ?? '';
    $statusFilter = $statusFilter ?? '';

    $totalDivisi = $ringkasanDivisi['total_divisi'] ?? ($isPaginated ? $divisions->total() : $divisions->count());
    $totalMahasiswa = $ringkasanDivisi['total_mahasiswa'] ?? $divisions->sum('interns_count');
    $totalMentor = $ringkasanDivisi['total_mentor'] ?? $divisions->sum('mentors_count');
    $totalKosong = $ringkasanDivisi['divisi_kosong'] ?? $divisions->filter(fn ($d) => ($d->interns_count + $d->mentors_count) === 0)->count();

    $adaFilterAktif = $cari !== '' || $statusFilter !== '';

    $queryDasar = array_filter([
        'q' => $cari !== '' ? $cari : null,
    ], fn ($v) => $v !== null && $v !== '');

    $labelFilter = [
        '' => 'Semua Divisi',
        'ada_mahasiswa' => 'Memiliki Mahasiswa Magang',
        'ada_mentor' => 'Memiliki Mentor',
        'tanpa_mentor' => 'Belum Ada Mentor',
        'kosong' => 'Divisi Kosong',
    ];
@endphp

<div class="flex min-h-screen items-stretch">

    {{-- SIDEBAR DARIN BERSAMA --}}
    @include('layouts.sidebar')

    {{-- KONTEN UTAMA --}}
    <main class="min-w-0 flex-1">

        {{-- HEADER --}}
        <header class="flex flex-col justify-between gap-4 border-b border-gray-100 bg-white px-5 py-6 sm:flex-row sm:items-center md:px-8">

            <div>
                <p class="text-xs font-semibold text-gray-500">
                    Administrator / Penempatan
                </p>

                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900">
                    Penempatan &amp; Manajemen Divisi
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-500">
                    Kelola divisi dan pantau penempatan mahasiswa serta mentor.
                </p>

                <div class="mt-3 h-1 w-16 rounded-full bg-[#ffc107]"></div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="text-sm font-bold text-gray-800">
                        {{ auth()->user()->name }}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Administrator
                    </p>
                </div>

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 font-bold text-amber-800">
                    {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
            </div>

        </header>

        <div class="space-y-6 p-5 md:p-8">

            {{-- NOTIFIKASI --}}
            @if(session('success'))
                <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-medium text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                    <p class="font-bold">Data divisi belum berhasil disimpan.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- KARTU STATISTIK INTERAKTIF (klik untuk filter cepat) --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                <a
                    href="{{ route('admin.divisions', $queryDasar) }}#divisi-terdaftar"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-amber-400 {{ $statusFilter === '' ? 'ring-2 ring-amber-300/60' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Total Divisi</p>
                    <p class="mt-3 text-3xl font-extrabold text-gray-900">{{ $totalDivisi }}</p>
                    <p class="mt-2 text-xs text-gray-400">Divisi terdaftar di sistem</p>
                </a>

                <a
                    href="{{ route('admin.divisions', array_merge($queryDasar, ['filter' => $statusFilter === 'ada_mahasiswa' ? null : 'ada_mahasiswa'])) }}#divisi-terdaftar"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-blue-400 {{ $statusFilter === 'ada_mahasiswa' ? 'border-blue-400 ring-2 ring-blue-200' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Mahasiswa Magang</p>
                    <p class="mt-3 text-3xl font-extrabold text-blue-700">{{ $totalMahasiswa }}</p>
                    <p class="mt-2 text-xs text-gray-400">Mahasiswa yang ditempatkan pada divisi</p>
                </a>

                <a
                    href="{{ route('admin.divisions', array_merge($queryDasar, ['filter' => $statusFilter === 'ada_mentor' ? null : 'ada_mentor'])) }}#divisi-terdaftar"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-purple-400 {{ $statusFilter === 'ada_mentor' ? 'border-purple-400 ring-2 ring-purple-200' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Total Mentor</p>
                    <p class="mt-3 text-3xl font-extrabold text-purple-700">{{ $totalMentor }}</p>
                    <p class="mt-2 text-xs text-gray-400">Akun Mentor yang memiliki divisi</p>
                </a>

                <a
                    href="{{ route('admin.divisions', array_merge($queryDasar, ['filter' => $statusFilter === 'kosong' ? null : 'kosong'])) }}#divisi-terdaftar"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-amber-400 {{ $statusFilter === 'kosong' ? 'border-amber-400 ring-2 ring-amber-200' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Divisi Kosong</p>
                    <p class="mt-3 text-3xl font-extrabold text-amber-600">{{ $totalKosong }}</p>
                    <p class="mt-2 text-xs text-gray-400">Belum memiliki mahasiswa atau mentor</p>
                </a>

            </section>

            {{-- BANNER AKSI TAMBAH DIVISI --}}
            <section class="darin-card flex flex-col justify-between gap-4 rounded-2xl bg-white p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h2 class="text-base font-extrabold text-gray-900">Daftar Divisi</h2>
                    <p class="mt-1 text-xs leading-5 text-gray-500">
                        Kelola nama divisi dan lihat ringkasan anggota. Penugasan mentor setiap mahasiswa tetap diatur melalui halaman
                        <a href="{{ route('admin.users') }}" class="font-bold text-amber-700 hover:underline">Manajemen Pengguna</a>.
                    </p>
                </div>

                <button
                    type="button"
                    data-preview-open="tambah-divisi"
                    class="inline-flex w-fit shrink-0 items-center gap-2 rounded-xl bg-[#ffc107] px-5 py-2.5 text-sm font-bold text-[#191712] shadow-sm transition hover:bg-amber-400"
                >
                    + Tambah Divisi
                </button>
            </section>

            {{-- FILTER QUERY (?q=...&filter=...) --}}
            <section class="darin-card rounded-2xl bg-white p-5">
                <form
                    id="form-filter-divisi-admin"
                    action="{{ route('admin.divisions') }}"
                    method="GET"
                    class="grid grid-cols-1 gap-3 md:grid-cols-12"
                >
                    <div class="md:col-span-6">
                        <label for="filter-cari-divisi" class="darin-label">Cari Divisi atau Anggota (Nama / Email / NIM)</label>
                        <input
                            type="search"
                            id="filter-cari-divisi"
                            name="q"
                            value="{{ $cari }}"
                            maxlength="100"
                            placeholder="Masukkan nama divisi, mentor, atau mahasiswa..."
                            class="darin-input bg-gray-50"
                        >
                    </div>

                    <div class="md:col-span-4">
                        <label for="filter-status-divisi" class="darin-label">Filter Penempatan</label>
                        <select id="filter-status-divisi" name="filter" class="darin-input bg-gray-50">
                            @foreach($labelFilter as $nilai => $teks)
                                <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2 md:col-span-2">
                        <button
                            type="submit"
                            class="flex-1 rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-extrabold text-[#191712] transition hover:bg-amber-400"
                        >
                            Cari
                        </button>

                        @if($adaFilterAktif)
                            <a
                                href="{{ route('admin.divisions') }}"
                                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-50"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </section>

            {{-- ================================================================= --}}
            {{-- TABEL DIVISI TERDAFTAR (PAGING 10/HALAMAN + MODAL PREVIEW)        --}}
            {{-- ================================================================= --}}
            <section id="divisi-terdaftar" class="darin-card scroll-mt-6 overflow-hidden rounded-2xl bg-white">

                <div class="flex flex-col justify-between gap-2 border-b border-gray-100 px-5 py-5 sm:flex-row sm:items-center sm:px-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-extrabold text-gray-900">Divisi Terdaftar</h2>
                            @if($statusFilter !== '' && isset($labelFilter[$statusFilter]))
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                    {{ $labelFilter[$statusFilter] }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Klik tombol Preview &amp; Kelola untuk melihat daftar lengkap anggota, mengubah nama divisi, atau menghapus divisi.
                        </p>
                    </div>

                    <span class="w-fit rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800">
                        @if($isPaginated && $divisions->total() > 0)
                            Menampilkan {{ $divisions->firstItem() }}–{{ $divisions->lastItem() }} dari {{ $divisions->total() }} divisi
                        @else
                            {{ $divisions->count() }} Divisi
                        @endif
                    </span>
                </div>

                @if($divisions->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                            <thead class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-5 py-4">Divisi</th>
                                    <th class="px-5 py-4">Mentor</th>
                                    <th class="px-5 py-4">Mahasiswa Magang</th>
                                    <th class="px-5 py-4">Status</th>
                                    <th class="px-5 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @foreach($divisions as $division)
                                    @php
                                        $daftarMentor = $division->users->where('role', 'mentor')->values();
                                        $daftarMahasiswa = $division->users->where('role', 'magang')->values();
                                        $jumlahMentor = $division->mentors_count ?? $daftarMentor->count();
                                        $jumlahMahasiswa = $division->interns_count ?? $daftarMahasiswa->count();
                                        $totalAnggota = $division->users_count ?? ($jumlahMentor + $jumlahMahasiswa);
                                    @endphp

                                    <tr class="align-top transition hover:bg-amber-50/30">
                                        {{-- NAMA DIVISI --}}
                                        <td class="px-5 py-4">
                                            <p class="font-extrabold text-gray-900">{{ $division->name }}</p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                {{ $jumlahMahasiswa }} mahasiswa · {{ $jumlahMentor }} mentor
                                            </p>
                                        </td>

                                        {{-- MENTOR --}}
                                        <td class="max-w-xs px-5 py-4">
                                            @if($daftarMentor->isNotEmpty())
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($daftarMentor->take(3) as $mentor)
                                                        <span class="inline-flex rounded-lg bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-800">
                                                            {{ $mentor->name }}
                                                        </span>
                                                    @endforeach
                                                    @if($daftarMentor->count() > 3)
                                                        <span class="inline-flex rounded-lg bg-gray-100 px-2 py-1 text-[11px] font-bold text-gray-600">
                                                            +{{ $daftarMentor->count() - 3 }} lainnya
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400">Belum ada mentor</span>
                                            @endif
                                        </td>

                                        {{-- MAHASISWA --}}
                                        <td class="max-w-xs px-5 py-4">
                                            @if($daftarMahasiswa->isNotEmpty())
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($daftarMahasiswa->take(3) as $mhs)
                                                        <span class="inline-flex rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">
                                                            {{ $mhs->name }}
                                                        </span>
                                                    @endforeach
                                                    @if($daftarMahasiswa->count() > 3)
                                                        <span class="inline-flex rounded-lg bg-gray-100 px-2 py-1 text-[11px] font-bold text-gray-600">
                                                            +{{ $daftarMahasiswa->count() - 3 }} lainnya
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400">Belum ada mahasiswa</span>
                                            @endif
                                        </td>

                                        {{-- STATUS --}}
                                        <td class="whitespace-nowrap px-5 py-4">
                                            @if($totalAnggota > 0)
                                                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                                    Terdaftar
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-500">
                                                    Kosong
                                                </span>
                                            @endif
                                        </td>

                                        {{-- AKSI --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <button
                                                type="button"
                                                data-preview-open="divisi-{{ $division->id }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#191712] px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-gray-800"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                                Preview &amp; Kelola
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION DIVISI (10 PER HALAMAN) --}}
                    @if($isPaginated && $divisions->hasPages())
                        <nav aria-label="Navigasi halaman daftar divisi" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                            <p class="text-xs text-gray-500">
                                Halaman <span class="font-bold text-gray-800">{{ $divisions->currentPage() }}</span>
                                dari <span class="font-bold text-gray-800">{{ $divisions->lastPage() }}</span>
                                ({{ $divisions->firstItem() }}–{{ $divisions->lastItem() }} dari {{ $divisions->total() }} divisi)
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($divisions->onFirstPage())
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                                @else
                                    <a href="{{ $divisions->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                                @endif

                                @foreach($divisions->getUrlRange(1, $divisions->lastPage()) as $nomor => $url)
                                    @if($nomor === $divisions->currentPage())
                                        <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                                    @else
                                        <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                                    @endif
                                @endforeach

                                @if($divisions->hasMorePages())
                                    <a href="{{ $divisions->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                                @else
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                                @endif
                            </div>
                        </nav>
                    @endif
                @else
                    <div class="px-6 py-16 text-center">
                        @if($adaFilterAktif)
                            <h3 class="text-base font-extrabold text-gray-900">Tidak Ada Divisi Sesuai Filter</h3>
                            <p class="mt-2 text-xs text-gray-500">
                                Coba ubah kata kunci pencarian atau filter penempatan.
                            </p>
                            <a
                                href="{{ route('admin.divisions') }}"
                                class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2.5 text-xs font-extrabold text-[#191712] transition hover:bg-amber-400"
                            >
                                Tampilkan Semua Divisi
                            </a>
                        @else
                            <h3 class="text-base font-extrabold text-gray-900">Belum Ada Divisi Terdaftar</h3>
                            <p class="mt-2 text-xs text-gray-500">
                                Klik tombol <strong>+ Tambah Divisi</strong> di atas untuk membuat divisi baru.
                            </p>
                        @endif
                    </div>
                @endif

            </section>

            {{-- FOOTER --}}
            <footer class="border-t border-gray-200 pb-4 pt-5 text-center text-xs text-gray-400">
                © {{ date('Y') }} DARIN — Sistem Presensi Geospasial Terintegrasi ESDM
            </footer>

        </div>

    </main>

</div>

{{-- ===================================================================== --}}
{{-- MODAL TAMBAH DIVISI                                                   --}}
{{-- ===================================================================== --}}
<div
    id="modal-preview-tambah-divisi"
    data-preview-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="judul-modal-tambah-divisi"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
>
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Divisi Baru</span>
                <h3 id="judul-modal-tambah-divisi" class="mt-1 text-base font-extrabold text-gray-900">
                    Tambah Divisi
                </h3>
            </div>
            <button type="button" data-preview-close aria-label="Tutup modal" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
        </div>

        <form action="{{ action([\App\Http\Controllers\AdminController::class, 'storeDivision']) }}" method="POST" class="space-y-4 p-5 sm:p-6">
            @csrf
            <input type="hidden" name="_modal" value="tambah-divisi">

            <div>
                <label for="nama-divisi-baru" class="darin-label">Nama Divisi <span class="text-red-500">*</span></label>
                <input
                    id="nama-divisi-baru"
                    type="text"
                    name="name"
                    value="{{ old('_modal') === 'tambah-divisi' ? old('name') : '' }}"
                    required
                    maxlength="100"
                    placeholder="Contoh: Teknologi Informasi & Prasarana"
                    class="darin-input"
                >
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-[#ffc107] px-5 py-2 text-xs font-extrabold text-[#191712] transition hover:bg-amber-400">
                    Simpan Divisi
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL PREVIEW & KELOLA DIVISI (MAKS 10 PER HALAMAN)                   --}}
{{-- ===================================================================== --}}
@foreach($divisions as $division)
    @php
        $daftarMentor = $division->users->where('role', 'mentor')->values();
        $daftarMahasiswa = $division->users->where('role', 'magang')->values();
        $totalAnggota = $division->users_count ?? ($daftarMentor->count() + $daftarMahasiswa->count());
    @endphp

    <div
        id="modal-preview-divisi-{{ $division->id }}"
        data-preview-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-preview-divisi-{{ $division->id }}"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
    >
        <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">

            {{-- HEADER MODAL --}}
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview &amp; Kelola Divisi</span>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $totalAnggota > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $totalAnggota > 0 ? 'Terdaftar' : 'Kosong' }}
                        </span>
                    </div>
                    <h3 id="judul-preview-divisi-{{ $division->id }}" class="mt-1 break-words text-base font-extrabold text-gray-900">
                        {{ $division->name }}
                    </h3>
                </div>
                <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
            </div>

            {{-- ISI MODAL --}}
            <div class="space-y-5 overflow-y-auto px-5 py-5 sm:px-6">

                {{-- RINGKASAN --}}
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-purple-50/70 p-3.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-purple-600">Mentor</p>
                        <p class="mt-1 text-2xl font-extrabold text-purple-800">{{ $daftarMentor->count() }}</p>
                    </div>
                    <div class="rounded-xl bg-blue-50/70 p-3.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Mahasiswa Magang</p>
                        <p class="mt-1 text-2xl font-extrabold text-blue-800">{{ $daftarMahasiswa->count() }}</p>
                    </div>
                    <div class="col-span-2 rounded-xl bg-gray-50 p-3.5 sm:col-span-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Total Anggota</p>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ $totalAnggota }}</p>
                    </div>
                </div>

                {{-- DAFTAR MENTOR PADA DIVISI INI --}}
                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500">
                        Mentor pada Divisi Ini ({{ $daftarMentor->count() }})
                    </p>

                    @if($daftarMentor->isNotEmpty())
                        <div class="mt-3 divide-y divide-gray-200/70 rounded-xl border border-gray-100 bg-white">
                            @foreach($daftarMentor as $mentor)
                                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-xs">
                                    <div>
                                        <p class="font-bold text-gray-900">
                                            {{ $mentor->name }}
                                            @unless($mentor->isActive())
                                                <span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600">Nonaktif</span>
                                            @endunless
                                        </p>
                                        <p class="mt-0.5 text-gray-500">{{ $mentor->email }}</p>
                                    </div>
                                    <span class="rounded-full bg-purple-100 px-2.5 py-1 text-[10px] font-bold text-purple-800">Mentor</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-xs text-gray-400">Belum ada mentor yang ditempatkan di divisi ini.</p>
                    @endif
                </div>

                {{-- DAFTAR MAHASISWA MAGANG PADA DIVISI INI --}}
                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500">
                            Mahasiswa Magang pada Divisi Ini ({{ $daftarMahasiswa->count() }})
                        </p>
                        <a href="{{ route('admin.users', ['divisi' => $division->id, 'role' => 'magang']) }}" class="text-xs font-bold text-amber-700 hover:underline">
                            Kelola di Manajemen Pengguna →
                        </a>
                    </div>

                    @if($daftarMahasiswa->isNotEmpty())
                        <div class="mt-3 divide-y divide-gray-200/70 rounded-xl border border-gray-100 bg-white">
                            @foreach($daftarMahasiswa as $mhs)
                                <div class="flex flex-col justify-between gap-2 px-4 py-3 text-xs sm:flex-row sm:items-center">
                                    <div class="min-w-0">
                                        <p class="font-bold text-gray-900">
                                            {{ $mhs->name }}
                                            @unless($mhs->isActive())
                                                <span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600">Nonaktif</span>
                                            @endunless
                                        </p>
                                        <p class="mt-0.5 text-gray-500">
                                            {{ $mhs->nim ? 'NIM ' . $mhs->nim . ' · ' : '' }}{{ $mhs->university ?: $mhs->email }}
                                            @if($mhs->study_program) · {{ $mhs->study_program }} @endif
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">
                                            Mentor: <span class="font-semibold text-gray-600">{{ $mhs->mentor?->name ?? 'Belum ditentukan' }}</span>
                                        </p>
                                    </div>

                                    <a
                                        href="{{ route('admin.interns.recap', $mhs->id) }}"
                                        class="w-fit shrink-0 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-[11px] font-bold text-amber-800 transition hover:bg-amber-100"
                                    >
                                        Lihat Rekap
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-xs text-gray-400">Belum ada mahasiswa magang pada divisi ini.</p>
                    @endif
                </div>

                {{-- KELOLA DIVISI: UBAH NAMA & HAPUS --}}
                <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 md:grid-cols-2">

                    {{-- UBAH NAMA DIVISI --}}
                    <form
                        action="{{ action([\App\Http\Controllers\AdminController::class, 'updateDivision'], $division) }}"
                        method="POST"
                        class="space-y-3 rounded-xl border border-gray-200 bg-white p-4"
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="divisi-{{ $division->id }}">

                        <label for="edit-divisi-{{ $division->id }}" class="darin-label">
                            Ubah Nama Divisi
                        </label>
                        <input
                            id="edit-divisi-{{ $division->id }}"
                            type="text"
                            name="name"
                            value="{{ old('_modal') === 'divisi-' . $division->id ? old('name') : $division->name }}"
                            required
                            maxlength="100"
                            class="darin-input"
                        >
                        <button type="submit" class="w-full rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-extrabold text-[#191712] transition hover:bg-amber-400">
                            Simpan Nama Divisi
                        </button>
                    </form>

                    {{-- HAPUS DIVISI --}}
                    <div class="flex flex-col justify-between rounded-xl border border-red-100 bg-red-50/40 p-4">
                        <div>
                            <p class="text-xs font-bold text-red-800">Hapus Divisi</p>
                            @if($totalAnggota > 0)
                                <p class="mt-1.5 text-[11px] leading-5 text-red-700">
                                    Divisi tidak dapat dihapus karena masih memiliki {{ $totalAnggota }} pengguna. Pindahkan anggotanya terlebih dahulu melalui Manajemen Pengguna.
                                </p>
                            @else
                                <p class="mt-1.5 text-[11px] leading-5 text-gray-600">
                                    Divisi ini belum memiliki anggota dan dapat dihapus secara permanen.
                                </p>
                            @endif
                        </div>

                        <form
                            action="{{ action([\App\Http\Controllers\AdminController::class, 'destroyDivision'], $division) }}"
                            method="POST"
                            onsubmit="return confirm({{ \Illuminate\Support\Js::from('Hapus divisi ' . $division->name . '? Tindakan ini tidak dapat dibatalkan.') }})"
                            class="mt-3"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                @disabled($totalAnggota > 0)
                                class="w-full rounded-xl px-4 py-2 text-xs font-bold transition {{ $totalAnggota > 0 ? 'cursor-not-allowed border border-gray-200 bg-gray-100 text-gray-400' : 'bg-red-600 text-white hover:bg-red-700' }}"
                            >
                                Hapus Divisi
                            </button>
                        </form>
                    </div>

                </div>

            </div>

            {{-- FOOTER MODAL --}}
            <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">
                    Tutup
                </button>
            </div>

        </div>
    </div>
@endforeach

<script>
    (function () {
        const form = document.getElementById('form-filter-divisi-admin');
        const filterSelect = document.getElementById('filter-status-divisi');

        if (filterSelect && form) {
            filterSelect.addEventListener('change', function () {
                form.submit();
            });
        }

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

        @if($errors->any() && old('_modal'))
            bukaModal({{ \Illuminate\Support\Js::from(old('_modal')) }});
        @endif
    })();
</script>

</body>
</html>