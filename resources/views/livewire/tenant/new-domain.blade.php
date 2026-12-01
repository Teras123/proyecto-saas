<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Custom domain') }}</flux:heading>
        <flux:subheading>{{ __('Add a custom domain.') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <x-alert-banner
            type="warning"
            title="DNS configuration required"
            message="Add a CNAME record pointing your added domain to <code>{{ $fallbackDomain }}</code>."
        />

        <flux:input id="domain" wire:model="domain" label="Domain" placeholder="mydomain.com" />
        <div class="flex items-center gap-4">
            <flux:button id="add-domain-button" variant="primary" type="submit">{{ __('Add') }}</flux:button>
        </div>
    </form>
</section>
