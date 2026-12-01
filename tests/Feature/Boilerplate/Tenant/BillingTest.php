<?php

declare(strict_types=1);

use App\BillingManager;
use App\Livewire\Tenant\PaymentMethod;
use App\Livewire\Tenant\SubscriptionPlan;
use App\Models\Central\SubscriptionCancelation;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Livewire\Livewire;

beforeEach(function () {
    config(['cashier.currency' => 'usd']);

    if (env('STRIPE_KEY')) {
        tenant()->createAsStripeCustomer();
    }
})->skip(fn () => ! env('STRIPE_KEY'));

test('getCreditBalance retrieves the tenant credit balance correctly', function () {
    expect(tenant()->getCreditBalance())->toBe('0.00 USD');

    tenant()->creditBalance(5041);

    expect(tenant()->getCreditBalance())->toBe('50.41 USD');

    tenant()->debitBalance(10041);

    expect(tenant()->getCreditBalance())->toBe('-50.00 USD');
});

test('updating tenant email also updates the stripe customer email', function () {
    $tenant = tenant();

    $tenant->update([
        'email' => 'new@email.test',
    ]);

    expect($tenant->asStripeCustomer()->email)->toBe($tenant->email);
});

test('deleting a tenant cancels its stripe subscriptions', function () {
    $tenant = $this->createTenant();
    $tenant->createAsStripeCustomer();
    $tenant->updateDefaultPaymentMethod('pm_card_visa');

    $subscription = $tenant->newSubscription('default', array_keys(config('saas.plans'))[0])->create();

    $tenant->delete();

    expect($tenant->stripe()->subscriptions->retrieve($subscription->stripe_id)->status)->toBe('canceled');
    expect($subscription->fresh()->ended())->toBeTrue();
    expect($tenant->asStripeCustomer()->isDeleted())->toBeFalse();
});

test('updating payment method via the livewire component works', function () {
    $owner = tenant()->getAdmin();

    $this->actingAs($owner);

    expect(tenant()->hasDefaultPaymentMethod())->toBeFalse();

    Livewire::test(PaymentMethod::class)
        ->set('paymentMethod', 'pm_card_visa')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('payment-method-updated');

    expect(tenant()->hasDefaultPaymentMethod())->toBeTrue();
});

test('tenant subscription can be managed using the SubscriptionPlan livewire component', function () {
    $owner = tenant()->getAdmin();

    $this->actingAs($owner);

    expect(tenant()->subscription())->toBeNull();

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    // New subscription
    Livewire::test(SubscriptionPlan::class)
        ->set('plan', array_keys(config('saas.plans'))[0])
        ->call('updatePlan')
        ->assertHasNoErrors()
        ->assertDispatched('subscription-updated')
        ->assertSeeHtml('show-cancel-modal')
        ->assertDontSeeHtml('resume-subscription');

    expect(tenant()->subscription()->stripe_price)->toBe(array_keys(config('saas.plans'))[0]);

    // Switch to another plan
    Livewire::test(SubscriptionPlan::class)
        ->set('plan', $latestPlan = array_keys(config('saas.plans'))[1])
        ->call('updatePlan')
        ->assertHasNoErrors()
        ->assertDispatched('subscription-updated')
        ->assertSeeHtml('show-cancel-modal');

    expect(tenant()->subscription()->stripe_price)->toBe($latestPlan);

    // Cancel subscription
    Livewire::test(SubscriptionPlan::class)
        ->set('cancelationReason', 'foo')
        ->call('cancel')
        ->assertHasNoErrors()
        ->assertDispatched('subscription-updated')
        ->assertDontSeeHtml('show-cancel-modal')
        ->assertSeeHtml('resume-subscription');

    expect(tenant()->subscription()->canceled())->toBeTrue();
    expect(SubscriptionCancelation::where('tenant_id', tenant()->id)->value('reason'))->toBe('foo');

    // Resume subscription
    Livewire::test(SubscriptionPlan::class)
        ->call('resume')
        ->assertHasNoErrors()
        ->assertDispatched('subscription-updated')
        ->assertSeeHtml('show-cancel-modal')
        ->assertDontSeeHtml('resume-subscription');

    $subscription = tenant()->subscription();

    expect($subscription->canceled())->toBeFalse();
    expect($subscription->stripe_price)->toBe($latestPlan);
});

