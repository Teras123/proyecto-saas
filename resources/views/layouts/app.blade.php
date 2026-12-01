@php
if (tenancy()->initialized) {
    $type ??= 'header'; // The default tenant app layout. You can specify the layout type for a specific page by passing e.g. type="sidebar" to this layout component.

    $layout = "layouts::app.{$type}";
} else {
    $type ??= 'header'; // The default central app layout. You can specify the layout type for a specific page by passing e.g. type="sidebar" to this layout component.

    $layout = "layouts::central.{$type}";
}
@endphp

<x-dynamic-component :component="$layout" :title="$title ?? null" :container="$container ?? false">
    {{ $slot }}

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    <div x-data x-on:notify.window="$event.detail.text && $flux.toast({ variant: $event.detail.type, text: $event.detail.text })"></div>

    @if(session('toast'))
        <div x-init="$flux.toast({ variant: @js(session('toast.type')), text: @js(session('toast.text')) })" x-cloak></div>
    @endif

    @if(\Stancl\Tenancy\Features\UserImpersonation::isImpersonating())
        <x-tenant.impersonation-banner />
    @endif
</x-dynamic-component>
