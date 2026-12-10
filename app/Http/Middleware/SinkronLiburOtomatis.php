<?php

namespace App\Http\Middleware;

use App\Services\SinkronHariLibur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

/**
 * Sinkron hari libur otomatis sekali sehari, dijalankan SETELAH halaman
 * terkirim ke pengguna (defer), jadi tidak memperlambat halaman.
 */
class SinkronLiburOtomatis
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (SinkronHariLibur::aktif()
            && !app()->runningUnitTests()
            && Cache::add('hari_libur.sinkron_harian:' . now('Asia/Jakarta')->toDateString(), true, 86400)) {
            defer(fn () => app(SinkronHariLibur::class)->jalankan());
        }

        return $response;
    }
}
