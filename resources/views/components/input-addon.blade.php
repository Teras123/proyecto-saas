@props([
    'name' => null,
    'value' => null,
    'label' => null,
    'addonText' => null,
    'footerText' => null,
    'placeholder' => null,
    'disabled' => false,
    'id' => null,
])

<flux:with-field :name="$name" :label="$label">
    <flux:input.group>
        <flux:input :id="$id" :disabled="$disabled" :name="$name" wire:model='{{ $name }}' :required="$attributes->has('required')" :value="$value" :placeholder="$placeholder" />
        <flux:input.group.suffix>{{ $addonText }}</flux:input.group.suffix>
    </flux:input.group>

    @isset($footerText)
        <flux:description class="inline-block text-xs">{{ $footerText }}</flux:description>
    @endisset
</flux:with-field>
