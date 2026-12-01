<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\BillingManager;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PaymentMethod extends Component
{
    public string $paymentMethod = '';

    public function save(): void
    {
        $tenant = tenant();

        if (! BillingManager::tenantCanUseStripe($tenant)) {
            return;
        }

        $this->validate([
            'paymentMethod' => 'required|string|regex:/^pm/',
        ]);

        $tenant->updateDefaultPaymentMethod($this->paymentMethod);

        $this->dispatch('payment-method-updated');
        $this->dispatch('notify', type: 'success', text: 'Payment method saved.');
    }

    public function render(): View
    {
        return view('livewire.tenant.payment-method', BillingManager::getPaymentMethodProps(tenant()));
    }
}
