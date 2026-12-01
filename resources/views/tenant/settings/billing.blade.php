<x-layouts::app title="Billing">
    @include('partials.settings-heading', [
        'heading' => __('Application settings'),
        'subheading' => __('Manage your application.'),
    ])

    <x-settings.app.layout :heading="__('Billing')" :subheading="__('Manage your application\'s billing.')">
        <livewire:tenant.subscription-banner />
        <livewire:tenant.upcoming-payment />
        <livewire:tenant.billing-address />
        <livewire:tenant.invoices />
        <livewire:tenant.subscription-plan />
        <livewire:tenant.payment-method />
    </x-settings.app.layout>
</x-layouts::app>
