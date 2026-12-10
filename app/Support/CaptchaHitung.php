<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Verifikasi keamanan "soal penjumlahan" untuk halaman login.
 *
 * - Soal (mis. "7 + 5") dibuat acak di server; jawabannya hanya disimpan di session.
 * - Peserta mengetik jawaban; dikirim lewat input `captcha_jawaban`.
 * - Sekali pakai, kedaluwarsa 5 menit.
 *
 * Aktif/nonaktif mengikuti pengaturan yang sama dengan CaptchaGeser
 * (config services.captcha_geser.enabled).
 */
class CaptchaHitung
{
    public const BERLAKU_DETIK = 300;
    public const ANGKA_MIN = 1;
    public const ANGKA_MAKS = 20;

    public static function aktif(): bool
    {
        return CaptchaGeser::aktif();
    }

    /** Membuat soal baru dan menyimpan jawabannya di session. */
    public static function buat(Request $request, string $formulir): string
    {
        $a = random_int(self::ANGKA_MIN, self::ANGKA_MAKS);
        $b = random_int(self::ANGKA_MIN, self::ANGKA_MAKS);

        $request->session()->put(self::kunci($formulir), [
            'jawaban' => $a + $b,
            'kedaluwarsa' => now()->addSeconds(self::BERLAKU_DETIK)->getTimestamp(),
        ]);

        return "{$a} + {$b}";
    }

    /** Cek saat form dikirim. Soal langsung dihapus (sekali pakai). */
    public static function cocok(Request $request, string $formulir): bool
    {
        if (!self::aktif()) {
            return true;
        }

        $data = $request->session()->pull(self::kunci($formulir));

        if (!is_array($data) || now()->getTimestamp() > (int) ($data['kedaluwarsa'] ?? 0)) {
            return false;
        }

        $jawaban = trim((string) $request->input('captcha_jawaban', ''));

        return ctype_digit($jawaban) && (int) $jawaban === (int) $data['jawaban'];
    }

    private static function kunci(string $formulir): string
    {
        return 'captcha_hitung.' . $formulir;
    }
}
