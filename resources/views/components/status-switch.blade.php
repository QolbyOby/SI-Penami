@props([
    'action',
    'active' => false,
    'activeLabel' => 'Aktif',
    'inactiveLabel' => 'Nonaktif',
    'title' => null,
    'canToggle' => true,
])

@if($canToggle)
    <form action="{{ $action }}" method="POST" class="inline-flex items-center justify-center gap-2">
        @csrf
        <button type="submit" role="switch" aria-checked="{{ $active ? 'true' : 'false' }}"
            title="{{ $title ?? ($active ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan') }}"
            class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full border transition {{ $active ? 'bg-[#0070f3] border-[#0070f3]' : 'bg-[#ebebeb] dark:bg-[#262626] border-[#d4d4d4] dark:border-[#404040]' }}">
            <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition {{ $active ? 'translate-x-4.5' : 'translate-x-0.5' }}"></span>
        </button>
        <span class="text-xs font-mono {{ $active ? 'text-[#0070f3]' : 'text-[#888888] dark:text-[#707070]' }}">
            {{ $active ? $activeLabel : $inactiveLabel }}
        </span>
    </form>
@else
    <x-badge :variant="$active ? 'blue' : 'neutral'" icon="dot" :label="$active ? $activeLabel : $inactiveLabel" />
@endif
