<?php

declare(strict_types=1);

use App\Filament\Central\Resources\Tenants\TenantResource;
use App\Http\Controllers\Central as Controllers;
use Illuminate\Support\Facades\Route;

foreach (config('tenancy.identification.central_domains') as $domain) {
    Route::domain($domain)->group(function () {
        Route::view('/', 'central.landing')->name('home');

        Route::name('central.')->group(function () {
            Route::get('/register', [Controllers\RegisterTenantController::class, 'show'])->name('register');
            Route::post('/register/submit', [Controllers\RegisterTenantController::class, 'submit'])->name('register.submit')
                ->middleware('throttle:create-tenant');

            Route::get('/login', [Controllers\LoginTenantController::class, 'show'])->name('login');
            Route::post('/login/submit', [Controllers\LoginTenantController::class, 'submit'])->name('login.submit');
        });

        Route::name('admin.')->group(function () {
            Route::get('/admin/login', [Controllers\Admin\AuthController::class, 'show'])->name('login');
            Route::post('/admin/login/submit', [Controllers\Admin\AuthController::class, 'login'])->name('login.submit');
            Route::get('/admin/return-from-impersonation', [Controllers\Admin\AuthController::class, 'returnFromImpersonation'])
                ->name('return-from-impersonation');

            Route::middleware('auth:admin')->group(function () {
                Route::post('/logout', [Controllers\Admin\AuthController::class, 'logout'])->name('logout');

                Route::get('/admin/redirect/tenants', fn () => redirect(TenantResource::getUrl()))->name('tenants.index');
            });
        });
    });
}
