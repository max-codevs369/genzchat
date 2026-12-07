@props(['autofocus' => true])

<div>
    <label for="code" class="sr-only">Kode 6 angka</label>
    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" required
        data-code-input @if ($autofocus) autofocus @endif
        placeholder="••••••"
        @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
        @class(['gz-code', '!border-red-500' => $errors->has('code')])>
    @error('code')
        <p id="code-error" class="mt-2 text-center text-sm font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
    @enderror
</div>
