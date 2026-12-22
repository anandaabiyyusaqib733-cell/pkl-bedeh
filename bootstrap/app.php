<?php

use App\Modules\Auth\Services\RoleDashboardRedirector;
use App\Modules\Authorization\Http\Middleware\EnsureActiveAccount;
use App\Modules\Authorization\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway terminates TLS at its edge and forwards plain HTTP.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureActiveAccount::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();
            $destination = $user?->is_active
                ? app(RoleDashboardRedirector::class)->destination($user)
                : null;

            if ($destination === null) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return route('login');
            }

            return $destination;
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
