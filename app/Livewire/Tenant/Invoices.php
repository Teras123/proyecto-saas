<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\BillingManager;
use Livewire\Component;

class Invoices extends Component
{
    protected $listeners = ['subscription-updated' => '$refresh'];

    public function render()
    {
        $tenant = tenant();
        $invoices = BillingManager::tenantCanUseStripe($tenant) ? BillingManager::tenantInvoices($tenant) : [];

        return view('livewire.tenant.invoices', [
            'invoices' => BillingManager::formatInvoices($invoices),
        ]);
    }
}
