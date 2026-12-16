<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Absensi &amp; Izin - DARIN</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #fcfbf9;
        }
    </style>
</head>

<body class="text-gray-800 flex min-h-screen">

    @include('layouts.sidebar')

    <main class="flex-1 min-w-0 overflow-y-auto p-5 md:p-10">

        {{-- HEADER --}}
        <header class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Riwayat Absensi &amp; Izin
                </h1>

                <p class="text-sm text-gray-500 mt-1">
                    Catatan masuk, pulang, metode kerja, lokasi, serta status pengajuan izin/sakit.
                </p>

                <div class="w-16 h-1 bg-[#ffc107] mt-2 rounded-full"></div>
            </div>

            <div class="flex flex-wrap gap-3">
                <a
                    href="{{ route('rekap.saya') }}"
                    title="Rekap kehadiran seluruh periode magang (untuk laporan akhir)"
                    class="px-4 py-2.5 bg-white border border-amber-300 text-amber-800 text-xs font-bold rounded-xl shadow-sm hover:bg-amber-50 transition"
                >
                    Laporan Akhir Magang
                </a>

                <a
                    href="{{ route('riwayat.export-pdf', ['bulan' => isset($periode) ? $periode->format('Y-m') : now('Asia/Jakarta')->format('Y-m')]) }}"
                    class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-xs font-bold rounded-xl shadow-sm hover:bg-gray-50 transition"
                >
                    Unduh PDF
                </a>
            </div>
        </header>

        {{-- PESAN --}}
        @if(session('success'))
            <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <p class="font-bold mb-1">Koreksi belum terkirim:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- INFORMASI USER --}}
        <section class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <span class="text-[10px] font-bold uppercase text-gray-400 block">
                        Peserta Magang
                    </span>

                    <h2 class="text-lg font-bold text-gray-800">
                        {{ Auth::user()->name ?? 'Pengguna' }}
                    </h2>

                    <p class="text-xs text-gray-500">
                        {{ Auth::user()->email ?? '-' }}
                    </p>
                </div>

                <div class="md:text-right">
                    <span class="text-[10px] font-bold uppercase text-gray-400 block">
                        Periode Laporan
                    </span>

                    <span class="text-sm font-bold text-gray-800">
                        {{ isset($periode) ? $periode->translatedFormat('F Y') : now('Asia/Jakarta')->translatedFormat('F Y') }}
                    </span>
                </div>
            </div>
        </section>

        {{-- FILTER BULAN & STATUS (query URL ?bulan=...&status=...) --}}
        @php
            $bulanDipilih = isset($periode) ? $periode->format('Y-m') : now('Asia/Jakarta')->format('Y-m');
            $bulanSekarang = now('Asia/Jakarta')->format('Y-m');
            $statusFilter = $statusFilter ?? '';
            $opsiStatus = [
                '' => 'Semua Status',
                'hadir' => 'Hadir (Tepat Waktu)',
                'terlambat' => 'Terlambat',
                'dinas_luar' => 'Dinas Luar',
                'izin' => 'Izin',
                'sakit' => 'Sakit',
                'alfa' => 'Alfa',
                'libur' => 'Hari Libur',
            ];
        @endphp

        <section class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 mb-6">
            <form
                id="form-filter-bulan"
                action="{{ route('riwayat.absen') }}"
                method="GET"
                class="flex flex-col md:flex-row md:items-end gap-4"
            >
                <div class="w-full md:w-64">
                    <label for="bulan" class="block text-xs font-bold text-gray-600 mb-2">
                        Tampilkan Bulan
                    </label>

                    <input
                        type="month"
                        name="bulan"
                        id="bulan"
                        value="{{ $bulanDipilih }}"
                        @if (!empty($bulanPertama)) min="{{ $bulanPertama->format('Y-m') }}" @endif
                        @if (!empty($bulanTerakhir)) max="{{ $bulanTerakhir->format('Y-m') }}" @endif
                        required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-[#ffc107] bg-gray-50"
                    >
                </div>

                <div class="w-full md:w-64">
                    <label for="status" class="block text-xs font-bold text-gray-600 mb-2">
                        Filter Status Harian
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-[#ffc107] bg-gray-50"
                    >
                        @foreach ($opsiStatus as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 md:ml-auto">
                    {{-- Cadangan jika JavaScript mati --}}
                    <noscript>
                        <button type="submit" class="px-5 py-3 rounded-xl bg-[#ffc107] text-black text-sm font-bold">
                            Tampilkan
                        </button>
                    </noscript>

                    @if ($statusFilter !== '')
                        <a
                            href="{{ route('riwayat.absen', ['bulan' => $bulanDipilih]) }}"
                            class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm font-bold hover:bg-amber-100 transition text-center"
                        >
                            Reset Status
                        </a>
                    @endif

                    @if ($bulanDipilih !== $bulanSekarang)
                        <a
                            href="{{ route('riwayat.absen') }}"
                            class="px-5 py-3 rounded-xl bg-white border border-gray-200 text-gray-600 text-sm font-bold hover:bg-gray-50 transition text-center"
                        >
                            Kembali ke Bulan Ini
                        </a>
                    @endif
                </div>
            </form>

            @if (!empty($bulanPertama) && !empty($bulanTerakhir))
                <p class="mt-3 text-xs text-gray-400">
                    Periode magang: {{ $bulanPertama->translatedFormat('F Y') }} – {{ $bulanTerakhir->translatedFormat('F Y') }}.
                    Tabel, ringkasan, dan unduhan mengikuti bulan yang dipilih.
                </p>
            @endif
        </section>

        <script>
            // Halaman langsung memuat filter bulan/status saat dipilih (kembali ke halaman 1 otomatis).
            (function () {
                const form = document.getElementById('form-filter-bulan');
                const inputBulan = document.getElementById('bulan');
                const selectStatus = document.getElementById('status');

                if (inputBulan) {
                    inputBulan.addEventListener('change', function () {
                        if (/^\d{4}-\d{2}$/.test(inputBulan.value) && inputBulan.checkValidity()) {
                            form.submit();
                        }
                    });
                }

                if (selectStatus) {
                    selectStatus.addEventListener('change', function () {
                        form.submit();
                    });
                }
            })();
        </script>

        {{-- RINGKASAN BULAN INI --}}
        @php
            $ringkasan = array_merge(['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'menunggu' => 0], $ringkasan ?? []);
            $riwayat = $riwayat ?? [];
            $leaveRequests = $leaveRequests ?? collect();
            $isPaginated = $riwayat instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
        @endphp

        @php
            $kartuRingkasan = [
                'hadir' => ['Tepat Waktu', 'text-emerald-700', 'hadir'],
                'terlambat' => ['Terlambat', 'text-amber-700', 'terlambat'],
                'izin' => ['Izin (disetujui)', 'text-blue-700', 'izin'],
                'sakit' => ['Sakit (disetujui)', 'text-violet-700', 'sakit'],
                'alfa' => ['Alfa', 'text-red-700', 'alfa'],
                'menunggu' => ['Izin Menunggu', 'text-gray-700', null],
            ];
        @endphp

        <section class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-6">
            @foreach ($kartuRingkasan as $kunci => $kartu)
                @php
                    $targetStatus = $kartu[2];
                    $sedangAktif = $targetStatus !== null && $statusFilter === $targetStatus;
                @endphp

                @if ($targetStatus !== null)
                    <a
                        href="{{ $sedangAktif
                            ? route('riwayat.absen', ['bulan' => $bulanDipilih])
                            : route('riwayat.absen', ['bulan' => $bulanDipilih, 'status' => $targetStatus]) }}"
                        title="{{ $sedangAktif ? 'Klik untuk tampilkan semua status' : 'Filter daftar harian: ' . $kartu[0] }}"
                        class="block bg-white p-4 rounded-2xl shadow-sm border transition hover:border-[#ffc107] {{ $sedangAktif ? 'border-[#ffc107] ring-2 ring-[#ffc107]/30' : 'border-gray-100' }}"
                    >
                        <p class="text-[11px] font-bold uppercase text-gray-400">{{ $kartu[0] }}</p>
                        <p class="mt-1 text-2xl font-extrabold {{ $kartu[1] }}">{{ $ringkasan[$kunci] }}</p>
                    </a>
                @else
                    <a
                        href="#riwayat-izin"
                        class="block bg-white p-4 rounded-2xl shadow-sm border border-gray-100 transition hover:border-gray-300"
                    >
                        <p class="text-[11px] font-bold uppercase text-gray-400">{{ $kartu[0] }}</p>
                        <p class="mt-1 text-2xl font-extrabold {{ $kartu[1] }}">{{ $ringkasan[$kunci] }}</p>
                    </a>
                @endif
            @endforeach
        </section>

        {{-- TABEL RIWAYAT --}}
        <section class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-gray-800">
                        Daftar Riwayat Harian
                    </h3>

                    @if ($statusFilter !== '' && isset($opsiStatus[$statusFilter]))
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                            Filter: {{ $opsiStatus[$statusFilter] }}
                        </span>
                    @endif
                </div>

                <span class="text-xs text-gray-500">
                    @if ($isPaginated)
                        Menampilkan {{ $riwayat->firstItem() ?? 0 }}–{{ $riwayat->lastItem() ?? 0 }} dari {{ $riwayat->total() }} hari ·
                    @endif
                    {{ ($attendances ?? collect())->count() }} absensi · {{ $ringkasan['izin'] + $ringkasan['sakit'] }} hari izin/sakit · {{ $ringkasan['alfa'] }} alfa
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                            <th class="py-4 px-5">Tanggal</th>
                            <th class="py-4 px-5">Jam Masuk</th>
                            <th class="py-4 px-5">Jam Pulang</th>
                            <th class="py-4 px-5">Metode Kerja</th>
                            <th class="py-4 px-5">Durasi</th>
                            <th class="py-4 px-5">Status</th>
                            <th class="py-4 px-5">GPS</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse($riwayat as $baris)
                            @if (in_array($baris['jenis'], ['alfa', 'libur'], true))
                                {{-- BARIS ALFA / LIBUR --}}
                                <tr class="{{ $baris['jenis'] === 'alfa' ? 'bg-red-50/40' : 'bg-gray-50' }}">
                                    <td class="py-4 px-5 font-semibold text-gray-800 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($baris['tanggal'])->translatedFormat('D, d M Y') }}
                                    </td>
                                    <td colspan="4" class="py-4 px-5 text-xs text-gray-500">
                                        {{ $baris['keterangan'] ?? '' }}
                                    </td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $baris['jenis'] === 'alfa' ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $baris['jenis'] === 'alfa' ? 'Alfa' : 'Libur' }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 text-xs text-gray-400">-</td>
                                </tr>
                                @continue
                            @endif

                            @if ($baris['jenis'] === 'izin')
                                @php
                                    $izin = $baris['leave'];
                                    $warnaIzin = match ($izin->status) {
                                        'Disetujui' => $izin->request_type === 'Sakit' ? 'bg-violet-50 text-violet-700' : 'bg-blue-50 text-blue-700',
                                        'Ditolak' => 'bg-red-50 text-red-700',
                                        default => 'bg-amber-50 text-amber-700',
                                    };
                                @endphp

                                {{-- BARIS IZIN / SAKIT --}}
                                <tr class="bg-blue-50/30 hover:bg-blue-50/60 transition">
                                    <td class="py-4 px-5 font-semibold text-gray-800 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($baris['tanggal'])->translatedFormat('D, d M Y') }}
                                    </td>
                                    <td colspan="4" class="py-4 px-5 text-gray-600">
                                        <span class="font-semibold">{{ $izin->request_type }}</span>
                                        <span class="text-gray-400">·</span>
                                        <span class="text-xs">{{ \Illuminate\Support\Str::limit($izin->reason, 70) }}</span>
                                    </td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $warnaIzin }}">
                                            {{ $izin->request_type }} · {{ $izin->status }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <a href="#izin-{{ $izin->id }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                            Lihat detail
                                        </a>
                                    </td>
                                </tr>
                                @continue
                            @endif

                            @php $attendance = $baris['attendance']; @endphp

                            <tr class="hover:bg-gray-50 transition">

                                {{-- TANGGAL --}}
                                <td class="py-4 px-5 font-semibold text-gray-800 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($attendance->date)->translatedFormat('D, d M Y') }}
                                </td>

                                {{-- JAM MASUK --}}
                                <td class="py-4 px-5 text-emerald-700 font-semibold whitespace-nowrap">
                                    {{ $attendance->clock_in
                                        ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') . ' WIB'
                                        : '-' }}
                                </td>

                                {{-- JAM PULANG (+ koreksi jika lupa absen pulang) --}}
                                @php
                                    $koreksi = $attendance->koreksiPulang;
                                    $tanggalLewat = substr((string) $attendance->getRawOriginal('date'), 0, 10) < now('Asia/Jakarta')->toDateString();
                                    $bolehKoreksi = !$attendance->clock_out && $attendance->clock_in && $tanggalLewat
                                        && !$user->isInternshipEnded()
                                        && (!$koreksi || $koreksi->status === 'Ditolak');
                                @endphp
                                <td class="py-4 px-5 text-blue-700 font-semibold whitespace-nowrap align-top">
                                    @if($attendance->clock_out)
                                        {{ \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') }} WIB
                                        @if($koreksi?->status === 'Disetujui')
                                            <span class="block text-[11px] font-medium text-gray-400">(koreksi disetujui)</span>
                                        @endif
                                    @else
                                        {{ $attendance->keteranganPulangKosong() }}

                                        @if($koreksi?->status === 'Menunggu')
                                            <span class="block text-[11px] font-medium text-amber-600">
                                                Koreksi {{ $koreksi->jamPulang() }} menunggu Mentor
                                            </span>
                                        @elseif($koreksi?->status === 'Ditolak')
                                            <span class="block text-[11px] font-medium text-red-600 whitespace-normal max-w-[14rem]">
                                                Koreksi ditolak: {{ $koreksi->review_notes }}
                                            </span>
                                        @endif

                                        @if($bolehKoreksi)
                                            <details class="mt-1" data-tanpa-animasi>
                                                <summary class="cursor-pointer list-none text-[11px] font-bold text-blue-600 hover:underline">
                                                    {{ $koreksi ? 'Ajukan ulang koreksi' : 'Ajukan koreksi jam pulang' }}
                                                </summary>

                                                <form
                                                    method="POST"
                                                    action="{{ route('riwayat.koreksi-pulang', $attendance->id) }}"
                                                    class="mt-2 w-60 space-y-2 whitespace-normal rounded-xl border border-gray-200 bg-white p-3 text-xs font-normal text-gray-700 shadow-sm"
                                                >
                                                    @csrf

                                                    <label class="block">
                                                        <span class="mb-1 block font-semibold">Jam pulang sebenarnya</span>
                                                        <input
                                                            type="time"
                                                            name="clock_out"
                                                            required
                                                            min="{{ substr((string) $attendance->clock_in, 0, 5) }}"
                                                            class="w-full rounded-lg border border-gray-200 px-2 py-1.5"
                                                        >
                                                    </label>

                                                    <label class="block">
                                                        <span class="mb-1 block font-semibold">Alasan</span>
                                                        <textarea
                                                            name="reason"
                                                            rows="2"
                                                            required
                                                            maxlength="1000"
                                                            placeholder="Contoh: lupa absen pulang karena rapat sampai sore"
                                                            class="w-full rounded-lg border border-gray-200 px-2 py-1.5"
                                                        ></textarea>
                                                    </label>

                                                    <button type="submit" class="w-full rounded-lg bg-[#191712] py-2 font-bold text-white hover:bg-gray-800">
                                                        Kirim ke Mentor
                                                    </button>
                                                </form>
                                            </details>
                                        @endif
                                    @endif
                                </td>

                                {{-- METODE KERJA --}}
                                <td class="py-4 px-5 whitespace-nowrap">
                                    @if($attendance->work_location === 'WFA')
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
                                            WFA
                                        </span>
                                    @elseif($attendance->work_location === 'WFO')
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-violet-50 text-violet-700">
                                            WFO
                                        </span>
                                    @elseif($attendance->work_location === 'Dinas Luar')
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700">
                                            Dinas Luar
                                        </span>
                                        @if($attendance->tujuanDinas())
                                            <span class="mt-1 block max-w-[14rem] whitespace-normal text-[11px] text-gray-500">{{ $attendance->tujuanDinas() }}</span>
                                        @endif
                                        @include('partials.status-dinas', ['absen' => $attendance])
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>

                                {{-- DURASI BEKERJA --}}
                                <td class="py-4 px-5 font-semibold text-gray-700 whitespace-nowrap">
                                    @if($attendance->clock_in && $attendance->clock_out)
                                        @php
                                            $tanggalAbsensi = \Carbon\Carbon::parse($attendance->date)->format('Y-m-d');

                                            $masuk = \Carbon\Carbon::parse(
                                                $tanggalAbsensi . ' ' . $attendance->clock_in,
                                                'Asia/Jakarta'
                                            );

                                            $pulang = \Carbon\Carbon::parse(
                                                $tanggalAbsensi . ' ' . $attendance->clock_out,
                                                'Asia/Jakarta'
                                            );

                                            $totalMenit = max(0, $masuk->diffInMinutes($pulang, false));
                                            $jam = intdiv($totalMenit, 60);
                                            $menit = $totalMenit % 60;
                                        @endphp

                                        {{ $jam }} jam {{ $menit }} menit
                                    @else
                                        -
                                    @endif
                                </td>

                                {{-- STATUS KEHADIRAN --}}
                                <td class="py-4 px-5 whitespace-nowrap">
                                    @if($attendance->status === 'Hadir')
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                                            Hadir
                                        </span>
                                    @elseif($attendance->status === 'Terlambat')
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700">
                                            Terlambat
                                        </span>
                                    @else
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">
                                            {{ $attendance->status ?? 'Belum ada status' }}
                                        </span>
                                    @endif
                                </td>

                                {{-- STATUS GPS BERDASARKAN DATA --}}
                                <td class="py-4 px-5 whitespace-nowrap">
                                    @if(
                                        $attendance->latitude !== null &&
                                        $attendance->longitude !== null
                                    )
                                        <a
                                            href="https://www.google.com/maps?q={{ $attendance->latitude }},{{ $attendance->longitude }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100"
                                        >
                                            Lihat lokasi
                                        </a>
                                    @else
                                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-500">
                                            GPS tidak tersedia
                                        </span>
                                    @endif
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-6 text-center">
                                    @if ($statusFilter !== '')
                                        <p class="font-semibold text-gray-700">
                                            Tidak ada data untuk status "{{ $opsiStatus[$statusFilter] ?? $statusFilter }}"
                                        </p>

                                        <p class="text-xs text-gray-400 mt-1">
                                            Coba pilih status lain atau tampilkan semua data pada bulan ini.
                                        </p>

                                        <a
                                            href="{{ route('riwayat.absen', ['bulan' => $bulanDipilih]) }}"
                                            class="mt-4 inline-flex rounded-xl bg-[#ffc107] px-4 py-2 text-xs font-bold text-[#191712] hover:bg-amber-400 transition"
                                        >
                                            Tampilkan Semua Status
                                        </a>
                                    @else
                                        <p class="font-semibold text-gray-700">
                                            Belum ada riwayat absensi atau izin
                                        </p>

                                        <p class="text-xs text-gray-400 mt-1">
                                            Data pada periode ini akan tampil setelah Anda melakukan absensi atau mengajukan izin.
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION (PAGING 10 BARIS / HALAMAN) --}}
            @if ($isPaginated && $riwayat->hasPages())
                <nav
                    aria-label="Navigasi halaman riwayat harian"
                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4"
                >
                    <p class="text-xs text-gray-500">
                        Halaman <span class="font-bold text-gray-800">{{ $riwayat->currentPage() }}</span>
                        dari <span class="font-bold text-gray-800">{{ $riwayat->lastPage() }}</span>
                        ({{ $riwayat->firstItem() }}–{{ $riwayat->lastItem() }} dari {{ $riwayat->total() }} hari)
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($riwayat->onFirstPage())
                            <span class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-300 cursor-not-allowed">
                                Sebelumnya
                            </span>
                        @else
                            <a
                                href="{{ $riwayat->previousPageUrl() }}"
                                class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-100 transition"
                            >
                                Sebelumnya
                            </a>
                        @endif

                        @foreach ($riwayat->getUrlRange(1, $riwayat->lastPage()) as $nomor => $url)
                            @if ($nomor === $riwayat->currentPage())
                                <span
                                    aria-current="page"
                                    class="px-3 py-1.5 rounded-lg bg-[#ffc107] text-xs font-extrabold text-[#191712] shadow-sm"
                                >
                                    {{ $nomor }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-100 transition"
                                >
                                    {{ $nomor }}
                                </a>
                            @endif
                        @endforeach

                        @if ($riwayat->hasMorePages())
                            <a
                                href="{{ $riwayat->nextPageUrl() }}"
                                class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-100 transition"
                            >
                                Berikutnya
                            </a>
                        @else
                            <span class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-300 cursor-not-allowed">
                                Berikutnya
                            </span>
                        @endif
                    </div>
                </nav>
            @endif
        </section>

        <p class="text-xs text-gray-400 mt-4">
            Durasi di atas dihitung dari jam masuk hingga jam pulang, bukan pengurangan waktu istirahat.
        </p>

        {{-- PENGAJUAN IZIN / SAKIT --}}
        <section id="riwayat-izin" class="mt-8 scroll-mt-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h3 class="font-bold text-gray-800">Pengajuan Izin / Sakit</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Pengajuan pada periode {{ isset($periode) ? $periode->translatedFormat('F Y') : '' }} beserta keputusan Mentor.
                    </p>
                </div>

                <span class="text-xs text-gray-500">Total: {{ $leaveRequests->count() }} pengajuan</span>
            </div>

            <div class="space-y-4">
                @forelse ($leaveRequests as $item)
                    @php
                        $statusIzin = $item->status ?? 'Menunggu';
                        $kelasStatus = match ($statusIzin) {
                            'Disetujui' => 'bg-green-100 text-green-700',
                            'Ditolak' => 'bg-red-100 text-red-700',
                            default => 'bg-amber-100 text-amber-700',
                        };
                    @endphp

                    <article id="izin-{{ $item->id }}" class="scroll-mt-6 bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-gray-800">
                                    {{ $item->request_type }}:
                                    {{ $item->start_date?->translatedFormat('d M Y') ?? '-' }}
                                    @if ($item->start_date && $item->end_date && !$item->start_date->equalTo($item->end_date))
                                        – {{ $item->end_date->translatedFormat('d M Y') }}
                                    @endif
                                </h4>
                                <p class="text-xs text-gray-500 mt-1">
                                    Dikirim {{ $item->created_at ? $item->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                                </p>
                            </div>

                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $kelasStatus }}">{{ $statusIzin }}</span>
                        </div>

                        <p class="mt-3 whitespace-pre-line text-sm text-gray-600">{{ $item->reason }}</p>

                        @php($tanggalTetapAbsen = $item->status === 'Disetujui' ? $item->tanggalTetapAbsen() : collect())
                        @if ($tanggalTetapAbsen->isNotEmpty())
                            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                                Tetap absen (Dinas Luar/hadir) pada
                                {{ $tanggalTetapAbsen->map(fn ($t) => \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d M Y'))->implode(', ') }},
                                sehingga tanggal tersebut tidak dihitung {{ strtolower($item->request_type) }}.
                            </p>
                        @endif

                        @if ($statusIzin === 'Menunggu')
                            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                                Menunggu pemeriksaan Mentor.
                            </p>
                        @elseif ($statusIzin === 'Ditolak')
                            <div class="mt-3 rounded-lg bg-red-50 p-3 text-sm">
                                <p class="font-bold text-red-800">Catatan Penolakan</p>
                                <p class="mt-1 whitespace-pre-line text-red-700">{{ $item->review_notes ?: 'Tidak ada catatan penolakan.' }}</p>
                            </div>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs text-gray-500">
                            <span>
                                @if (in_array($statusIzin, ['Disetujui', 'Ditolak'], true))
                                    Diproses oleh <span class="font-semibold text-gray-700">{{ $item->reviewer->name ?? 'Mentor' }}</span>
                                    @if ($item->reviewed_at)
                                        · {{ $item->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    @endif
                                @endif
                            </span>

                            <a href="{{ route('izin.download', $item->id) }}" class="font-semibold text-blue-600 hover:text-blue-800">
                                Unduh Surat Pendukung
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm px-6 py-10 text-center">
                        <p class="font-semibold text-gray-700">Tidak ada pengajuan izin/sakit pada periode ini</p>
                        <p class="mt-1 text-xs text-gray-500">Pengajuan izin/sakit dilakukan di halaman Mulai Absen.</p>
                        <a href="{{ route('izin.create') }}" class="mt-4 inline-flex rounded-xl bg-[#191712] px-5 py-2.5 text-xs font-bold text-white hover:bg-gray-800">
                            Buka Form Izin di Mulai Absen
                        </a>
                    </div>
                @endforelse
            </div>
        </section>

    </main>

</body>
</html>