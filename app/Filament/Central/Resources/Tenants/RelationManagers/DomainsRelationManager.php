<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use App\DomainManager;
use App\Rules\ValidCustomDomain;
use App\Models\Central\Domain;
use Closure;

class DomainsRelationManager extends RelationManager
{
    protected static string $relationship = 'domains';

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                View::make('components.alert-banner')
                    ->viewData(function () {
                        $fallbackDomain = Domain::domainFromSubdomain($this->getOwnerRecord()->fallback_domain->domain);

                        return [
                            'type' => 'warning',
                            'title' => 'DNS configuration required',
                            'message' => "Add a CNAME record pointing your added domain to <code>{$fallbackDomain}</code>.",
                        ];
                    })
                    ->columnSpanFull(),

                TextInput::make('domain')
                    ->label('Domain')
                    ->placeholder('acme.test')
                    ->required()
                    ->string()
                    ->regex('/^[A-Za-z0-9]+[A-Za-z0-9.-]+[A-Za-z0-9]+$/')
                    ->regex('/\\./')
                    ->unique('central.domains', 'domain')
                    ->rule(fn () => new ValidCustomDomain($this->getOwnerRecord())),
            ]);
    }

    public function fallbackForm(Schema $form): Schema
    {
        return $form
            ->schema([
                TextInput::make('domain')
                    ->label('Subdomain')
                    ->placeholder('acme')
                    ->suffix('.' . config('tenancy.identification.central_domains')[0])
                    ->required()
                    ->string()
                    ->regex('/^[A-Za-z0-9-]+$/')
                    ->helperText('Only letters, numbers, and dashes allowed (no dots)')
                    ->default(fn () => $this->getOwnerRecord()->fallback_domain?->domain)
                    ->rule(function () {
                        return function (string $attribute, $value, Closure $fail) {
                            $tenant = $this->getOwnerRecord();

                            // Check if it's in reserved subdomains
                            $reserved = config('saas.reserved_subdomains', []);
                            if (in_array($value, $reserved)) {
                                $fail('This subdomain is reserved and cannot be used.');
                            }

                            $oldFallback = $tenant->fallback_domain;
                            if ($value !== $oldFallback->domain) {
                                $exists = Domain::where('domain', $value)->exists();
                                if ($exists) {
                                    $fail('This subdomain is already taken.');
                                }
                            }
                        };
                    }),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('domain')
            ->columns([
                TextColumn::make('domain')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_primary')
                    ->boolean()
                    ->label('Primary'),

                IconColumn::make('is_fallback')
                    ->boolean()
                    ->label('Fallback'),

                IconColumn::make('certificate_status')
                    ->label('Certificate')
                    ->toggleable()
                    ->icon(fn (Domain $record) => match ($record->certificate_status) {
                        'issued' => 'heroicon-o-check-circle',
                        'revoked' => 'heroicon-o-x-circle',
                        'pending' => 'heroicon-o-clock',
                        default => null,
                    })
                    ->color(fn (Domain $record) => match ($record->certificate_status) {
                        'issued' => 'success',
                        'revoked' => 'danger',
                        'pending' => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn (Domain $record) => match ($record->certificate_status) {
                        'issued' => 'Certificate issued',
                        'revoked' => 'Certificate revoked',
                        'pending' => 'Certificate pending',
                        default => 'No certificate',
                    })
                    ->hidden(fn () => ! platformManager()->configured()),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make('storeFallback')
                    ->createAnother(false)
                    ->label('Update fallback subdomain')
                    ->modalHeading('Update fallback subdomain')
                    ->modalSubmitActionLabel('Update')
                    ->successNotificationTitle('Updated.')
                    ->defaultColor('gray')
                    ->schema(fn (Schema $form) => $this->fallbackForm($form)->getComponents())
                    ->using(function (array $data) {
                        return DomainManager::storeFallback($data['domain'], $this->getOwnerRecord());
                    }),

                CreateAction::make('createDomain')
                    ->createAnother(false)
                    ->using(function (array $data) {
                        return DomainManager::createDomain($data['domain'], $this->getOwnerRecord());
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('makePrimary')
                        ->label('Make Primary')
                        ->icon('heroicon-o-star')
                        ->action(fn (Domain $record) => DomainManager::makePrimary($record))
                        ->visible(fn (Domain $record) => ! $record->is_primary),

                    Action::make('requestCertificate')
                        ->label('Request Certificate')
                        ->icon('heroicon-o-lock-closed')
                        ->requiresConfirmation()
                        ->action(fn (Domain $record) => platformManager()->requestCertificate($record))
                        ->visible(fn (Domain $record) => static::showCertificateButton($record) && $record->certificate_status !== 'issued'),

                    Action::make('revokeCertificate')
                        ->label('Revoke Certificate')
                        ->icon('heroicon-o-lock-open')
                        ->requiresConfirmation()
                        ->color('danger')
                        ->action(fn (Domain $record) => platformManager()->revokeCertificate($record))
                        ->visible(fn (Domain $record) => static::showCertificateButton($record) && $record->certificate_status === 'issued'),

                    DeleteAction::make()
                        ->visible(fn (Domain $record) => ! $record->is_fallback && ! $record->is_primary),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->size('sm')
                    ->color('gray')
                    ->button(),
            ]);
    }

    protected static function showCertificateButton(Domain $domain): bool
    {
        return platformManager()->configured() && ! $domain->isSubdomain() && $domain->certificate_status !== 'pending';
    }
}
