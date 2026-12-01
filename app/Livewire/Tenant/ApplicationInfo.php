<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Application settings')]
class ApplicationInfo extends Component
{
    public $company;

    public function mount(): void
    {
        $this->company = tenant()->company;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'company' => 'required|string|max:255',
        ]);

        tenant()->update($validated);

        $this->dispatch('notify', type: 'success', text: 'Application info updated.');
    }
}