test('tenants can subscribe again after their subscription ended', function () {
    $this->actingAs(tenant()->getAdmin());

    $plan = array_keys(config('saas.plans'))[0];

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    $endedSubscription = tenant()->newSubscription('default', $plan)->create();

    // Cashier's webhook clears the generic trial when a subscription is created.
    // Since tests don't receive webhooks, mimic the real behavior by clearing tenant's trial_ends_at here.
    tenant()->update(['trial_ends_at' => null]);

    $endedSubscription->cancelNow();

    expect(tenant()->subscribed())->toBeFalse();

    Livewire::test(SubscriptionPlan::class)
        ->assertDontSeeHtml('show-cancel-modal')
        ->assertDontSeeHtml('resume-subscription')
        ->set('plan', $plan)
        ->call('updatePlan')
        ->assertHasNoErrors()
        ->assertSeeHtml('show-cancel-modal');

    expect(tenant()->subscribed())->toBeTrue();
});

test('a subscription that has ended cannot be resumed', function () {
    $this->actingAs(tenant()->getAdmin());

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    tenant()->newSubscription('default', array_keys(config('saas.plans'))[0])->create()->cancel();

    $component = Livewire::test(SubscriptionPlan::class)->assertSeeHtml('resume-subscription');

    // The grace period ends while the billing page with the Resume button is still open
    tenant()->subscription()->cancelNow();

    $component->call('resume')
        ->assertDispatched('notify', type: 'danger', text: 'The subscription can no longer be resumed.')
        ->assertNotDispatched('subscription-updated')
        ->assertDontSeeHtml('resume-subscription');
});

test('only an active subscription can be canceled', function () {
    $this->actingAs(tenant()->getAdmin());

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    Livewire::test(SubscriptionPlan::class)
        ->set('cancelationReason', 'Too expensive')
        ->call('cancel')
        ->assertDispatched('notify', type: 'danger', text: 'No active subscription to cancel.')
        ->set('plan', array_keys(config('saas.plans'))[0])
        ->call('updatePlan')
        ->assertDispatched('notify', type: 'success', text: 'Subscription plan updated.');

    // Two billing pages open at the same time, both showing the Cancel button
    $firstTab = Livewire::test(SubscriptionPlan::class)->assertSeeHtml('show-cancel-modal');
    $secondTab = Livewire::test(SubscriptionPlan::class)->assertSeeHtml('show-cancel-modal');

    $firstTab->set('cancelationReason', 'Too expensive')
        ->call('cancel')
        ->assertDispatched('notify', type: 'success', text: 'Subscription canceled.');

    $secondTab->set('cancelationReason', 'Lacks features')
        ->call('cancel')
        ->assertDispatched('notify', type: 'danger', text: 'No active subscription to cancel.')
        ->assertNotDispatched('subscription-updated')
        ->assertSet('plan', '');

    expect(SubscriptionCancelation::where('tenant_id', tenant()->id)->pluck('reason')->all())->toBe(['Too expensive']);
});

test('stripe api exceptions are handled by showing error messages', function () {
    $this->actingAs(tenant()->getAdmin());

    $plans = array_keys(config('saas.plans'));

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    $subscription = tenant()->newSubscription('default', $plans[0])->create();

    // End the subscription in Stripe without updating the local record, so Stripe rejects all further changes
    tenant()->stripe()->subscriptions->cancel($subscription->stripe_id);

    Livewire::test(SubscriptionPlan::class)
        ->set('cancelationReason', 'foo')
        ->call('cancel')
        ->assertDispatched('notify', type: 'danger', text: 'Canceling subscription failed.')
        ->assertNotDispatched('subscription-updated')
        ->set('plan', $plans[1])
        ->call('updatePlan')
        ->assertDispatched('notify', type: 'danger', text: 'Updating subscription plan failed.')
        ->assertNotDispatched('subscription-updated');

    // The subscription has no ends_at, so it's not on its grace period -- set it so that we can attempt to resume it
    tenant()->subscription()->update(['ends_at' => now()->addMonth()]);

    Livewire::test(SubscriptionPlan::class)
        ->call('resume')
        ->assertDispatched('notify', type: 'danger', text: 'Resuming subscription failed.')
        ->assertNotDispatched('subscription-updated');

    expect(SubscriptionCancelation::where('tenant_id', tenant()->id)->exists())->toBeFalse();
    expect(tenant()->subscription()->stripe_price)->toBe($plans[0]);
});

