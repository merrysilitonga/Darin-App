<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class MentorAttendanceController extends Controller
{
    /**
     * Menampilkan pengajuan izin/sakit dan rekap kehadiran
     * mahasiswa yang ditugaskan kepada mentor yang login
     * dengan filter query, paging (10 baris/halaman), dan data preview harian.
     */
    public function index(Request $request)
    {
        $mentor = $request->user();

        /*
         * FILTER BULAN
         */
        $month = $request->query('month');

        if (
            !is_string($month) ||
            !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
        ) {
            $month = Carbon::now('Asia/Jakarta')->format('Y-m');
        }

        $period = Carbon::createFromFormat(
            '!Y-m',
            $month,
            'Asia/Jakarta'
        );

        $monthStart = $period->copy()->startOfMonth();
        $monthEnd = $period->copy()->endOfMonth();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        /*
         * Tanggal rekap hanya sampai hari ini.
         * Tanggal mendatang tidak dihitung sebagai Alpa.
         */
        $calculationEnd = $monthEnd->greaterThan($today)
            ? $today->copy()
            : $monthEnd->copy();

        $hasElapsedDays = $monthStart->lte($calculationEnd);

        $monthLabel = $period->copy()
            ->locale('id')
            ->translatedFormat('F Y');

        /*
         * QUERY FILTER TAMBAHAN (?q=...&filter=...)
         */
        $cariInput = $request->query('q');
        $cari = is_string($cariInput) ? mb_substr(trim($cariInput), 0, 100) : '';

        $filterInput = $request->query('filter');
        $statusFilter = is_string($filterInput)
            && in_array($filterInput, ['alpa', 'dinas', 'izin_sakit', 'sempurna'], true)
            ? $filterInput
            : '';

        /*
         * MAHASISWA BIMBINGAN
         *
         * Mentor hanya mendapatkan mahasiswa dengan mentor_id
         * yang sesuai dengan akun mentor yang sedang login.
         */
        $students = User::query()
            ->where('role', 'magang')
            ->where('mentor_id', $mentor->id)
            ->with('division')
            ->orderBy('name')
            ->get();

        $studentIds = $students->pluck('id');

        $assignmentMissing = $students->isEmpty();

        /*
         * PENGAJUAN IZIN / SAKIT YANG MENUNGGU (PAGING 10/HALAMAN)
         */
        $totalPendingAll = 0;

        if ($assignmentMissing) {
            $pendingRequests = new LengthAwarePaginator(
                [],
                0,
                10,
                LengthAwarePaginator::resolveCurrentPage('page_izin'),
                [
                    'path' => $request->url(),
                    'pageName' => 'page_izin',
                    'query' => $request->except('page_izin'),
                ]
            );
        } else {
            $pendingBaseQuery = LeaveRequest::query()
                ->whereIn('user_id', $studentIds)
                ->where('status', 'Menunggu');

            $totalPendingAll = (clone $pendingBaseQuery)->count();

            $pendingListQuery = (clone $pendingBaseQuery)->with('user');

            if ($cari !== '') {
                $pola = '%' . $cari . '%';
                $pendingListQuery->where(function ($q) use ($pola) {
                    $q->where('reason', 'like', $pola)
                        ->orWhere('request_type', 'like', $pola)
                        ->orWhereHas('user', function ($u) use ($pola) {
                            $u->where('name', 'like', $pola)
                                ->orWhere('nim', 'like', $pola);
                        });
                });
            }

            $pendingRequests = $pendingListQuery
                ->orderBy('created_at')
                ->paginate(10, ['*'], 'page_izin')
                ->withQueryString();
        }

        /*
         * HINDARI QUERY JIKA BELUM ADA MAHASISWA BIMBINGAN.
         */
        if ($assignmentMissing || !$hasElapsedDays) {
            $attendanceRecords = collect();
            $approvedLeaves = collect();
            $activeHolidays = collect();
        } else {
            /*
             * DATA ABSENSI DALAM PERIODE YANG DIPILIH.
             */
            // whereDate agar absensi hari ini (kolom date berisi jam 00:00:00) tetap ikut.
            $attendanceRecords = Attendance::query()
                ->whereIn('user_id', $studentIds)
                ->whereDate('date', '>=', $monthStart->toDateString())
                ->whereDate('date', '<=', $calculationEnd->toDateString())
                ->whereNotNull('clock_in')
                // Dinas Luar yang ditolak Mentor tidak dihitung hadir.
                ->sah()
                ->orderBy('date')
                ->get([
                    'id',
                    'user_id',
                    'date',
                    'clock_in',
                    'clock_out',
                    'status',
                    'work_location',
                    'dinas_status',
                    'notes',
                    'latitude',
                    'longitude',
                    'distance_meters',
                ]);

            /*
             * PENGAJUAN IZIN / SAKIT YANG DISETUJUI.
             *
             * Menggunakan irisan rentang tanggal karena satu
             * pengajuan dapat melintasi beberapa bulan.
             */
            $approvedLeaves = LeaveRequest::query()
                ->whereIn('user_id', $studentIds)
                ->where('status', 'Disetujui')
                ->whereDate(
                    'start_date',
                    '<=',
                    $calculationEnd->toDateString()
                )
                ->whereDate(
                    'end_date',
                    '>=',
                    $monthStart->toDateString()
                )
                ->orderBy('start_date')
                ->get([
                    'id',
                    'user_id',
                    'request_type',
                    'start_date',
                    'end_date',
                    'status',
                    'reason',
                ]);

            /*
             * HARI LIBUR AKTIF.
             */
            $activeHolidays = Holiday::query()
                ->where('is_active', true)
                ->whereDate('date', '>=', $monthStart->toDateString())
                ->whereDate('date', '<=', $calculationEnd->toDateString())
                ->get(['date']);
        }

        /*
         * KELOMPOKKAN DATA BERDASARKAN MAHASISWA
         * AGAR TIDAK QUERY BERULANG UNTUK SETIAP BARIS.
         */
        $attendanceByStudent = $attendanceRecords->groupBy('user_id');

        $leaveByStudent = $approvedLeaves->groupBy('user_id');

        $holidayDates = $activeHolidays
            ->map(function ($holiday) {
                return Carbon::parse($holiday->date)->toDateString();
            })
            ->flip()
            ->all();

        /*
         * HITUNG REKAP SETIAP MAHASISWA + RINCIAN HARIAN UNTUK PREVIEW.
         */
        $attendanceSummaries = [];

        foreach ($students as $student) {
            $studentStart = $student->start_date
                ? Carbon::parse($student->start_date)->startOfDay()
                : null;

            $studentEnd = $student->end_date
                ? Carbon::parse($student->end_date)->startOfDay()
                : null;

            $effectiveDays = 0;
            $present = 0;
            $izin = 0;
            $sakit = 0;
            $alpa = 0;
            $dinas = 0;
            $dailyDetails = [];

            $validInternshipPeriod =
                $studentStart !== null &&
                $studentEnd !== null &&
                !$studentEnd->lt($studentStart);

            if ($validInternshipPeriod && $hasElapsedDays) {
                $rangeStart = $studentStart->greaterThan($monthStart)
                    ? $studentStart->copy()
                    : $monthStart->copy();

                $rangeEnd = $studentEnd->lessThan($calculationEnd)
                    ? $studentEnd->copy()
                    : $calculationEnd->copy();

                $hasValidRange = $rangeStart->lte($rangeEnd);

                if ($hasValidRange) {
                    /*
                     * Ambil tanggal absensi mahasiswa.
                     * Hadir dan Terlambat sama-sama dianggap hadir.
                     */
                    $studentAttendances = $attendanceByStudent->get(
                        $student->id,
                        collect()
                    );

                    $attendedByDate = [];

                    foreach ($studentAttendances as $record) {
                        $date = $record->date?->toDateString();

                        if ($date && $record->clock_in) {
                            $attendedByDate[$date] = $record;
                        }
                    }

                    /*
                     * Ambil pengajuan yang sudah disetujui.
                     */
                    $studentLeaves = $leaveByStudent->get(
                        $student->id,
                        collect()
                    );

                    /*
                     * HITUNG HARI KERJA EFEKTIF.
                     */
                    $day = $rangeStart->copy();

                    while ($day->lte($rangeEnd)) {
                        $date = $day->toDateString();

                        // Sabtu dan Minggu tidak dihitung.
                        if ($day->isWeekend()) {
                            $day->addDay();
                            continue;
                        }

                        // Hari libur nasional / khusus ESDM.
                        if (isset($holidayDates[$date])) {
                            $day->addDay();
                            continue;
                        }

                        $effectiveDays++;

                        /*
                         * Jika ada absensi masuk, status dihitung hadir.
                         */
                        if (isset($attendedByDate[$date])) {
                            $record = $attendedByDate[$date];
                            $isDinas = $record->work_location === 'Dinas Luar';

                            $present++;
                            $dinas += $isDinas ? 1 : 0;

                            $dailyDetails[] = [
                                'date' => $date,
                                'status' => $record->status ?: 'Hadir',
                                'work_location' => $record->work_location,
                                'dinas_status' => $record->dinas_status,
                                'clock_in' => substr((string) $record->clock_in, 0, 5),
                                'clock_out' => $record->clock_out
                                    ? substr((string) $record->clock_out, 0, 5)
                                    : null,
                                'note' => $isDinas ? ($record->tujuanDinas() ?? 'Dinas Luar') : null,
                                'latitude' => $record->latitude,
                                'longitude' => $record->longitude,
                            ];

                            $day->addDay();
                            continue;
                        }

                        /*
                         * Periksa pengajuan yang sudah disetujui
                         * dan mencakup tanggal tersebut.
                         */
                        $leaveOnDate = $studentLeaves->first(
                            function ($leave) use ($date) {
                                if (
                                    !$leave->start_date ||
                                    !$leave->end_date
                                ) {
                                    return false;
                                }

                                return $leave->start_date->toDateString() <= $date
                                    && $leave->end_date->toDateString() >= $date;
                            }
                        );

                        if ($leaveOnDate) {
                            if ($leaveOnDate->request_type === 'Izin') {
                                $izin++;
                                $dailyStatus = 'Izin';
                            } elseif ($leaveOnDate->request_type === 'Sakit') {
                                $sakit++;
                                $dailyStatus = 'Sakit';
                            } else {
                                $alpa++;
                                $dailyStatus = 'Alpa';
                            }

                            $dailyDetails[] = [
                                'date' => $date,
                                'status' => $dailyStatus,
                                'work_location' => null,
                                'dinas_status' => null,
                                'clock_in' => null,
                                'clock_out' => null,
                                'note' => $leaveOnDate->reason,
                                'latitude' => null,
                                'longitude' => null,
                            ];
                        } else {
                            $alpa++;

                            $dailyDetails[] = [
                                'date' => $date,
                                'status' => 'Alpa',
                                'work_location' => null,
                                'dinas_status' => null,
                                'clock_in' => null,
                                'clock_out' => null,
                                'note' => 'Tidak ada absensi maupun izin yang disetujui',
                                'latitude' => null,
                                'longitude' => null,
                            ];
                        }

                        $day->addDay();
                    }
                }
            }

            // Urutkan detail harian terbaru di atas untuk tampilan modal preview.
            $dailyDetails = array_reverse($dailyDetails);

            /*
             * PERSENTASE KEHADIRAN.
             *
             * Hari izin dan sakit yang disetujui tidak menjadi
             * kewajiban hadir.
             */
            $requiredAttendanceDays = max(
                0,
                $effectiveDays - $izin - $sakit
            );

            $percentage = $requiredAttendanceDays > 0
                ? round(($present / $requiredAttendanceDays) * 100, 1)
                : ($effectiveDays > 0 ? 100 : 0);

            $attendanceSummaries[] = [
                'student' => $student,
                'effective_days' => $effectiveDays,
                'hadir' => $present,
                'dinas' => $dinas,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpa' => $alpa,
                'percentage' => $percentage,
                'valid_period' => $validInternshipPeriod,
                'daily_details' => $dailyDetails,
            ];
        }

        /*
         * TOTAL REKAP SELURUH MAHASISWA BIMBINGAN (tidak terpengaruh filter & paging).
         */
        $stats = [
            'students' => count($attendanceSummaries),
            'pending_requests' => $totalPendingAll,
            'effective_days' => array_sum(
                array_column($attendanceSummaries, 'effective_days')
            ),
            'hadir' => array_sum(
                array_column($attendanceSummaries, 'hadir')
            ),
            'izin' => array_sum(
                array_column($attendanceSummaries, 'izin')
            ),
            'sakit' => array_sum(
                array_column($attendanceSummaries, 'sakit')
            ),
            'alpa' => array_sum(
                array_column($attendanceSummaries, 'alpa')
            ),
        ];

        /*
         * SARING REKAP BERDASARKAN QUERY ?q=... DAN ?filter=...
         */
        $filteredSummaries = array_values(array_filter(
            $attendanceSummaries,
            function (array $row) use ($cari, $statusFilter) {
                if ($cari !== '') {
                    $needle = mb_strtolower($cari);
                    $name = mb_strtolower((string) ($row['student']->name ?? ''));
                    $nim = mb_strtolower((string) ($row['student']->nim ?? ''));
                    $divisi = mb_strtolower((string) ($row['student']->division?->name ?? ''));

                    if (
                        !str_contains($name, $needle)
                        && !str_contains($nim, $needle)
                        && !str_contains($divisi, $needle)
                    ) {
                        return false;
                    }
                }

                return match ($statusFilter) {
                    'alpa' => $row['alpa'] > 0,
                    'dinas' => $row['dinas'] > 0,
                    'izin_sakit' => ($row['izin'] + $row['sakit']) > 0,
                    'sempurna' => $row['effective_days'] > 0 && $row['alpa'] === 0,
                    default => true,
                };
            }
        ));

        /*
         * PAGING 10 BARIS / HALAMAN UNTUK REKAP KEHADIRAN (?page_rekap=...)
         */
        $perPage = 10;
        $rekapPage = LengthAwarePaginator::resolveCurrentPage('page_rekap');
        $rekapCollection = collect($filteredSummaries)->values();

        $rekapHalaman = new LengthAwarePaginator(
            $rekapCollection->forPage($rekapPage, $perPage)->values(),
            $rekapCollection->count(),
            $perPage,
            $rekapPage,
            [
                'path' => $request->url(),
                'pageName' => 'page_rekap',
                'query' => $request->except('page_rekap'),
            ]
        );

        return view('mentor.attendance', compact(
            'mentor',
            'students',
            'pendingRequests',
            'attendanceSummaries',
            'rekapHalaman',
            'assignmentMissing',
            'stats',
            'month',
            'monthLabel',
            'cari',
            'statusFilter'
        ));
    }
}