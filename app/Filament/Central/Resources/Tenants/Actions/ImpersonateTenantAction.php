<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Actions;

use App\Models\Central\Tenant;
use Filament\Actions\Action;
use Illuminate\Support\Facades\URL;

class ImpersonateTenantAction
{
    public static function make(): Action
    {
        return Action::make('impersonate')
            ->label('Impersonate')
            ->icon('heroicon-o-user-circle')
            ->defaultColor('gray')
            ->action(function (Tenant $record) {
                $returnUrl = URL::temporarySignedRoute(
                    'admin.return-from-impersonation',
                    now()->addHour(),
                    ['admin_id' => auth('admin')->id()]
                );

                return redirect($record->impersonationUrl($record->getAdmin()->id, queryParameters: ['admin_return_url' => $returnUrl]));
            });
    }
}
