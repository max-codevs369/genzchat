@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'aside' => null])

@php $id = $attributes->get('id', $name); @endphp

<div>
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <label for="{{ $id }}" class="text-sm font-medium text-[#4a5561] dark:text-[#aab6c2]">{{ $label }}</label>
        {{ $aside }}
    </div>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ $value ?? old($name) }}" @endif
            @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
            {{ $attributes->except('id')->class(['gz-field', 'pe-12' => $type === 'password', '!border-red-500' => $errors->has($name)]) }}>
        @if ($type === 'password')
            <button type="button" data-reveal="{{ $id }}" aria-controls="{{ $id }}" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi"
                class="gz-reveal absolute inset-y-0 end-0 grid w-12 place-items-center rounded-e-xl text-[#8a96a3] transition hover:text-[#3390ec] focus:outline-none focus-visible:text-[#3390ec]">
                <svg class="gz-eye-on size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="gz-eye-off size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.6A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16.6 16.6 0 0 1-2.7 3.5M6.6 6.6C3.9 8.4 2.5 12 2.5 12S6 18.5 12 18.5c1.9 0 3.5-.6 4.9-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>
            </button>
        @endif
    </div>
    @error($name)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-[#6d7883] dark:text-[#8596a8]">{{ $hint }}</p>
    @enderror
</div>
