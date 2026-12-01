<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\DomainManager;
use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class NewDomain extends Component
{
    protected $listeners = ['fallback-domain-updated' => '$refresh'];

    public $domain = '';

    public function save(): void
    {
        $tenant = $this->getTenant();

        $this->validate(DomainManager::domainValidationRules($tenant));

        DomainManager::createDomain($this->domain, $tenant);

        $this->dispatch('domain-added');
        $this->dispatch('notify', type: 'success', text: 'Domain added.');

        $this->domain = '';
    }

    protected function getTenant(): Tenant
    {
        return tenant();
    }

    public function render(): View
    {
        return view('livewire.tenant.new-domain', [
            'fallbackDomain' => Domain::domainFromSubdomain($this->getTenant()->fallback_domain->domain),
        ]);
    }
}
