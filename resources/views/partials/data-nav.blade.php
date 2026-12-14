<a href="{{ route('uploads.index') }}"
   @if (request()->routeIs('uploads.*')) aria-current="page" @endif
   class="workspace-nav-item flex min-h-10 items-center gap-2.5 rounded-ui-row px-3 py-2 text-sm font-semibold">
    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
    </svg>
    Upload CSV
</a>
<a href="{{ route('channels.index') }}"
   @if (request()->routeIs('channels.*')) aria-current="page" @endif
   class="workspace-nav-item flex min-h-10 items-center gap-2.5 rounded-ui-row px-3 py-2 text-sm font-semibold">
    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
    </svg>
    Channel rules
</a>
<a href="{{ route('integrations.index') }}"
   @if (request()->routeIs('integrations.*')) aria-current="page" @endif
   class="workspace-nav-item flex min-h-10 items-center gap-2.5 rounded-ui-row px-3 py-2 text-sm font-semibold">
    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
    </svg>
    Integrations
</a>
<a href="{{ route('data-health.index') }}"
   @if (request()->routeIs('data-health.*')) aria-current="page" @endif
   class="workspace-nav-item flex min-h-10 items-center gap-2.5 rounded-ui-row px-3 py-2 text-sm font-semibold">
    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
    </svg>
    Data Health
</a>
