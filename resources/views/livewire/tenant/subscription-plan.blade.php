<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Subscription plan') }}</flux:heading>
        <flux:subheading>{{ __('Update your subscription plan.') }}</flux:subheading>
    </div>

        <flux:modal name="cancelSub">
            <form wire:submit="cancel" class="space-y-3">
                <div>
                    <flux:heading size="lg">Cancel Subscription</flux:heading>
                    <flux:subheading>We are sad to see you go. In order to improve our services, we would appreciate you taking a few moments to tell us why this product wasn't suited for you.</flux:subheading>
                </div>

                <flux:select id="cancel-reason" wire:model.live="cancelationReason">
                    <flux:select.option value="" disabled>Select a cancelation reason</flux:select.option>
                    @foreach ($cancelationReasons as $reason)
                        <flux:select.option>{{ $reason }}</flux:select.option>
                    @endforeach
                    <flux:select.option>Other</flux:select.option>
                </flux:select>

                @if ($cancelationReason == 'Other')
                <flux:input
                    wire:model.live="otherReason"
                    maxlength="255"
                    type="text"
                    class="mt-2 w-full"
                    placeholder="I'm canceling my subscription because ..."
                />
                @endif

                <div class="flex">
                    <flux:spacer />

                    <flux:modal.close>
                        <flux:button id="cancel-subscription-button" :disabled="! $this->canCancel()" type="submit" variant="danger">Cancel subscription</flux:button>
                    </flux:modal.close>
                </div>
            </form>
        </flux:modal>

        <form wire:submit="updatePlan" class="space-y-6">
            <div id="subscription-plan-selection" class="col-span-6">
                <div class="w-full overflow-hidden">
                    <flux:radio.group class="pt-5 sm:rounded-md" wire:model="plan">
                        @foreach($plans as $code => $name)
                            <div class="
                            @if(! $loop->first)
                            mt-4
                            @endif
                            flex items-center p-1">
                                <flux:radio :label="$name . ($currentPlan['name'] === $name && $currentPlan['canceled'] ? ' (most recently used)' : '')" id="opt_{{ $code }}" value="{{ $code }}" />
                            </div>
                        @endforeach
                    </flux:radio.group>

                    @error('plan')
                    <p class="text-sm mt-4 text-red-500">
                        {{ $message }}
                    </p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="flex gap-2">
                    @if($onActiveSubscription)
                        <flux:modal.trigger name="cancelSub">
                            <flux:button id="show-cancel-modal" variant="danger">
                                Cancel
                            </flux:button>
                        </flux:modal.trigger>
                    @elseif($onGracePeriod)
                        <flux:button id="resume-subscription" name="resumeSub" wire:click="resume">
                            Resume
                        </flux:button>
                    @endif
                    <flux:button id="save-subscription-plan" :disabled="! $tenantCanUseStripe" variant="primary" type="submit">Save</flux:button>
                </div>
            </div>
        </form>
</section>
