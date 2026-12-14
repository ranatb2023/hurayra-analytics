<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hurayra Pet Foods Analytics')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-100 text-ui-body antialiased">
<div class="app-shell min-h-screen" @hasSection('app_data') x-data="@yield('app_data')" x-cloak @endif>
    <a href="#main-content" class="sr-only z-60 rounded-ui-control bg-white px-4 py-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Skip to content</a>

    <aside class="workspace-sidebar no-print fixed inset-y-0 left-0 z-40 hidden w-56 flex-col lg:flex">
        @include('partials.workspace-brand', ['brandClass' => 'workspace-brand-sidebar'])
        {{-- The links scroll (scrollbar hidden) when the window is short; the
             account row stays pinned to the foot of the sidebar. --}}
        <div class="workspace-sidebar-scroll flex min-h-0 flex-1 flex-col overflow-y-auto px-3 pt-4 pb-4">
            <nav aria-label="Analytics" class="space-y-1">
                <p class="mb-2 px-3 text-xs font-medium text-ui-muted">Analytics</p>
                @include('dashboard.partials.rail')
            </nav>
            <div class="mt-auto pt-6">
                <nav aria-label="Data management" class="space-y-1 border-t border-slate-200 pt-4">
                    <p class="mb-2 px-3 text-xs font-medium text-ui-muted">Data management</p>
                    @include('partials.data-nav')
                </nav>
            </div>
        </div>
        @auth
            <div class="shrink-0 border-t border-slate-200 px-3 py-3">
                @include('partials.account')
            </div>
        @endauth
    </aside>

    <div class="workspace-mobile no-print sticky top-0 z-40 flex h-14 items-center justify-between gap-4 px-4 sm:px-6 lg:hidden">
        @include('partials.workspace-brand')
        <details class="group" x-data
                 @click="if ($event.target.closest('nav button, nav a')) { $el.open = false; $refs.menuToggle.focus({ preventScroll: true }) }"
                 @click.outside="$el.open = false"
                 @keydown.escape="if ($el.open) { $el.open = false; $refs.menuToggle.focus() }">
            <summary x-ref="menuToggle" class="ui-button-secondary cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                Menu
                <svg class="h-4 w-4 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="workspace-mobile-menu absolute inset-x-0 top-full max-h-[calc(100dvh-3.5rem)] overflow-y-auto border-t border-slate-200 bg-white px-4 py-3 shadow-xl sm:px-6">
                <nav aria-label="Analytics" class="grid grid-cols-2 gap-1 sm:grid-cols-4">
                    @include('dashboard.partials.rail')
                </nav>
                <nav aria-label="Data management" class="mt-3 grid grid-cols-2 gap-1 border-t border-slate-200 pt-3 sm:grid-cols-4">
                    @include('partials.data-nav')
                </nav>
                <div class="mt-3 border-t border-slate-200 pt-3">
                    @include('partials.account')
                </div>
            </div>
        </details>
    </div>

    <div class="workspace-sheet">
        <header class="no-print">
            <div class="page-frame flex flex-wrap items-center justify-between gap-3 pt-5 pb-4 sm:pt-7 sm:pb-5">
                @hasSection('topbar')
                    @yield('topbar')
                @else
                    <div>
                        <h1 class="ui-page-title">@yield('heading', 'Hurayra Pet Foods Analytics')</h1>
                        @hasSection('description')
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-500">@yield('description')</p>
                        @endif
                    </div>
                @endif
                @include('partials.freshness')
            </div>
        </header>

        @hasSection('toolbar')
            <div class="workspace-toolbar no-print lg:sticky lg:top-0 lg:z-30">
                <div class="page-frame py-2.5">
                    @yield('toolbar')
                </div>
            </div>
        @endif

        <main id="main-content" tabindex="-1" class="page-frame workspace-content min-w-0 pt-5 pb-9 sm:pt-6 sm:pb-12">

            @if (session('status'))
                <div role="status" class="mb-5 flex items-center gap-2 rounded-ui-row border border-emerald-200 bg-emerald-50/80 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
