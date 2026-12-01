<?php

declare(strict_types=1);

namespace App;

use App\Models\Central\Tenant;
use Carbon\CarbonInterface;
use Closure;
use Laravel\Cashier\Invoice;

class BillingManager
{
    public static function stripeKeySet(): bool
    {
        return (bool) config('cashier.key');
    }

    public static function tenantHasStripeId(Tenant $tenant): bool
    {
        return $tenant->hasStripeId();
    }

    public static function tenantCanUseStripe(Tenant $tenant): bool
    {
        return static::stripeKeySet() && static::tenantHasStripeId($tenant);
    }

    /**
     * The $address parameter contains validated address data.
     * The keys that should be present are:
     * - line1
     * - line2
     * - city
     * - country
     * - postal_code
     * - state
     */
    public static function updateAddress(Tenant $tenant, array $address): void
    {
        $tenant->updateStripeCustomer(['address' => $address]);
    }

    public static function adjustCredit(Tenant $tenant, float $amount): void
    {
        // Rounded, since floats aren't exact (0.29 * 100 is 28.999999999999996)
        $amount = (int) round($amount * 100);

        if ($amount > 0) {
            $tenant->creditBalance($amount, 'Credit added by admin');
        } else {
            $tenant->debitBalance(abs($amount), 'Credit removed by admin');
        }
    }

    /**
     * Tenant's invoices without drafts.
     *
     * Drafts aren't final yet (Stripe keeps a renewal invoice as a draft for about
     * an hour before charging the customer), and shouldn't be shown to the customer.
     */
    public static function tenantInvoices(Tenant $tenant): array
    {
        return $tenant->invoicesIncludingPending()
            ->reject(fn (Invoice $invoice) => $invoice->isDraft())
            ->values()
            ->all();
    }

    public static function formatInvoices(array $invoices): array
    {
        return array_map(fn (Invoice $invoice) => [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'paid' => $invoice->isPaid(),
            'void' => $invoice->isVoid(),
            'date' => static::formatDate($invoice->date()),
            'amountDue' => $invoice->amountDue(),
            'download' => route('tenant.invoice.download', $invoice->id),
        ], $invoices);
    }

    public static function paymentPageUrl(string $paymentId): string
    {
        return route('cashier.payment', [
            $paymentId,
            'redirect' => route('tenant.settings.billing'),
        ]);
    }

    public static function billingAddressValidationRules(): array
    {
        return [
            'line1' => 'nullable|string',
            'city' => 'nullable|string',
            'country' => 'nullable|string|size:2',
            'line2' => 'nullable|string',
            'postal_code' => 'nullable|string',
            'state' => 'nullable|string',
        ];
    }

