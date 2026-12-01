<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use App\Models\Central\Domain;
use App\DomainManager;
use App\Models\Central\Tenant;
use App\Exceptions\PlatformException;
use Stancl\Tenancy\Features\UserImpersonation;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class Domains extends Component
{
    protected $listeners = [
        'domain-added' => '$refresh',
        'fallback-domain-updated' => '$refresh',
    ];

    public bool $confirmingDomainDeletion = false;

    public ?int $domainIdBeingDeleted = null;

    public bool $confirmingCertificateRevocation = false;

    public ?int $domainIdForCertificateRevocation = null;

    public function makePrimary(Domain $domain): void
    {
        abort_unless($domain->tenant->is($this->getTenant()), 403);

        DomainManager::makePrimary($domain);

        $this->dispatch('notify', type: 'success', text: 'Domain set as primary.');
    }

    public function confirmDomainDeletion(int $domainId): void
    {
        $this->confirmingDomainDeletion = true;
        $this->domainIdBeingDeleted = $domainId;
    }

    public function delete(Domain $domain)
    {
        abort_unless($domain->tenant->is($this->getTenant()), 403);
        abort_if($domain->is_primary || $domain->is_fallback, 403);

        DomainManager::delete($domain);

        $this->confirmingDomainDeletion = false;

        if ($domain->is(DomainTenantResolver::$currentDomain)) {
            $isImpersonating = UserImpersonation::isImpersonating();
            $queryParams = ['login_only' => $isImpersonating ? 0 : 1];

            if ($isImpersonating) {
                $queryParams['admin_return_url'] = session('admin_return_url');
            }

            return redirect(tenant()->impersonationUrl(
                auth()->id(),
                'tenant.settings.domains',
                $queryParams,
            ));
        }

        $this->dispatch('notify', type: 'success', text: 'Domain deleted.');
    }

    public function requestCertificate(Domain $domain): void
    {
        abort_unless($domain->tenant->is($this->getTenant()), 403);

        try {
            if (platformManager()->requestCertificate($domain)) {
                $this->dispatch('notify', type: 'success', text: 'Certificate requested.');
            } else {
                $this->dispatch('notify', type: 'danger', text: 'Requesting certificate failed.');
            }
        } catch (PlatformException $exception) {
            report($exception);

            $this->dispatch('notify', type: 'danger', text: 'Requesting certificate failed.');
        }
    }

    public function confirmCertificateRevocation(int $domainId): void
    {
        $this->confirmingCertificateRevocation = true;
        $this->domainIdForCertificateRevocation = $domainId;
    }

    public function revokeCertificate(Domain $domain): void
    {
        abort_unless($domain->tenant->is($this->getTenant()), 403);

        $this->confirmingCertificateRevocation = false;

        try {
            if (platformManager()->revokeCertificate($domain)) {
                $this->dispatch('notify', type: 'success', text: 'Certificate revoked.');
            } else {
                $this->dispatch('notify', type: 'danger', text: 'Revoking certificate failed.');
            }
        } catch (PlatformException $exception) {
            report($exception);

            $this->dispatch('notify', type: 'danger', text: 'Revoking certificate failed.');
        }
    }

    protected function getTenant(): Tenant
    {
        return tenant();
    }

    public function render(): View
    {
        return view('livewire.tenant.domains', [
            'domains' => DomainManager::getDomains($this->getTenant()->withoutRelation('domains')),
        ]);
    }
}
