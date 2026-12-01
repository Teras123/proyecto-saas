<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\BillingManager;
use App\Models\Central\Tenant;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class SubscriptionBanner extends Component
{
    protected $listeners = ['subscription-updated' => '$refresh'];

    protected function getTenant(): Tenant
    {
        return tenant();
    }

    public function render(): View
    {
        return view('components.subscription-banner', BillingManager::getSubscriptionBannerProps($this->getTenant()));
    }
}
