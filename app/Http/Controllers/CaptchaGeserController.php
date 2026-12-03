<?php

namespace App\Http\Controllers;

use App\Support\CaptchaGeser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint JSON untuk verifikasi geser kepingan (login & daftar).
 */
class CaptchaGeserController extends Controller
{
    /** Gambar baru (tombol ganti / setelah gagal). */
    public function baru(Request $request, string $formulir): JsonResponse
    {
        $captcha = CaptchaGeser::buat($request, $formulir);

        return response()->json([
            'latar' => $captcha['latar'],
            'isi' => $captcha['isi'],
            'y' => $captcha['y'],
        ])->header('Cache-Control', 'no-store');
    }

    /** Diperiksa saat kepingan dilepas. */
    public function periksa(Request $request, string $formulir): JsonResponse
    {
        $lolos = CaptchaGeser::periksa($request, $formulir, $request->input('x'));

        return response()->json(['lolos' => $lolos])->header('Cache-Control', 'no-store');
    }
}
