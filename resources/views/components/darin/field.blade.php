{{--
    Kolom isian bergaya halaman login DARIN (gelap, aksen emas, ikon di kiri).
    Atribut lain (required, maxlength, autocomplete, minlength, accept, class, dst.)
    diteruskan ke <input>.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'icon' => null,
    'id' => null,
    'value' => null,
    'help' => null,
    'errorKey' => null,
])

@php
    $id = $id ?? $name;
    $errorKey = $errorKey ?? $name;
    $adaError = $errors->has($errorKey);
    $isPassword = $type === 'password';
    $isFile = $type === 'file';

    $kelasInput = 'w-full rounded-2xl bg-black/30 border text-white caret-white outline-none transition-all duration-200 '
        . 'text-[16px] md:text-[14px] placeholder:text-white/35 '
        . 'autofill:shadow-[inset_0_0_0_1000px_#161b26] autofill:[-webkit-text-fill-color:#ffffff] '
        . 'focus:border-[#F59E0B]/70 focus:ring-4 focus:ring-[#F59E0B]/15 '
        . ($adaError ? 'border-red-400/60 ' : 'border-white/15 ')
        . ($icon ? 'pl-11 ' : 'pl-4 ')
        . ($isPassword ? 'pr-12 ' : 'pr-4 ')
        . ($isFile
            ? 'py-2.5 text-white/70 file:mr-3 file:rounded-full file:border-0 file:bg-[#F59E0B] file:px-4 file:py-1.5 file:text-[12px] file:font-semibold file:text-[#0B0F17] file:cursor-pointer cursor-pointer'
            : 'py-3.5');
@endphp

<div>
    <label for="{{ $id }}" class="block text-white/80 text-[13px] font-semibold mb-2">
        {{ $label }}
    </label>

    <div class="relative">
        @if ($icon)
            <x-darin.icon :name="$icon" class="absolute left-4 top-1/2 -translate-y-1/2 z-10 text-white/60 pointer-events-none" />
        @endif

        <input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            @if (!$isPassword && !$isFile && $value !== null) value="{{ $value }}" @endif
            @if ($adaError) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => $kelasInput]) }}
        >

        @if ($isPassword)
            <button
                type="button"
                data-toggle-password="{{ $id }}"
                aria-label="Tampilkan kata sandi"
                title="Tampilkan kata sandi"
                class="absolute right-3 top-1/2 -translate-y-1/2 z-10 w-8 h-8 rounded-full flex items-center justify-center text-white/70 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
            >
                {{-- Mata tertutup = tersembunyi, mata terbuka = terlihat --}}
                <x-darin.icon name="eye-off" data-ikon="tertutup" />
                <x-darin.icon name="eye" data-ikon="terbuka" class="hidden" />
            </button>
        @endif
    </div>

    @if ($help)
        <p class="mt-1.5 text-[12px] leading-5 text-white/45">{{ $help }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1.5 text-[12px] text-red-300">{{ $message }}</p>
    @enderror
</div>
