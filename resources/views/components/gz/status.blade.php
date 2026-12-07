@if (session('status'))
    <p {{ $attributes->class('mt-6 rounded-xl bg-[#3390ec]/10 px-4 py-3 text-center text-sm font-medium text-[#1f6fc5] dark:text-[#7cc0ff]') }} role="status">{{ session('status') }}</p>
@endif
