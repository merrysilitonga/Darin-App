<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MentorLeaveRequestController extends Controller
{
    /**
     * Menampilkan pengajuan izin/sakit, dinas luar, dan koreksi jam pulang
     * mahasiswa bimbingan dengan filter query & paging (10 baris/halaman).
     */
    public function index(Request $request)
    {
        $mentor = $request->user();

        // Ambil mahasiswa yang benar-benar ditugaskan kepada mentor.
        $students = User::query()
            ->where('role', 'magang')
            ->where('mentor_id', $mentor->id)
            ->orderBy('name')
            ->get(['id', 'name', 'nim']);

        $studentIds = $students->pluck('id');
        $assignmentMissing = $studentIds->isEmpty();

        // Baca & validasi query filter URL (?mahasiswa=...&bulan=...&status=...&jenis=...&q=...).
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

        $jenisInput = $request->query('jenis');
        $jenisFilter = is_string($jenisInput) && in_array($jenisInput, ['Izin', 'Sakit'], true)
            ? $jenisInput
            : '';

        $cariInput = $request->query('q');
        $cari = is_string($cariInput) ? mb_substr(trim($cariInput), 0, 100) : '';

        $ringkasanIzin = ['total' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
        $ringkasanDinas = ['total' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
        $ringkasanKoreksi = ['total' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];

        if ($assignmentMissing) {
            $requests = $this->paginatorKosong($request, 'page_izin');
            $dinasList = $this->paginatorKosong($request, 'page_dinas');
            $corrections = $this->paginatorKosong($request, 'page_koreksi');
        } else {
            $awalBulan = $bulanFilter !== ''
                ? Carbon::createFromFormat('!Y-m', $bulanFilter, 'Asia/Jakarta')->startOfMonth()
                : null;
            $akhirBulan = $awalBulan?->copy()->endOfMonth();
            $polaCari = $cari !== '' ? '%' . $cari . '%' : null;

            /*
             * 1. PENGAJUAN IZIN / SAKIT
             */
            $izinScope = LeaveRequest::query()
                ->whereIn('user_id', $studentIds);

            if ($mahasiswaFilter !== null) {
                $izinScope->where('user_id', $mahasiswaFilter);
            }

            if ($awalBulan && $akhirBulan) {
                $izinScope->where(function ($q) use ($awalBulan, $akhirBulan) {
                    $q->where(function ($rentang) use ($awalBulan, $akhirBulan) {
                        $rentang->whereDate('start_date', '<=', $akhirBulan->toDateString())
                            ->whereDate('end_date', '>=', $awalBulan->toDateString());
                    })->orWhereBetween('created_at', [
                        $awalBulan->copy()->startOfDay(),
                        $akhirBulan->copy()->endOfDay(),
                    ]);
                });
            }

            if ($jenisFilter !== '') {
                $izinScope->where('request_type', $jenisFilter);
            }

            if ($polaCari !== null) {
                $izinScope->where(function ($q) use ($polaCari) {
                    $q->where('reason', 'like', $polaCari)
                        ->orWhere('request_type', 'like', $polaCari)
                        ->orWhereHas('user', function ($u) use ($polaCari) {
                            $u->where('name', 'like', $polaCari)
                                ->orWhere('nim', 'like', $polaCari);
                        });
                });
            }

            $ringkasanIzin = [
                'total' => (clone $izinScope)->count(),
                'menunggu' => (clone $izinScope)->where('status', 'Menunggu')->count(),
                'disetujui' => (clone $izinScope)->where('status', 'Disetujui')->count(),
                'ditolak' => (clone $izinScope)->where('status', 'Ditolak')->count(),
            ];

            $izinQuery = clone $izinScope;
            if ($statusFilter !== '') {
                $izinQuery->where('status', $statusFilter);
            }

            $requests = $izinQuery
                ->with(['user', 'reviewer'])
                ->orderByRaw("CASE WHEN status = 'Menunggu' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'page_izin')
                ->withQueryString();

            /*
             * 2. PERSETUJUAN DINAS LUAR
             */
            $dinasScope = Attendance::query()
                ->whereIn('user_id', $studentIds)
                ->where('work_location', 'Dinas Luar')
                ->whereNotNull('dinas_status');

            if ($mahasiswaFilter !== null) {
                $dinasScope->where('user_id', $mahasiswaFilter);
            }

            if ($awalBulan && $akhirBulan) {
                $dinasScope->whereDate('date', '>=', $awalBulan->toDateString())
                    ->whereDate('date', '<=', $akhirBulan->toDateString());
            }

            if ($polaCari !== null) {
                $dinasScope->where(function ($q) use ($polaCari) {
                    $q->where('notes', 'like', $polaCari)
                        ->orWhere('location_name', 'like', $polaCari)
                        ->orWhereHas('user', function ($u) use ($polaCari) {
                            $u->where('name', 'like', $polaCari)
                                ->orWhere('nim', 'like', $polaCari);
                        });
                });
            }

            $ringkasanDinas = [
                'total' => (clone $dinasScope)->count(),
                'menunggu' => (clone $dinasScope)->where('dinas_status', 'Menunggu')->count(),
                'disetujui' => (clone $dinasScope)->where('dinas_status', 'Disetujui')->count(),
                'ditolak' => (clone $dinasScope)->where('dinas_status', 'Ditolak')->count(),
            ];

            $dinasQuery = clone $dinasScope;
            if ($statusFilter !== '') {
                $dinasQuery->where('dinas_status', $statusFilter);
            }

            $dinasList = $dinasQuery
                ->with(['user', 'dinasReviewer'])
                ->orderByRaw("CASE WHEN dinas_status = 'Menunggu' THEN 0 ELSE 1 END")
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'page_dinas')
                ->withQueryString();

            /*
             * 3. KOREKSI ABSEN PULANG
             */
            $koreksiScope = AttendanceCorrection::query()
                ->whereIn('user_id', $studentIds);

            if ($mahasiswaFilter !== null) {
                $koreksiScope->where('user_id', $mahasiswaFilter);
            }

            if ($awalBulan && $akhirBulan) {
                $koreksiScope->whereHas('attendance', function ($q) use ($awalBulan, $akhirBulan) {
                    $q->whereDate('date', '>=', $awalBulan->toDateString())
                        ->whereDate('date', '<=', $akhirBulan->toDateString());
                });
            }

            if ($polaCari !== null) {
                $koreksiScope->where(function ($q) use ($polaCari) {
                    $q->where('reason', 'like', $polaCari)
                        ->orWhereHas('user', function ($u) use ($polaCari) {
                            $u->where('name', 'like', $polaCari)
                                ->orWhere('nim', 'like', $polaCari);
                        });
                });
            }

            $ringkasanKoreksi = [
                'total' => (clone $koreksiScope)->count(),
                'menunggu' => (clone $koreksiScope)->where('status', 'Menunggu')->count(),
                'disetujui' => (clone $koreksiScope)->where('status', 'Disetujui')->count(),
                'ditolak' => (clone $koreksiScope)->where('status', 'Ditolak')->count(),
            ];

            $koreksiQuery = clone $koreksiScope;
            if ($statusFilter !== '') {
                $koreksiQuery->where('status', $statusFilter);
            }

            $corrections = $koreksiQuery
                ->with(['user', 'attendance', 'reviewer'])
                ->orderByRaw("CASE WHEN status = 'Menunggu' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'page_koreksi')
                ->withQueryString();
        }

        return view(
            'mentor.leave-requests',
            compact(
                'mentor',
                'students',
                'requests',
                'corrections',
                'dinasList',
                'assignmentMissing',
                'ringkasanIzin',
                'ringkasanDinas',
                'ringkasanKoreksi',
                'mahasiswaFilter',
                'bulanFilter',
                'statusFilter',
                'jenisFilter',
                'cari'
            )
        );
    }

    /**
     * Menyetujui pengajuan izin/sakit mahasiswa bimbingan.
     */
    public function approve(Request $request, int $id)
    {
        $mentor = $request->user();

        // Pastikan pengajuan berasal dari mahasiswa bimbingan mentor.
        $leaveRequest = $this->findAssignedRequest($mentor, $id);

        if ($leaveRequest->status !== 'Menunggu') {
            return back()->with(
                'error',
                'Hanya pengajuan berstatus Menunggu yang bisa disetujui.'
            );
        }

        DB::transaction(function () use ($leaveRequest, $mentor) {
            $lockedRequest = LeaveRequest::whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa ulang status agar tidak diproses dua kali.
            if ($lockedRequest->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'review' => 'Pengajuan ini sudah diproses.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'Disetujui',
                'reviewed_by' => $mentor->id,
                'reviewed_at' => now('Asia/Jakarta'),
                'review_notes' => null,
            ]);
        });

        return back()->with(
            'success',
            'Pengajuan izin/sakit berhasil disetujui.'
        );
    }

    /**
     * Menolak pengajuan dengan alasan yang wajib diisi.
     */
    public function reject(Request $request, int $id)
    {
        $validated = $request->validate([
            'review_notes' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'review_notes.required' =>
                'Alasan penolakan wajib diisi.',
            'review_notes.max' =>
                'Alasan penolakan maksimal 2.000 karakter.',
        ]);

        $mentor = $request->user();

        // Hanya boleh menolak pengajuan mahasiswa bimbingannya.
        $leaveRequest = $this->findAssignedRequest($mentor, $id);

        if ($leaveRequest->status !== 'Menunggu') {
            return back()->with(
                'error',
                'Hanya pengajuan berstatus Menunggu yang bisa ditolak.'
            );
        }

        DB::transaction(function () use (
            $leaveRequest,
            $mentor,
            $validated
        ) {
            $lockedRequest = LeaveRequest::whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa ulang status sebelum menyimpan penolakan.
            if ($lockedRequest->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'review' => 'Pengajuan ini sudah diproses.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'Ditolak',
                'reviewed_by' => $mentor->id,
                'reviewed_at' => now('Asia/Jakarta'),
                'review_notes' => $validated['review_notes'],
            ]);
        });

        return back()->with(
            'success',
            'Pengajuan ditolak. Alasan penolakan telah disimpan.'
        );
    }

    /**
     * Mengunduh atau menampilkan preview langsung (?inline=1) dokumen pengajuan
     * mahasiswa bimbingan mentor.
     */
    public function download(Request $request, int $id)
    {
        $mentor = $request->user();

        // Periksa hak akses sebelum file diberikan.
        $leaveRequest = $this->findAssignedRequest($mentor, $id);

        $documentPath = $leaveRequest->document_path;

        abort_unless(
            is_string($documentPath) && $documentPath !== '',
            404,
            'Dokumen pengajuan tidak tersedia.'
        );

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($documentPath),
            404,
            'Dokumen pengajuan tidak ditemukan.'
        );

        if ($request->boolean('inline')) {
            return $disk->response($documentPath);
        }

        return $disk->download($documentPath);
    }

    /**
     * Paginator kosong saat mentor belum memiliki mahasiswa bimbingan.
     */
    private function paginatorKosong(Request $request, string $pageName): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            [],
            0,
            10,
            LengthAwarePaginator::resolveCurrentPage($pageName),
            [
                'path' => $request->url(),
                'pageName' => $pageName,
                'query' => $request->except($pageName),
            ]
        );
    }

    /**
     * Memastikan pengajuan berasal dari mahasiswa
     * dengan role magang yang ditugaskan kepada mentor.
     *
     * Mentor tidak dapat mengakses pengajuan milik
     * mahasiswa yang ditugaskan kepada mentor lain.
     */
    private function findAssignedRequest(
        User $mentor,
        int $id
    ): LeaveRequest {
        return LeaveRequest::query()
            ->whereKey($id)
            ->whereHas('user', function ($query) use ($mentor) {
                $query->where('role', 'magang')
                    ->where('mentor_id', $mentor->id);
            })
            ->firstOrFail();
    }
}