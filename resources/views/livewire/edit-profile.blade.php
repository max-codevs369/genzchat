<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $avatar;
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:60',
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 60 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $user->name = trim($this->name);
        $user->email = $this->email;

        if ($this->avatar) {
            $old = $user->avatar;
            $user->avatar = $this->avatar->store('avatars', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            $this->avatar = null;
        }

        $user->save();

        session()->flash('success', 'Profil tersimpan.');
        $this->js('setTimeout(() => window.location.reload(), 600)');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Isi kata sandi kamu saat ini.',
            'password.required' => 'Isi kata sandi baru.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal :min karakter.',
        ]);

        $user = Auth::user();

        if (!Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Kata sandi saat ini salah.');
            return;
        }

        $user->password = Hash::make($this->password);
        $user->save();

        $this->reset('current_password', 'password', 'password_confirmation');

        session()->flash('password_success', 'Kata sandi berhasil diganti.');
    }

    public function render()
    {
        return view('livewire.edit-profile');
    }
};
?>

@php
    $me = Auth::user();
    $initials = $me->initials();
    $field = 'w-full rounded-xl border border-[#e4e9ee] bg-[#f7f9fb] px-3.5 py-2.5 text-sm text-[#17212b] placeholder-[#8596a8] transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[var(--wc-brand-primary)] dark:border-[#2b3a4a] dark:bg-[#202b36] dark:text-white';
    $primary = 'inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#2475c9] py-2.5 text-sm font-semibold text-white transition hover:bg-[#1f68b4] active:scale-[.99] disabled:opacity-60';
@endphp

<div class="p-4 text-[#17212b] dark:text-white" x-data="{ tab: 'profil' }">

    <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-[#c9d1d9] sm:hidden dark:bg-[#2b3a4a]" aria-hidden="true"></div>

    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-bold">Pengaturan</h2>
        <button type="button" @click="showProfile = false" class="gz-icon-btn -me-2" aria-label="Tutup">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
        </button>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-1 rounded-xl bg-[#f1f4f7] p-1 dark:bg-[#202b36]" role="tablist">
        <button type="button" role="tab" @click="tab = 'profil'" :aria-selected="tab === 'profil'" :class="tab === 'profil' ? 'bg-white shadow-sm dark:bg-[#2b3a4a]' : 'text-[#6d7883] dark:text-[#8596a8]'" class="rounded-lg py-1.5 text-sm font-medium transition">Profil</button>
        <button type="button" role="tab" @click="tab = 'password'" :aria-selected="tab === 'password'" :class="tab === 'password' ? 'bg-white shadow-sm dark:bg-[#2b3a4a]' : 'text-[#6d7883] dark:text-[#8596a8]'" class="rounded-lg py-1.5 text-sm font-medium transition">Kata sandi</button>
    </div>

    <form x-show="tab === 'profil'" wire:submit="save" class="space-y-3">
        @if (session('success'))
            <p class="rounded-xl bg-emerald-500/10 px-3 py-2 text-sm text-emerald-700 dark:text-emerald-400" role="status">{{ session('success') }}</p>
        @endif

        <div class="flex items-center gap-3">
            <label class="group relative cursor-pointer rounded-full focus-within:ring-2 focus-within:ring-[var(--wc-brand-primary)]">
                @if ($avatar && method_exists($avatar, 'temporaryUrl'))
                    <img src="{{ $avatar->temporaryUrl() }}" alt="" class="size-16 rounded-full object-cover">
                @elseif ($me->getAvatarUrl())
                    <img src="{{ $me->getAvatarUrl() }}" alt="" class="size-16 rounded-full object-cover">
                @else
                    <span class="gz-initials size-16 text-lg">{{ $initials }}</span>
                @endif
                <span class="absolute -bottom-0.5 -right-0.5 grid size-6 place-items-center rounded-full bg-[var(--wc-brand-primary)] text-white ring-2 ring-white dark:ring-[#17212b]" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-3.5"><path d="M2.695 14.763l-1.262 3.154a.5.5 0 0 0 .65.65l3.155-1.262a4 4 0 0 0 1.343-.885L17.5 5.5a2.121 2.121 0 0 0-3-3L3.58 13.42a4 4 0 0 0-.885 1.343Z"/></svg>
                </span>
                <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only">
                <span class="sr-only">Ganti foto profil</span>
            </label>
            <div class="min-w-0 text-sm">
                <p class="truncate font-semibold">{{ $me->name }}</p>
                <p class="text-xs text-[#6d7883] dark:text-[#8596a8]" wire:loading.remove wire:target="avatar">Ketuk foto untuk mengganti</p>
                <p class="text-xs text-[#1f6fc5] dark:text-[#6ab3f3]" wire:loading wire:target="avatar">Mengunggah…</p>
            </div>
        </div>
        @error('avatar') <p class="text-xs text-red-500">{{ $message }}</p> @enderror

        <div>
            <label for="profile-name" class="mb-1 block text-xs font-medium text-[#5f6b76] dark:text-[#8596a8]">Nama</label>
            <input id="profile-name" type="text" wire:model="name" autocomplete="name" maxlength="60" class="{{ $field }}">
            @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="profile-email" class="mb-1 block text-xs font-medium text-[#5f6b76] dark:text-[#8596a8]">Email</label>
            <input id="profile-email" type="email" wire:model="email" autocomplete="email" class="{{ $field }}">
            @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="{{ $primary }}" wire:loading.attr="disabled" wire:target="save,avatar">
            <span wire:loading.remove wire:target="save">Simpan</span>
            <span wire:loading wire:target="save">Menyimpan…</span>
        </button>
    </form>

    <form x-show="tab === 'password'" x-cloak wire:submit="updatePassword" class="space-y-3">
        @if (session('password_success'))
            <p class="rounded-xl bg-emerald-500/10 px-3 py-2 text-sm text-emerald-700 dark:text-emerald-400" role="status">{{ session('password_success') }}</p>
        @endif

        <div>
            <label for="current-password" class="mb-1 block text-xs font-medium text-[#5f6b76] dark:text-[#8596a8]">Kata sandi saat ini</label>
            <input id="current-password" type="password" wire:model="current_password" autocomplete="current-password" class="{{ $field }}">
            @error('current_password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="new-password" class="mb-1 block text-xs font-medium text-[#5f6b76] dark:text-[#8596a8]">Kata sandi baru</label>
            <input id="new-password" type="password" wire:model="password" autocomplete="new-password" class="{{ $field }}">
            @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="new-password-confirm" class="mb-1 block text-xs font-medium text-[#5f6b76] dark:text-[#8596a8]">Ulangi kata sandi baru</label>
            <input id="new-password-confirm" type="password" wire:model="password_confirmation" autocomplete="new-password" class="{{ $field }}">
        </div>

        <button type="submit" class="{{ $primary }}" wire:loading.attr="disabled" wire:target="updatePassword">Ganti kata sandi</button>
    </form>

    <div class="mt-4 space-y-1 border-t border-[#e4e9ee] pt-3 dark:border-[#202b36]">
        <button type="button" x-data x-show="$store.gzInstall.available" x-cloak @click="$store.gzInstall.prompt()" class="flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-sm font-medium transition hover:bg-[#f1f4f7] dark:hover:bg-[#202b36]">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="size-5 text-[#6d7883]"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
            Pasang aplikasi
        </button>
        <form method="POST" action="{{ route('logout') }}" data-gz-logout>
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-500/10 dark:text-red-400">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                Keluar
            </button>
        </form>
    </div>
</div>
