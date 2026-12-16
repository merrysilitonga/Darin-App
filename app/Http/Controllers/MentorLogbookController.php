<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MentorLogbookController extends Controller
{
    /**
     * Menampilkan logbook mahasiswa yang ditugaskan kepada mentor
     * dengan filter query dan pagination (10 baris/halaman).
     */
    public function index(Request $request)
    {
        $mentor = $request->user();

        // Ambil hanya mahasiswa yang ditugaskan kepada mentor ini.
        $students = User::where('role', 'magang')
            ->where('mentor_id', $mentor->id)
            ->orderBy('name')
            ->get(['id', 'name', 'nim']);

        $studentIds = $students->pluck('id');
        $assignmentMissing = $studentIds->isEmpty();

        // Baca & validasi query filter dari URL (?mahasiswa=...&bulan=...&status=...&q=...).
        $mahasiswaInput = $request->query('mahasiswa');
        $mahasiswaFilter = is_numeric($mahasiswaInput) && $studentIds->contains((int) $mahasiswaInput)
            ? (int) $mahasiswaInput
            : null;

        $bulanInput = $request->query('bulan');
        $bulanFilter = is_string($bulanInput) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanInput)
            ? $bulanInput
            : '';

        $statusInput = $request->query('status');
        $statusFilter = is_string($statusInput) && in_array($statusInput, ['Menunggu', 'Disetujui', 'Ditolak'], true)
            ? $statusInput
            : '';

        $cariInput = $request->query('q');
        $cari = is_string($cariInput) ? mb_substr(trim($cariInput), 0, 100) : '';

        $ringkasan = [
            'total' => 0,
            'menunggu' => 0,
            'disetujui' => 0,
            'ditolak' => 0,
        ];
        $totalMenungguSemua = 0;

        if ($assignmentMissing) {
            $logbooks = new LengthAwarePaginator(
                [],
                0,
                10,
                LengthAwarePaginator::resolveCurrentPage(),
                [
                    'path' => $request->url(),
                    'query' => $request->except('page'),
                ]
            );
        } else {
            // Query dasar: hanya logbook yang sudah dikirim/diproses (Draft tidak tampil ke Mentor).
            $baseQuery = Logbook::query()
                ->whereIn('user_id', $studentIds)
                ->whereIn('status', ['Menunggu', 'Disetujui', 'Ditolak']);

            $totalMenungguSemua = (clone $baseQuery)
                ->where('status', 'Menunggu')
                ->count();

            // Terapkan filter mahasiswa, bulan, dan kata kunci pencarian.
            $scopedQuery = clone $baseQuery;

            if ($mahasiswaFilter !== null) {
                $scopedQuery->where('user_id', $mahasiswaFilter);
            }

            if ($bulanFilter !== '') {
                $awal = Carbon::createFromFormat('!Y-m', $bulanFilter, 'Asia/Jakarta')->startOfMonth();
                $akhir = $awal->copy()->endOfMonth();

                $scopedQuery->whereDate('date', '>=', $awal->toDateString())
                    ->whereDate('date', '<=', $akhir->toDateString());
            }

            if ($cari !== '') {
                $pola = '%' . $cari . '%';

                $scopedQuery->where(function ($sub) use ($pola) {
                    $sub->where('topic', 'like', $pola)
                        ->orWhere('description', 'like', $pola)
                        ->orWhereHas('user', function ($userQuery) use ($pola) {
                            $userQuery->where('name', 'like', $pola)
                                ->orWhere('nim', 'like', $pola);
                        });
                });
            }

            // Hitung ringkasan sesuai cakupan filter (sebelum filter status agar kartu statistik tetap terbaca).
            $ringkasan = [
                'total' => (clone $scopedQuery)->count(),
                'menunggu' => (clone $scopedQuery)->where('status', 'Menunggu')->count(),
                'disetujui' => (clone $scopedQuery)->where('status', 'Disetujui')->count(),
                'ditolak' => (clone $scopedQuery)->where('status', 'Ditolak')->count(),
            ];

            // Terapkan filter status lalu paging 10 data/halaman.
            $listQuery = clone $scopedQuery;

            if ($statusFilter !== '') {
                $listQuery->where('status', $statusFilter);
            }

            $logbooks = $listQuery
                ->with('user')
                ->orderByRaw("CASE WHEN status = 'Menunggu' THEN 0 ELSE 1 END")
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        }

        return view(
            'mentor.logbook',
            compact(
                'mentor',
                'students',
                'logbooks',
                'assignmentMissing',
                'ringkasan',
                'totalMenungguSemua',
                'mahasiswaFilter',
                'bulanFilter',
                'statusFilter',
                'cari'
            )
        );
    }

    /**
     * Menyetujui logbook mahasiswa bimbingan.
     */
    public function approve(Request $request, int $id)
    {
        $mentor = $request->user();

        // Pastikan logbook milik mahasiswa bimbingan mentor.
        $logbook = $this->findAssignedLogbook($mentor, $id);

        if ($logbook->status !== 'Menunggu') {
            return back()->with(
                'error',
                'Hanya logbook berstatus Menunggu yang bisa disetujui.'
            );
        }

        DB::transaction(function () use ($logbook, $mentor) {
            $lockedLogbook = Logbook::whereKey($logbook->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa ulang status agar tidak diproses dua kali.
            if ($lockedLogbook->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'review' => 'Logbook ini sudah diproses oleh reviewer lain.',
                ]);
            }

            $lockedLogbook->update([
                'status' => 'Disetujui',
                'mentor_feedback' => null,
                'reviewed_by' => $mentor->id,
                'reviewed_at' => now('Asia/Jakarta'),
            ]);
        });

        return back()->with(
            'success',
            'Logbook berhasil disetujui.'
        );
    }

    /**
     * Menolak logbook dan menyimpan catatan revisi.
     */
    public function reject(Request $request, int $id)
    {
        $validated = $request->validate([
            'mentor_feedback' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'mentor_feedback.required' =>
                'Catatan revisi wajib diisi ketika menolak logbook.',
            'mentor_feedback.max' =>
                'Catatan revisi maksimal 2.000 karakter.',
        ]);

        $mentor = $request->user();

        // Pastikan hanya logbook mahasiswa bimbingannya yang dapat ditolak.
        $logbook = $this->findAssignedLogbook($mentor, $id);

        if ($logbook->status !== 'Menunggu') {
            return back()->with(
                'error',
                'Hanya logbook berstatus Menunggu yang bisa ditolak.'
            );
        }

        DB::transaction(function () use ($logbook, $mentor, $validated) {
            $lockedLogbook = Logbook::whereKey($logbook->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLogbook->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'review' => 'Logbook ini sudah diproses oleh reviewer lain.',
                ]);
            }

            $lockedLogbook->update([
                'status' => 'Ditolak',
                'mentor_feedback' => $validated['mentor_feedback'],
                'reviewed_by' => $mentor->id,
                'reviewed_at' => now('Asia/Jakarta'),
            ]);
        });

        return back()->with(
            'success',
            'Logbook ditolak. Catatan revisi sudah dikirim kepada mahasiswa.'
        );
    }

    /**
     * Memastikan logbook milik mahasiswa yang ditugaskan kepada mentor.
     */
    private function findAssignedLogbook($mentor, int $id): Logbook
    {
        return Logbook::whereHas('user', function ($query) use ($mentor) {
            $query->where('mentor_id', $mentor->id)
                ->where('role', 'magang');
        })->findOrFail($id);
    }
}