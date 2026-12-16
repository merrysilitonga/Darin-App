<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Logbook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Monitoring logbook seluruh peserta (lintas divisi) untuk Admin.
 * Hanya membaca data; persetujuan tetap dilakukan oleh mentor.
 */
class AdminLogbookController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $bulan = $validated['bulan'] ?? Carbon::now('Asia/Jakarta')->format('Y-m');

        $awal = Carbon::createFromFormat('!Y-m', $bulan, 'Asia/Jakarta')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        // Baca & validasi query filter tambahan (?divisi=...&mentor=...&status=...&q=...).
        $divisiInput = $request->query('divisi');
        $divisiFilter = '';
        if (is_string($divisiInput)) {
            $trimmedDivisi = trim($divisiInput);
            if ($trimmedDivisi === 'kosong' || ctype_digit($trimmedDivisi)) {
                $divisiFilter = $trimmedDivisi;
            }
        }

        $mentorInput = $request->query('mentor');
        $mentorFilter = is_string($mentorInput) && ctype_digit(trim($mentorInput))
            ? (int) trim($mentorInput)
            : null;

        $statusInput = $request->query('status');
        $statusFilter = is_string($statusInput)
            && in_array($statusInput, ['Menunggu', 'Disetujui', 'Ditolak'], true)
            ? $statusInput
            : '';

        $cariInput = $request->query('q');
        $cari = is_string($cariInput) ? mb_substr(trim($cariInput), 0, 100) : '';

        // Query dasar bulan terpilih tanpa Draft.
        $scopedQuery = Logbook::query()
            ->where('status', '!=', 'Draft')
            ->whereDate('date', '>=', $awal->toDateString())
            ->whereDate('date', '<=', $akhir->toDateString());

        if ($divisiFilter === 'kosong') {
            $scopedQuery->whereHas('user', fn ($q) => $q->whereNull('division_id'));
        } elseif ($divisiFilter !== '') {
            $scopedQuery->whereHas('user', fn ($q) => $q->where('division_id', (int) $divisiFilter));
        }

        if ($mentorFilter !== null) {
            $scopedQuery->whereHas('user', fn ($q) => $q->where('mentor_id', $mentorFilter));
        }

        if ($cari !== '') {
            $pola = '%' . $cari . '%';
            $scopedQuery->where(function ($sub) use ($pola) {
                $sub->where('topic', 'like', $pola)
                    ->orWhere('description', 'like', $pola)
                    ->orWhereHas('user', function ($userQuery) use ($pola) {
                        $userQuery->where('name', 'like', $pola)
                            ->orWhere('email', 'like', $pola)
                            ->orWhere('nim', 'like', $pola);
                    });
            });
        }

        // Ringkasan sesuai cakupan bulan/divisi/mentor/pencarian (sebelum filter status).
        $ringkasan = [
            'total' => (clone $scopedQuery)->count(),
            'menunggu' => (clone $scopedQuery)->where('status', 'Menunggu')->count(),
            'disetujui' => (clone $scopedQuery)->where('status', 'Disetujui')->count(),
            'ditolak' => (clone $scopedQuery)->where('status', 'Ditolak')->count(),
        ];

        $listQuery = clone $scopedQuery;

        if ($statusFilter !== '') {
            $listQuery->where('status', $statusFilter);
        }

        $logbooks = $listQuery
            ->with(['user.division', 'user.mentor'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $divisions = Division::orderBy('name')->get(['id', 'name']);
        $mentors = User::where('role', 'mentor')->orderBy('name')->get(['id', 'name']);

        return view('admin.logbooks', compact(
            'logbooks',
            'bulan',
            'divisions',
            'mentors',
            'ringkasan',
            'divisiFilter',
            'mentorFilter',
            'statusFilter',
            'cari'
        ));
    }
}