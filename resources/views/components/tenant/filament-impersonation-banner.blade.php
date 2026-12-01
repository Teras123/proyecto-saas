<style>
    .impersonation-banner {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
    }
</style>

<div class="impersonation-banner">
    <div class="fi-topbar">
        <span class="fi-topbar-item-label">Impersonating tenant {{ tenant('id') }} ({{ auth()->user()->email }})</span>
        <div class="fi-topbar-end">
            <form method="POST" action="{{ route('tenant.impersonation.stop') }}">
                @csrf
                <x-filament::button
                    :icon="\Filament\Support\Icons\Heroicon::UserMinus"
                    labeledFrom="sm"
                    tag="button"
                    type="submit"
                >
                    Stop impersonating
                </x-filament::button>
            </form>
            <form method="POST" action="{{ route('tenant.impersonation.dismiss') }}">
                @csrf
                <x-filament::button
                    color="gray"
                    :icon="\Filament\Support\Icons\Heroicon::XMark"
                    labeledFrom="sm"
                    tag="button"
                    type="submit"
                >
                    Dismiss
                </x-filament::button>
            </form>
        </div>
    </div>
</div>
