<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Payment method') }}</flux:heading>
        <flux:subheading>{{ $paymentMethodMessage }}</flux:subheading>
    </div>

    <form id="payment-method-form" class="flex flex-col space-y-3">
        @if ($tenantCanUseStripe)
            <flux:input label="Card holder name" id="card-holder-name" name="card-holder-name" placeholder="Taylor Otwell"/>

            <!-- Stripe Elements Placeholder -->
            <div class="relative rounded-md" wire:ignore>
                <div id="card-element" class="px-3 py-3 border border-zinc-200 dark:border-white/10 bg-white dark:bg-white/10 rounded-md block w-full"></div>
            </div>

            <p id="payment-method-error-message" class="mt-4 text-sm text-red-500 empty:hidden"></p>

            <div class="flex items-center gap-4 col-span-6">
                <flux:button type="submit" variant="primary" id="card-button" data-secret="{{ $intentClientSecret }}">Update payment method</flux:button>
            </div>
        @endif
    </form>
</section>

@assets
<script src="https://js.stripe.com/v3/"></script>
@endassets

@script
<script>
    const tenantCanUseStripe = {{ $tenantCanUseStripe ? 1 : 0 }};

    if (tenantCanUseStripe) {
        const stripe = Stripe('{{ $stripeKey }}');

        const isDark = (window.matchMedia('(prefers-color-scheme: dark)').matches && localStorage.theme != 'light')
            || localStorage.theme == 'dark';

        const options = isDark
            ? {
                style: {
                  base: {
                    color: '#d4d4d4',
                    '::placeholder': {
                      color: '#a3a3a3'
                    }
                  }
                }
              }
            : {
                style: {
                    base: {
                        color: '#404040',
                        '::placeholder': {
                        color: '#a1a1aa'
                        }
                    }
                }
            };

        const elements = stripe.elements();
        const cardElement = elements.create('card', options);

        cardElement.mount('#card-element');

        const cardHolderName = document.getElementById('card-holder-name');
        const cardButton = document.getElementById('card-button');
        const errorMessage = document.getElementById('payment-method-error-message');

        document.getElementById('payment-method-form').addEventListener('submit', async (e) => {
            e.preventDefault();

            cardButton.disabled = true;
            errorMessage.textContent = '';

            const { setupIntent, error } = await stripe.confirmCardSetup(
                cardButton.dataset.secret, {
                    payment_method: {
                        card: cardElement,
                        billing_details: { name: cardHolderName.value }
                    }
                }
            );

            if (error) {
                errorMessage.textContent = ['card_error', 'validation_error'].includes(error.type)
                    ? error.message
                    : 'An unexpected error occurred. Please try again.';
            } else {
                @this.set('paymentMethod', setupIntent.payment_method);
                await @this.call('save');
            }

            cardButton.disabled = false;
        });
    }
</script>
@endscript
