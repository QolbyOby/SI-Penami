@props([
    'variant' => 'neutral',
    'size' => 'sm',
    'icon' => null,
    'label' => null,
    'count' => null,
    'as' => 'span',
])

@php
    $variantMap = [
        'blue' => 'border-[#0070f3]/15 bg-[#d3e5ff]/25 dark:bg-[#0070f3]/15 text-[#0070f3]',
        'red' => 'border-[#ee0000]/15 bg-[#f7d4d6]/30 dark:bg-[#ee0000]/15 text-[#ee0000]',
        'green' => 'border-emerald-500/20 bg-emerald-500/10 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400',
        'amber' => 'border-amber-500/25 bg-amber-500/10 dark:bg-amber-500/15 text-amber-700 dark:text-amber-400',
        'dark' => 'border-[#171717]/20 dark:border-white/20 bg-[#171717]/10 dark:bg-white/15 text-[#171717] dark:text-white',
        'dashed' => 'border-dashed border-[#a1a1a1]/60 dark:border-[#404040] bg-transparent text-[#888888] dark:text-[#707070]',
        'neutral' => 'border-[#171717]/10 dark:border-white/10 bg-[#f0f0f0]/80 dark:bg-[#1e1e1e] text-[#4d4d4d] dark:text-[#a1a1a1]',
    ];

    $sizeMap = [
        'xs' => 'px-2 py-0.5 text-[11px] gap-1',
        'sm' => 'px-2.5 py-0.5 text-xs gap-1.5',
    ];

    $isButton = $as === 'button';
    $tag = $isButton ? 'button' : 'span';
    $baseClasses = 'inline-flex items-center justify-center rounded-full border font-mono font-semibold leading-snug whitespace-nowrap '
        .($sizeMap[$size] ?? $sizeMap['sm']).' '
        .($variantMap[$variant] ?? $variantMap['neutral'])
        .($isButton ? ' cursor-pointer transition hover:brightness-95 dark:hover:brightness-110 focus:outline-none' : '');
@endphp

<{{ $tag }}
    @if($isButton && ! $attributes->has('type')) type="button" @endif
    {{ $attributes->class([$baseClasses]) }}
>
    @if(isset($iconSlot))
        {{ $iconSlot }}
    @elseif($icon === 'check')
        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
    @elseif($icon === 'alert')
        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
        </svg>
    @elseif($icon === 'calendar')
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="4" width="18" height="17" rx="2" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4M16 2v4M3 10h18" />
        </svg>
    @elseif($icon === 'note')
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
        </svg>
    @elseif($icon === 'users')
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
        </svg>
    @elseif($icon === 'user')
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="8" r="3.5" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 20a6.5 6.5 0 0 1 13 0" />
        </svg>
    @elseif($icon === 'shield')
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6v6c0 4.5 3.2 7.8 7.5 9 4.3-1.2 7.5-4.5 7.5-9V6L12 3Z" />
        </svg>
    @elseif($icon === 'arrow-up')
        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-5 5m5-5 5 5" />
        </svg>
    @elseif($icon === 'arrow-down')
        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0 5-5m-5 5-5-5" />
        </svg>
    @elseif($icon === 'dot')
        <span class="w-1.5 h-1.5 rounded-full bg-current shrink-0"></span>
    @endif

    @if($label !== null)
        <span>{{ $label }}</span>
    @endif

    {{ $slot }}

    @if($count !== null)
        <span class="px-1.5 py-0.5 rounded-full bg-black/5 dark:bg-white/10 text-[10px] leading-none">{{ $count }}</span>
    @endif
</{{ $tag }}>
