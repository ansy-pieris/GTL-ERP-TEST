{{-- "System Online" box at the bottom of the sidebar: same light green background as the menu buttons; text hides when the sidebar is collapsed --}}
<div class="mx-3 mb-4 rounded-xl bg-leaf/10 px-4 py-3 ring-1 ring-leaf/20">
    <div class="flex items-center gap-3">
        {{-- Green dot with a soft pulsing ring behind it --}}
        <span class="relative flex h-2.5 w-2.5 shrink-0">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-leaf opacity-85"></span>
            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-leaf"></span>
        </span>
        {{-- Status label (green) and version (grey); version falls back to 1.0.0 until app.version is set --}}
        <div class="leading-tight" x-show="$store.sidebar.isOpen">
            <p class="text-sm font-medium text-brand dark:text-brand-light">System Online</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">v{{ config('app.version', '1.0.0') }}</p>
        </div>
    </div>
</div>