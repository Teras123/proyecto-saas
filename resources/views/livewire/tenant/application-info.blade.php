<section>
    @include('partials.settings-heading', [
        'heading' => __('Application settings'),
        'subheading' => __('Manage your application.'),
    ])

    <x-settings.app.layout :heading="__('Application info')" :subheading="__('Customize your application\'s details.')">
        <form wire:submit="save" class="my-6 space-y-6">
            <flux:input id="company" wire:model="company" :label="__('Company')" autocomplete="organization" required />
            <div class="flex items-center gap-4">
                <flux:button id="save-application-info" variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </x-settings.app.layout>
</section>
