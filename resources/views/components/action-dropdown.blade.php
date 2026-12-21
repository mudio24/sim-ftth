@props([
    'width' => 'w-44',
    'buttonClass' => 'inline-flex min-h-8 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50',
])

<div
    x-data="simftthActionMenu()"
    @keydown.escape.window="close()"
    @resize.window="close()"
    @click.outside="close()"
    class="relative inline-block text-left"
>
    <button
        type="button"
        x-ref="trigger"
        @click="toggle()"
        :aria-expanded="open.toString()"
        class="{{ $buttonClass }}"
    >
        Aksi <span aria-hidden="true">&#9662;</span>
    </button>

    <div
        x-cloak
        x-ref="menu"
        x-show="open"
        x-transition.opacity.duration.100ms
        @click="close()"
        :style="`position: fixed; top: ${top}px; left: ${left}px;`"
        class="z-[70] {{ $width }} rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl dark:border-[#24344d] dark:bg-[#0f1729]"
    >
        {{ $slot }}
    </div>
</div>
