<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Fallback subdomain') }}</flux:heading>
        <flux:subheading>{{ __('Change fallback domain.') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <x-input-addon id="fallback-domain" label="Domain" addonText=".{{ config('tenancy.identification.central_domains')[0] }}" name="domain" />
        <div class="flex items-center gap-4">
            <flux:button id="update-fallback-button" variant="primary" type="submit">{{ __('Save') }}</flux:button>
        </div>
    </form>
</section>
