{{--
    "How is this calculated?" for one figure. A focusable button, so it opens
    on hover, keyboard focus and tap alike (a title attribute does none of
    the last two); Escape closes it. The parent must be position: relative.
    Params: $label (the figure's name), $help (the explanation).
--}}
<span class="shrink-0" x-data="{ tip: false }"
      role="button" tabindex="0" aria-label="How {{ $label }} is calculated"
      :aria-expanded="tip.toString()"
      @mouseenter="tip = true" @mouseleave="tip = false"
      @focus="tip = true" @blur="tip = false"
      @click.stop.prevent="tip = !tip" @keydown.escape="tip = false"
      @keydown.enter.prevent="tip = !tip" @keydown.space.prevent="tip = !tip">
    <svg class="relative h-3.5 w-3.5 text-ui-muted transition hover:text-ui-heading" fill="none" aria-hidden="true"
         viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
    </svg>
    <span x-show="tip" x-cloak role="tooltip"
          class="absolute inset-x-3 top-full z-30 mt-1 max-w-64 rounded-ui-control bg-slate-800 px-3 py-2 text-xs font-normal normal-case leading-relaxed tracking-normal text-white shadow-xl">
        {{ $help }}
    </span>
</span>
