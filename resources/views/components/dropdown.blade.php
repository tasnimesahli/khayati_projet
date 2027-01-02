@props(['name', 'label' => null, 'options' => [], 'selected' => '', 'filter' => null, 'id' => null])
@php
    $selectedLabel = collect($options)->firstWhere('value', (string) $selected)['label'] ?? ($options[0]['label'] ?? '');
@endphp
<div class="relative" data-dropdown>
    @if ($label)<span class="label" id="{{ $id ?? $name }}-label">{{ $label }}</span>@endif
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}" @if ($filter) data-filter="{{ $filter }}" @endif>
    <button type="button" data-dropdown-button aria-haspopup="listbox" aria-expanded="false"
            @if ($label) aria-labelledby="{{ $id ?? $name }}-label" @endif
            class="field !rounded-full !py-3 !ps-[22px] flex items-center justify-between gap-2 text-start text-[0.95rem] font-medium">
        <span data-dropdown-label class="truncate">{{ $selectedLabel }}</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" class="shrink-0 opacity-60"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div data-dropdown-menu class="dropdown-menu hidden" role="listbox">
        @foreach ($options as $option)
            <button type="button" data-dropdown-item data-value="{{ $option['value'] }}" data-label="{{ $option['label'] }}"
                    role="option" aria-selected="{{ (string) $selected === (string) $option['value'] ? 'true' : 'false' }}" class="dropdown-item">
                <span>{{ $option['label'] }}</span>
                <svg data-check width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"
                     @class(['text-saffron', 'hidden' => (string) $selected !== (string) $option['value']])><path d="M20 6 9 17l-5-5"/></svg>
            </button>
        @endforeach
    </div>
</div>
