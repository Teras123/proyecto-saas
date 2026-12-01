<section class="space-y-6">
    @if(! platformManager()->configured())
    <x-alert-banner
        type="error"
        title="Platform not configured"
        message="Please configure your platform in your <code>.env</code>. Only then will domains get added to your hosting platform, and certificates can be managed."
        class="mb-4"
    />
    @endif

    <div>
        <div class="overflow-hidden sm:rounded-md">
            <ul>
                @foreach($domains as $domain)
                    <x-domain :domain="$domain" :is-first-domain="$loop->first" :is-last-domain="$loop->last" wire:key="domain-{{ $domain->id }}" />
                @endforeach
            </ul>
        </div>

        <flux:modal name="delete-domain-modal" wire:model.self="confirmingDomainDeletion" focusable class="max-w-lg">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Delete domain') }}</flux:heading>
                    <flux:subheading>{{ __('Are you sure you want to delete the domain :domain?', ['domain' => $domains->firstWhere('id', $domainIdBeingDeleted)?->domain]) }}</flux:subheading>
                </div>

                <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button id="confirm-delete-domain-{{ $domainIdBeingDeleted }}" variant="danger" wire:click="delete({{ $domainIdBeingDeleted }})">{{ __('Delete') }}</flux:button>
                </div>
            </div>
        </flux:modal>

        <flux:modal name="revoke-certificate-modal" wire:model.self="confirmingCertificateRevocation" focusable class="max-w-lg">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Revoke certificate') }}</flux:heading>
                    <flux:subheading>{{ __('Are you sure you want to revoke the certificate for the domain :domain?', ['domain' => $domains->firstWhere('id', $domainIdForCertificateRevocation)?->domain]) }}</flux:subheading>
                </div>

                <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button id="confirm-revoke-certificate-{{ $domainIdForCertificateRevocation }}" variant="danger" wire:click="revokeCertificate({{ $domainIdForCertificateRevocation }})">{{ __('Revoke') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</section>
