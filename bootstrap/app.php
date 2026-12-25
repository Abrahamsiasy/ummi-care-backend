<?php

use App\Exceptions\DomainException;
use App\Exceptions\DuplicateMotherFound;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->appendToGroup('web', EnsurePasswordChanged::class);
        $middleware->validateCsrfTokens(except: [
            'webhooks/sms/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (DomainException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                $payload = ['message' => $e->getMessage(), 'errors' => []];
                if ($e instanceof DuplicateMotherFound) {
                    $payload['candidates'] = $e->candidates;
                }
                if ($e->getMessage() === __('api.device_revoked')) {
                    $payload['code'] = 'device_revoked';
                }

                return response()->json($payload, $e->status);
            }

            if ($e->status === 403) {
                abort(403, $e->getMessage());
            }

            return back()->with('error', $e->getMessage());
        });
    })->create();
