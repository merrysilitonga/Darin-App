{{-- Label status persetujuan Dinas Luar. Variabel: $absen (Attendance). --}}
@if ($absen && $absen->work_location === 'Dinas Luar' && $absen->dinas_status)
    @php
        $kelasDinas = match ($absen->dinas_status) {
            'Disetujui' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'Ditolak'   => 'bg-rose-50 text-rose-700 ring-rose-200',
            default     => 'bg-amber-50 text-amber-800 ring-amber-200',
        };

        $dotDinas = match ($absen->dinas_status) {
            'Disetujui' => 'bg-emerald-500',
            'Ditolak'   => 'bg-rose-500',
            default     => 'bg-[#F59E0B]',
        };

        $teksDinas = match ($absen->dinas_status) {
            'Disetujui' => 'Dinas disetujui Mentor',
            'Ditolak'   => 'Dinas ditolak Mentor (tidak dihitung hadir)',
            default     => 'Menunggu persetujuan Mentor',
        };
    @endphp

    <span class="mt-1 inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $kelasDinas }}">
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dotDinas }}" aria-hidden="true"></span>
        {{ $teksDinas }}
    </span>

    @if ($absen->dinas_status === 'Ditolak' && $absen->dinas_review_notes)
        <span class="mt-1.5 block max-w-[16rem] whitespace-normal rounded-lg border border-rose-200/80 bg-rose-50/70 px-2.5 py-1 text-[11px] leading-4 text-rose-700">
            Alasan: {{ $absen->dinas_review_notes }}
        </span>
    @endif
@endif