test('tenant is redirected to the cashier payment page when the subscription payment needs confirmation', function () {
    $this->actingAs(tenant()->getAdmin());

    // Without a trial, the subscription is charged right away
    tenant()->update(['trial_ends_at' => now()->subDay()]);
    tenant()->updateDefaultPaymentMethod('pm_card_authenticationRequired');

    $component = Livewire::test(SubscriptionPlan::class)
        ->set('plan', array_keys(config('saas.plans'))[0])
        ->call('updatePlan');

    $subscription = tenant()->subscriptions()->first();

    expect($subscription->incomplete())->toBeTrue();

    $component->assertRedirectToRoute('cashier.payment', [
        $subscription->latestPayment()->id,
        'redirect' => route('tenant.settings.billing'),
    ]);
});

// Can happen when a card gets declined during the initial payment for the subscription
test('choosing the current plan redirects to the cashier payment page when the subscription payment is incomplete', function () {
    $this->actingAs(tenant()->getAdmin());

    $plans = array_keys(config('saas.plans'));

    tenant()->update(['trial_ends_at' => now()->subDay()]);
    tenant()->updateDefaultPaymentMethod('pm_card_chargeCustomerFail');

    expect(fn () => tenant()->newSubscription('default', $plans[0])->create())->toThrow(IncompletePayment::class);

    $subscription = tenant()->subscription();

    expect($subscription->incomplete())->toBeTrue();

    Livewire::test(SubscriptionPlan::class)
        ->set('plan', $plans[0])
        ->call('updatePlan')
        ->assertRedirectToRoute('cashier.payment', [
            $subscription->latestPayment()->id,
            'redirect' => route('tenant.settings.billing'),
        ]);

    expect(tenant()->subscriptions()->count())->toBe(1);
});

// Can happen when the card was declined during the most recent payment for plan A, and the customer tries to switch to plan B
test('choosing a different plan shows an error when the payment for the current plan is incomplete', function () {
    $this->actingAs(tenant()->getAdmin());

    $plans = array_keys(config('saas.plans'));

    tenant()->update(['trial_ends_at' => now()->subDay()]);
    tenant()->updateDefaultPaymentMethod('pm_card_chargeCustomerFail');

    expect(fn () => tenant()->newSubscription('default', $plans[0])->create())->toThrow(IncompletePayment::class);

    Livewire::test(SubscriptionPlan::class)
        ->set('plan', $plans[1])
        ->call('updatePlan')
        ->assertNoRedirect()
        ->assertDispatched('notify', type: 'danger', text: 'Your ' . tenant()->plan_name . " subscription hasn't been paid. Please complete its payment before changing the plan.");

    expect(tenant()->subscriptions()->count())->toBe(1);
    expect(tenant()->subscription()->stripe_price)->toBe($plans[0]);
});

// When the subscription is past due (renewal payments failed) and reaches a new renewal period where Stripe
// issues a new invoice, that invoice is in the draft stage (not yet charged), and the customer tries selecting a plan.
// This shouldn't happen with default settings since Stripe gives up on a subscription after 2 weeks and we bill monthly.
test('choosing any plan shows an error when the past due subscription has no payment yet', function () {
    $this->actingAs(tenant()->getAdmin());

    $plans = array_keys(config('saas.plans'));

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    // The trial's $0 invoice has no payment, like the next renewal invoice of a past due subscription while it's a draft
    $subscription = tenant()->newSubscription('default', $plans[0])->trialUntil(now()->addDay())->create();
    $subscription->update(['stripe_status' => 'past_due']);

    expect($subscription->latestPayment())->toBeNull();

    // Same plan as current plan
    Livewire::test(SubscriptionPlan::class)
        ->set('plan', $plans[0])
        ->call('updatePlan')
        ->assertNoRedirect()
        ->assertDispatched('notify', type: 'danger', text: 'Your ' . tenant()->plan_name . " subscription hasn't been paid yet. Please try again later.");

    // Different plan
    Livewire::test(SubscriptionPlan::class)
        ->set('plan', $plans[1])
        ->call('updatePlan')
        ->assertNoRedirect()
        ->assertDispatched('notify', type: 'danger', text: 'Your ' . tenant()->plan_name . " subscription hasn't been paid. Please complete its payment before changing the plan.");

    expect(tenant()->subscriptions()->count())->toBe(1);
});

test('the subscription plan cannot be updated while it is being updated by another request', function () {
    $this->actingAs(tenant()->getAdmin());

    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    // The lock is held by a request that hasn't finished yet
    Cache::lock('subscription-update')->get(function () {
        Livewire::test(SubscriptionPlan::class)
            ->set('plan', array_keys(config('saas.plans'))[0])
            ->call('updatePlan')
            ->assertDispatched('notify', type: 'danger', text: 'Your subscription plan is already being updated.')
            ->assertNotDispatched('subscription-updated');
    });

    expect(tenant()->subscriptions()->count())->toBe(0);
});

