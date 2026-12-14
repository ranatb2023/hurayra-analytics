@php
    $rule ??= null;
    $input = 'ui-field';
@endphp
<form action="{{ $rule ? route('channels.update', $rule) : route('channels.store') }}" method="POST"
      aria-label="{{ $rule ? 'Edit rule for '.$rule->channel : 'Add channel rule' }}"
      class="grid min-w-0 grid-cols-2 items-end gap-3 px-5 py-4 sm:px-6 xl:grid-cols-[minmax(4.5rem,0.6fr)_minmax(7rem,1fr)_minmax(12rem,2fr)_minmax(8rem,1.1fr)_auto]">
    @csrf
    @if ($rule)
        @method('PUT')
    @endif
    <label class="ui-field-label">
        Priority
        <input name="priority" type="number" value="{{ $priority }}" class="{{ $input }}">
    </label>
    <label class="ui-field-label">
        Channel
        <input name="channel" value="{{ $rule?->channel }}" placeholder="e.g. TikTok" class="{{ $input }}">
    </label>
    <label class="ui-field-label col-span-2 sm:col-span-1">
        Sources
        <input name="sources" value="{{ $rule?->sources }}" placeholder="tiktok.com, tiktok" title="{{ $rule?->sources }}" class="{{ $input }}">
    </label>
    <label class="ui-field-label col-span-2 sm:col-span-1">
        Mediums
        <input name="mediums" value="{{ $rule?->mediums }}" placeholder="Any" class="{{ $input }}">
    </label>
    <div class="col-span-2 flex flex-wrap items-center justify-end gap-2 xl:col-span-1">
        @if ($rule)
            <button type="submit" class="ui-button-secondary min-h-10">Save</button>
            <button type="submit" form="delete-{{ $rule->id }}" class="ui-button-danger min-h-10">Delete</button>
        @else
            <button type="submit" class="ui-button-primary min-h-10">Add rule</button>
        @endif
    </div>
</form>
@if ($rule)
    <form id="delete-{{ $rule->id }}" method="POST" action="{{ route('channels.destroy', $rule) }}" class="hidden"
          onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete the rule for '.$rule->channel.'?') }})">
        @csrf
        @method('DELETE')
    </form>
@endif
