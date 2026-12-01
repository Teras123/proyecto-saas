<section>
    <div class="relative mb-5">
        <flux:heading>{{ __('Upcoming payment') }}</flux:heading>
        <flux:subheading>{{ __('Upcoming invoice.') }}</flux:subheading>
    </div>

    @if($invoice)
        <div class="focus:outline-none focus:bg-gray-50 transition duration-150 ease-in-out rounded-md border border-zinc-200 dark:border-zinc-700 px-3">
            <div class="py-4">
                <div class="flex items-center justify-between">
                    <div class="text-sm leading-5 font-medium truncate">
                        {{ $planName }}
                    </div>
                    <div class="flex shrink-0">
                        @if($creditCard)
                            <div class="ml-2 shrink-0 space-x-2 flex items-center">
                                <flux:badge variant="pill">
                                    {{ $creditCard['brand'] }}
                                </flux:badge>
                                <flux:badge variant="pill">
                                    **{{ $creditCard['last4'] }}
                                </flux:badge>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-2 sm:flex sm:justify-between">
                    <div class="sm:flex">
                        <div class="mr-6 flex items-center text-sm leading-5 text-zinc-400">
                            <svg class="shrink-0 h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                            <div class="ml-1">
                                {{ $invoice['amountDue'] }}
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center text-sm leading-5 text-zinc-400 sm:mt-0">
                        <svg class="shrink-0 h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                        </svg>
                        <div class="ml-1">
                            Due on
                            <time datetime="{{ $invoice['date']['datetime'] }}">
                                {{ $invoice['date']['text'] }}
                            </time>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <p class="text-sm">
            No upcoming payment.
        </p>
    @endif
</section>
