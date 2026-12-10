{{--
    Kolom password dengan ikon mata.
    Mata tertutup = password tersembunyi, mata terbuka = password terlihat.
    Variabel: $id, $name, $placeholder, $autocomplete, $kelas
--}}
<div class="relative">
    <input
        type="password"
        id="{{ $id }}"
        name="{{ $name }}"
        required
        minlength="8"
        autocomplete="{{ $autocomplete ?? 'new-password' }}"
        placeholder="{{ $placeholder ?? '' }}"
        class="{{ $kelas }} pr-11"
    >

    <button
        type="button"
        data-mata-password="{{ $id }}"
        aria-label="Tampilkan password"
        title="Tampilkan password"
        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 focus:outline-none"
    >
        <svg data-mata="tertutup" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A9.8 9.8 0 0112 5c5 0 9 4.5 10 7a13 13 0 01-3.2 4.3M6.6 6.6C4.4 8 2.8 10 2 12c1 2.5 5 7 10 7a9.7 9.7 0 004.4-1"/>
        </svg>
        <svg data-mata="terbuka" xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12c1-2.5 5-7 10-7s9 4.5 10 7c-1 2.5-5 7-10 7S3 14.5 2 12z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
    </button>
</div>

@once
    <script>
        document.addEventListener('click', function (e) {
            const tombol = e.target.closest('[data-mata-password]');

            if (!tombol) {
                return;
            }

            const input = document.getElementById(tombol.dataset.mataPassword);
            const terlihat = input.type === 'password';

            input.type = terlihat ? 'text' : 'password';
            tombol.querySelector('[data-mata="terbuka"]').classList.toggle('hidden', !terlihat);
            tombol.querySelector('[data-mata="tertutup"]').classList.toggle('hidden', terlihat);

            const label = terlihat ? 'Sembunyikan password' : 'Tampilkan password';
            tombol.setAttribute('aria-label', label);
            tombol.setAttribute('title', label);
        });
    </script>
@endonce
