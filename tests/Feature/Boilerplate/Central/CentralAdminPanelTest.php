<?php

declare(strict_types=1);

use App\DomainManager;
use App\Filament\Central\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Central\Resources\Tenants\Pages\EditTenant;
use App\Filament\Central\Resources\Tenants\Pages\ListTenants;
use App\Filament\Central\Resources\Tenants\RelationManagers\DomainsRelationManager;
use App\Filament\Central\Resources\Tenants\TenantResource;
use App\Models\Central\Admin;
use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('admin panel can be accessed by admin users', function () {
    // Guests are redirected to login
    $this->get(TenantResource::getUrl())
        ->assertRedirect(route('admin.login'));

    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'admin@localhost.test',
        'password' => 'password',
    ]);

    $this->actingAs($admin)
        ->get(TenantResource::getUrl())
        ->assertSuccessful();
});

test('the admin tenants index route redirects to the tenant resource', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'admin@localhost.test',
        'password' => 'password',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tenants.index'))
        ->assertRedirect(TenantResource::getUrl());
});

test('tenant resource pages are accessible', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'admin@localhost.test',
        'password' => 'password',
    ]);

    $this->actingAs($admin);

    $this->get(ListTenants::getUrl())
        ->assertOk();

    $this->get(CreateTenant::getUrl())
        ->assertOk();

    $this->get(EditTenant::getUrl([
        'record' => $this->createTenant(['email' => 'foo@admin.test']),
    ]))->assertOk();
});

test('tenants are listed and filtered correctly in the admin panel', function () {
    $tenants = [$this->createTenant(['email' => 'foo@admin.test']), $this->createTenant(['email' => 'bar@admin.test'])];

    $tenantsWithPending = array_merge($tenants, [$this->createTenant(['email' => 'pending@tenant.test', 'pending_since' => now()->timestamp])]);

    Livewire::test(ListTenants::class)
        ->assertCanSeeTableRecords($tenants) // All live tenants are listed (pending tenants are filtered out by default)
        ->assertCountTableRecords(2)
        ->assertTableFilterExists('hide_pending')
        ->filterTable('hide_pending', false) // Show pending tenants as well
        ->assertCanSeeTableRecords($tenantsWithPending)
        ->assertCountTableRecords(3);
});

test('tenants can be created through admin panel', function () {
    Livewire::test(CreateTenant::class)
        ->fillForm([
            'domain' => 'subdomain',
            'company' => 'New tenant company',
            'name' => 'New tenant name',
            'email' => 'New@Tenant.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // Tenant got created, with the email in lowercase
    expect(Tenant::firstWhere('email', 'new@tenant.test'))->not()->toBeNull();
});

test('tenants can be deleted through admin panel', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(ListTenants::class)
        ->assertActionVisible(TestAction::make('delete')->table($tenant))
        ->callAction(TestAction::make('delete')->table($tenant))
        ->assertSuccessful();

    expect(Tenant::find($tenant->id))->toBeNull();
});

test('admin can impersonate tenant through the edit tenant page', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->callAction(TestAction::make('impersonate'))
        ->assertHasNoFormErrors()
        ->assertRedirect()
        // We can't check the full URL because the last segment is different on each impersonationUrl() call
        ->assertRedirectContains(Str::beforeLast($tenant->impersonationUrl($tenant->getAdmin()->id), '/'));
});

test('tenant info can be edited through admin panel', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->fillForm(['company' => 'new company name', 'email' => 'New@Admin.test'])
        ->callAction(TestAction::make('save_info')->schemaComponent('tenant_info_actions'))
        ->assertHasNoFormErrors();

    expect($tenant->refresh()->only(['email', 'company']))->toBe(['email' => 'new@admin.test', 'company' => 'new company name']);
});

test('tenant info is validated when edited through admin panel', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);
    $this->createTenant(['email' => 'bar@admin.test']);

    // Empty, invalid, rejected by Stripe, taken by another tenant
    foreach (['', 'not-an-email', 'john@gmailcom', 'bar@admin.test'] as $email) {
        Livewire::test(EditTenant::class, ['record' => $tenant->id])
            ->fillForm(['email' => $email])
            ->callAction(TestAction::make('save_info')->schemaComponent('tenant_info_actions'))
            ->assertHasFormErrors(['email']);
    }

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->fillForm(['company' => ''])
        ->callAction(TestAction::make('save_info')->schemaComponent('tenant_info_actions'))
        ->assertHasFormErrors(['company']);

    expect($tenant->refresh()->only(['email', 'company']))->toBe(['email' => 'foo@admin.test', 'company' => 'acme']);
});

test('billing actions are disabled when stripe is not configured', function () {
    config(['cashier.key' => null]);

    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->assertActionDisabled(TestAction::make('save_billing_address')->schemaComponent('billing_address_actions'))
        ->assertActionDisabled(TestAction::make('adjust_credit_balance')->schemaComponent('credit_balance_actions'));
});

