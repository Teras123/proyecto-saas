<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant as Controllers;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\OwnerOnly;
use App\Livewire\Tenant\ApplicationInfo;
use App\Livewire\Tenant\CreatePost;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'web',
    \Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain::class,
    \Stancl\Tenancy\Middleware\PreventAccessFromUnwantedDomains::class,
    \Stancl\Tenancy\Middleware\ScopeSessions::class,
])->group(function () {
    Route::name('tenant.')
        ->group(function () {
            Route::group([
                'namespace' => 'Laravel\Fortify\Http\Controllers',
                'domain' => config('fortify.domain', null),
                'prefix' => config('fortify.prefix'),
            ], base_path('vendor/laravel/fortify/routes/routes.php'));

            Route::get('/impersonate/{token}', [Controllers\ImpersonationController::class, 'impersonate'])->name('impersonation.impersonate');

            Route::post('/ploi/webhook/certificateIssued', [Controllers\PloiWebhookController::class, 'certificateIssued'])->name('ploi.certificate.issued');
            Route::post('/ploi/webhook/certificateRevoked', [Controllers\PloiWebhookController::class, 'certificateRevoked'])->name('ploi.certificate.revoked');

            Route::get('/', function () {
                return view('welcome');
            })->name('home');

            Route::middleware([
                'auth:web',
                'verified',
            ])->group(function () {
                Route::get('/dashboard', function () {
                    return view('dashboard');
                })->name('dashboard');

                Route::post('/dismiss-impersonation-banner', [Controllers\ImpersonationController::class, 'dismissBanner'])->name('impersonation.dismiss');
                Route::post('/stop-impersonating', [Controllers\ImpersonationController::class, 'stopImpersonating'])->name('impersonation.stop');

                require base_path('routes/settings.php');

                Route::name('posts.')->middleware(CheckSubscription::class)->group(function () {
                    Route::get('/posts', [Controllers\PostController::class, 'index'])->name('index');
                    Route::get('/posts/create', CreatePost::class)->name('create');
                    Route::get('/posts/{post}', [Controllers\PostController::class, 'show'])->name('show');
                    Route::delete('/posts/delete/{post}', [Controllers\PostController::class, 'destroy'])->name('delete');
                });

                Route::middleware(OwnerOnly::class)->group(function () {
                    Route::get('/settings/billing', [Controllers\BillingController::class, 'show'])->name('settings.billing');
                    Route::get('/settings/billing/invoice/{id}/download', [Controllers\BillingController::class, 'downloadInvoice'])->name('invoice.download');

                    Route::view('/settings/domains', 'tenant.settings.domains')->name('settings.domains');
                    Route::get('/settings/application', ApplicationInfo::class)->name('settings.application');
                });
            });

            // Example API route:
            // Route::middleware(['api'])->prefix('api')->group(function () {
            //     // E.g. GET http://foo.localhost:8000/api/tenant will return the company of a tenant that has the 'foo' subdomain
            //     Route::get('/tenant', fn () => ['tenant_company' => tenant()->company]);
            // });
        });
});
