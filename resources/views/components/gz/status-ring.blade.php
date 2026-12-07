<span class="gz-ring-avatar">
    <template x-if="{{ $user }}.avatar"><img :src="{{ $user }}.avatar" alt="" width="52" height="52"></template>
    <span x-show="!{{ $user }}.avatar" x-text="{{ $user }}.initials" class="gz-ring-initials"></span>
</span>
