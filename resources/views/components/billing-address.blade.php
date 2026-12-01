<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Billing address') }}</flux:heading>
        <flux:subheading>{{ __('Edit billing address.') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="grid grid-cols-6 gap-6">
        <div class="col-span-3">
            <flux:input id="line1" label="Line 1" wire:model="line1" placeholder="123 Laravel Street" />
        </div>

        <div class="col-span-3">
            <flux:input id="line2" label="Line 2" wire:model="line2" placeholder="Apartment B" />
        </div>

        <div class="col-span-3">
            <flux:input id="city" label="City" wire:model="city" placeholder="San Francisco" />
        </div>

        <div class="col-span-3">
            <flux:input id="postal-code" label="Postal Code" wire:model="postal_code" placeholder="12345" />
        </div>

        <div class="col-span-3">
            <flux:field>
                <flux:label>Country</flux:label>
                <div class="relative">
                    <select
                        wire:model="country"
                        id="country"
                        name="country"
                        class="w-full border rounded-lg block appearance-none text-base sm:text-sm py-2 h-10 leading-[1.375rem] ps-3 pe-10 bg-white dark:bg-white/10 text-zinc-700 dark:text-zinc-300 shadow-xs border-zinc-200 border-b-zinc-300/80 dark:border-white/10 focus:outline-none focus:ring-2 focus:ring-zinc-800 dark:focus:ring-white focus:border-transparent"
                    >
                        <option value="">Select a country</option>
                        @foreach (config('saas.countries') as $countryCode => $countryName)
                            <option value="{{ $countryCode }}">{{ $countryName }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <svg class="w-4 h-4 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>
                <flux:error name="country" />
            </flux:field>
        </div>

        <div class="col-span-3">
            <flux:input id="state" label="State" wire:model="state" placeholder="California" />
        </div>

        <div class="flex items-center gap-4 col-span-6">
            <flux:button id="save-billing-address" variant="primary" type="submit" :disabled="! $tenantCanUseStripe">{{ __('Save') }}</flux:button>
        </div>
    </form>
</section>
