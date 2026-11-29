@props([
    'name',
    'value' => '',
    'options' => [],
    'placeholder' => 'Pilih...',
    'submit' => true,
    'align' => 'left',
    'size' => 'md',
    'fullWidth' => true,
    'panelMinWidth' => null,
    'mono' => false,
])

@php
    $normalized = [];
    foreach ($options as $key => $opt) {
        if (is_array($opt) && array_key_exists('value', $opt)) {
            $normalized[] = [
                'value' => (string) $opt['value'],
                'label' => (string) ($opt['label'] ?? $opt['value']),
                'badge' => isset($opt['badge']) && $opt['badge'] !== '' ? (string) $opt['badge'] : null,
                'count' => array_key_exists('count', $opt) && $opt['count'] !== null ? (string) $opt['count'] : null,
            ];
        } else {
            $normalized[] = [
                'value' => (string) $key,
                'label' => (string) $opt,
                'badge' => null,
                'count' => null,
            ];
        }
    }

    $currentValue = (string) ($value ?? '');
    $selected = collect($normalized)->first(fn ($item) => $item['value'] === $currentValue);

    $heightCls = $size === 'sm' ? 'h-8 px-2.5 text-xs' : 'h-9 px-3 text-sm';
    $fontCls = $mono ? 'font-mono font-medium' : 'font-medium';
    $panelWidthCls = $panelMinWidth ?: ($size === 'sm' ? 'min-w-[180px]' : 'min-w-[160px]');
@endphp

<div {{ $attributes->class([$fullWidth ? 'block w-full' : 'inline-block', 'text-left']) }}
    data-action-menu
    data-select-menu
    data-select-submit="{{ $submit ? 'true' : 'false' }}">
    <input type="hidden" name="{{ $name }}" value="{{ $currentValue }}" data-select-input>

    <button type="button"
        data-action-menu-trigger
        data-action-menu-align="{{ $align }}"
        aria-haspopup="listbox"
        aria-expanded="false"
        class="w-full {{ $heightCls }} {{ $fontCls }} rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414] hover:border-[#a1a1a1] dark:hover:border-[#404040] text-[#171717] dark:text-[#ededed] inline-flex items-center justify-between gap-2 transition">
        <span class="flex items-center gap-2 min-w-0">
            @if ($selected && $selected['badge'] !== null)
                <span data-select-badge class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $selected['badge'] }}</span>
            @endif
            <span data-select-label class="truncate {{ $selected ? '' : 'text-[#888888] dark:text-[#707070]' }}">
                {{ $selected ? $selected['label'] : $placeholder }}
            </span>
        </span>
        <span class="flex items-center gap-1.5 shrink-0">
            @if ($selected && $selected['count'] !== null)
                <span data-select-count class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $selected['count'] }}</span>
            @endif
            <svg class="w-3.5 h-3.5 text-[#888888] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
            </svg>
        </span>
    </button>

    <div data-action-menu-panel role="listbox"
        class="fixed z-50 hidden max-h-72 overflow-y-auto {{ $panelWidthCls }} max-w-[calc(100vw-16px)] sm:max-w-md py-1.5 rounded-lg bg-white dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] shadow-lg text-left opacity-0 scale-95 -translate-y-1 transition duration-150 ease-out">
        @foreach ($normalized as $opt)
            @php $isActive = $opt['value'] === $currentValue; @endphp
            <button type="button"
                role="option"
                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                data-select-option
                data-value="{{ $opt['value'] }}"
                data-label="{{ $opt['label'] }}"
                class="flex items-center justify-between gap-3 w-full px-3 py-2 text-xs text-left transition {{ $isActive ? 'bg-[#fafafa] dark:bg-[#1f1f1f] font-semibold text-[#171717] dark:text-white' : 'text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] hover:text-[#171717] dark:hover:text-white' }}">
                <span class="flex items-center gap-2 min-w-0">
                    @if ($opt['badge'] !== null)
                        <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $opt['badge'] }}</span>
                    @endif
                    <span class="truncate">{{ $opt['label'] }}</span>
                </span>
                @if ($opt['count'] !== null)
                    <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $opt['count'] }}</span>
                @elseif ($isActive)
                    <svg class="w-3.5 h-3.5 text-[#0070f3] shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @endif
            </button>
        @endforeach
    </div>
</div>
