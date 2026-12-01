<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Invoices') }}</flux:heading>
        <flux:subheading>{{ __('All issued invoices.') }}</flux:subheading>
    </div>
    <div>
        <div class="bg-transparent border border-zinc-200 dark:border-zinc-700 px-3 overflow-hidden rounded-md">
            @if($invoices)
            <ul>
                @foreach($invoices as $invoice)
                <li @if(! $loop->first) class="border-t border-gray-200 dark:border-gray-700" @endif>
                    <div class="block focus:outline-none focus:bg-gray-50 transition duration-150 ease-in-out">
                        <div class="py-4">
                            <div class="flex items-center justify-between">
                                <div class="text-sm leading-5 font-medium truncate">
                                    {{ $invoice['number'] }}
                                </div>
                                <div class="ml-2 flex shrink-0 items-center">
                                    @if($invoice['paid'])
                                    <flux:badge variant="pill" color="green">Paid</flux:badge>
                                    @elseif($invoice['void'])
                                    <flux:badge variant="pill" color="red">Void</flux:badge>
                                    @else
                                    <flux:badge variant="pill" color="yellow">Pending</flux:badge>
                                    @endif
                                    <span class="inline-flex rounded-md">
                                        <flux:button class="ml-2" @click="window.open('{{ route('tenant.invoice.download', ['id' => $invoice['id']]) }}', '_blank')">
                                            Download
                                        </flux:button>
                                    </span>
                                </div>
                            </div>
                            <div class="mt-2 sm:flex sm:justify-between text-zinc-400">
                                <div class="sm:flex">
                                    <div class="mr-6 flex items-center text-sm leading-5">
                                        <svg class="shrink-0 mr-1.5 h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                                        {{ $invoice['amountDue'] }}
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center text-sm leading-5 sm:mt-0">
                                    <svg class="shrink-0 mr-1.5 h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>
                                        Issued on
                                        <time datetime="{{ $invoice['date']['datetime'] }}">
                                            {{ $invoice['date']['text'] }}
                                        </time>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
            </ul>
            @else
                <p class="p-4 text-sm">
                    No invoices issued yet.
                </p>
            @endif
        </div>
    </div>
</section>
