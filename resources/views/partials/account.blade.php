{{--
    Who is signed in (a link to their profile), and the way out. Kept apart
    from the navigation lists: signing out is an account action, not a
    data-management page.
--}}
@auth
    <div class="workspace-account flex items-center gap-1 rounded-ui-row">
        <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif
           class="workspace-account-link flex min-w-0 flex-1 items-center gap-2.5 rounded-ui-row px-3 py-2" title="Your profile">
            @include('partials.avatar', ['user' => auth()->user()])
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-ui-body">{{ auth()->user()->name ?: 'Signed in' }}</span>
                <span class="block truncate text-xs text-ui-muted" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</span>
            </span>
        </a>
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
