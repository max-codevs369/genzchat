@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'aside' => null])

@php $id = $attributes->get('id', $name); @endphp

<div>
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <label for="{{ $id }}" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</label>
        {{ $aside }}
    </div>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ $value ?? old($name) }}" @endif
            @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
            {{ $attributes->except('id')->class(['gz-field', 'pe-12' => $type === 'password', '!border-red-500 focus:!ring-red-500/15' => $errors->has($name)]) }}>
        @if ($type === 'password')
            <button type="button" data-reveal="{{ $id }}" aria-label="Tampilkan kata sandi" aria-pressed="false"
                class="absolute inset-y-0 end-0 grid w-12 place-items-center rounded-e-xl text-zinc-400 transition hover:text-zinc-700 focus:outline-none focus-visible:text-violet-600 dark:hover:text-zinc-200">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="size-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            </button>
        @endif
    </div>
    @error($name)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @enderror
</div>
