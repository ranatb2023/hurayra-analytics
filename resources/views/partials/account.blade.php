{{--
    Who is signed in, and the way out. Kept apart from the navigation lists:
    signing out is an account action, not a data-management page.
--}}
@auth
    <div class="workspace-account flex items-center gap-2.5 rounded-ui-row px-3 py-2">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-ui-pill bg-(--ui-primary-tint) text-xs font-semibold text-ui-primary" aria-hidden="true">
            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium text-ui-body">{{ auth()->user()->name ?: 'Signed in' }}</span>
            <span class="block truncate text-xs text-ui-muted" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</span>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="workspace-account-signout flex h-8 w-8 items-center justify-center rounded-ui-control" aria-label="Sign out">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                </svg>
            </button>
        </form>
    </div>
@endauth
