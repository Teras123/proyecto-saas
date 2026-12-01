<div data-impersonation-banner class="fixed bottom-0 left-0 right-0 z-10 bg-zinc-50 dark:bg-zinc-900
        text-zinc-500 dark:text-white/80 p-3 px-4 sm:px-8 gap-x-4 gap-y-2 flex flex-wrap items-center justify-between
        border-t border-zinc-200 dark:border-zinc-700
    ">
    <span class="w-full sm:w-auto sm:flex-1">Impersonating tenant {{ tenant('id') }} ({{ auth()->user()->email }})</span>
    <div class="flex items-center gap-4">
        <form method="POST" action="{{ route('tenant.impersonation.stop') }}">
            @csrf
            <flux:button type="submit" variant="primary">Stop impersonating</flux:button>
        </form>
        <form method="POST" action="{{ route('tenant.impersonation.dismiss') }}">
            @csrf
            <flux:button square type="submit" variant="outline"><flux:icon.x-mark class="size-5" /></flux:button>
        </form>
    </div>
</div>

<style>
/* Add space roughly equal to the height of the banner to the body
so that the banner doesn't hide the content at the bottom of the page. */
body:has([data-impersonation-banner]) {
    padding-bottom: 4rem;
}

/* On small screens, the banner wraps to multiple lines. */
@media (width < 40rem) {
    body:has([data-impersonation-banner]) {
        padding-bottom: 8rem;
    }
}

/* Make the sidebar shorter so that it doesn't overlap with the impersonation banner. */
body:has([data-impersonation-banner]) [data-flux-sidebar]:not([data-flux-sidebar-on-mobile]) {
    max-height: calc(100dvh - 4rem) !important;
}
</style>
