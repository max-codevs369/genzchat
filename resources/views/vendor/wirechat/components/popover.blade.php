
@props([
    'position'=>'bottom',
    'popoverOffset'=>'20'

    ]
)
<div x-data="{ popoverOpen: false }"
class="relative overflow-visible">

<button {{$trigger->attributes->class(["flex items-center cursor-pointer hover:scale-105 transition-transform justify-center disabled:cursor-progress"] )}} type="button" x-ref="popoverButton" @click="popoverOpen=!popoverOpen">
     {{$trigger}}
</button>

<div x-ref="popover"
    x-show="popoverOpen"

    @click.away="popoverOpen=false;"
    @keydown.escape.window="popoverOpen=false"
    class="absolute bottom-full end-0 z-50 mb-3 min-w-[13rem] max-w-fit" 
    x-cloak
    @click="popoverOpen=false" >
    <div 
    
    
    x-show="popoverOpen" class="w-full p-2 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]  border border-[var(--wc-light-secondary)]  dark:border-[var(--wc-dark-primary)] rounded-lg shadow-sm ">
        <div class="grid gap-4">
            {{$slot}}
        </div>
    </div>
</div>
</div>