<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Schemas\Components;

use App\Filament\Central\Resources\Tenants\RelationManagers\DomainsRelationManager;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;

class DomainManagementTab
{
    public static function make(EditRecord $page): Tab
    {
        return Tab::make('Domains')
            ->icon('heroicon-o-globe-alt')
            ->schema(static::schema($page));
    }

    protected static function schema(EditRecord $page): array
    {
        $schema = [];

        if (! platformManager()->configured()) {
            $schema[] = View::make('components.alert-banner')
                ->viewData([
                    'type' => 'error',
                    'title' => 'Platform not configured',
                    'message' => 'Please configure your platform in your <code>.env</code>. Only then will domains get added to your hosting platform, and certificates can be managed.',
                ]);
        }

        $schema[] = Livewire::make(DomainsRelationManager::class, [
            'ownerRecord' => $page->record,
            'pageClass' => get_class($page),
        ]);

        return $schema;
    }
}
