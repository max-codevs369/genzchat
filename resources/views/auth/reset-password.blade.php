<x-guest-layout title="Kata sandi baru">
    <h1 class="text-center text-2xl font-semibold">Buat kata sandi baru</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">Setelah ini kamu bisa langsung masuk lagi.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5" data-busy="Menyimpan…">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-gz.field name="email" type="email" label="Email" :value="old('email', $request->email)" required autocomplete="username" />
        <x-gz.field name="password" type="password" label="Kata sandi baru" required autofocus autocomplete="new-password" placeholder="Minimal 8 karakter" />
        <x-gz.field name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" />

        <button type="submit" class="gz-btn">Simpan kata sandi</button>
    </form>
</x-guest-layout>
