<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Verifikasi keamanan "geser kepingan ke tempatnya" (tanpa library pihak ketiga).
 *
 * - Gambar latar dibuat acak di server (SVG), posisi lubang disimpan di session.
 * - Peserta menggeser kepingan; posisi X dikirim lewat input `captcha_x`.
 * - Sekali pakai, kedaluwarsa 5 menit, toleransi beberapa piksel.
 *
 * Catatan: ini menahan bot/skrip otomatis sederhana, bukan bot yang dibuat
 * khusus untuk DARIN. Login tetap dilindungi pembatasan percobaan (RateLimiter).
 */
class CaptchaGeser
{
    public const LEBAR = 300;
    public const TINGGI = 150;
    public const KEPINGAN = 44;
    public const TOLERANSI = 6;
    public const BERLAKU_DETIK = 300;
    public const LOLOS_BERLAKU_DETIK = 180;
    public const MAKS_SALAH = 3;

    /** Bentuk kepingan puzzle (kotak 44x44 dengan tonjolan atas & kanan). */
    public const PATH_KEPINGAN = 'M0 8 H12 A6 6 0 0 1 24 8 H36 V20 A6 6 0 0 1 36 32 V44 H0 Z';

    public static function aktif(): bool
    {
        return (bool) config('services.captcha_geser.enabled', true);
    }

    /**
     * Membuat tantangan baru untuk formulir tertentu (login / register).
     *
     * Posisi X lubang TIDAK dikirim ke halaman; hanya disimpan di session.
     *
     * @return array{latar: string, isi: string, y: int, lebar: int, tinggi: int, kepingan: int, path: string}
     */
    public static function buat(Request $request, string $formulir): array
    {
        $targetX = random_int(110, self::LEBAR - self::KEPINGAN - 12);
        $targetY = random_int(12, self::TINGGI - self::KEPINGAN - 12);

        $request->session()->put(self::kunci($formulir), [
            'x' => $targetX,
            'salah' => 0,
            'lolos' => false,
            'kedaluwarsa' => now()->addSeconds(self::BERLAKU_DETIK)->getTimestamp(),
        ]);

        $bentuk = self::bentukAcak();

        return [
            // Latar dengan lubang (yang dilihat peserta).
            'latar' => self::dataUri(self::svg($bentuk, $targetX, $targetY, true)),
            // Isi kepingan: potongan latar tanpa lubang di posisi target.
            'isi' => self::dataUri(self::svg($bentuk, $targetX, $targetY, false, true)),
            'y' => $targetY,
            'lebar' => self::LEBAR,
            'tinggi' => self::TINGGI,
            'kepingan' => self::KEPINGAN,
            'path' => self::PATH_KEPINGAN,
        ];
    }

    /**
     * Pemeriksaan langsung saat kepingan dilepas (AJAX).
     * Berhasil → tantangan ditandai lolos (berlaku 3 menit) untuk dipakai saat kirim form.
     * Salah 3 kali → tantangan dihapus, peserta harus memuat gambar baru.
     */
    public static function periksa(Request $request, string $formulir, mixed $jawaban): bool
    {
        $kunci = self::kunci($formulir);
        $data = $request->session()->get($kunci);

        if (!is_array($data) || !empty($data['lolos']) || !is_numeric($jawaban)
            || now()->getTimestamp() > (int) ($data['kedaluwarsa'] ?? 0)) {
            $request->session()->forget($kunci);

            return false;
        }

        if (abs((float) $jawaban - (int) $data['x']) <= self::TOLERANSI) {
            $request->session()->put($kunci, [
                'x' => $data['x'],
                'lolos' => true,
                'kedaluwarsa' => now()->addSeconds(self::LOLOS_BERLAKU_DETIK)->getTimestamp(),
            ]);

            return true;
        }

        $data['salah'] = (int) ($data['salah'] ?? 0) + 1;

        if ($data['salah'] >= self::MAKS_SALAH) {
            $request->session()->forget($kunci);
        } else {
            $request->session()->put($kunci, $data);
        }

        return false;
    }

