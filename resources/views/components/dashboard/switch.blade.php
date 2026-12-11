@props(['model', 'change' => null])

<label {{ $attributes->class(['dashboard-switch']) }}>
    <input type="checkbox" role="switch" x-model="{{ $model }}"
           @if ($change) x-on:change="{{ $change }}" @endif class="sr-only">
    <span aria-hidden="true" class="dashboard-switch-track"></span>
    <span>{{ $slot }}</span>
</label>
