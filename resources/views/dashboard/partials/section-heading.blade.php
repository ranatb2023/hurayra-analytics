@php
    $id ??= null;
@endphp
{{-- Section heading. `$id` registers it with the sticky nav's scroll tracker. --}}
<div @if ($id) data-section="{{ $id }}" id="{{ $id }}" @endif class="page-anchor mb-3 mt-8 first:mt-0">
    <h2>{{ $title }}</h2>
</div>
