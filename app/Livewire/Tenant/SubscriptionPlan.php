<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\BillingManager;
use App\Models\Central\SubscriptionCancelation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Livewire\Component;
use Stripe\Exception\ApiErrorException;

class SubscriptionPlan extends Component
{
    public $plan = '';

    public $cancelModalOpen = false;

    public $cancelationReason = '';

    public $otherReason = '';

    public function mount(): void
    {
        $this->refreshPlan();
    }

    public function canCancel(): bool
    {
        if ($this->cancelationReason === 'Other') {
            return $this->otherReason !== '';
        }

        return $this->cancelationReason !== '';
    }

    public function updatePlan()
    {
        if (! BillingManager::tenantCanUseStripe(tenant())) {
            return;
        }

        $this->validate([
            'plan' => ['required', Rule::in(array_keys(config('saas.plans')))],
        ]);

        // Make sure that two requests sent at the same time don't create two subscriptions
        $lock = Cache::lock('subscription-update', 60);

        if (! $lock->get()) {
            $this->dispatch('notify', type: 'danger', text: 'Your subscription plan is already being updated.');

            return;
        }

        try {
            return $this->changePlan();
        } finally {
            $lock->release();
        }
    }

    protected function changePlan()
    {
        $currentSubscription = tenant()->subscription();

        // A subscription with an incomplete payment (= the subscription's status is incomplete or past due) doesn't count
        // as subscribed, so choosing a plan would create a second subscription. Send the customer to pay the current one instead
        if ($currentSubscription?->hasIncompletePayment()) {
            // Don't send the customer to pay for a different plan than the one they chose
            if ($this->plan !== $currentSubscription->stripe_price) {
                $this->dispatch('notify', type: 'danger', text: 'Your ' . tenant()->plan_name . " subscription hasn't been paid. Please complete its payment before changing the plan.");

                return;
            }

            // The latest invoice has no payment yet, e.g. a renewal invoice
            // that Stripe keeps as a draft for about an hour before charging it
            if (! $payment = $currentSubscription->latestPayment()) {
                $this->dispatch('notify', type: 'danger', text: 'Your ' . tenant()->plan_name . " subscription hasn't been paid yet. Please try again later.");

                return;
            }

            return redirect(BillingManager::paymentPageUrl($payment->id));
        }

        if (! tenant()->hasDefaultPaymentMethod()) {
            $this->dispatch('notify', type: 'danger', text: 'No payment method set.');

            return;
        }

        try {
            if (tenant()->subscribed()) {
                tenant()->subscription()->swap($this->plan);
            } else {
                $subscription = tenant()->newSubscription('default', $this->plan);

                if (config('saas.trial_days') && tenant()->onGenericTrial()) {
                    $subscription->trialUntil(tenant()->trial_ends_at);
                }

                $subscription->create();

                // Cashier doesn't add the new subscription to the already loaded subscriptions relation,
                // so without this, the component would still see the tenant as unsubscribed
                tenant()->unsetRelation('subscriptions');
            }
        } catch (IncompletePayment $exception) {
            // The first payment was declined or needs confirmation (e.g. 3D Secure). The subscription
            // was created as incomplete, and the customer can pay or confirm it on Cashier's payment page.
            return redirect(BillingManager::paymentPageUrl($exception->payment->id));
        } catch (ApiErrorException $exception) {
            report($exception);

            $this->dispatch('notify', type: 'danger', text: 'Updating subscription plan failed.');

            return;
        }

        $this->dispatch('subscription-updated');
        $this->dispatch('notify', type: 'success', text: 'Subscription plan updated.');
    }

    public function cancel(): void
    {
        if (! BillingManager::tenantCanUseStripe(tenant())) {
            return;
        }

        if (! $this->canCancel()) {
            return;
        }

        if ($this->cancelationReason === 'Other') {
            $this->validate([
                'otherReason' => ['max:255'],
            ]);
        }

        $cancelationReason = $this->cancelationReason === 'Other' ? $this->otherReason : $this->cancelationReason;

        $this->cancelModalOpen = false;

        if (! tenant()->on_active_subscription) {
            // The page may be outdated, e.g. the subscription was already canceled in another tab
            $this->reset('plan');
            $this->dispatch('notify', type: 'danger', text: 'No active subscription to cancel.');

            return;
        }

        try {
            tenant()->subscription()->cancel();
        } catch (ApiErrorException $exception) {
            report($exception);

            $this->dispatch('notify', type: 'danger', text: 'Canceling subscription failed.');

            return;
        }

        SubscriptionCancelation::create([
            'tenant_id' => tenant()->id,
            'reason' => $cancelationReason,
        ]);

        $this->reset('plan', 'cancelationReason', 'otherReason');

        $this->dispatch('subscription-updated');
        $this->dispatch('notify', type: 'success', text: 'Subscription canceled.');
    }

    public function resume(): void
    {
        if (! BillingManager::tenantCanUseStripe(tenant())) {
            return;
        }

        if (! tenant()->subscription()?->onGracePeriod()) {
            // The page may be outdated, e.g. the grace period ended while it was open
            $this->dispatch('notify', type: 'danger', text: 'The subscription can no longer be resumed.');

            return;
        }

        try {
            tenant()->subscription()->resume();
        } catch (ApiErrorException $exception) {
            report($exception);

            $this->dispatch('notify', type: 'danger', text: 'Resuming subscription failed.');

            return;
        }

        $this->refreshPlan();

        $this->dispatch('subscription-updated');
        $this->dispatch('notify', type: 'success', text: 'Subscription resumed.');
    }

    protected function refreshPlan(): void
    {
        if (tenant()->on_active_subscription) {
            $this->plan = tenant()->subscription()->stripe_price;
        }
    }

    public function render(): View
    {
        return view('livewire.tenant.subscription-plan', BillingManager::getSubscriptionPlanProps(tenant()));
    }
}
