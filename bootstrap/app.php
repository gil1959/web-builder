<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(function () {
            if (auth()->check() && auth()->user()->isAdmin()) {
                return route('admin.dashboard');
            }
            return route('dashboard');
        });

        $middleware->web(
            prepend: [
                \App\Http\Middleware\ServeCustomDomainOrSubdomain::class,
            ],
            append: [
                \App\Http\Middleware\TrackVisitorMiddleware::class,
                \App\Http\Middleware\HandleInertiaRequests::class,
            ]
        );

        $middleware->validateCsrfTokens(except: [
            'projects',
            'projects/*',
            'workspace/*',
            'workspace/*/chat',
            'workspaces/*',
            'live/*',
            'admin/ai-providers/test-connection',
            'admin/ai-providers/fetch-live-models',
            'admin/smtp/test',
            'admin/settings/integration/smtp-test',
            'push/subscribe',
            'push/unsubscribe',
        ]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdminRole::class,
            'pro.plan' => \App\Http\Middleware\EnsureProPlan::class,
            'sufficient.credits' => \App\Http\Middleware\EnsureSufficientAiCredits::class,
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