    /** Cek saat form dikirim. Tantangan langsung dihapus (sekali pakai). */
    public static function cocok(Request $request, string $formulir): bool
    {
        if (!self::aktif()) {
            return true;
        }

        $data = $request->session()->pull(self::kunci($formulir));

        if (!is_array($data) || now()->getTimestamp() > (int) ($data['kedaluwarsa'] ?? 0)) {
            return false;
        }

        // Jalur utama: sudah lolos pemeriksaan langsung.
        if (!empty($data['lolos'])) {
            return true;
        }

        // Cadangan: posisi dikirim bersama form.
        $jawaban = $request->input('captcha_x');

        return is_numeric($jawaban)
            && abs((float) $jawaban - (int) $data['x']) <= self::TOLERANSI;
    }

    private static function kunci(string $formulir): string
    {
        return 'captcha_geser.' . $formulir;
    }

    private static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /** Gradasi + bentuk acak (dipakai bersama oleh latar dan isi kepingan). */
    private static function bentukAcak(): string
    {
        $w = self::LEBAR;
        $h = self::TINGGI;
        $hue = random_int(0, 359);
        $hue2 = ($hue + random_int(60, 180)) % 360;

        $bentuk = sprintf(
            '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="hsl(%d,60%%,55%%)"/><stop offset="1" stop-color="hsl(%d,60%%,40%%)"/>'
            . '</linearGradient></defs><rect width="100%%" height="100%%" fill="url(#g)"/>',
            $hue, $hue2
        );

        for ($i = 0; $i < 16; $i++) {
            $warna = sprintf('hsla(%d,%d%%,%d%%,%.2f)', random_int(0, 359), random_int(45, 85), random_int(35, 70), random_int(35, 80) / 100);

            $bentuk .= match (random_int(0, 2)) {
                0 => sprintf('<circle cx="%d" cy="%d" r="%d" fill="%s"/>', random_int(0, $w), random_int(0, $h), random_int(8, 40), $warna),
                1 => sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="%s" transform="rotate(%d %d %d)"/>', random_int(-20, $w), random_int(-20, $h), random_int(15, 70), random_int(10, 50), $warna, random_int(0, 90), random_int(0, $w), random_int(0, $h)),
                default => sprintf('<polygon points="%d,%d %d,%d %d,%d" fill="%s"/>', random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $warna),
            };
        }

        for ($i = 0; $i < 6; $i++) {
            $bentuk .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="rgba(255,255,255,.35)" stroke-width="1"/>', random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h));
        }

        return $bentuk;
    }

    /**
     * $denganLubang: latar yang dilihat peserta (lubang asli + pengecoh).
     * $hanyaKepingan: SVG seukuran kepingan berisi potongan latar di posisi target.
     */
    private static function svg(string $bentuk, int $targetX, int $targetY, bool $denganLubang, bool $hanyaKepingan = false): string
    {
        $w = self::LEBAR;
        $h = self::TINGGI;
        $k = self::KEPINGAN;

        if ($hanyaKepingan) {
            return sprintf(
                '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="%2$d %3$d %1$d %1$d">%4$s'
                . '<path d="%5$s" transform="translate(%2$d %3$d)" fill="none" stroke="rgba(255,255,255,.9)" stroke-width="2"/></svg>',
                $k, $targetX, $targetY, $bentuk, self::PATH_KEPINGAN
            );
        }

        if (!$denganLubang) {
            return sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d">%3$s</svg>', $w, $h, $bentuk);
        }

        // Lubang pengecoh di sisi kiri, jauh dari lubang asli.
        $pengecohX = random_int(8, max(9, $targetX - self::KEPINGAN - 20));
        $pengecohY = random_int(12, $h - self::KEPINGAN - 12);
        $path = self::PATH_KEPINGAN;

        $lubang = sprintf(
            '<path d="%s" transform="translate(%d %d)" fill="rgba(0,0,0,.18)" stroke="rgba(255,255,255,.35)" stroke-width="1"/>',
            $path, $pengecohX, $pengecohY
        );
        $lubang .= sprintf(
            '<path d="%s" transform="translate(%d %d)" fill="rgba(0,0,0,.5)" stroke="rgba(255,255,255,.85)" stroke-width="1.5"/>',
            $path, $targetX, $targetY
        );

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d">%3$s%4$s</svg>',
            $w, $h, $bentuk, $lubang
        );
    }
}
