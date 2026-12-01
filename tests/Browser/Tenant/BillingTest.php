<?php

declare(strict_types=1);

beforeEach(function () {
    config(['cashier.currency' => 'usd']);
});

test('subscription banner shows warning when stripe keys are not configured', function () {
    config(['cashier.key' => null]);

    tenantVisit('/settings/billing')
        ->assertSee('No Stripe keys have been set.');
});

test('subscription banner shows warning when stripe customer does not exist', function () {
    tenantVisit('/settings/billing')
        ->assertSee("Stripe customer doesn't exist.");
})->skip(fn () => ! env('STRIPE_KEY'));

test('billing buttons are disabled when stripe is not configured', function () {
    config(['cashier.key' => null]);

    tenantVisit('/settings/billing')
        ->assertButtonDisabled('#save-subscription-plan')
        ->assertButtonDisabled('#save-billing-address');
});

test('billing buttons are enabled when stripe is configured', function () {
    tenant()->createOrGetStripeCustomer();

    tenantVisit('/settings/billing')
        ->assertButtonEnabled('#save-subscription-plan')
        ->assertButtonEnabled('#save-billing-address');
})->skip(fn () => ! env('STRIPE_KEY'));

test('subscription plans are listed', function () {
    $page = tenantVisit('/settings/billing');

    foreach (config('saas.plans') as $plan) {
        $page->assertSeeIn('#subscription-plan-selection', $plan);
    }
});

test('billing address can be updated', function () {
    tenant()->createOrGetStripeCustomer();

    expect(tenant()->asStripeCustomer()->address)->toBeNull();

    tenantVisit('/settings/billing')
        // All input fields are present
        ->assertVisible('#line1')
        ->assertVisible('#line2')
        ->assertVisible('#city')
        ->assertVisible('#postal-code')
        ->assertVisible('#country')
        ->assertVisible('#state')
        // Address can be updated
        ->type('#line1', '456 Main Street')
        ->type('#city', 'San Francisco')
        ->click('#save-billing-address')
        ->assertNoSmoke()
        ->assertSee('updated.');

    $billingAddress = tenant()->fresh()->asStripeCustomer()->address;

    expect($billingAddress?->line1)->toBe('456 Main Street');
    expect($billingAddress?->city)->toBe('San Francisco');
})->skip(fn () => ! env('STRIPE_KEY'));

test('subscription plan can be selected and saved', function () {
    tenant()->createOrGetStripeCustomer();
    // Testing Stripe card
    tenant()->updateDefaultPaymentMethod('pm_card_visa');

    $planStripeId = array_keys(config('saas.plans'))[0];

    expect(tenant()->plan_name)->toBeNull();

    tenantVisit('/settings/billing')
        ->click('#opt_' . $planStripeId)
        ->click('#save-subscription-plan')
        ->assertNoSmoke()
        ->assertSee('updated.')
        ->assertVisible('#show-cancel-modal');

    expect(tenant()->fresh()->plan_name)->toBe(config('saas.plans.' . $planStripeId));
})->skip(fn () => ! env('STRIPE_KEY'));

test('subscription can be canceled', function () {
    $planId = array_keys(config('saas.plans'))[0];
    $planName = config('saas.plans.' . $planId);

    tenant()->createOrGetStripeCustomer();
    tenant()->updateDefaultPaymentMethod('pm_card_visa');
    tenant()->newSubscription('default', $planId)->create();

    tenantVisit('/settings/billing')
        ->click('#show-cancel-modal')
        ->select('#cancel-reason', config('saas.cancelation_reasons')[0])
        ->click('#cancel-subscription-button')
        ->assertNoSmoke()
        ->assertSee($planName . ' (most recently used)');

    expect(tenant()->fresh()->subscription()->canceled())->toBeTrue();
})->skip(fn () => ! env('STRIPE_KEY'));

test('subscription can be resumed after cancelation', function () {
    $planId = array_keys(config('saas.plans'))[0];
    $planName = config('saas.plans.' . $planId);

    tenant()->createOrGetStripeCustomer();
    tenant()->updateDefaultPaymentMethod('pm_card_visa');
    $subscription = tenant()->newSubscription('default', $planId)->create();
    $subscription->cancel();

    tenantVisit('/settings/billing')
        ->assertSee($planName . ' (most recently used)')
        ->click('#resume-subscription')
        ->assertNoSmoke()
        ->assertSee($planName)
        ->assertDontSee($planName . ' (most recently used)');

    expect(tenant()->fresh()->subscription()->canceled())->toBeFalse();
})->skip(fn () => ! env('STRIPE_KEY'));

test('upcoming payment shows a message when there is no upcoming payment', function () {
    config(['cashier.key' => null]);

    tenantVisit('/settings/billing')
        ->assertSee('No upcoming payment.');
});

test('payment method section shows warning when stripe is not configured', function () {
    config(['cashier.key' => null]);

    tenantVisit('/settings/billing')
        ->assertSee('No Stripe keys set. Set your Stripe keys to enable payment processing.');
});

test('payment method can be updated', function () {
    tenant()->createOrGetStripeCustomer();

    tenantVisit('/settings/billing')
        ->assertSee('No payment method set yet.')
        ->type('#card-holder-name', 'Taylor Otwell')
        // With Link enabled in Stripe, the card element also renders a Link button iframe after the card inputs
        ->withinFrame('#card-element iframe >> nth=0', function ($card) {
            $card->type('cardnumber', '4242424242424242')
                ->type('exp-date', '12 / 34')
                ->type('cvc', '123')
                ->type('postal', '12345');
        })
        ->click('Update payment method')
        ->assertNoSmoke()
        ->assertSee('Visa ending in 4242');

    expect(tenant()->fresh()->hasDefaultPaymentMethod())->toBeTrue();
})->skip(fn () => ! env('STRIPE_KEY'));

test('subscribed tenants see the upcoming payment and their invoices', function () {
    tenant()->createOrGetStripeCustomer();
    tenant()->updateDefaultPaymentMethod('pm_card_visa');
    tenant()->newSubscription('default', array_keys(config('saas.plans'))[0])->create();

    tenantVisit('/settings/billing')
        ->assertSee(tenant()->upcomingInvoice()->date()->format('M d, Y'))
        ->assertSee(tenant()->invoices()->first()->number);
})->skip(fn () => ! env('STRIPE_KEY'));
