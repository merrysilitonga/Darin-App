{{--
    Informasi hari libur untuk peserta magang.
    Variabel: $todayHoliday (?Holiday), $upcomingHolidays (Collection<Holiday>)
--}}
@php
    $todayHoliday = $todayHoliday ?? null;
    $upcomingHolidays = $upcomingHolidays ?? collect();
@endphp

@if ($todayHoliday)
    <div
        role="status"
        class="relative mb-6 flex items-start gap-3.5 overflow-hidden rounded-2xl border border-amber-300/80 bg-amber-50/90 px-5 py-4 text-sm text-amber-950 shadow-2xs"
    >
        <div class="absolute inset-y-0 left-0 w-1 bg-[#F59E0B]"></div>

        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
                <path d="M8 14h.01"/>
                <path d="M12 14h.01"/>
                <path d="M16 14h.01"/>
            </svg>
        </span>

        <div class="min-w-0">
            <p class="font-extrabold text-amber-950">
                Hari ini libur: {{ $todayHoliday->name }}
            </p>
            <p class="mt-0.5 text-xs leading-5 text-amber-800 sm:text-sm">
                {{ $todayHoliday->type === 'Nasional' ? 'Libur Nasional' : 'Libur ' . $todayHoliday->type }}.
                Absensi masuk tidak tersedia hari ini.
                @if ($todayHoliday->description)
                    <span class="block text-amber-700 sm:inline">{{ $todayHoliday->description }}</span>
                @endif
            </p>
        </div>
    </div>
@endif

@if ($upcomingHolidays->isNotEmpty())
    <div class="darin-card mb-6 overflow-hidden">
        <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
            <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-600">
                <svg class="h-4 w-4 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <span>Hari libur 30 hari ke depan</span>
            </p>

            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600 tabular-nums">
                {{ $upcomingHolidays->count() }} tanggal
            </span>
        </div>

        <ul class="divide-y divide-slate-100 px-5 text-sm">
            @foreach ($upcomingHolidays as $libur)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $libur->type === 'Nasional' ? 'bg-sky-500' : 'bg-indigo-500' }}"></span>
                        <span class="font-bold text-slate-800">{{ $libur->name }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 tabular-nums sm:text-sm">
                        <span>{{ $libur->date->locale('id')->translatedFormat('l, d F Y') }}</span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $libur->type === 'Nasional' ? 'bg-sky-50 text-sky-700 ring-sky-200' : 'bg-indigo-50 text-indigo-700 ring-indigo-200' }}">
                            {{ $libur->type }}
                        </span>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif