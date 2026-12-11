{{--
    Dropdown bound to a property on the parent dashboard scope.

    Params:
      $id       unique key tracking which dropdown is open (e.g. 'month')
      $model    parent property to read/write (e.g. 'month', 'trendMetric')
      $options  JS expression returning [{value,label}, …] (e.g. 'monthOptions()')
      $label    optional field label above the control
      $onChange optional JS to run after selecting (watchers usually handle it)
      $width    tailwind width class (default 'w-40')
      $compact  true for the top bar: smaller type, no label, tighter padding
--}}
@php
    $onChange ??= '';
    $width ??= 'w-40';
    $label ??= null;
    $compact ??= false;
    $align ??= 'right';
    $fieldName = $label ?? ([
        'month' => 'Reporting month',
        'year' => 'Reporting year',
        'week' => 'Reporting week',
        'trendMetric' => 'Trend metric',
        'trendBreakdown' => 'Trend breakdown',
    ][$id] ?? $id);

    $button = $compact
        ? 'min-h-9 gap-1.5 rounded-ui-control px-2.5 py-1.5 text-xs'
        : 'mt-1 gap-2 rounded-ui-control px-3 py-2 text-sm';
@endphp
<div class="relative" x-data="dashboardDropdown('{{ $id }}')"
     @click.outside="closeDropdown()" @keydown="navigateDropdown($event)"
     @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) closeDropdown()"
     @resize.window="positionOptions()"
     x-effect="if (openDropdown === '{{ $id }}') $nextTick(() => positionOptions())">
    @if ($label)
        <span class="block text-xs font-medium text-ui-muted">{{ $label }}</span>
    @endif

    <button type="button" x-ref="trigger"
            @click="openDropdown = (openDropdown === '{{ $id }}' ? null : '{{ $id }}')"
            class="ui-button-secondary workspace-dropdown {{ $width }} {{ $button }}"
            :aria-expanded="openDropdown === '{{ $id }}'" aria-controls="dashboard-options-{{ $id }}"
            :aria-label="@js($fieldName . ': ') + labelFor({{ $options }}, {{ $model }})">
        <span class="truncate" x-text="labelFor({{ $options }}, {{ $model }})"></span>
        <svg class="h-3.5 w-3.5 shrink-0 text-ui-muted transition duration-150"
             :class="openDropdown === '{{ $id }}' ? 'rotate-180 text-ui-secondary' : ''"
             fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div id="dashboard-options-{{ $id }}" x-ref="options" :hidden="openDropdown !== '{{ $id }}'" x-cloak
         role="group" aria-label="{{ $fieldName }}"
         class="dashboard-options absolute {{ $align === 'left' ? 'left-0' : 'right-0' }} z-50 mt-1.5 max-h-72 w-max min-w-full max-w-[min(20rem,calc(100vw-2rem))] overflow-auto rounded-ui-row border border-slate-200 bg-white p-1 shadow-xl shadow-slate-900/10">
        <template x-for="opt in {{ $options }}" :key="opt.value">
            <button type="button"
                    @click="{{ $model }} = opt.value; closeDropdown(true); {{ $onChange }}"
                    class="workspace-option flex w-full items-center justify-between gap-3 whitespace-nowrap rounded-ui-control px-2.5 py-1.5 text-left transition"
                    :aria-pressed="{{ $model }} == opt.value">
                <span class="truncate" x-text="opt.label"></span>
                <svg x-show="{{ $model }} == opt.value" class="h-3.5 w-3.5 shrink-0"
                     fill="none" viewBox="0 0 24 24" stroke-width="2.6" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </button>
        </template>
    </div>
</div>
