@php
    $note = null;
    if ($sub && str_ends_with($sub, '_unique')) {
        $delivered = str_starts_with($sub, 'flow_') ? 'flow_delivered' : 'delivered';
        $note = "klaviyo.tiles['{$sub}'] != null ? klaviyoValue('{$sub}') + ' of ' + klaviyoValue('{$delivered}') + ' delivered' : ''";
    } elseif ($sub) {
        $note = "klaviyo.tiles['{$sub}'] != null ? klaviyoValue('{$sub}') + ' revenue' : ''";
    }
@endphp

@include('dashboard.partials.card', [
    'm' => ['label' => $label, 'icon' => $icons[$icon], 'help' => $tip, 'note' => $note],
    'valueExpression' => "klaviyoValue('{$k}')",
])
