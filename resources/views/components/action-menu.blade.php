<div class="inline-block text-left" data-action-menu>
    <button type="button" data-action-menu-trigger aria-haspopup="menu" aria-expanded="false" title="Menu Aksi"
        class="inline-flex items-center justify-center w-8 h-8 rounded-md text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#1c1c1c] border border-transparent hover:border-[#ebebeb] dark:hover:border-[#262626] transition">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
            <circle cx="10" cy="4" r="1.5" />
            <circle cx="10" cy="10" r="1.5" />
            <circle cx="10" cy="16" r="1.5" />
        </svg>
    </button>

    <div data-action-menu-panel role="menu"
        class="fixed z-50 hidden min-w-[180px] py-1.5 rounded-lg bg-white dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] shadow-lg text-left opacity-0 scale-95 -translate-y-1 transition duration-150 ease-out origin-top-right">
        {{ $slot }}
    </div>
</div>