test('the subscription banner links to the cashier payment page when the subscription payment is incomplete', function () {
    tenant()->update(['trial_ends_at' => now()->subDay()]);
    tenant()->updateDefaultPaymentMethod('pm_card_chargeCustomerFail');

    expect(fn () => tenant()->newSubscription('default', array_keys(config('saas.plans'))[0])->create())->toThrow(IncompletePayment::class);

    $paymentPageUrl = BillingManager::paymentPageUrl(tenant()->subscription()->latestPayment()->id);

    expect(BillingManager::getSubscriptionBannerProps(tenant())['htmlMessage'])->toContain(e($paymentPageUrl));

    // The admin panel only shows the status, paying is up to the tenant
    $adminMessage = tenancy()->central(fn ($tenant) => BillingManager::getSubscriptionBannerProps($tenant)['htmlMessage']);

    expect($adminMessage)
        ->toContain("The tenant's " . tenant()->plan_name . " subscription <strong>hasn't been paid</strong>.")
        ->not()->toContain(e($paymentPageUrl));
});

test('the billing page works when the subscribed price is no longer in the plans', function () {
    $this->actingAs(tenant()->getAdmin());

    $plans = config('saas.plans');
    $price = array_key_first($plans);

    tenant()->updateDefaultPaymentMethod('pm_card_visa');
    tenant()->newSubscription('default', $price)->create();

    // E.g. the price was replaced with a new one created in Stripe, the subscription still uses the old one
    $plans['price_new'] = $plans[$price];
    unset($plans[$price]);
    config(['saas.plans' => $plans]);

    $this->withoutExceptionHandling()->get(route('tenant.settings.billing'))
        ->assertOk();

    expect(BillingManager::getSubscriptionBannerProps(tenant())['htmlMessage'])
        ->toContain("You're subscribed to the <strong>Legacy plan ({$price})</strong> plan.");
});

test('the upcoming payment and the invoices show the amount due', function () {
    tenant()->updateDefaultPaymentMethod('pm_card_visa');
    tenant()->newSubscription('default', array_key_first(config('saas.plans')))->create();

    // Credit only pays invoices in the same currency
    $upcoming = tenant()->upcomingInvoice();
    $currency = $upcoming->asStripeInvoice()->currency;
    tenant()->creditBalance($upcoming->rawAmountDue() + 1000, options: ['currency' => $currency]);

    $paidFromCredit = tenant()->invoiceFor('foo', 500);
    $nothingDue = Cashier::formatAmount(0, $currency);

    // The remaining credit is higher than the next payment, so the customer doesn't have to pay anything
    expect(BillingManager::getUpcomingPaymentProps(tenant())['invoice']['amountDue'])->toBe($nothingDue);

    $invoices = collect(BillingManager::formatInvoices(BillingManager::tenantInvoices(tenant())));

    expect($invoices->firstWhere('id', $paidFromCredit->id)['amountDue'])->toBe($nothingDue);
});

test('owners can download their invoices', function () {
    tenant()->updateDefaultPaymentMethod('pm_card_visa');
    $invoice = tenant()->invoiceFor('foo', 500);

    $this->actingAs(tenant()->getAdmin());

    $this->get(route('tenant.invoice.download', $invoice->id))
        ->assertRedirectContains('pay.stripe.com/invoice/');
});

test('invoices of other tenants cannot be downloaded', function () {
    $otherTenant = $this->createTenant(createStripeCustomer: true);
    $otherTenant->updateDefaultPaymentMethod('pm_card_visa');
    $invoice = $otherTenant->invoiceFor('foo', 500);

    $this->actingAs(tenant()->getAdmin());

    $this->get(route('tenant.invoice.download', $invoice->id))
        ->assertForbidden();
});

test('draft invoices are not listed and cannot be downloaded', function () {
    // Stripe creates invoices as drafts, and only finalized invoices have a PDF
    $draft = tenant()->createInvoice();
    $finalized = tenant()->createInvoice()->finalize();

    expect(tenant()->invoicesIncludingPending()->map(fn ($invoice) => $invoice->id))->toContain($draft->id);
    expect(array_map(fn ($invoice) => $invoice->id, BillingManager::tenantInvoices(tenant())))
        ->toContain($finalized->id)
        ->not()->toContain($draft->id);

    $this->actingAs(tenant()->getAdmin());

    $this->get(route('tenant.invoice.download', $draft->id))->assertNotFound();
});
