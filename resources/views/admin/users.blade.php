<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pengguna - DARIN</title>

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
    $isPaginatedUsers = $users instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $isPaginatedPendaftar = $pendaftar instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    if ($isPaginatedUsers) {
        $users->fragment('daftar-pengguna');
    }

    if ($isPaginatedPendaftar) {
        $pendaftar->fragment('pendaftar-baru');
    }

    $roleFilter = $roleFilter ?? '';
    $statusFilter = $statusFilter ?? '';
    $divisiFilter = $divisiFilter ?? '';
    $cari = $cari ?? '';

    $totalPengguna = $ringkasanUsers['total'] ?? ($isPaginatedUsers ? $users->total() : $users->count());
    $totalMahasiswa = $ringkasanUsers['magang'] ?? $users->where('role', 'magang')->count();
    $totalMentor = $ringkasanUsers['mentor'] ?? $users->where('role', 'mentor')->count();
    $totalPeriode = $ringkasanUsers['periode'] ?? $users->filter(function ($user) {
        return $user->role === 'magang' && $user->start_date && $user->end_date;
    })->count();

    $totalPendaftarMenunggu = $totalPendaftarMenunggu ?? ($isPaginatedPendaftar ? $pendaftar->total() : $pendaftar->count());
    $adaFilterAktif = $roleFilter !== '' || $statusFilter !== '' || $divisiFilter !== '' || $cari !== '';
    $lokasiAktif = $locations->where('is_active', true);

    $queryDasar = array_filter([
        'divisi' => $divisiFilter !== '' ? $divisiFilter : null,
        'q' => $cari !== '' ? $cari : null,
    ], fn ($v) => $v !== null && $v !== '');

    $labelStatusFilter = [
        '' => 'Semua Status',
        'aktif' => 'Akun Aktif',
        'nonaktif' => 'Akun Nonaktif',
        'periode_terisi' => 'Periode Terisi',
        'periode_kosong' => 'Periode Belum Diatur',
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
                    Administrator / Pengguna
                </p>

                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900">
                    Manajemen Pengguna
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-500">
                    Kelola data pengguna, divisi, mentor, lokasi kerja, dan periode magang mahasiswa.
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

            {{-- TOMBOL TAMBAH MENTOR --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-500">
                    Gunakan filter di bawah atau klik tombol <strong class="text-gray-700">Preview &amp; Kelola</strong> pada setiap baris untuk mengatur akun.
                </p>

                <a href="{{ route('mentor.register') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#ffc107] px-5 py-2.5 text-sm font-bold text-[#191712] shadow-sm transition hover:bg-amber-400">
                    + Daftarkan Mentor
                </a>
            </div>

            {{-- NOTIFIKASI BERHASIL --}}
            @if(session('success'))
                <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-medium text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- PASSWORD BARU HASIL RESET (ditampilkan sekali) --}}
            @if(session('password_reset'))
                @php $reset = session('password_reset'); @endphp
                <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                    <p class="font-bold">Password baru untuk {{ $reset['name'] }} ({{ $reset['email'] }}):</p>
                    <p class="mt-2">
                        <code class="select-all rounded-lg bg-white px-3 py-1.5 font-mono text-base font-bold tracking-wider text-gray-900">{{ $reset['password'] }}</code>
                    </p>
                    <p class="mt-2 text-xs text-amber-800">
                        Password ini <strong>hanya ditampilkan sekali</strong>. Bagikan langsung ke pengguna secara pribadi,
                        lalu minta mereka menggantinya di halaman Profil setelah login.
                    </p>
                </div>
            @endif

            {{-- NOTIFIKASI ERROR --}}
            @if(session('error'))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            {{-- ERROR VALIDASI --}}
            @if($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                    <p class="font-bold">
                        Data belum berhasil disimpan.
                    </p>

                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- KARTU STATISTIK INTERAKTIF (klik kartu untuk filter cepat) --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                <a
                    href="{{ route('admin.users', $queryDasar) }}#daftar-pengguna"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-amber-400 {{ $roleFilter === '' && $statusFilter === '' ? 'ring-2 ring-amber-300/60' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Total Pengguna</p>
                    <p class="mt-3 text-3xl font-extrabold text-gray-900">{{ $totalPengguna }}</p>
                    <p class="mt-2 text-xs text-gray-400">Mentor &amp; mahasiswa magang</p>
                </a>

                <a
                    href="{{ route('admin.users', array_merge($queryDasar, ['role' => $roleFilter === 'magang' ? null : 'magang'])) }}#daftar-pengguna"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-blue-400 {{ $roleFilter === 'magang' ? 'border-blue-400 ring-2 ring-blue-200' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Mahasiswa Magang</p>
                    <p class="mt-3 text-3xl font-extrabold text-blue-700">{{ $totalMahasiswa }}</p>
                    <p class="mt-2 text-xs text-gray-400">Akun peserta magang</p>
                </a>

                <a
                    href="{{ route('admin.users', array_merge($queryDasar, ['role' => $roleFilter === 'mentor' ? null : 'mentor'])) }}#daftar-pengguna"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-purple-400 {{ $roleFilter === 'mentor' ? 'border-purple-400 ring-2 ring-purple-200' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Mentor</p>
                    <p class="mt-3 text-3xl font-extrabold text-purple-700">{{ $totalMentor }}</p>
                    <p class="mt-2 text-xs text-gray-400">Akun pembimbing</p>
                </a>

                <a
                    href="{{ route('admin.users', array_merge($queryDasar, ['status' => $statusFilter === 'periode_terisi' ? null : 'periode_terisi'])) }}#daftar-pengguna"
                    class="darin-card block rounded-2xl bg-white p-5 transition hover:border-green-400 {{ $statusFilter === 'periode_terisi' ? 'border-green-400 ring-2 ring-green-200' : '' }}"
                >
                    <p class="text-xs font-medium text-gray-500">Periode Terisi</p>
                    <p class="mt-3 text-3xl font-extrabold text-green-700">{{ $totalPeriode }}</p>
                    <p class="mt-2 text-xs text-gray-400">Mahasiswa dengan tanggal mulai dan selesai</p>
                </a>

            </section>

            {{-- FILTER QUERY TERPADU (?role=...&status=...&divisi=...&q=...) --}}
            <section class="darin-card rounded-2xl bg-white p-5">
                <form
                    id="form-filter-users-admin"
                    action="{{ route('admin.users') }}"
                    method="GET"
                    class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12"
                >
                    <div class="xl:col-span-2">
                        <label for="filter-role" class="darin-label">Role</label>
                        <select id="filter-role" name="role" class="darin-input bg-gray-50">
                            <option value="">Semua Role</option>
                            <option value="magang" @selected($roleFilter === 'magang')>Mahasiswa Magang</option>
                            <option value="mentor" @selected($roleFilter === 'mentor')>Mentor</option>
                        </select>
                    </div>

                    <div class="xl:col-span-3">
                        <label for="filter-status" class="darin-label">Status Akun / Periode</label>
                        <select id="filter-status" name="status" class="darin-input bg-gray-50">
                            @foreach($labelStatusFilter as $nilai => $teks)
                                <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="xl:col-span-3">
                        <label for="filter-divisi" class="darin-label">Divisi</label>
                        <select id="filter-divisi" name="divisi" class="darin-input bg-gray-50">
                            <option value="">Semua Divisi</option>
                            <option value="kosong" @selected($divisiFilter === 'kosong')>Belum Ditetapkan</option>
                            @foreach($divisions as $division)
                                <option value="{{ $division->id }}" @selected((string) $divisiFilter === (string) $division->id)>
                                    {{ $division->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="xl:col-span-4">
                        <label for="filter-cari" class="darin-label">Cari Nama / Email / NIM / Kampus</label>
                        <div class="flex gap-2">
                            <input
                                type="search"
                                id="filter-cari"
                                name="q"
                                value="{{ $cari }}"
                                maxlength="100"
                                placeholder="Ketik kata kunci..."
                                class="darin-input min-w-0 flex-1 bg-gray-50"
                            >
                            <button
                                type="submit"
                                class="shrink-0 rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-extrabold text-[#191712] transition hover:bg-amber-400"
                            >
                                Cari
                            </button>
                            @if($adaFilterAktif)
                                <a
                                    href="{{ route('admin.users') }}"
                                    class="inline-flex shrink-0 items-center rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-50"
                                >
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </section>

            {{-- ================================================================= --}}
            {{-- PENDAFTAR BARU (TABEL RINGKAS + PREVIEW & PROSES + PAGING 10/HAL) --}}
            {{-- ================================================================= --}}
            <section id="pendaftar-baru" class="darin-card scroll-mt-6 overflow-hidden rounded-2xl bg-white">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 p-5 sm:p-6">
                    <div>
                        <h2 class="font-extrabold text-gray-900">Pendaftar Baru</h2>
                        <p class="mt-1 text-xs leading-5 text-gray-500">
                            Mahasiswa yang mendaftar sendiri belum bisa login sebelum disetujui.
                            Tetapkan lokasi absensi, periode magang, dan (opsional) mentor serta divisi.
                        </p>
                    </div>

                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $totalPendaftarMenunggu > 0 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-500' }}">
                        {{ $totalPendaftarMenunggu }} menunggu
                    </span>
                </div>

                @if ($pendaftar->isEmpty())
                    <div class="p-5 sm:p-6">
                        <p class="rounded-xl bg-gray-50 px-4 py-3 text-xs text-gray-500">
                            {{ $cari !== '' ? 'Tidak ada pendaftar baru yang sesuai dengan kata kunci pencarian.' : 'Tidak ada pendaftar yang menunggu persetujuan.' }}
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                            <thead class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-5 py-3.5">Calon Peserta</th>
                                    <th class="px-5 py-3.5">Kampus &amp; Domisili</th>
                                    <th class="px-5 py-3.5">Waktu Daftar</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($pendaftar as $calon)
                                    <tr class="align-top transition hover:bg-amber-50/30">
                                        <td class="px-5 py-4">
                                            <p class="font-bold text-gray-900">{{ $calon->name }}</p>
                                            <p class="mt-0.5 break-all text-xs text-gray-500">{{ $calon->email }}</p>
                                            @if ($calon->nim)
                                                <p class="mt-0.5 text-[11px] text-gray-400">NIM: {{ $calon->nim }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-xs text-gray-600">
                                            <p class="font-semibold text-gray-800">{{ $calon->university ?: 'Universitas belum diisi' }}</p>
                                            @if ($calon->study_program)
                                                <p class="mt-0.5 text-gray-500">{{ $calon->study_program }}</p>
                                            @endif
                                            @if ($calon->domicile)
                                               <p class="mt-0.5 text-gray-600">Domisili {{ $calon->domicile ?: '-' }}</p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-xs text-gray-500">
                                            {{ $calon->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <button
                                                type="button"
                                                data-preview-open="pendaftar-{{ $calon->id }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#ffc107] px-3.5 py-2 text-xs font-bold text-[#191712] shadow-sm transition hover:bg-amber-400"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                                Preview &amp; Proses
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION PENDAFTAR BARU --}}
                    @if ($isPaginatedPendaftar && $pendaftar->hasPages())
                        <nav aria-label="Navigasi halaman pendaftar baru" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                            <p class="text-xs text-gray-500">
                                Halaman <span class="font-bold text-gray-800">{{ $pendaftar->currentPage() }}</span>
                                dari <span class="font-bold text-gray-800">{{ $pendaftar->lastPage() }}</span>
                                ({{ $pendaftar->firstItem() }}–{{ $pendaftar->lastItem() }} dari {{ $pendaftar->total() }} pendaftar)
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($pendaftar->onFirstPage())
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                                @else
                                    <a href="{{ $pendaftar->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                                @endif

                                @foreach ($pendaftar->getUrlRange(1, $pendaftar->lastPage()) as $nomor => $url)
                                    @if ($nomor === $pendaftar->currentPage())
                                        <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                                    @else
                                        <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                                    @endif
                                @endforeach

                                @if ($pendaftar->hasMorePages())
                                    <a href="{{ $pendaftar->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                                @else
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                                @endif
                            </div>
                        </nav>
                    @endif
                @endif
            </section>

            {{-- INFORMASI PERIODE MAGANG --}}
            <section class="darin-card rounded-2xl bg-white p-5 sm:p-6">
                <div class="flex items-start gap-4">

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100">
                        <span class="text-sm font-extrabold text-amber-800">01</span>
                    </div>

                    <div>
                        <h2 class="font-extrabold text-gray-900">
                            Pengaturan Periode Magang
                        </h2>

                        <p class="mt-2 text-sm leading-6 text-gray-600">
                            Tentukan tanggal mulai dan tanggal selesai magang setiap mahasiswa melalui tombol <strong>Preview &amp; Kelola</strong>.
                            Kedua tanggal disimpan sesuai periode yang ditetapkan administrator.
                        </p>

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Tanggal selesai tidak boleh lebih awal daripada tanggal mulai.
                        </p>
                    </div>

                </div>
            </section>

            {{-- ================================================================= --}}
            {{-- DAFTAR PENGGUNA (TABEL RINGKAS + MODAL PREVIEW + PAGING 10/HAL)   --}}
            {{-- ================================================================= --}}
            <section id="daftar-pengguna" class="darin-card scroll-mt-6 overflow-hidden rounded-2xl bg-white">

                <div class="border-b border-gray-100 px-5 py-5 sm:px-6">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-extrabold text-gray-900">
                                    Daftar Pengguna
                                </h2>

                                @if($roleFilter !== '')
                                    <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800">
                                        {{ $roleFilter === 'magang' ? 'Mahasiswa Magang' : 'Mentor' }}
                                    </span>
                                @endif

                                @if($statusFilter !== '' && isset($labelStatusFilter[$statusFilter]))
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                        {{ $labelStatusFilter[$statusFilter] }}
                                    </span>
                                @endif
                            </div>

                            <p class="mt-1 text-sm text-gray-500">
                                Atur divisi, mentor, lokasi kerja, periode magang, dan akun setiap pengguna.
                            </p>
                        </div>

                        <span class="w-fit rounded-full bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-600">
                            @if ($isPaginatedUsers && $users->total() > 0)
                                Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} pengguna
                            @else
                                0 pengguna
                            @endif
                        </span>
                    </div>
                </div>

                @if($users->isNotEmpty())

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[920px] border-collapse text-left text-sm">

                            <thead class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-5 py-4">Pengguna</th>
                                    <th class="px-5 py-4">Role</th>
                                    <th class="px-5 py-4">Divisi &amp; Penempatan</th>
                                    <th class="px-5 py-4">Periode Magang</th>
                                    <th class="px-5 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">

                                @foreach($users as $user)

                                    @php
                                        $mahasiswaMagang = $user->role === 'magang';
                                        $initials = collect(preg_split('/\s+/', trim((string) $user->name)))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
                                            ->implode('');
                                    @endphp

                                    <tr class="align-top transition hover:bg-amber-50/30">

                                        {{-- IDENTITAS RINGKAS --}}
                                        <td class="px-5 py-4">
                                            <div class="flex items-start gap-3">
                                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $mahasiswaMagang ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                                    {{ $initials ?: 'U' }}
                                                </div>

                                                <div class="min-w-0">
                                                    <p class="font-bold {{ $user->isActive() ? 'text-gray-900' : 'text-gray-400 line-through' }}">
                                                        {{ $user->name }}
                                                    </p>

                                                    @unless($user->isActive())
                                                        <span class="mt-1 inline-block rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600">
                                                            NONAKTIF · tidak bisa login
                                                        </span>
                                                    @endunless

                                                    <p class="mt-0.5 break-all text-xs text-gray-500">
                                                        {{ $user->email }}
                                                    </p>

                                                    @if($user->nim)
                                                        <p class="mt-0.5 text-[11px] text-gray-400">
                                                            NIM: {{ $user->nim }}
                                                        </p>
                                                    @elseif($user->nip)
                                                        <p class="mt-0.5 text-[11px] text-gray-400">
                                                            NIP: {{ $user->nip }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        {{-- ROLE --}}
                                        <td class="whitespace-nowrap px-5 py-4">
                                            @if($user->role === 'magang')
                                                <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">
                                                    Mahasiswa Magang
                                                </span>
                                            @elseif($user->role === 'mentor')
                                                <span class="inline-flex rounded-full bg-purple-100 px-3 py-1 text-xs font-bold text-purple-800">
                                                    Mentor
                                                </span>
                                            @elseif(in_array($user->role, ['admin', 'hr'], true))
                                                <span class="inline-flex rounded-full bg-gray-200 px-3 py-1 text-xs font-bold text-gray-800">
                                                    Admin
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-700">
                                                    {{ $user->role }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- RINGKASAN DIVISI, MENTOR, LOKASI --}}
                                        <td class="px-5 py-4 text-xs">
                                            <p class="font-bold text-gray-800">
                                                {{ optional($user->division)->name ?? 'Divisi belum ditetapkan' }}
                                            </p>

                                            @if($mahasiswaMagang)
                                                <p class="mt-1 text-gray-500">
                                                    Mentor: <span class="font-semibold text-gray-700">{{ optional($user->mentor)->name ?? 'Belum ditentukan' }}</span>
                                                </p>

                                                <p class="mt-0.5 text-gray-500">
                                                    Lokasi: <span class="font-semibold text-gray-700">{{ $user->location?->name ?? 'Belum ditetapkan' }}</span>
                                                </p>

                                                @if($user->location && !$user->location->is_active)
                                                    <span class="mt-1 inline-block rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600">
                                                        Lokasi nonaktif
                                                    </span>
                                                @endif
                                            @elseif($user->position)
                                                <p class="mt-1 text-gray-500">{{ $user->position }}</p>
                                            @endif
                                        </td>

                                        {{-- RINGKASAN PERIODE MAGANG --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-xs">
                                            @if($mahasiswaMagang)
                                                @if($user->start_date && $user->end_date)
                                                    <p class="font-bold text-gray-800">
                                                        {{ $user->start_date->format('d M Y') }} – {{ $user->end_date->format('d M Y') }}
                                                    </p>
                                                    @php $statusMagang = $user->internshipStatus(); @endphp
                                                    <span class="mt-1.5 inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold
                                                        {{ match ($statusMagang) {
                                                            \App\Models\User::INTERNSHIP_ACTIVE => 'bg-emerald-100 text-emerald-700',
                                                            \App\Models\User::INTERNSHIP_UPCOMING => 'bg-blue-100 text-blue-700',
                                                            default => 'bg-gray-200 text-gray-600',
                                                        } }}">
                                                        {{ match ($statusMagang) {
                                                            \App\Models\User::INTERNSHIP_ACTIVE => 'Aktif',
                                                            \App\Models\User::INTERNSHIP_UPCOMING => 'Belum mulai',
                                                            default => 'Tidak aktif (selesai)',
                                                        } }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800">
                                                        Belum diatur
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-gray-400">Tidak berlaku</span>
                                            @endif
                                        </td>

                                        {{-- AKSI --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                                @if($mahasiswaMagang)
                                                    <a href="{{ route('admin.interns.recap', $user->id) }}"
                                                       class="rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100">
                                                        Lihat Rekap
                                                    </a>
                                                @endif

                                                <button
                                                    type="button"
                                                    data-preview-open="user-{{ $user->id }}"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#191712] px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-gray-800"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                    Preview &amp; Kelola
                                                </button>
                                            </div>
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION DAFTAR PENGGUNA --}}
                    @if ($isPaginatedUsers && $users->hasPages())
                        <nav aria-label="Navigasi halaman daftar pengguna" class="flex flex-col justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                            <p class="text-xs text-gray-500">
                                Halaman <span class="font-bold text-gray-800">{{ $users->currentPage() }}</span>
                                dari <span class="font-bold text-gray-800">{{ $users->lastPage() }}</span>
                                ({{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} pengguna)
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($users->onFirstPage())
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Sebelumnya</span>
                                @else
                                    <a href="{{ $users->previousPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Sebelumnya</a>
                                @endif

                                @foreach ($users->getUrlRange(1, $users->lastPage()) as $nomor => $url)
                                    @if ($nomor === $users->currentPage())
                                        <span aria-current="page" class="rounded-lg bg-[#ffc107] px-3 py-1.5 text-xs font-extrabold text-[#191712] shadow-sm">{{ $nomor }}</span>
                                    @else
                                        <a href="{{ $url }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">{{ $nomor }}</a>
                                    @endif
                                @endforeach

                                @if ($users->hasMorePages())
                                    <a href="{{ $users->nextPageUrl() }}" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">Berikutnya</a>
                                @else
                                    <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-300">Berikutnya</span>
                                @endif
                            </div>
                        </nav>
                    @endif

                @else

                    {{-- DATA KOSONG --}}
                    <div class="px-6 py-16 text-center">
                        @if($adaFilterAktif)
                            <h3 class="text-lg font-extrabold text-gray-900">
                                Tidak Ada Pengguna Sesuai Filter
                            </h3>

                            <p class="mt-2 text-sm leading-6 text-gray-500">
                                Coba ubah pilihan role, status, divisi, atau kata kunci pencarian.
                            </p>

                            <a href="{{ route('admin.users') }}"
                               class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2.5 text-xs font-extrabold text-[#191712] transition hover:bg-amber-400">
                                Tampilkan Semua Pengguna
                            </a>
                        @else
                            <h3 class="text-lg font-extrabold text-gray-900">
                                Belum Ada Pengguna
                            </h3>

                            <p class="mt-2 text-sm leading-6 text-gray-500">
                                Data pengguna yang terdaftar akan muncul di halaman ini.
                            </p>
                        @endif
                    </div>

                @endif

                <div class="border-t border-gray-100 bg-gray-50 px-5 py-4 text-xs leading-5 text-gray-500 sm:px-6">
                    Perubahan divisi, penugasan mentor, lokasi kerja, dan periode magang tersimpan setelah formulir terkait berhasil divalidasi.
                </div>

            </section>

            {{-- FOOTER --}}
            <footer class="border-t border-gray-200 pb-4 pt-5 text-center text-xs text-gray-400">
                © {{ date('Y') }} DARIN — Sistem Presensi Geospasial Terintegrasi ESDM
            </footer>

        </div>

    </main>

</div>

{{-- ===================================================================== --}}
{{-- MODAL PREVIEW & PROSES PENDAFTAR BARU (MAKS 10 PER HALAMAN)           --}}
{{-- ===================================================================== --}}
@foreach ($pendaftar as $calon)
    <div
        id="modal-preview-pendaftar-{{ $calon->id }}"
        data-preview-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-preview-pendaftar-{{ $calon->id }}"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
    >
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview Pendaftar Baru</span>
                    <h3 id="judul-preview-pendaftar-{{ $calon->id }}" class="mt-1 text-base font-extrabold text-gray-900">
                        {{ $calon->name }}
                    </h3>
                </div>
                <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 text-xs sm:grid-cols-2">
                    <div>
                        <p class="font-semibold text-gray-400">Kontak &amp; Identitas</p>
                        <p class="mt-1 font-bold text-gray-800">{{ $calon->email }}</p>
                        <p class="mt-0.5 text-gray-600">NIM: {{ $calon->nim ?: '-' }}</p>
                        <p class="mt-0.5 text-gray-600">Telepon: {{ $calon->phone ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-400">Akademik &amp; Domisili</p>
                        <p class="mt-1 font-bold text-gray-800">{{ $calon->university ?: 'Universitas belum diisi' }}</p>
                        <p class="mt-0.5 text-gray-600">{{ $calon->study_program ?: '-' }}</p>
                        <p class="mt-0.5 text-gray-600">Domisili: {{ $calon->domicile ?: '-' }}</p>
                    </div>
                </div>

                <form action="{{ route('admin.users.approve', $calon->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="darin-label" for="lokasi-{{ $calon->id }}">Lokasi Absensi *</label>
                            <select id="lokasi-{{ $calon->id }}" name="location_id" required class="darin-input">
                                <option value="">Pilih lokasi</option>
                                @foreach ($lokasiAktif as $lokasi)
                                    <option value="{{ $lokasi->id }}">{{ $lokasi->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="darin-label" for="mulai-{{ $calon->id }}">Mulai Magang *</label>
                            <input id="mulai-{{ $calon->id }}" type="date" name="start_date" required class="darin-input">
                        </div>
                        <div>
                            <label class="darin-label" for="selesai-{{ $calon->id }}">Selesai Magang *</label>
                            <input id="selesai-{{ $calon->id }}" type="date" name="end_date" required class="darin-input">
                        </div>
                        <div>
                            <label class="darin-label" for="mentor-{{ $calon->id }}">Mentor</label>
                            <select id="mentor-{{ $calon->id }}" name="mentor_id" class="darin-input">
                                <option value="">Belum ditentukan</option>
                                @foreach ($mentors as $mentorPilihan)
                                    <option value="{{ $mentorPilihan->id }}">{{ $mentorPilihan->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="darin-label" for="divisi-{{ $calon->id }}">Divisi</label>
                            <select id="divisi-{{ $calon->id }}" name="division_id" class="darin-input">
                                <option value="">Belum ditentukan</option>
                                @foreach ($divisions as $divisi)
                                    <option value="{{ $divisi->id }}">{{ $divisi->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4">
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                            Setujui Pendaftaran
                        </button>
                        <button
                            type="submit"
                            form="tolak-{{ $calon->id }}"
                            class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700 transition hover:bg-red-100"
                        >
                            Tolak &amp; Hapus
                        </button>
                    </div>
                </form>

                <form
                    id="tolak-{{ $calon->id }}"
                    action="{{ route('admin.users.reject', $calon->id) }}"
                    method="POST"
                    onsubmit="return confirm('Tolak pendaftaran ini? Akun akan dihapus.')"
                >
                    @csrf
                    @method('DELETE')
                </form>
            </div>

            <div class="flex justify-end border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">Tutup</button>
            </div>
        </div>
    </div>
@endforeach

{{-- ===================================================================== --}}
{{-- MODAL PREVIEW & KELOLA PENGGUNA (MAKS 10 PER HALAMAN)                 --}}
{{-- ===================================================================== --}}
@foreach ($users as $user)
    @php
        $roleDapatDivisi = in_array($user->role, ['magang', 'mentor'], true);
        $mahasiswaMagang = $user->role === 'magang';
        $bolehKelola = !in_array($user->role, ['admin', 'hr'], true) || auth()->user()->role === 'admin';
    @endphp

    <div
        id="modal-preview-user-{{ $user->id }}"
        data-preview-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-preview-user-{{ $user->id }}"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
    >
        <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">

            {{-- HEADER MODAL --}}
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Preview &amp; Kelola Pengguna</span>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $mahasiswaMagang ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                            {{ $mahasiswaMagang ? 'Mahasiswa Magang' : ($user->role === 'mentor' ? 'Mentor' : ucfirst($user->role)) }}
                        </span>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $user->isActive() ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            {{ $user->isActive() ? 'Akun Aktif' : 'Akun Nonaktif' }}
                        </span>
                    </div>

                    <h3 id="judul-preview-user-{{ $user->id }}" class="mt-1 break-words text-base font-extrabold text-gray-900">
                        {{ $user->name }}
                    </h3>
                </div>

                <button type="button" data-preview-close aria-label="Tutup preview" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
            </div>

            {{-- ISI MODAL --}}
            <div class="space-y-5 overflow-y-auto px-5 py-5 sm:px-6">

                {{-- 1. RINGKASAN PROFIL LENGKAP --}}
                <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="font-semibold text-gray-400">Email &amp; Telepon</p>
                        <p class="mt-1 break-all font-bold text-gray-800">{{ $user->email }}</p>
                        <p class="mt-0.5 text-gray-600">Telp: {{ $user->phone ?: '-' }}</p>
                    </div>

                    @if($mahasiswaMagang)
                        <div>
                            <p class="font-semibold text-gray-400">Data Akademik</p>
                            <p class="mt-1 font-bold text-gray-800">{{ $user->university ?: '-' }}</p>
                            <p class="mt-0.5 text-gray-600">Prodi: {{ $user->study_program ?: '-' }}</p>
                            <p class="mt-0.5 text-gray-600">NIM: {{ $user->nim ?: '-' }}</p>
                        </div>

                        <div>
                            <p class="font-semibold text-gray-400">Penempatan Saat Ini</p>
                            <p class="mt-1 text-gray-700">Divisi: <span class="font-bold">{{ optional($user->division)->name ?? 'Belum ditetapkan' }}</span></p>
                            <p class="mt-0.5 text-gray-700">Mentor: <span class="font-bold">{{ optional($user->mentor)->name ?? 'Belum ditentukan' }}</span></p>
                            <p class="mt-0.5 text-gray-700">Lokasi: <span class="font-bold">{{ $user->location?->name ?? 'Belum ditetapkan' }}</span></p>
                            @if($user->domicile)
                                <p class="mt-0.5 text-gray-600">Domisili: {{ $user->domicile }}</p>
                            @endif
                        </div>
                    @else
                        <div>
                            <p class="font-semibold text-gray-400">Data Pembimbing</p>
                            <p class="mt-1 font-bold text-gray-800">NIP: {{ $user->nip ?: '-' }}</p>
                            <p class="mt-0.5 text-gray-600">Jabatan: {{ $user->position ?: '-' }}</p>
                        </div>

                        <div>
                            <p class="font-semibold text-gray-400">Divisi Saat Ini</p>
                            <p class="mt-1 font-bold text-gray-800">{{ optional($user->division)->name ?? 'Belum ditetapkan' }}</p>
                        </div>
                    @endif
                </div>

                {{-- 2. FORM PENEMPATAN & PERIODE --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                    {{-- FORM DIVISI --}}
                    @if($roleDapatDivisi)
                        <form
                            action="{{ route('admin.users.division', $user->id) }}"
                            method="POST"
                            class="space-y-3 rounded-xl border border-gray-200 bg-white p-4"
                        >
                            @csrf
                            @method('PUT')

                            <label for="division_id_{{ $user->id }}" class="darin-label">
                                {{ $user->role === 'mentor' ? 'Divisi Mentor' : 'Tetapkan Divisi' }}
                            </label>

                            <select id="division_id_{{ $user->id }}" name="division_id" class="darin-input">
                                <option value="">Belum ditetapkan</option>
                                @foreach($divisions as $division)
                                    <option value="{{ $division->id }}" @selected((string) $user->division_id === (string) $division->id)>
                                        {{ $division->name }}
                                    </option>
                                @endforeach
                            </select>

                            <button type="submit" class="w-full rounded-xl bg-[#ffc107] px-3 py-2 text-xs font-extrabold text-black transition hover:bg-amber-400">
                                Simpan Divisi
                            </button>
                        </form>
                    @endif

                    {{-- FORM MENTOR (KHUSUS MAHASISWA) --}}
                    @if($mahasiswaMagang)
                        <form
                            action="{{ route('admin.users.mentor', $user->id) }}"
                            method="POST"
                            class="space-y-3 rounded-xl border border-gray-200 bg-white p-4"
                        >
                            @csrf
                            @method('PUT')

                            <label for="mentor_id_{{ $user->id }}" class="darin-label">Tetapkan Mentor</label>

                            <select id="mentor_id_{{ $user->id }}" name="mentor_id" class="darin-input">
                                <option value="">Belum ditentukan</option>
                                @foreach($mentors as $mentor)
                                    <option value="{{ $mentor->id }}" @selected((string) $user->mentor_id === (string) $mentor->id)>
                                        {{ $mentor->name }}{{ $mentor->division ? ' — ' . $mentor->division->name : '' }}{{ $mentor->isActive() ? '' : ' (nonaktif)' }}
                                    </option>
                                @endforeach
                            </select>

                            <button type="submit" class="w-full rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-extrabold text-amber-900 transition hover:bg-amber-100">
                                Simpan Mentor
                            </button>

                            @if($mentors->isEmpty())
                                <p class="text-[11px] text-amber-700">Belum ada akun Mentor. Buat akun Mentor terlebih dahulu.</p>
                            @else
                                <p class="text-[11px] text-gray-400">Mentor dapat dipilih langsung dan tidak harus dari divisi yang sama.</p>
                            @endif
                        </form>

                        {{-- FORM LOKASI KANTOR --}}
                        <form
                            action="{{ route('admin.users.location', $user->id) }}"
                            method="POST"
                            class="space-y-3 rounded-xl border border-gray-200 bg-white p-4"
                        >
                            @csrf
                            @method('PUT')

                            <label for="location_id_{{ $user->id }}" class="darin-label">Tetapkan Lokasi Kantor</label>

                            <select id="location_id_{{ $user->id }}" name="location_id" class="darin-input">
                                <option value="">Belum ditetapkan</option>
                                @foreach($locations as $lokasiPilihan)
                                    <option
                                        value="{{ $lokasiPilihan->id }}"
                                        @selected((string) $user->location_id === (string) $lokasiPilihan->id)
                                        @disabled(!$lokasiPilihan->is_active && (int) $user->location_id !== (int) $lokasiPilihan->id)
                                    >
                                        {{ $lokasiPilihan->name }}{{ $lokasiPilihan->is_active ? '' : ' (Nonaktif)' }}
                                    </option>
                                @endforeach
                            </select>

                            @if($user->location && !$user->location->is_active)
                                <p class="text-[11px] text-red-600">Lokasi saat ini nonaktif. Pilih lokasi aktif untuk penempatan berikutnya.</p>
                            @endif

                            <button type="submit" class="w-full rounded-xl bg-[#ffc107] px-3 py-2 text-xs font-extrabold text-black transition hover:bg-amber-400">
                                Simpan Lokasi
                            </button>

                            @if($lokasiAktif->isEmpty())
                                <p class="text-[11px] text-amber-700">Belum ada lokasi aktif. Tambahkan melalui menu Lokasi Absensi.</p>
                            @endif
                        </form>

                        {{-- FORM PERIODE MAGANG --}}
                        <form
                            action="{{ route('admin.users.internship-period', $user->id) }}"
                            method="POST"
                            class="space-y-3 rounded-xl border border-gray-200 bg-white p-4"
                        >
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="start_date_{{ $user->id }}" class="darin-label">Tanggal Mulai</label>
                                    <input
                                        type="date"
                                        id="start_date_{{ $user->id }}"
                                        name="start_date"
                                        value="{{ $user->start_date ? $user->start_date->format('Y-m-d') : '' }}"
                                        required
                                        class="darin-input"
                                    >
                                </div>

                                <div>
                                    <label for="end_date_{{ $user->id }}" class="darin-label">Tanggal Selesai</label>
                                    <input
                                        type="date"
                                        id="end_date_{{ $user->id }}"
                                        name="end_date"
                                        value="{{ $user->end_date ? $user->end_date->format('Y-m-d') : '' }}"
                                        min="{{ $user->start_date ? $user->start_date->format('Y-m-d') : '' }}"
                                        required
                                        class="darin-input"
                                    >
                                </div>
                            </div>

                            <button type="submit" class="w-full rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-extrabold text-black transition hover:bg-amber-400">
                                Simpan Periode
                            </button>
                        </form>
                    @endif
                </div>

                {{-- 3. KELOLA AKUN (EDIT DATA, RESET PASSWORD, NONAKTIFKAN/AKTIFKAN) --}}
                @if(auth()->id() !== $user->id)
                    <div class="space-y-4 border-t border-gray-100 pt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-extrabold uppercase tracking-wide text-gray-500">Pengaturan Akun &amp; Keamanan</p>

                            <div class="flex flex-wrap items-center gap-2">
                                {{-- RESET PASSWORD --}}
                                <form action="{{ route('admin.users.password-reset', $user->id) }}" method="POST"
                                      onsubmit="return confirm({{ \Illuminate\Support\Js::from('Reset password ' . $user->name . '? Password lama tidak bisa dipakai lagi.') }});">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-bold text-gray-700 transition hover:bg-gray-50">
                                        Reset Password
                                    </button>
                                </form>

                                @if($bolehKelola)
                                    {{-- NONAKTIF / AKTIFKAN --}}
                                    <form action="{{ route('admin.users.status', $user->id) }}" method="POST"
                                          onsubmit="return confirm({{ \Illuminate\Support\Js::from($user->isActive()
                                              ? 'Nonaktifkan akun ' . $user->name . '? Akun tidak bisa login, data tetap tersimpan.'
                                              : 'Aktifkan kembali akun ' . $user->name . '?') }});">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-xl border px-3.5 py-2 text-xs font-bold transition {{ $user->isActive() ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $user->isActive() ? 'Nonaktifkan Akun' : 'Aktifkan Kembali' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($bolehKelola)
                            <details class="rounded-xl border border-gray-200 bg-gray-50/70 p-4" data-tanpa-animasi>
                                <summary class="cursor-pointer list-none text-xs font-bold text-gray-800 hover:text-amber-700">
                                    Edit Data Akun
                                </summary>

                                <form action="{{ route('admin.users.account', $user->id) }}" method="POST" class="mt-4 space-y-3 text-xs">
                                    @csrf
                                    @method('PUT')

                                    @php
                                        $kolomAkun = [
                                            ['name', 'Nama', 'text', true],
                                            ['email', 'Email', 'email', true],
                                            ['phone', 'Telepon', 'text', false],
                                        ];

                                        $kolomAkun = array_merge($kolomAkun, $user->role === 'magang'
                                            ? [['nim', 'NIM', 'text', false], ['university', 'Universitas', 'text', false], ['study_program', 'Program Studi', 'text', false]]
                                            : [['nip', 'NIP', 'text', false], ['position', 'Jabatan', 'text', false]]);
                                    @endphp

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        @foreach($kolomAkun as [$kolom, $label, $tipe, $wajib])
                                            <label class="block">
                                                <span class="darin-label">{{ $label }}</span>
                                                <input type="{{ $tipe }}" name="{{ $kolom }}" value="{{ $user->{$kolom} }}"
                                                       @if($wajib) required @endif maxlength="255"
                                                       class="darin-input">
                                            </label>
                                        @endforeach
                                    </div>

                                    <button type="submit" class="rounded-xl bg-[#191712] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-gray-800">
                                        Simpan Perubahan
                                    </button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endif

            </div>

            {{-- FOOTER MODAL --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3 sm:px-6">
                @if($mahasiswaMagang)
                    <a href="{{ route('admin.interns.recap', $user->id) }}" class="text-xs font-bold text-amber-700 hover:underline">
                        Buka Halaman Rekap Peserta →
                    </a>
                @else
                    <span></span>
                @endif

                <button type="button" data-preview-close class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100">
                    Tutup
                </button>
            </div>

        </div>
    </div>
@endforeach

<script>
    (function () {
        const form = document.getElementById('form-filter-users-admin');

        // Auto-submit saat filter dropdown diubah.
        ['filter-role', 'filter-status', 'filter-divisi'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el && form) {
                el.addEventListener('change', function () {
                    form.submit();
                });
            }
        });

        // Kontrol buka/tutup modal preview & kelola.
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

</body>
</html>