test('billing address can be edited through admin panel', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme'], createStripeCustomer: true);

    expect($tenant->asStripeCustomer()->address)->toBeNull();

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->fillForm($newBillingAddress = [
            'line1' => 'foo',
            'line2' => 'bar',
            'city' => 'some city',
            'state' => 'some state',
            'country' => 'US',
            'postal_code' => '10001',
        ])
        ->callAction(TestAction::make('save_billing_address')->schemaComponent('billing_address_actions'))
        ->assertHasNoFormErrors();

    expect($tenant->asStripeCustomer()->address->toArray())->toEqual($newBillingAddress);

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->fillForm(['country' => 'USA'])
        ->callAction(TestAction::make('save_billing_address')->schemaComponent('billing_address_actions'))
        ->assertHasFormErrors(['country']);

    expect($tenant->asStripeCustomer()->address->country)->toBe('US');
})->skip(fn () => ! env('STRIPE_KEY'));

test('credit balance can be adjusted through admin panel', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme'], createStripeCustomer: true);

    expect($tenant->asStripeCustomer()->address)->toBeNull();

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->fillForm(['credit_balance_adjustment' => '500.50'])
        ->callAction(TestAction::make('adjust_credit_balance')->schemaComponent('credit_balance_actions'))
        ->assertHasNoFormErrors();

    expect($tenant->getCreditBalance(returnFormatted: false)['credit'])->toBe('500.50');

    // Stripe only accepts non-zero amounts in cents
    foreach (['', 'foo', '0.00', '-0', '0.001'] as $amount) {
        Livewire::test(EditTenant::class, ['record' => $tenant->id])
            ->fillForm(['credit_balance_adjustment' => $amount])
            ->callAction(TestAction::make('adjust_credit_balance')->schemaComponent('credit_balance_actions'))
            ->assertHasFormErrors(['credit_balance_adjustment']);
    }

    expect($tenant->getCreditBalance(returnFormatted: false)['credit'])->toBe('500.50');

    // 0.29 * 100 is 28.999999999999996 in floating point -- inputting '0.29' should still add exactly 0.29 to the balance
    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->fillForm(['credit_balance_adjustment' => '0.29'])
        ->callAction(TestAction::make('adjust_credit_balance')->schemaComponent('credit_balance_actions'))
        ->assertHasNoFormErrors();

    expect($tenant->getCreditBalance(returnFormatted: false)['credit'])->toBe('500.79');
})->skip(fn () => ! env('STRIPE_KEY'));

// Domains
test('domain manager is on the edit tenant page', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(EditTenant::class, ['record' => $tenant->id])
        ->assertSeeLivewire(DomainsRelationManager::class);
});

test('domain manager lists domains correctly', function () {
    // Create tenant with domain (that's primary and fallback)
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    // Add another domain (2 domains in total now)
    DomainManager::createDomain('newdomain.localhost', $tenant);

    Livewire::test(DomainsRelationManager::class, [
        'ownerRecord' => $tenant,
        'pageClass' => EditTenant::class,
    ])->assertOk()
        ->assertCanSeeTableRecords($tenant->domains)
        ->assertCountTableRecords(2);
});

test('domains can be created using the domain manager', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(DomainsRelationManager::class, [
        'ownerRecord' => $tenant,
        'pageClass' => EditTenant::class,
    ])->callAction(TestAction::make('createDomain')->table(), ['domain' => 'newdomain.localhost'])
        ->assertHasNoFormErrors();

    expect(Domain::firstWhere('domain', 'newdomain.localhost'))->not()->toBeNull();
});

test('domains can be deleted using the domain manager', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    $domain = DomainManager::createDomain('deleteme.localhost', $tenant);

    Livewire::test(DomainsRelationManager::class, [
        'ownerRecord' => $tenant,
        'pageClass' => EditTenant::class,
    ])
        ->callAction(TestAction::make('delete')->table($domain))
        ->assertHasNoFormErrors();

    expect(Domain::find($domain->id))->toBeNull();
});

test('making domains primary using the domain manager works correctly', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    // Create a secondary domain
    $newDomain = DomainManager::createDomain('newprimary.localhost', $tenant);
    $newDomain->refresh(); // Refresh to get is_primary attribute
    $oldPrimary = $tenant->refresh()->primary_domain;

    expect($oldPrimary->is_primary)->toBeTrue();
    expect($newDomain->is_primary)->toBeFalse();

    Livewire::test(DomainsRelationManager::class, [
        'ownerRecord' => $tenant,
        'pageClass' => EditTenant::class,
    ])
        ->callAction(TestAction::make('makePrimary')->table($newDomain))
        ->assertHasNoFormErrors();

    // The new domain is now primary
    expect($newDomain->refresh()->is_primary)->toBeTrue();
    // The old primary domain is not primary anymore
    expect($oldPrimary->refresh()->is_primary)->toBeFalse();
});

test('fallback domain can be updated using the domain manager', function () {
    $tenant = $this->createTenant(['email' => 'foo@admin.test', 'company' => 'acme']);

    Livewire::test(DomainsRelationManager::class, [
        'ownerRecord' => $tenant,
        'pageClass' => EditTenant::class,
    ])
        ->callAction(TestAction::make('storeFallback')->table(), ['domain' => 'newfallback'])
        ->assertHasNoFormErrors();

    // Fallback updated
    $newFallback = $tenant->refresh()->fallback_domain;
    expect($newFallback->domain)->toBe('newfallback');
    expect($newFallback->is_fallback)->toBeTrue();
});
