<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengambil hari libur nasional & cuti bersama dari API internet
 * lalu menyimpannya ke tabel holidays (Kalender Hari Libur).
 *
 * - Sabtu/Minggu dilewati (sudah otomatis libur).
 * - Tanggal yang sudah ada di kalender (termasuk yang dinonaktifkan Admin)
 *   tidak diubah, jadi keputusan Admin tetap dihormati.
 * - Fail-safe: kalau API mati, aplikasi tetap jalan dengan data yang sudah tersimpan.
 */
class SinkronHariLibur
{
    public const KETERANGAN = 'Diambil otomatis dari internet.';
    public const KUNCI_STATUS = 'hari_libur.sinkron_terakhir';

    public static function aktif(): bool
    {
        return (bool) config('services.hari_libur.otomatis', true)
            && filled(config('services.hari_libur.url'));
    }

    /**
     * Sinkron satu tahun. Mengembalikan jumlah tanggal yang ditambahkan.
     *
     * @throws \RuntimeException jika API tidak bisa dihubungi / formatnya tidak dikenali
     */
    public function tahun(int $tahun): int
    {
        $respon = Http::timeout(8)
            ->acceptJson()
            ->get((string) config('services.hari_libur.url'), ['year' => $tahun]);

        if (!$respon->successful()) {
            throw new \RuntimeException("API hari libur membalas HTTP {$respon->status()}.");
        }

        $data = $respon->json();
        $daftar = is_array($data['data'] ?? null) ? $data['data'] : $data;

        if (!is_array($daftar)) {
            throw new \RuntimeException('Format data API hari libur tidak dikenali.');
        }

        $ditambah = 0;

        foreach ($daftar as $item) {
            $libur = $this->baca($item, $tahun);

            if ($libur === null) {
                continue;
            }

            $sudahAda = Holiday::query()->whereDate('date', $libur['date'])->exists();

            if ($sudahAda) {
                continue;
            }

            Holiday::create($libur + [
                'type' => 'Nasional',
                'is_active' => true,
            ]);

            $ditambah++;
        }

        return $ditambah;
    }

    /**
     * Sinkron tahun ini & tahun depan, mencatat hasilnya. Tidak pernah melempar error.
     */
    public function jalankan(): array
    {
        $tahunIni = (int) now('Asia/Jakarta')->year;
        $hasil = ['waktu' => now('Asia/Jakarta')->toDateTimeString(), 'ditambah' => 0, 'berhasil' => true, 'pesan' => null];

        foreach ([$tahunIni, $tahunIni + 1] as $tahun) {
            try {
                $hasil['ditambah'] += $this->tahun($tahun);
            } catch (Throwable $e) {
                // Tahun depan sering belum tersedia: hanya tahun ini yang dianggap gagal.
                if ($tahun === $tahunIni) {
                    $hasil['berhasil'] = false;
                    $hasil['pesan'] = $e->getMessage();
                    Log::warning('Sinkron hari libur gagal: ' . $e->getMessage());
                }
            }
        }

        Cache::forever(self::KUNCI_STATUS, $hasil);

        return $hasil;
    }

    /**
     * Ubah satu item API menjadi data holidays, atau null jika dilewati.
     * Mendukung beberapa format API hari libur Indonesia yang umum.
     */
    private function baca(mixed $item, int $tahun): ?array
    {
        if (!is_array($item)) {
            return null;
        }

        $tanggal = $item['date'] ?? $item['tanggal'] ?? $item['holiday_date'] ?? null;
        $nama = trim((string) ($item['name'] ?? $item['keterangan'] ?? $item['holiday_name'] ?? $item['summary'] ?? ''));

        if (!$tanggal || $nama === '') {
            return null;
        }

        try {
            $hari = Carbon::parse($tanggal, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }

        if ($hari->year !== $tahun || $hari->isWeekend()) {
            return null;
        }

        $cutiBersama = str_contains(mb_strtolower($nama), 'cuti bersama')
            || filter_var($item['is_cuti'] ?? $item['is_cuti_bersama'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $nasional = $item['is_national_holiday'] ?? $item['is_national'] ?? $item['holiday_national'] ?? true;

        // Lewati hari peringatan yang bukan libur (contoh: Harbolnas).
        if (!$cutiBersama && !filter_var($nasional, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        return [
            'date' => $hari->toDateString(),
            'name' => mb_substr($nama, 0, 150),
            'description' => self::KETERANGAN . ($cutiBersama ? ' Cuti bersama.' : ''),
        ];
    }
}
