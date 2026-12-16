<?php

namespace App\Services;

use App\Models\Feedback;
use App\Models\User;
use Carbon\Carbon;

class AdminPendingService
{
    /**
     * Ringkasan tindakan yang menunggu perhatian Admin.
     * Di-cache di atribut Request agar tidak mengulang query dalam satu request yang sama.
     *
     * @return array{
     *     pendaftar: int,
     *     saran_baru: int,
     *     penempatan_belum_lengkap: int,
     *     segera_berakhir: int,
     *     total: int
     * }
     */
    public function ringkasan(bool $fresh = false): array
    {
        $request = app()->bound('request') ? request() : null;

        if (!$fresh && $request && $request->attributes->has('darin_admin_pending')) {
            return $request->attributes->get('darin_admin_pending');
        }

        $pendaftar = User::query()
            ->where('role', 'magang')
            ->where('approval_status', 'Menunggu')
            ->count();

        $saranBaru = Feedback::query()
            ->where('status', Feedback::STATUS_NEW)
            ->count();

        $penempatanBelumLengkap = User::query()
            ->where('role', 'magang')
            ->where('approval_status', '!=', 'Menunggu')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('location_id')
                    ->orWhereNull('mentor_id')
                    ->orWhereNull('start_date')
                    ->orWhereNull('end_date');
            })
            ->count();

        $hariIni = Carbon::now('Asia/Jakarta')->startOfDay();
        $batas7Hari = $hariIni->copy()->addDays(7);

        $segeraBerakhir = User::query()
            ->where('role', 'magang')
            ->where('approval_status', '!=', 'Menunggu')
            ->where('is_active', true)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '>=', $hariIni->toDateString())
            ->whereDate('end_date', '<=', $batas7Hari->toDateString())
            ->count();

        $data = [
            'pendaftar' => $pendaftar,
            'saran_baru' => $saranBaru,
            'penempatan_belum_lengkap' => $penempatanBelumLengkap,
            'segera_berakhir' => $segeraBerakhir,
            'total' => $pendaftar + $saranBaru + $penempatanBelumLengkap,
        ];

        if ($request) {
            $request->attributes->set('darin_admin_pending', $data);
        }

        return $data;
    }
}