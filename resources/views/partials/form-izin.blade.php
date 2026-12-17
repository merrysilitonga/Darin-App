{{--
    Form pengajuan izin/sakit mahasiswa.
    Dipasang di halaman Mulai Absen. Status pengajuan dilihat di Riwayat Absensi & Izin.
    Butuh variabel $user (mahasiswa yang login).
--}}
@php
    $magangSelesai = isset($user) && $user->isInternshipEnded();
    // Penanda "_form=izin" membedakan error form ini dari error form absensi.
    $formIzinGagal = old('_form') === 'izin';
    $bukaFormIzin = request()->boolean('ajukan') || $formIzinGagal;
    $batasMulaiIzin = $user?->getRawOriginal('start_date')
        ? \Carbon\Carbon::parse($user->getRawOriginal('start_date'))->toDateString()
        : null;
    $batasSelesaiIzin = $user?->getRawOriginal('end_date')
        ? \Carbon\Carbon::parse($user->getRawOriginal('end_date'))->toDateString()
        : null;
@endphp

<details
    id="form-izin"
    class="darin-card group mb-6 scroll-mt-6 overflow-hidden transition open:border-amber-300/80"
    @if ($bukaFormIzin) open @endif
>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 transition hover:bg-slate-50/80 sm:px-6 sm:py-5">
        <div class="flex min-w-0 items-start gap-3.5">
            <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="12" y1="18" x2="12" y2="12"/>
                    <line x1="9" y1="15" x2="15" y2="15"/>
                </svg>
            </span>

            <div class="min-w-0">
                <h3 class="text-sm font-extrabold text-slate-900 sm:text-base">
                    Tidak bisa hadir? Ajukan Izin / Sakit
                </h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Isi form dan unggah surat pendukung. Pengajuan akan diperiksa Mentor.
                </p>
            </div>
        </div>

        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-2xs transition group-hover:border-amber-300 group-hover:bg-amber-50 group-hover:text-amber-900 group-open:hidden">
            <span>Buka Form</span>
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </span>

        <span class="hidden shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-200 group-open:inline-flex">
            <span>Tutup</span>
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
        </span>
    </summary>

    <div class="border-t border-slate-100 bg-slate-50/40 p-5 sm:p-6">
        @if ($magangSelesai)
            <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <p>Periode magang Anda telah berakhir, sehingga tidak dapat mengajukan izin baru.</p>
            </div>
        @else
            @if ($formIzinGagal && $errors->any())
                <div role="alert" class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div>
                        <p class="mb-1.5 font-bold">Pengajuan belum terkirim. Periksa kembali:</p>
                        <ul class="list-inside list-disc space-y-1 text-xs sm:text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form action="{{ route('izin.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @csrf
                <input type="hidden" name="_form" value="izin">

                <div class="md:col-span-2">
                    <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Jenis Pengajuan <span class="text-rose-500">*</span>
                    </span>
                    <div class="grid grid-cols-2 gap-3 md:max-w-sm">
                        @foreach (['Sakit' => 'Sakit', 'Izin' => 'Izin'] as $nilaiJenis => $labelJenis)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-2xs transition hover:border-slate-300 has-[:checked]:border-[#F59E0B] has-[:checked]:bg-amber-50 has-[:checked]:text-amber-950 has-[:checked]:ring-2 has-[:checked]:ring-amber-200/70">
                                <input
                                    type="radio"
                                    name="request_type"
                                    value="{{ $nilaiJenis }}"
                                    required
                                    class="h-4 w-4 accent-[#F59E0B]"
                                    @checked(old('request_type') === $nilaiJenis)
                                >
                                <span>{{ $labelJenis }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="start_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="{{ old('start_date') }}"
                        required
                        @if ($batasMulaiIzin) min="{{ $batasMulaiIzin }}" @endif
                        @if ($batasSelesaiIzin) max="{{ $batasSelesaiIzin }}" @endif
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >
                </div>

                <div>
                    <label for="end_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Tanggal Selesai <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="{{ old('end_date') }}"
                        required
                        @if ($batasMulaiIzin) min="{{ $batasMulaiIzin }}" @endif
                        @if ($batasSelesaiIzin) max="{{ $batasSelesaiIzin }}" @endif
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >
                    <p class="mt-1.5 text-xs text-slate-400">Untuk 1 hari, isi sama dengan tanggal mulai.</p>
                </div>

                <div class="md:col-span-2">
                    <label for="reason" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Alasan Pengajuan <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="3"
                        maxlength="2000"
                        required
                        placeholder="Jelaskan alasan pengajuan izin atau sakit..."
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                    >{{ old('reason') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label for="document" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                        Surat Pendukung <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="file"
                        id="document"
                        name="document"
                        required
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#0B0F17] file:px-3.5 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-slate-800"
                    >
                    <p class="mt-1.5 text-xs text-slate-400">PDF, JPG, JPEG, atau PNG. Maksimal 2 MB.</p>
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200/80 pt-4 sm:flex-row sm:items-center sm:justify-between md:col-span-2">
                    <p class="text-xs text-slate-500">
                        Status pengajuan dapat dilihat di
                        <a href="{{ route('riwayat.absen') }}#riwayat-izin" class="font-bold text-amber-700 hover:text-amber-900 hover:underline">
                            Riwayat Absensi &amp; Izin
                        </a>.
                    </p>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0B0F17] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800"
                    >
                        <span>Kirim Pengajuan</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
</details>

<script>
    (function () {
        const panel = document.getElementById('form-izin');
        const mulai = document.getElementById('start_date');
        const selesai = document.getElementById('end_date');

        // Tautan .../absen#form-izin langsung membuka form dan menggulir ke sana.
        if (location.hash === '#form-izin' && panel) {
            panel.open = true;
            panel.scrollIntoView({ block: 'start' });
        }

        // Tanggal selesai tidak boleh sebelum tanggal mulai; default sama dengan tanggal mulai.
        if (mulai && selesai) {
            mulai.addEventListener('change', function () {
                selesai.min = mulai.value || selesai.min;

                if (!selesai.value || selesai.value < mulai.value) {
                    selesai.value = mulai.value;
                }
            });
        }
    })();
</script>