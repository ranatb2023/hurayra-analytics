{{--
    A user's picture, or their initial on the pink tint when there is none.
    $user, and $class for the size (default h-8 w-8 text-xs).
--}}
@php($class = $class ?? 'h-8 w-8 text-xs')
@if ($url = $user->avatarUrl())
    <img src="{{ $url }}" alt="" class="{{ $class }} shrink-0 rounded-ui-pill object-cover ring-1 ring-slate-200">
@else
    <span class="{{ $class }} flex shrink-0 items-center justify-center rounded-ui-pill bg-(--ui-primary-tint) font-semibold text-ui-primary" aria-hidden="true">{{ $user->initial() }}</span>
@endif
