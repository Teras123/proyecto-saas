<x-layouts::app title="{{ __('Domains') }}">
    @include('partials.settings-heading', [
        'heading' => __('Application settings'),
        'subheading' => __('Manage your application.'),
    ])

    <x-settings.app.layout :heading="__('Domains')" :subheading="__('Manage your application\'s domains.')">
        <livewire:tenant.domains />
        <livewire:tenant.new-domain />
        <livewire:tenant.fallback-domain />
    </x-settings.app.layout>
</x-layouts::app>
