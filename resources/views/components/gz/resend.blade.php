@props(['action', 'wait' => 0])

<form method="POST" action="{{ $action }}" class="mt-6 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
    @csrf
    Belum dapat emailnya?
    <button type="submit" data-resend="{{ $wait }}" class="gz-link disabled:cursor-default disabled:text-[#8a96a3] disabled:no-underline">Kirim ulang</button>
</form>
