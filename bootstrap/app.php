<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function () {
            if (auth()->guard() instanceof Illuminate\Auth\SessionGuard && auth()->guard()->name === 'admin') {
                return route('admin.login');
            }

            return route(tenant() ? 'tenant.login' : 'central.login');
        });

        //
    })
    ->withSchedule(function (Schedule $schedule) {
        // Used with Forge
        // $schedule->command('forge:check-certificates')->everyMinute();
        // $schedule->command('forge:sync-databases')->everyMinute();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([
            TenantCouldNotBeIdentifiedException::class,
        ]);

        $exceptions->render(function (TenantCouldNotBeIdentifiedException $e) {
            return redirect(config('app.url'));
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
