<?php

use App\Http\Middleware\AuthenticatePlatformOwner;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\EnsureCustomerUser;
use App\Http\Middleware\EnsureOnboardingCompleted;
use App\Http\Middleware\EnsureTenantSubscriptionActive;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SetLocale::class,
            SecurityHeaders::class,
            IdentifyTenant::class,
        ]);

        $middleware->priority([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            AuthenticatesRequests::class,
            ThrottleRequests::class,
            ThrottleRequestsWithRedis::class,
            AuthenticatesSessions::class,
            IdentifyTenant::class,
            SubstituteBindings::class,
            Authorize::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdminUser::class,
            'customer' => EnsureCustomerUser::class,
            'permission' => CheckPermission::class,
            'platform.auth' => AuthenticatePlatformOwner::class,
            'tenant' => IdentifyTenant::class,
            'tenant.active' => EnsureTenantSubscriptionActive::class,
            'onboarded' => EnsureOnboardingCompleted::class,
            'module' => \App\Http\Middleware\EnsureTenantModuleEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
