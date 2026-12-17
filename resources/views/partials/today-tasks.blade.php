{{--
    Kartu "Tugas Hari Ini" untuk peserta magang.
    Variabel: $todayTasks (array dari App\Services\InternTodayService)
--}}
@php
    $tugas = collect($todayTasks ?? []);

    // Banner libur sudah tampil dari partial holiday-info.
    if (!empty($todayHoliday)) {
        $tugas = $tugas->reject(fn ($item) => $item['key'] === 'day-off');
    }

    $belumSelesai = $tugas->whereIn('state', ['todo', 'missed'])->count();

    $gaya = [
        'done' => [
            'bulat' => 'bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200',
            'judul' => 'text-slate-500 line-through decoration-slate-300',
            'baris' => '',
        ],
        'todo' => [
            'bulat' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200',
            'judul' => 'text-slate-900',
            'baris' => 'bg-amber-50/30',
        ],
        'missed' => [
            'bulat' => 'bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200',
            'judul' => 'text-rose-700',
            'baris' => 'bg-rose-50/35',
        ],
        'info' => [
            'bulat' => 'bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-200',
            'judul' => 'text-slate-800',
            'baris' => '',
        ],
    ];
@endphp

@if ($tugas->isNotEmpty())
    <section class="darin-card mb-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <h2 class="flex items-center gap-2 text-sm font-extrabold text-slate-900 sm:text-base">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0B0F17] text-[#F59E0B]" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                </span>
                <span>Tugas Hari Ini</span>
            </h2>

            @if ($belumSelesai > 0)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800 ring-1 ring-inset ring-amber-200 tabular-nums">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]" aria-hidden="true"></span>
                    <span>{{ $belumSelesai }} perlu ditindaklanjuti</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    <span>Semua beres</span>
                </span>
            @endif
        </div>

        <ul class="divide-y divide-slate-100">
            @foreach ($tugas as $item)
                @php
                    $state = $item['state'] ?? 'info';
                    $g = $gaya[$state] ?? $gaya['info'];
                @endphp

                <li
                    class="flex flex-wrap items-center gap-3.5 px-5 py-3.5 transition hover:bg-slate-50/80 {{ $g['baris'] }}"
                    data-task="{{ $item['key'] }}"
                    data-state="{{ $state }}"
                >
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $g['bulat'] }}" aria-hidden="true">
                        @if ($state === 'done')
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        @elseif ($state === 'todo')
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        @elseif ($state === 'missed')
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        @else
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold {{ $g['judul'] }}">{{ $item['title'] }}</p>
                        <p class="mt-0.5 text-xs leading-5 text-slate-500">{{ $item['description'] }}</p>
                    </div>

                    @if ($item['url'] && $item['action'])
                        <a
                            href="{{ $item['url'] }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition
                            {{ $state === 'info'
                                ? 'border border-slate-200 bg-white text-slate-700 shadow-2xs hover:border-slate-300 hover:bg-slate-50'
                                : ($state === 'missed'
                                    ? 'bg-rose-600 text-white shadow-xs hover:bg-rose-700'
                                    : 'bg-[#F59E0B] text-slate-950 shadow-xs shadow-amber-500/20 hover:bg-amber-400') }}"
                        >
                            <span>{{ $item['action'] }}</span>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif