@php
    $showCertificateButtons = platformManager()->configured() && ! $domain->is_fallback;
    $showMakePrimaryButton = ! $domain->is_primary;
    $showDeleteButton =  ! $domain->is_primary && ! $domain->is_fallback;
    $showButtons = $domain->certificate_status !== 'pending' && ($showCertificateButtons || $showMakePrimaryButton || $showDeleteButton);
@endphp

<li id="domain-{{ $domain->id }}" @if(! $isFirstDomain) class="border-t border-zinc-200 dark:border-zinc-700" @endif>
    <div class="focus:outline-none focus:bg-gray-50 transition duration-150 ease-in-out">
        <div class="py-4">
            <div class="flex items-center justify-between">
                <div class="text-sm font-medium text-gray-600 dark:text-gray-300">
                    {{ $domain->domain }}
                </div>
                <div class="flex items-center gap-2 h-10">
                    <div class="flex items-center space-x-2">
                        @if($domain->is_fallback)
                            <flux:badge id="fallback-badge-{{ $domain->id }}" size="sm" variant="pill" color="blue">Fallback</flux:badge>
                        @endif
                        @if($domain->certificate_status === 'issued')
                            <flux:badge id="issued-badge-{{ $domain->id }}" size="sm" variant="pill" color="green">Certificate issued</flux:badge>
                        @elseif($domain->certificate_status === 'pending')
                            <flux:badge id="pending-badge-{{ $domain->id }}" size="sm" variant="pill" color="yellow">Certificate pending</flux:badge>
                        @elseif($domain->certificate_status === 'revoked')
                            <flux:badge id="revoked-badge-{{ $domain->id }}" size="sm" variant="pill" color="red">Certificate revoked</flux:badge>
                        @endif
                        @if($domain->is_primary)
                            <flux:badge id="primary-badge-{{ $domain->id }}" size="sm" variant="pill" color="green">Primary</flux:badge>
                        @endif
                    </div>

                    @if($showButtons)
                        <div>
                            <flux:dropdown :position="$isLastDomain && ! $isFirstDomain ? 'top' : 'bottom'" align="end">
                                <flux:button id="dropdown-toggle-{{ $domain->id }}" size="sm" icon="ellipsis-horizontal" variant="ghost" class="p-2" />
                                <flux:menu class="min-w-[180px]">
                                    @if($showCertificateButtons)
                                        @if($domain->certificate_status === 'issued')
                                            <flux:menu.item id="revoke-certificate-{{ $domain->id }}" as="button" type="button" wire:click="confirmCertificateRevocation({{ $domain->id }})">
                                                Revoke certificate
                                            </flux:menu.item>
                                        @else
                                            <flux:menu.item id="request-certificate-{{ $domain->id }}" as="button" type="button" wire:click="requestCertificate({{ $domain->id }})">
                                                Request certificate
                                            </flux:menu.item>
                                        @endif
                                    @endif
                                    @if($showMakePrimaryButton)
                                        <flux:menu.item id="make-primary-{{ $domain->id }}" as="button" type="button" wire:click="makePrimary({{ $domain->id }})">
                                            Make primary
                                        </flux:menu.item>
                                    @endif
                                    @if($showDeleteButton)
                                        <flux:menu.item id="delete-domain-{{ $domain->id }}" as="button" type="button" wire:click="confirmDomainDeletion({{ $domain->id }})">
                                            <span class="text-red-600 dark:text-red-400">Delete</span>
                                        </flux:menu.item>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    @endif
                </div>
            </div>
            <div class="mt-2 sm:flex sm:justify-between">
                <div class="mr-6 flex items-center text-sm">
                    <svg class="h-5 w-5 text-zinc-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <div class="ml-1 text-zinc-400">
                        {{ ucfirst($domain->type) }}
                    </div>
                </div>
                <div class="mt-2 flex items-center text-sm text-zinc-400 sm:mt-0">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                    </svg>
                    <div class="ml-1">
                        Added on
                        <time datetime="{{ $domain->created_at->format('Y-m-d') }}">
                            {{ $domain->created_at->format('M d, Y') }}
                        </time>
                    </div>
                </div>
            </div>
        </div>
    </div>
</li>
