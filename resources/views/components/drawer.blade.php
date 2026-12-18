@props([
    'id',
    'title' => '',
    'subtitle' => null,
    'titleId' => null,
    'subtitleId' => null,
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}" data-drawer data-open="false" class="fixed inset-0 z-50 overflow-hidden" aria-hidden="true">
    <div data-drawer-backdrop onclick="closeDrawer('{{ $id }}')" class="fixed inset-0 bg-black/80"></div>
    <div data-drawer-panel
        class="fixed inset-y-0 right-0 w-full {{ $maxWidth }} h-[100dvh] p-2 sm:p-4 pointer-events-none flex">
        <div
            class="pointer-events-auto w-full h-full rounded-xl bg-white dark:bg-[#0a0a0a] border border-[#ebebeb] dark:border-[#262626] shadow-2xl overflow-hidden flex flex-col">
            <div class="shrink-0 flex items-center justify-between gap-2 px-4 sm:px-6 py-3.5 sm:py-4 border-b border-[#ebebeb] dark:border-[#262626]">
                <div class="min-w-0">
                    <h3 @if($titleId) id="{{ $titleId }}" @endif class="text-base font-semibold text-[#171717] dark:text-[#ededed] truncate">
                        {{ $title }}
                    </h3>
                    @if(isset($headerSubtitle))
                        {{ $headerSubtitle }}
                    @elseif($subtitle !== null || $subtitleId !== null)
                        <p @if($subtitleId) id="{{ $subtitleId }}" @endif class="text-xs text-[#888888] dark:text-[#707070] mt-0.5 truncate">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>
                <button type="button" onclick="closeDrawer('{{ $id }}')"
                    class="w-9 h-9 -mr-1 inline-flex items-center justify-center rounded-md text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition shrink-0"
                    aria-label="Tutup">✕</button>
            </div>

            {{ $slot }}
        </div>
    </div>
</div>
