<div class="workspace-tabbar no-print">
    <div @class(['workspace-tabs', 'workspace-tabs-with-counts' => isset($countLoading)])
         style="--tab-count: {{ count($tabs) }}"
         :style="{ '--tab-index': @js(array_keys($tabs)).indexOf(activeTab) }"
         role="tablist" aria-label="{{ $tablistLabel }}" @keydown="navigateTabs($event)">
        @foreach ($tabs as $tab => $definition)
            @php
                [$tabLabel] = $definition;
                $count = $definition[1] ?? null;
            @endphp
            <button type="button" id="{{ $tabPrefix }}-tab-{{ $tab }}" role="tab" aria-controls="{{ $tab }}"
                    :aria-selected="activeTab === '{{ $tab }}'" :tabindex="activeTab === '{{ $tab }}' ? 0 : -1"
                    @click="activeTab = '{{ $tab }}'">
                <span class="workspace-tab-label">{{ $tabLabel }}</span>
                @if ($count)
                    <span class="workspace-tab-count" x-show="!({{ $countLoading ?? 'false' }}) && {{ $count }} > 0"
                          x-text="listCount({{ $count }})"></span>
                @endif
            </button>
        @endforeach
    </div>
</div>
