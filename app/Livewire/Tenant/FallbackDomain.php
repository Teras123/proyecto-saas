<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\Features\SupportValidation\HandlesValidation;
use Stancl\Tenancy\Features\UserImpersonation;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;
use App\Models\Central\Tenant;
use App\DomainManager;

class FallbackDomain extends Component
{
    use HandlesValidation;

    public string $domain;

    public function mount(): void
    {
        $this->domain = $this->getTenant()->fallback_domain->domain;
    }

    public function save()
    {
        $tenant = $this->getTenant();

        $oldFallback = $tenant->fallback_domain;

        $this->validate(DomainManager::fallbackValidationRules($oldFallback));

        DomainManager::storeFallback($this->domain, $tenant);

        $this->dispatch('fallback-domain-updated');
        $this->dispatch('notify', type: 'success', text: 'Fallback domain updated.');

        // If we were visiting the old fallback, which was updated,
        // we'll redirect the user to the updated fallback domain.
        if (tenancy()->initialized && $oldFallback->is(DomainTenantResolver::$currentDomain)) {
            $isImpersonating = UserImpersonation::isImpersonating();
            $queryParams = ['login_only' => $isImpersonating ? 0 : 1];

            if ($isImpersonating) {
                $queryParams['admin_return_url'] = session('admin_return_url');
            }

            return redirect($tenant->impersonationUrl(auth()->id(), 'tenant.settings.domains', $queryParams));
        }
    }

    protected function getTenant(): Tenant
    {
        return tenant();
    }

    public function render(): View
    {
        return view('livewire.tenant.fallback-domain');
    }
}
