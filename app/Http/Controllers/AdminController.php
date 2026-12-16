<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\Logbook;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    /**
     * Dashboard Admin.
     */
    public function dashboard()
    {
        $totalUsers = User::count();
        $totalDivisions = Division::count();
        $totalInterns = User::where('role', 'magang')->count();
        $totalMentors = User::where('role', 'mentor')->count();
        $pendaftarBaru = User::where('role', 'magang')->where('approval_status', 'Menunggu')->count();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalDivisions',
            'totalInterns',
            'totalMentors',
            'pendaftarBaru'
        ));
    }

    /**
     * Daftar pengguna beserta pilihan divisi, mentor, dan lokasi
     * dengan filter query dan pagination (10 baris/halaman).
     */
    public function users(Request $request)
    {
        // Baca & validasi query filter URL (?role=...&status=...&divisi=...&q=...).
        $roleInput = $request->query('role');
        $roleFilter = is_string($roleInput) && in_array($roleInput, ['magang', 'mentor'], true)
            ? $roleInput
            : '';

        $statusInput = $request->query('status');
        $statusFilter = is_string($statusInput)
            && in_array($statusInput, ['aktif', 'nonaktif', 'periode_terisi', 'periode_kosong'], true)
            ? $statusInput
            : '';

        $divisiInput = $request->query('divisi');
        $divisiFilter = '';
        if (is_string($divisiInput)) {
            $trimmedDivisi = trim($divisiInput);
            if ($trimmedDivisi === 'kosong' || ctype_digit($trimmedDivisi)) {
                $divisiFilter = $trimmedDivisi;
            }
        }

        $cariInput = $request->query('q');
        $cari = is_string($cariInput) ? mb_substr(trim($cariInput), 0, 100) : '';

        // Hanya Mentor & Mahasiswa; akun Admin/HR tidak dikelola dari halaman ini.
        $baseUsersQuery = User::query()
            ->whereIn('role', ['magang', 'mentor'])
            ->where('approval_status', '!=', 'Menunggu');

        // Ringkasan global untuk kartu statistik (tidak terpotong pagination).
        $ringkasanUsers = [
            'total' => (clone $baseUsersQuery)->count(),
            'magang' => (clone $baseUsersQuery)->where('role', 'magang')->count(),
            'mentor' => (clone $baseUsersQuery)->where('role', 'mentor')->count(),
            'periode' => (clone $baseUsersQuery)
                ->where('role', 'magang')
                ->whereNotNull('start_date')
                ->whereNotNull('end_date')
                ->count(),
            'nonaktif' => (clone $baseUsersQuery)->where('is_active', false)->count(),
        ];

        // Terapkan filter query pada Daftar Pengguna.
        $usersQuery = clone $baseUsersQuery;

        if ($roleFilter !== '') {
            $usersQuery->where('role', $roleFilter);
        }

        if ($statusFilter === 'aktif') {
            $usersQuery->where('is_active', true);
        } elseif ($statusFilter === 'nonaktif') {
            $usersQuery->where('is_active', false);
        } elseif ($statusFilter === 'periode_terisi') {
            $usersQuery->where('role', 'magang')
                ->whereNotNull('start_date')
                ->whereNotNull('end_date');
        } elseif ($statusFilter === 'periode_kosong') {
            $usersQuery->where('role', 'magang')
                ->where(function ($sub) {
                    $sub->whereNull('start_date')
                        ->orWhereNull('end_date');
                });
        }

        if ($divisiFilter === 'kosong') {
            $usersQuery->whereNull('division_id');
        } elseif ($divisiFilter !== '') {
            $usersQuery->where('division_id', (int) $divisiFilter);
        }

        if ($cari !== '') {
            $pola = '%' . $cari . '%';
            $usersQuery->where(function ($sub) use ($pola) {
                $sub->where('name', 'like', $pola)
                    ->orWhere('email', 'like', $pola)
                    ->orWhere('nim', 'like', $pola)
                    ->orWhere('university', 'like', $pola);
            });
        }

        $users = $usersQuery
            ->with(['division', 'mentor', 'location'])
            ->orderBy('name')
            ->paginate(10, ['*'], 'page_pengguna')
            ->withQueryString();

        // Mahasiswa yang daftar sendiri dan menunggu persetujuan (paging terpisah 10/halaman).
        $pendaftarBaseQuery = User::query()
            ->where('role', 'magang')
            ->where('approval_status', 'Menunggu');

        $totalPendaftarMenunggu = (clone $pendaftarBaseQuery)->count();

        $pendaftarQuery = clone $pendaftarBaseQuery;
        if ($cari !== '') {
            $pola = '%' . $cari . '%';
            $pendaftarQuery->where(function ($sub) use ($pola) {
                $sub->where('name', 'like', $pola)
                    ->orWhere('email', 'like', $pola)
                    ->orWhere('nim', 'like', $pola)
                    ->orWhere('university', 'like', $pola);
            });
        }

        $pendaftar = $pendaftarQuery
            ->orderBy('created_at')
            ->paginate(10, ['*'], 'page_pendaftar')
            ->withQueryString();

        $divisions = Division::orderBy('name')->get();

        $mentors = User::where('role', 'mentor')
            ->with('division')
            ->orderBy('name')
            ->get();

        $locations = Location::orderBy('name')->get();

        return view('admin.users', compact(
            'users',
            'pendaftar',
            'divisions',
            'mentors',
            'locations',
            'ringkasanUsers',
            'totalPendaftarMenunggu',
            'roleFilter',
            'statusFilter',
            'divisiFilter',
            'cari'
        ));
    }

    /**
     * Menetapkan divisi mahasiswa atau mentor.
     */
    public function updateUserDivision(Request $request, User $user)
    {
        if (!in_array($user->role, ['magang', 'mentor'], true)) {
            return back()->with(
                'error',
                'Divisi hanya dapat diatur untuk mahasiswa magang atau mentor.'
            );
        }

        $validated = $request->validate([
            'division_id' => [
                'nullable',
                'integer',
                'exists:divisions,id',
            ],
        ], [
            'division_id.exists' => 'Divisi yang dipilih tidak ditemukan.',
        ]);

        $user->division_id = $validated['division_id'] ?? null;
        $user->save();

        return redirect()
            ->route('admin.users')
            ->with(
                'success',
                'Divisi untuk ' . $user->name . ' berhasil diperbarui.'
            );
    }

    /**
     * Menetapkan mentor langsung kepada mahasiswa.
     */
    public function updateUserMentor(Request $request, User $user)
    {
        if ($user->role !== 'magang') {
            return back()->with(
                'error',
                'Penugasan mentor hanya dapat diatur untuk mahasiswa magang.'
            );
        }

        $validated = $request->validate([
            'mentor_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ], [
            'mentor_id.exists' => 'Pengguna yang dipilih tidak ditemukan.',
        ]);

        $mentorId = $validated['mentor_id'] ?? null;

        if (
            $mentorId !== null
            && !User::whereKey($mentorId)
                ->where('role', 'mentor')
                ->exists()
        ) {
            return back()->withErrors([
                'mentor_id' => 'Pengguna yang dipilih bukan akun mentor.',
            ])->withInput();
        }

        $user->mentor_id = $mentorId;
        $user->save();

        $message = $mentorId === null
            ? 'Penugasan mentor untuk ' . $user->name . ' berhasil dihapus.'
            : 'Mentor untuk ' . $user->name . ' berhasil diperbarui.';

        return redirect()
            ->route('admin.users')
            ->with('success', $message);
    }

    /**
     * Menetapkan lokasi kerja mahasiswa magang.
     */
    public function updateUserLocation(Request $request, User $user)
    {
        $role = strtolower(trim((string) $user->role));

        if (!in_array($role, ['magang', 'intern'], true)) {
            return redirect()
                ->route('admin.users')
                ->with(
                    'error',
                    'Lokasi kerja hanya dapat ditetapkan untuk mahasiswa magang.'
                );
        }

        $validated = $request->validate([
            'location_id' => [
                'nullable',
                'integer',
                'exists:locations,id',
            ],
        ], [
            'location_id.exists' => 'Lokasi yang dipilih tidak ditemukan.',
        ]);

        $locationId = !empty($validated['location_id'])
            ? (int) $validated['location_id']
            : null;

        if ($locationId !== null) {
            $location = Location::findOrFail($locationId);

            // Lokasi nonaktif tidak boleh menjadi penempatan baru.
            // Penempatan lama pada lokasi nonaktif tetap dapat dipertahankan.
            if (
                !$location->is_active
                && (int) $user->location_id !== (int) $location->id
            ) {
                return back()->withErrors([
                    'location_id' => 'Pilih lokasi yang masih aktif.',
                ])->withInput();
            }
        }

        $user->location_id = $locationId;
        $user->save();

        return redirect()
            ->route('admin.users')
            ->with(
                'success',
                $locationId === null
                    ? 'Penempatan lokasi ' . $user->name . ' berhasil dihapus.'
                    : 'Lokasi kerja ' . $user->name . ' berhasil diperbarui.'
            );
    }

    /**
     * Mengatur tanggal mulai dan tanggal selesai periode magang.
     */
    public function updateInternshipPeriod(Request $request, User $user)
    {
        $role = strtolower(trim((string) $user->role));

        if (!in_array($role, ['magang', 'intern'], true)) {
            return back()->with(
                'error',
                'Periode magang hanya dapat diatur untuk mahasiswa magang.'
            );
        }

        $validated = $request->validate([
            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
        ], [
            'start_date.required' => 'Tanggal mulai magang wajib diisi.',
            'start_date.date_format' => 'Format tanggal mulai tidak valid.',
            'end_date.required' => 'Tanggal selesai magang wajib diisi.',
            'end_date.date_format' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal daripada tanggal mulai.',
        ]);

        $startDate = Carbon::createFromFormat(
            '!Y-m-d',
            $validated['start_date'],
            'Asia/Jakarta'
        );

        $endDate = Carbon::createFromFormat(
            '!Y-m-d',
            $validated['end_date'],
            'Asia/Jakarta'
        );

        $user->start_date = $startDate->toDateString();
        $user->end_date = $endDate->toDateString();
        $user->save();

        return redirect()
            ->route('admin.users')
            ->with(
                'success',
                'Periode magang ' . $user->name
                . ' berhasil disimpan dari '
                . $startDate->format('d-m-Y')
                . ' sampai '
                . $endDate->format('d-m-Y')
                . '.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | MANAJEMEN DIVISI
    |--------------------------------------------------------------------------
    */

    /**
     * Menampilkan divisi beserta anggota dan jumlah pengguna
     * dengan filter query dan pagination (10 divisi/halaman).
     */
    public function divisions(Request $request)
    {
        $cariInput = $request->query('q');
        $cari = is_string($cariInput) ? mb_substr(trim($cariInput), 0, 100) : '';

        $filterInput = $request->query('filter');
        $statusFilter = is_string($filterInput)
            && in_array($filterInput, ['ada_mahasiswa', 'ada_mentor', 'kosong', 'tanpa_mentor'], true)
            ? $filterInput
            : '';

        // Ringkasan global untuk kartu statistik (tidak terpotong pagination).
        $ringkasanDivisi = [
            'total_divisi' => Division::count(),
            'total_mahasiswa' => User::where('role', 'magang')
                ->whereNotNull('division_id')
                ->count(),
            'total_mentor' => User::where('role', 'mentor')
                ->whereNotNull('division_id')
                ->count(),
            'divisi_kosong' => Division::whereDoesntHave('users', function ($query) {
                $query->whereIn('role', ['magang', 'mentor']);
            })->count(),
        ];

        $query = Division::with([
            'users' => function ($userQuery) {
                $userQuery->select(
                    'id',
                    'name',
                    'email',
                    'role',
                    'division_id',
                    'nim',
                    'university',
                    'study_program',
                    'mentor_id',
                    'is_active'
                )
                    ->whereIn('role', ['magang', 'mentor'])
                    ->with('mentor:id,name')
                    ->orderBy('name');
            },
        ])
            ->withCount('users')
            ->withCount([
                'users as interns_count' => function ($userQuery) {
                    $userQuery->where('role', 'magang');
                },
                'users as mentors_count' => function ($userQuery) {
                    $userQuery->where('role', 'mentor');
                },
            ]);

        if ($cari !== '') {
            $pola = '%' . $cari . '%';
            $query->where(function ($sub) use ($pola) {
                $sub->where('name', 'like', $pola)
                    ->orWhereHas('users', function ($userQuery) use ($pola) {
                        $userQuery->whereIn('role', ['magang', 'mentor'])
                            ->where(function ($u) use ($pola) {
                                $u->where('name', 'like', $pola)
                                    ->orWhere('email', 'like', $pola)
                                    ->orWhere('nim', 'like', $pola);
                            });
                    });
            });
        }

        if ($statusFilter === 'ada_mahasiswa') {
            $query->whereHas('users', fn ($q) => $q->where('role', 'magang'));
        } elseif ($statusFilter === 'ada_mentor') {
            $query->whereHas('users', fn ($q) => $q->where('role', 'mentor'));
        } elseif ($statusFilter === 'kosong') {
            $query->whereDoesntHave('users', fn ($q) => $q->whereIn('role', ['magang', 'mentor']));
        } elseif ($statusFilter === 'tanpa_mentor') {
            $query->whereDoesntHave('users', fn ($q) => $q->where('role', 'mentor'));
        }

        $divisions = $query
            ->orderBy('name')
            ->paginate(10, ['*'], 'page_divisi')
            ->withQueryString();

        return view('admin.divisions', compact(
            'divisions',
            'ringkasanDivisi',
            'cari',
            'statusFilter'
        ));
    }

    /**
     * Menambahkan divisi baru.
     */
    public function storeDivision(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:divisions,name',
            ],
        ], [
            'name.required' => 'Nama divisi wajib diisi.',
            'name.max' => 'Nama divisi maksimal 100 karakter.',
            'name.unique' => 'Nama divisi tersebut sudah terdaftar.',
        ]);

        $division = new Division();
        $division->name = $validated['name'];
        $division->save();

        return redirect()
            ->route('admin.divisions')
            ->with('success', 'Divisi berhasil ditambahkan.');
    }

    /**
     * Mengubah nama divisi.
     */
    public function updateDivision(Request $request, Division $division)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('divisions', 'name')->ignore($division->id),
            ],
        ], [
            'name.required' => 'Nama divisi wajib diisi.',
            'name.max' => 'Nama divisi maksimal 100 karakter.',
            'name.unique' => 'Nama divisi tersebut sudah digunakan.',
        ]);

        $division->name = $validated['name'];
        $division->save();

        return redirect()
            ->route('admin.divisions')
            ->with('success', 'Nama divisi berhasil diperbarui.');
    }

    /**
     * Menghapus divisi hanya jika belum memiliki pengguna.
     */
    public function destroyDivision(Division $division)
    {
        if ($division->users()->exists()) {
            return redirect()
                ->route('admin.divisions')
                ->with(
                    'error',
                    'Divisi tidak dapat dihapus karena masih memiliki pengguna. Pindahkan anggotanya terlebih dahulu.'
                );
        }

        $division->delete();

        return redirect()
            ->route('admin.divisions')
            ->with('success', 'Divisi berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | REKAP ABSENSI DAN LOGBOOK
    |--------------------------------------------------------------------------
    */

   /**
     * Menampilkan rekap dengan filter pencarian, bulan, divisi, mentor, dan status.
     * Termasuk perhitungan hari kerja efektif berdasarkan periode magang
     * serta kalender hari libur aktif dan pagination (default 10 baris/halaman).
     */
    public function attendance(Request $request)
    {
        $filters = $this->rekapFilters($request);

        [
            'search' => $search,
            'month' => $month,
            'divisionId' => $divisionId,
            'mentorId' => $mentorId,
            'validMonth' => $validMonth,
            'validDivisionId' => $validDivisionId,
            'validMentorId' => $validMentorId,
            'selectedMentor' => $selectedMentor,
        ] = $filters;

        $statusInput = $request->query('status');
        $statusFilter = is_string($statusInput)
            && in_array($statusInput, ['Hadir', 'Terlambat', 'Dinas Luar', 'Belum Pulang'], true)
            ? $statusInput
            : '';

        $perPage = (int) $request->query('per_page', 10);

        if (!in_array($perPage, self::REKAP_PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        /*
         * Statistik dihitung dari query (seluruh data terfilter),
         * sedangkan tabel dipaginasi agar halaman tetap ringan.
         */
        $attendanceBase = $this->applyRekapFilters(Attendance::query(), $filters);

        $attendanceStats = [
            'total' => (clone $attendanceBase)->count(),
            'mahasiswa' => (clone $attendanceBase)->distinct()->count('user_id'),
            'hadir' => (clone $attendanceBase)->where('status', 'Hadir')->count(),
            'terlambat' => (clone $attendanceBase)->where('status', 'Terlambat')->count(),
        ];

        $attendanceListQuery = clone $attendanceBase;

        if ($statusFilter === 'Hadir' || $statusFilter === 'Terlambat') {
            $attendanceListQuery->where('status', $statusFilter);
        } elseif ($statusFilter === 'Dinas Luar') {
            $attendanceListQuery->where('work_location', 'Dinas Luar');
        } elseif ($statusFilter === 'Belum Pulang') {
            $attendanceListQuery->whereNotNull('clock_in')->whereNull('clock_out');
        }

        $attendances = $attendanceListQuery
            ->with(['user.division', 'user.mentor', 'dinasReviewer'])
            ->orderByDesc('date')
            ->orderByDesc('clock_in')
            ->paginate($perPage, ['*'], 'page')
            ->withQueryString();

        $logbookBase = $this->applyRekapFilters(Logbook::query(), $filters);

        $logbookStats = [
            'logbook' => (clone $logbookBase)->count(),
            'logbook_menunggu' => (clone $logbookBase)->where('status', 'Menunggu')->count(),
        ];

        $logbooks = (clone $logbookBase)
            ->with(['user.division', 'user.mentor'])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'logbook_page')
            ->withQueryString();

        // Pengajuan izin/sakit yang melintasi bulan tetap ditampilkan
        // apabila rentang pengajuannya beririsan dengan bulan laporan.
        $leaveRequestsBase = LeaveRequest::query();

        if ($search !== '') {
            $leaveRequestsBase->whereHas('user', function ($userQuery) use ($search) {
                $userQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            });
        }

        if ($validMonth) {
            $leavePeriod = Carbon::createFromFormat('!Y-m', $month, 'Asia/Jakarta');
            $leaveRequestsBase
                ->whereDate('start_date', '<=', $leavePeriod->copy()->endOfMonth()->toDateString())
                ->whereDate('end_date', '>=', $leavePeriod->copy()->startOfMonth()->toDateString());
        }

        if ($validDivisionId) {
            $leaveRequestsBase->whereHas('user', function ($userQuery) use ($divisionId) {
                $userQuery->where('division_id', (int) $divisionId);
            });
        }

        if ($validMentorId) {
            $leaveRequestsBase->whereHas('user', function ($userQuery) use ($selectedMentor) {
                if ($selectedMentor) {
                    $userQuery->where('mentor_id', $selectedMentor->id);
                } else {
                    $userQuery->whereRaw('1 = 0');
                }
            });
        }

        $leaveStats = [
            'leave_total' => (clone $leaveRequestsBase)->count(),
            'leave_approved' => (clone $leaveRequestsBase)->where('status', 'Disetujui')->count(),
            'leave_pending' => (clone $leaveRequestsBase)->where('status', 'Menunggu')->count(),
            'leave_rejected' => (clone $leaveRequestsBase)->where('status', 'Ditolak')->count(),
            'leave_izin_approved' => (clone $leaveRequestsBase)
                ->where('request_type', 'Izin')
                ->where('status', 'Disetujui')
                ->count(),
            'leave_sakit_approved' => (clone $leaveRequestsBase)
                ->where('request_type', 'Sakit')
                ->where('status', 'Disetujui')
                ->count(),
        ];

        $leaveRequests = (clone $leaveRequestsBase)
            ->with(['user.division', 'user.mentor', 'reviewer'])
            ->orderByRaw(
                "CASE WHEN status = 'Menunggu' THEN 0 WHEN status = 'Disetujui' THEN 1 ELSE 2 END"
            )
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'leave_page')
            ->withQueryString();

        $divisions = Division::orderBy('name')->get();
        $mentors = User::where('role', 'mentor')->with('division')->orderBy('name')->get();

        // Periode laporan: bulan terpilih atau akumulasi masa magang sampai hari ini.
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        if ($validMonth) {
            $selectedPeriod = Carbon::createFromFormat('!Y-m', $month, 'Asia/Jakarta');
            $reportPeriodStart = $selectedPeriod->copy()->startOfMonth();
            $reportPeriodEnd = $selectedPeriod->copy()->endOfMonth();
            if ($reportPeriodEnd->greaterThan($today)) {
                $reportPeriodEnd = $today->copy();
            }
            $workdayPeriodLabel = $selectedPeriod->translatedFormat('F Y');
        } else {
            $reportPeriodStart = null;
            $reportPeriodEnd = $today->copy();
            $workdayPeriodLabel = 'Akumulasi masa magang sampai ' . $today->translatedFormat('d F Y');
        }

        // Mahasiswa yang dihitung harus mengikuti filter laporan yang sama.
        $internsQuery = User::query()
            ->whereIn('role', ['magang', 'intern'])
            ->whereNotNull('start_date')
            ->whereNotNull('end_date');

        if ($search !== '') {
            $internsQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }
        if ($validDivisionId) {
            $internsQuery->where('division_id', (int) $divisionId);
        }
        if ($validMentorId) {
            if ($selectedMentor) {
                $internsQuery->where('mentor_id', $selectedMentor->id);
            } else {
                $internsQuery->whereRaw('1 = 0');
            }
        }

        $interns = $internsQuery->orderBy('name')->get(['id', 'start_date', 'end_date']);

        if (!$validMonth && $interns->isNotEmpty()) {
            $reportPeriodStart = $interns
                ->map(fn ($intern) => Carbon::parse($intern->start_date, 'Asia/Jakarta')->startOfDay())
                ->min()
                ->copy();
        }
        if (!$reportPeriodStart) {
            $reportPeriodStart = $today->copy();
        }

        $workdayStats = [
            'students' => 0,
            'effective_workdays' => 0,
            'attendance_days' => 0,
            'leave_days' => 0,
            'sick_days' => 0,
            'alpha_days' => 0,
            'holiday_dates' => 0,
        ];

        // Batasi setiap mahasiswa pada irisan periode laporan dan periode magangnya.
        $effectiveIntervals = [];
        foreach ($interns as $intern) {
            $studentStart = Carbon::parse($intern->start_date, 'Asia/Jakarta')->startOfDay();
            $studentEnd = Carbon::parse($intern->end_date, 'Asia/Jakarta')->startOfDay();

            if ($studentStart->lessThan($reportPeriodStart)) {
                $studentStart = $reportPeriodStart->copy();
            }
            if ($studentEnd->greaterThan($reportPeriodEnd)) {
                $studentEnd = $reportPeriodEnd->copy();
            }
            if ($studentEnd->lessThan($studentStart)) {
                continue;
            }

            $effectiveIntervals[(int) $intern->id] = [
                'start' => $studentStart,
                'end' => $studentEnd,
            ];
        }

        $workdayStats['students'] = count($effectiveIntervals);
        $studentIds = array_keys($effectiveIntervals);

        // Kalender libur aktif: Sabtu/Minggu dan tanggal ini dikecualikan dari hari kerja.
        $holidayDateSet = collect();
        if ($reportPeriodEnd->greaterThanOrEqualTo($reportPeriodStart)) {
            $holidayDateSet = Holiday::query()
                ->where('is_active', true)
                ->whereDate('date', '>=', $reportPeriodStart->toDateString())
                ->whereDate('date', '<=', $reportPeriodEnd->toDateString())
                ->pluck('date')
                ->map(fn ($date) => Carbon::parse($date, 'Asia/Jakarta')->toDateString())
                ->flip();
        }
        $workdayStats['holiday_dates'] = $holidayDateSet->count();

        $attendanceDateSet = [];
        $approvedLeaveDateSet = [];

        if (!empty($studentIds) && $reportPeriodEnd->greaterThanOrEqualTo($reportPeriodStart)) {
            $workdayAttendances = Attendance::query()
                ->whereIn('user_id', $studentIds)
                ->whereDate('date', '>=', $reportPeriodStart->toDateString())
                ->whereDate('date', '<=', $reportPeriodEnd->toDateString())
                ->whereNotNull('clock_in')
                ->sah()
                ->get(['user_id', 'date']);

            foreach ($workdayAttendances as $record) {
                $dateString = Carbon::parse($record->date, 'Asia/Jakarta')->toDateString();
                $attendanceDateSet[(int) $record->user_id][$dateString] = true;
            }

            // Hanya pengajuan Disetujui yang mengurangi jumlah alfa.
            $approvedLeaveRequests = LeaveRequest::query()
                ->whereIn('user_id', $studentIds)
                ->where('status', 'Disetujui')
                ->whereDate('start_date', '<=', $reportPeriodEnd->toDateString())
                ->whereDate('end_date', '>=', $reportPeriodStart->toDateString())
                ->get(['user_id', 'request_type', 'start_date', 'end_date']);

            foreach ($approvedLeaveRequests as $leave) {
                $userId = (int) $leave->user_id;
                if (!isset($effectiveIntervals[$userId])) {
                    continue;
                }

                $leaveStart = Carbon::parse($leave->start_date, 'Asia/Jakarta')->startOfDay();
                $leaveEnd = Carbon::parse($leave->end_date, 'Asia/Jakarta')->startOfDay();
                $studentInterval = $effectiveIntervals[$userId];

                if ($leaveStart->lessThan($studentInterval['start'])) {
                    $leaveStart = $studentInterval['start']->copy();
                }
                if ($leaveEnd->greaterThan($studentInterval['end'])) {
                    $leaveEnd = $studentInterval['end']->copy();
                }
                if ($leaveEnd->lessThan($leaveStart)) {
                    continue;
                }

                $requestType = (string) $leave->request_type;
                for ($date = $leaveStart->copy(); $date->lessThanOrEqualTo($leaveEnd); $date->addDay()) {
                    $dateString = $date->toDateString();
                    // Bila dua pengajuan disetujui beririsan, Sakit diprioritaskan.
                    if (!isset($approvedLeaveDateSet[$userId][$dateString]) || $requestType === 'Sakit') {
                        $approvedLeaveDateSet[$userId][$dateString] = $requestType;
                    }
                }
            }
        }

        // Satu hari mahasiswa hanya masuk satu kategori: hadir, izin, sakit, atau alfa.
        foreach ($effectiveIntervals as $userId => $interval) {
            for ($date = $interval['start']->copy(); $date->lessThanOrEqualTo($interval['end']); $date->addDay()) {
                $dateString = $date->toDateString();
                if ($date->isWeekend() || $holidayDateSet->has($dateString)) {
                    continue;
                }

                $workdayStats['effective_workdays']++;
                if (isset($attendanceDateSet[$userId][$dateString])) {
                    $workdayStats['attendance_days']++;
                    continue;
                }

                $approvedType = $approvedLeaveDateSet[$userId][$dateString] ?? null;
                if ($approvedType === 'Sakit') {
                    $workdayStats['sick_days']++;
                } elseif ($approvedType === 'Izin') {
                    $workdayStats['leave_days']++;
                } else {
                    $workdayStats['alpha_days']++;
                }
            }
        }

        $stats = $attendanceStats + $logbookStats + $leaveStats;

        return view('admin.attendance', compact(
            'attendances',
            'logbooks',
            'leaveRequests',
            'divisions',
            'mentors',
            'stats',
            'workdayStats',
            'workdayPeriodLabel',
            'search',
            'month',
            'divisionId',
            'mentorId',
            'statusFilter',
            'perPage'
        ));
    }

    /**
     * Pilihan jumlah baris per halaman tabel rekap.
     */
    private const REKAP_PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /**
     * Membaca & memvalidasi parameter filter rekap dari query string.
     *
     * @return array{search: string, month: string, divisionId: mixed, mentorId: mixed,
     *     validMonth: bool, validDivisionId: bool, validMentorId: bool, selectedMentor: ?User}
     */
    private function rekapFilters(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $month = (string) $request->query('month', '');
        $divisionId = $request->query('division_id');
        $mentorId = $request->query('mentor_id');

        $validMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;

        $validDivisionId = $divisionId !== null && $divisionId !== ''
            && filter_var($divisionId, FILTER_VALIDATE_INT) !== false;

        $validMentorId = $mentorId !== null && $mentorId !== ''
            && filter_var($mentorId, FILTER_VALIDATE_INT) !== false;

        $selectedMentor = $validMentorId
            ? User::where('role', 'mentor')->with('division')->find((int) $mentorId)
            : null;

        return compact(
            'search', 'month', 'divisionId', 'mentorId',
            'validMonth', 'validDivisionId', 'validMentorId', 'selectedMentor'
        );
    }

    /**
     * Menerapkan filter rekap (nama/email, bulan, divisi, mentor)
     * pada query model yang memiliki relasi `user` dan kolom `date`.
     */
    private function applyRekapFilters($query, array $filters)
    {
        $search = $filters['search'];

        if ($search !== '') {
            $query->whereHas('user', function ($userQuery) use ($search) {
                $userQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            });
        }

        if ($filters['validMonth']) {
            $period = Carbon::createFromFormat('!Y-m', $filters['month'], 'Asia/Jakarta');
            $query->whereDate('date', '>=', $period->copy()->startOfMonth()->toDateString())
                ->whereDate('date', '<=', $period->copy()->endOfMonth()->toDateString());
        }

        if ($filters['validDivisionId']) {
            $divisionId = (int) $filters['divisionId'];
            $query->whereHas('user', fn ($userQuery) => $userQuery->where('division_id', $divisionId));
        }

        if ($filters['validMentorId']) {
            $selectedMentor = $filters['selectedMentor'];
            $query->whereHas('user', function ($userQuery) use ($selectedMentor) {
                if ($selectedMentor) {
                    $userQuery->where('mentor_id', $selectedMentor->id);
                } else {
                    $userQuery->whereRaw('1 = 0');
                }
            });
        }

        return $query;
    }

    /**
     * Mengambil SELURUH data absensi sesuai filter aktif (tanpa pagination) untuk ekspor.
     */
    private function rekapAttendancesForExport(Request $request): array
    {
        $filters = $this->rekapFilters($request);

        $attendances = $this->applyRekapFilters(Attendance::query(), $filters)
            ->with(['user.division', 'user.mentor'])
            ->orderBy('date')
            ->orderBy('clock_in')
            ->get();

        if ($filters['validMonth']) {
            $label = Carbon::createFromFormat('!Y-m', $filters['month'], 'Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('F Y');
            $slug = $filters['month'];
        } else {
            $label = 'Semua periode';
            $slug = 'semua';
        }

        return [$attendances, $filters, $label, $slug];
    }

    /**
     * Ekspor rekap absensi (seluruh data terfilter) ke CSV yang terbaca Excel.
     */
    public function exportAttendanceCsv(Request $request): StreamedResponse
    {
        [$attendances, , , $slug] = $this->rekapAttendancesForExport($request);

        $fileName = 'rekap-absensi-' . $slug . '.csv';

        return response()->stream(function () use ($attendances) {
            $file = fopen('php://output', 'w');

            // BOM agar UTF-8 terbaca dengan benar di Excel.
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Tanggal', 'Nama', 'Email', 'Divisi', 'Mentor',
                'Jam Masuk', 'Jam Pulang', 'Metode Kerja', 'Status',
                'Kelengkapan', 'Lokasi', 'Jarak Masuk (m)', 'Jarak Pulang (m)',
            ], ';', '"', '\\');

            foreach ($attendances as $attendance) {
                fputcsv($file, [
                    $attendance->date?->toDateString() ?? '-',
                    $attendance->user?->name ?? '-',
                    $attendance->user?->email ?? '-',
                    $attendance->user?->division?->name ?? '-',
                    $attendance->user?->mentor?->name ?? '-',
                    $attendance->clock_in ? substr((string) $attendance->clock_in, 0, 5) : '-',
                    $attendance->clock_out ? substr((string) $attendance->clock_out, 0, 5) : '-',
                    $attendance->work_location ?? '-',
                    $attendance->status === 'Hadir' ? 'Tepat Waktu' : ($attendance->status ?? '-'),
                    $attendance->clock_out ? 'Lengkap' : $attendance->keteranganPulangKosong(),
                    $attendance->location_name ?? '-',
                    $attendance->distance_meters ?? '-',
                    $attendance->clock_out_distance_meters ?? '-',
                ], ';', '"', '\\');
            }

            fclose($file);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Ekspor rekap absensi (seluruh data terfilter) ke PDF.
     */
    public function exportAttendancePdf(Request $request)
    {
        [$attendances, $filters, $periodLabel, $slug] = $this->rekapAttendancesForExport($request);

        $filterNotes = array_filter([
            $filters['search'] !== '' ? 'Pencarian: ' . $filters['search'] : null,
            $filters['validDivisionId']
                ? 'Divisi: ' . (Division::find((int) $filters['divisionId'])?->name ?? '-')
                : null,
            $filters['selectedMentor'] ? 'Mentor: ' . $filters['selectedMentor']->name : null,
        ]);

        $pdf = Pdf::loadView('admin.attendance-export-pdf', [
            'attendances' => $attendances,
            'periodLabel' => $periodLabel,
            'filterNotes' => $filterNotes,
            'generatedAt' => Carbon::now('Asia/Jakarta'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('rekap-absensi-' . $slug . '.pdf');
    }

    /**
     * Menampilkan foto selfie absensi untuk Admin/HR yang berwenang.
     */
    public function attendancePhoto(Request $request, Attendance $attendance)
    {
        // ?type=pulang menampilkan selfie absen pulang; default selfie absen masuk.
        $path = $request->query('type') === 'pulang'
            ? $attendance->clock_out_photo_path
            : $attendance->photo_path;

        abort_unless($path, 404, 'Foto absensi tidak tersedia.');

        // Foto baru disimpan di disk local/private. Foto lama mungkin masih di disk public.
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response(
                $path,
                null,
                ['Cache-Control' => 'private, no-store, max-age=0'],
                'inline'
            );
        }

        abort_unless(
            Storage::disk('public')->exists($path),
            404,
            'File foto tidak ditemukan.'
        );

        return Storage::disk('public')->response(
            $path,
            null,
            ['Cache-Control' => 'private, no-store, max-age=0'],
            'inline'
        );
    }

    /**
     * Mempertahankan method pengaturan lama jika masih digunakan.
     * Route utama Pengaturan Sistem menggunakan SystemSettingsController.
     */
    public function settings()
    {
        return view('admin.settings');
    }
}