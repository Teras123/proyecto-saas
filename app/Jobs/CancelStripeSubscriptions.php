<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Central\Tenant;

/**
 * Cancel the tenant's subscriptions in Stripe, so that the customer isn't charged after the tenant is deleted.
 * The Stripe customer is kept, along with its invoices and payment history.
 */
class CancelStripeSubscriptions
{
    public function __construct(
        protected Tenant $tenant,
    ) {}

    public function handle(): void
    {
        if (! $this->tenant->hasStripeId()) {
            return;
        }

        $stripe = $this->tenant->stripe();

        // List the customer's subscriptions in Stripe (Stripe leaves out the canceled ones).
        // The local subscription records aren't used since they can be out of sync, e.g. after a missed webhook.
        $subscriptions = $stripe->subscriptions->all(['customer' => $this->tenant->stripe_id]);

        // all() returns only the first page of results, autoPagingIterator() fetches the remaining pages
        foreach ($subscriptions->autoPagingIterator() as $subscription) {
            $stripe->subscriptions->cancel($subscription->id);

            // Cashier's webhook can't find a deleted tenant, so mark the local record as canceled here
            $this->tenant->subscriptions()->firstWhere('stripe_id', $subscription->id)?->markAsCanceled();
        }
    }
}
