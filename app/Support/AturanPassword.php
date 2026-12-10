<?php

namespace App\Support;

/**
 * Aturan password kuat untuk akun yang dibuat/diatur sendiri oleh pengguna
 * (Daftar & Lupa Password): minimal 8 karakter, huruf besar, huruf kecil,
 * angka, dan simbol.
 */
class AturanPassword
{
    public const PETUNJUK = 'Minimal 8 karakter, berisi huruf besar, huruf kecil, angka, dan simbol.';

    /** @return array<int, string> */
    public static function kuat(): array
    {
        return [
            'required',
            'string',
            'min:8',
            'max:255',
            'confirmed',
            'regex:/[a-z]/',
            'regex:/[A-Z]/',
            'regex:/[0-9]/',
            'regex:/[^A-Za-z0-9]/',
        ];
    }

    /** @return array<string, string> */
    public static function pesan(): array
    {
        return [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.regex' => 'Password wajib berisi huruf besar, huruf kecil, angka, dan simbol.',
        ];
    }
}
