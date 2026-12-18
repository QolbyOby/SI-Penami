@props([
    'id',
    'title' => '',
    'subtitle' => null,
    'titleId' => null,
    'subtitleId' => null,
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}" data-modal data-open="false" role="dialog" aria-modal="true" aria-hidden="true"
    class="fixed inset-0 z-50 flex items-center justify-center p-2.5 sm:p-4 overflow-y-auto">
    <div data-modal-backdrop onclick="closeModal('{{ $id }}')" class="fixed inset-0 bg-black/80"></div>
    <div data-modal-panel
        class="relative z-10 w-full {{ $maxWidth }} max-h-[90dvh] overflow-y-auto bg-white dark:bg-[#0a0a0a] rounded-lg p-4 sm:p-6 shadow-xl border border-[#ebebeb] dark:border-[#262626] space-y-4">
        <div class="flex items-start justify-between gap-3 pb-1 ">
            <div class="min-w-0">
                <h3 @if($titleId) id="{{ $titleId }}" @endif
                    class="text-base font-semibold text-[#171717] dark:text-[#ededed] truncate">
                    {{ $title }}
                </h3>
                @if($subtitle !== null || $subtitleId !== null)
                    <p @if($subtitleId) id="{{ $subtitleId }}" @endif
                        class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-0.5 truncate">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>
            <button type="button" onclick="closeModal('{{ $id }}')"
                class="w-9 h-9 -mr-1.5 -mt-1.5 inline-flex items-center justify-center rounded-md text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition shrink-0"
                aria-label="Tutup">✕</button>
        </div>

        {{ $slot }}
    </div>
</div>
