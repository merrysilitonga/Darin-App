{{--
    Verifikasi keamanan: geser kepingan ke tempatnya.
    Variabel: $formulir ('login' / 'register').
--}}
@if (\App\Support\CaptchaGeser::aktif())
    @php
        $captcha = \App\Support\CaptchaGeser::buat(request(), $formulir);
    @endphp

    <div class="captcha-geser" data-captcha-geser>
        <p class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-600">Verifikasi Keamanan</p>

        <div
            class="relative mx-auto select-none overflow-hidden rounded-xl border border-gray-200"
            style="width: {{ $captcha['lebar'] }}px; height: {{ $captcha['tinggi'] }}px; touch-action: none;"
        >
            <img data-captcha-latar src="{{ $captcha['latar'] }}" alt="" width="{{ $captcha['lebar'] }}" height="{{ $captcha['tinggi'] }}" draggable="false" class="block">

            <div
                data-captcha-kepingan
                class="absolute left-0"
                style="top: {{ $captcha['y'] }}px; width: {{ $captcha['kepingan'] }}px; height: {{ $captcha['kepingan'] }}px; filter: drop-shadow(0 2px 4px rgba(0,0,0,.55));"
            >
                <div
                    data-captcha-isi-gambar
                    style="width: 100%; height: 100%; background-image: url('{{ $captcha['isi'] }}'); background-size: 100% 100%; clip-path: path('{{ $captcha['path'] }}');"
                ></div>
            </div>

            <button
                type="button"
                data-captcha-ulang
                title="Ganti gambar"
                aria-label="Ganti gambar verifikasi"
                class="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-full bg-white/90 text-sm text-gray-700 shadow hover:bg-white"
            >&#8635;</button>
        </div>

        <div
            data-captcha-jalur
            class="relative mx-auto mt-2 h-11 select-none rounded-xl border border-gray-200 bg-gray-50"
            style="width: {{ $captcha['lebar'] }}px; touch-action: none;"
        >
            <div data-captcha-isi class="absolute inset-y-0 left-0 rounded-xl bg-amber-100" style="width: 0;"></div>

            <span data-captcha-teks class="pointer-events-none absolute inset-0 flex items-center justify-center pl-10 text-xs text-gray-500">
                Geser kepingan ke tempatnya
            </span>

            <button
                type="button"
                data-captcha-pegangan
                aria-label="Geser kepingan"
                class="absolute inset-y-0 left-0 flex cursor-grab items-center justify-center rounded-xl bg-[#191712] text-lg font-bold text-[#ffc107] shadow active:cursor-grabbing"
                style="width: {{ $captcha['kepingan'] }}px;"
            >&raquo;</button>
        </div>

        <input type="hidden" name="captcha_x" value="" data-captcha-nilai>

        @error('captcha_x')
            <p class="mt-1.5 text-center text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <script>
        (function () {
            const wadah = document.currentScript.previousElementSibling;
            const latar = wadah.querySelector('[data-captcha-latar]');
            const kepingan = wadah.querySelector('[data-captcha-kepingan]');
            const isiGambar = wadah.querySelector('[data-captcha-isi-gambar]');
            const pegangan = wadah.querySelector('[data-captcha-pegangan]');
            const isi = wadah.querySelector('[data-captcha-isi]');
            const teks = wadah.querySelector('[data-captcha-teks]');
            const nilai = wadah.querySelector('[data-captcha-nilai]');
            const form = wadah.closest('form');
            const token = form ? form.querySelector('input[name="_token"]').value : '';
            const urlBaru = @json(route('captcha-geser.baru', $formulir));
            const urlPeriksa = @json(route('captcha-geser.periksa', $formulir));
            const batas = {{ $captcha['lebar'] - $captcha['kepingan'] }};
            const setengah = {{ $captcha['kepingan'] / 2 }};

            let mulaiX = null;
            let posisi = 0;
            let lolos = false;
            let sibuk = false;

            function tulis(pesan, warna) {
                teks.textContent = pesan;
                teks.className = 'pointer-events-none absolute inset-0 flex items-center justify-center pl-10 text-xs ' + warna;
                teks.style.opacity = '1';
            }

            function geser(x) {
                posisi = Math.max(0, Math.min(batas, x));
                kepingan.style.left = posisi + 'px';
                pegangan.style.left = posisi + 'px';
                isi.style.width = (posisi + setengah) + 'px';
            }

            function aturUlang(pesan, warna) {
                lolos = false;
                nilai.value = '';
                geser(0);
                isi.className = 'absolute inset-y-0 left-0 rounded-xl bg-amber-100';
                pegangan.classList.remove('bg-green-600', 'text-white');
                pegangan.classList.add('bg-[#191712]', 'text-[#ffc107]');
                pegangan.innerHTML = '&raquo;';
                tulis(pesan, warna);
            }

            async function gambarBaru(pesan, warna) {
                try {
                    const res = await fetch(urlBaru, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    const data = await res.json();
                    latar.src = data.latar;
                    isiGambar.style.backgroundImage = "url('" + data.isi + "')";
                    kepingan.style.top = data.y + 'px';
                } catch (e) {
                    window.location.reload();
                    return;
                }

                aturUlang(pesan || 'Geser kepingan ke tempatnya', warna || 'text-gray-500');
            }

            async function periksa() {
                sibuk = true;
                tulis('Memeriksa...', 'text-gray-500');

                try {
                    const res = await fetch(urlPeriksa, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                        body: JSON.stringify({ x: Math.round(posisi) }),
                    });
                    const data = await res.json();

                    if (data.lolos) {
                        lolos = true;
                        nilai.value = Math.round(posisi);
                        isi.className = 'absolute inset-y-0 left-0 rounded-xl bg-green-100';
                        pegangan.classList.remove('bg-[#191712]', 'text-[#ffc107]');
                        pegangan.classList.add('bg-green-600', 'text-white');
                        pegangan.innerHTML = '&#10003;';
                        tulis('Terverifikasi', 'text-green-700 font-bold');

                        // Isian lain sudah lengkap → langsung kirim (login/daftar otomatis).
                        if (form && form.checkValidity()) {
                            form.requestSubmit ? form.requestSubmit() : form.submit();
                        } else if (form) {
                            form.reportValidity();
                        }
                    } else {
                        await new Promise((r) => setTimeout(r, 500));
                        await gambarBaru('Belum pas, coba lagi', 'text-red-600');
                    }
                } catch (e) {
                    await gambarBaru('Gagal memeriksa, coba lagi', 'text-red-600');
                }

                sibuk = false;
            }

            pegangan.addEventListener('pointerdown', function (e) {
                if (lolos || sibuk) {
                    return;
                }

                mulaiX = e.clientX - posisi;
                pegangan.setPointerCapture(e.pointerId);
                teks.style.opacity = '0';
            });

            pegangan.addEventListener('pointermove', function (e) {
                if (mulaiX !== null) {
                    geser(e.clientX - mulaiX);
                }
            });

            function lepas() {
                if (mulaiX === null) {
                    return;
                }

                mulaiX = null;

                if (posisi < 3) {
                    aturUlang('Geser kepingan ke tempatnya', 'text-gray-500');
                    return;
                }

                periksa();
            }

            pegangan.addEventListener('pointerup', lepas);
            pegangan.addEventListener('pointercancel', lepas);

            // Keyboard: panah kiri/kanan untuk menggeser, Enter untuk memeriksa.
            pegangan.addEventListener('keydown', function (e) {
                if (lolos || sibuk) {
                    return;
                }

                if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    teks.style.opacity = '0';
                    geser(posisi + (e.key === 'ArrowRight' ? 2 : -2));
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    periksa();
                }
            });

            wadah.querySelector('[data-captcha-ulang]').addEventListener('click', function () {
                if (!sibuk) {
                    gambarBaru();
                }
            });

            if (form) {
                form.addEventListener('submit', function (e) {
                    if (!lolos) {
                        e.preventDefault();
                        tulis('Geser kepingan dulu sebelum lanjut', 'text-red-600');
                    }
                });
            }
        })();
    </script>
@endif