    public static function creditBalanceValidationRules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'decimal:0,2', // The amount is converted to cents
                function (string $attribute, mixed $value, Closure $fail): void {
                    // Stripe rejects zero amounts (including e.g. 0.00 or -0)
                    if (is_numeric($value) && (float) $value === 0.0) {
                        $fail('The :attribute field must not be zero.');
                    }
                },
            ],
        ];
    }

    protected static function getCreditCardInfo(Tenant $tenant): ?array
    {
        $paymentMethod = $tenant->hasDefaultPaymentMethod() ? $tenant->defaultPaymentMethod() : null;

        if ($paymentMethod) {
            $card = $paymentMethod->asStripePaymentMethod()->card;

            return [
                'brand' => ucfirst($card->brand),
                'last4' => $card->last4,
            ];
        }

        return null;
    }

    protected static function getPaymentMethodMessage(Tenant $tenant): string
    {
        if (! static::stripeKeySet()) {
            return 'No Stripe keys set. Set your Stripe keys to enable payment processing.';
        }

        if (! static::tenantHasStripeId($tenant)) {
            return "Stripe customer doesn't exist. Create it using \$tenant->createAsStripeCustomer(), or create a new tenant.";
        }

        if ($creditCardInfo = static::getCreditCardInfo($tenant)) {
            return "{$creditCardInfo['brand']} ending in {$creditCardInfo['last4']}";
        }

        return 'No payment method set yet. Please add one below.';
    }

    protected static function formatDate(CarbonInterface $date): array
    {
        return [
            'datetime' => $date->format('Y-m-d'),
            'text' => $date->format('M d, Y'),
        ];
    }

    public static function getSubscriptionBannerProps(Tenant $tenant): array
    {
        $subscription = $tenant->subscription();
        $activeSubscription = false;

        // In the tenant app, the banner tells the tenant what to do. The admin panel only shows the status,
        // since choosing a plan or paying for the subscription is up to the tenant.
        $tenantApp = tenancy()->initialized;

        // The message is rendered as HTML, and a plan missing from saas.plans is named after its Stripe price ID
        $planName = e($tenant->plan_name);

        if (! static::stripeKeySet()) {
            $htmlMessage = 'No Stripe keys have been set.';
        } elseif (! static::tenantHasStripeId($tenant)) {
            $htmlMessage = "Stripe customer doesn't exist. Create it using \$tenant->createAsStripeCustomer(), or create a new tenant.";
        } elseif (! $tenant->subscribed()) {
            // Not subscribed
            if ($subscription?->hasIncompletePayment()) {
                // The payment was declined or needs confirmation (e.g. 3D Secure)
                if (! $tenantApp) {
                    $htmlMessage = "The tenant's {$planName} subscription <strong>hasn't been paid</strong>.";
                } elseif (request()->boolean('success')) {
                    // Cashier's payment page redirects back with ?success=true or false, plus ?message=... when there was an error.
                    // The webhook request that activates the subscription may arrive after the customer, so show the banner in green anyway.
                    $activeSubscription = true;
                    $htmlMessage = 'Your payment was <strong>successful</strong>. Your subscription will be activated in a moment, please refresh the page.';
                } else {
                    $htmlMessage = "Your {$planName} subscription <strong>hasn't been paid</strong>.";

                    if (request()->filled('message')) {
                        $htmlMessage .= ' ' . e(request('message'));
                    }

                    if ($payment = $subscription->latestPayment()) {
                        $htmlMessage .= ' Please <a href="' . e(static::paymentPageUrl($payment->id)) . '">confirm your payment</a> to keep using the application.
                            If your card was declined, also update your payment method below, so that it\'s used for future payments.';
                    }
                }
            } elseif ($tenant->onGenericTrial()) {
                $endsAt = static::formatDate($tenant->trial_ends_at);
                $time = "<time datetime=\"{$endsAt['datetime']}\">{$endsAt['text']}</time>";

                $htmlMessage = $tenantApp
                    ? "You're on trial until {$time}, <strong>but you haven't subscribed to any plan yet</strong>. Please do so now to continue using the application even after your trial ends."
                    : "The tenant is on trial until {$time}, <strong>but hasn't subscribed to any plan yet</strong>.";
            } else {
                $htmlMessage = $tenantApp
                    ? "You're <strong>not subscribed</strong>. If you wish to keep using the application, please <a href=\"#subscription-plan-selection\">choose a subscription plan below</a>."
                    : 'The tenant is <strong>not subscribed</strong>.';
            }
        } else {
            // Subscribed
            if ($subscription?->onGracePeriod()) {
                $endsAt = static::formatDate($subscription->ends_at);
                $time = "<time datetime=\"{$endsAt['datetime']}\">{$endsAt['text']}</time>";

                $htmlMessage = $tenantApp
                    ? "You're on a <strong>grace period</strong> until {$time}. If you wish to continue using the application after that date, please <strong>resubscribe</strong>."
                    : "The tenant is on a <strong>grace period</strong> until {$time}.";
            } else {
                // Active subscription
                $activeSubscription = true;
                $htmlMessage = $tenantApp
                    ? "You're subscribed to the <strong>{$planName}</strong> plan."
                    : "The tenant is subscribed to the <strong>{$planName}</strong> plan.";

                if ($subscription?->onTrial()) {
                    $endsAt = static::formatDate($subscription->trial_ends_at);
                    $time = "<time datetime=\"{$endsAt['datetime']}\">{$endsAt['text']}</time>";

                    $htmlMessage .= $tenantApp ? " You're also on trial until {$time}." : " The tenant is also on trial until {$time}.";
                }
            }
        }

        return [
            'htmlMessage' => $htmlMessage,
            'activeSubscription' => $activeSubscription,
        ];
    }

    public static function getUpcomingPaymentProps(Tenant $tenant): array
    {
        $invoice = static::tenantCanUseStripe($tenant) ? $tenant->upcomingInvoice() : null;

        return [
            'invoice' => $invoice ? [
                'amountDue' => $invoice->amountDue(),
                'date' => static::formatDate($invoice->date()),
            ] : null,
            'planName' => $tenant->plan_name,
            'creditCard' => static::getCreditCardInfo($tenant),
        ];
    }

    public static function getSubscriptionPlanProps(Tenant $tenant): array
    {
        $subscription = $tenant->subscription();

        return [
            'plans' => $plans = config('saas.plans'),
            'currentPlan' => [
                'price' => $price = $subscription?->stripe_price,
                // A price removed from saas.plans has no name
                'name' => $price ? ($plans[$price] ?? null) : null,
                'canceled' => $subscription?->canceled() ?? true,
            ],
            'cancelationReasons' => config('saas.cancelation_reasons'),
            'onGracePeriod' => $subscription?->onGracePeriod() ?? false, // Can the subscription be resumed?
            'onActiveSubscription' => $tenant->on_active_subscription,
            'tenantCanUseStripe' => static::tenantCanUseStripe($tenant),
        ];
    }

    public static function getPaymentMethodProps(Tenant $tenant): array
    {
        return [
            'paymentMethodMessage' => static::getPaymentMethodMessage($tenant),
            'tenantCanUseStripe' => $tenantCanUseStripe = static::tenantCanUseStripe($tenant),
            'intentClientSecret' => $tenantCanUseStripe ? $tenant->createSetupIntent()->client_secret : null,
            'stripeKey' => config('cashier.key'),
        ];
    }

    /**
     * Example:
     * [
     *    'currency' => 'USD',
     *    'credit' => '20.00',
     *    'tenantCanUseStripe' => true,
     * ]
     */
    public static function getCreditBalanceProps(Tenant $tenant): array
    {
        return [
            ...$tenant->getCreditBalance(returnFormatted: false, uppercaseCurrency: true),
            'tenantCanUseStripe' => static::tenantCanUseStripe($tenant),
        ];
    }
}
