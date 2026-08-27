<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTenantAccess;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\AuditTenantMutation;
use App\Http\Middleware\AuthenticateClientApp;
use App\Http\Middleware\AuthenticateStaffApp;
use App\Http\Middleware\RequestContext;
use App\Http\Middleware\EnsureTrustedHost;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['webhooks/mercadopago']);
        $middleware->append(EnsureTrustedHost::class);
        $middleware->append(RequestContext::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'platform.admin' => EnsurePlatformAdmin::class,
            'tenant.access' => EnsureTenantAccess::class,
            'permission' => EnsurePermission::class,
            'tenant.audit' => AuditTenantMutation::class,
            'client.app' => AuthenticateClientApp::class,
            'staff.app' => AuthenticateStaffApp::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $errors = $exception->errors();
            $first = collect($errors)->flatten()->first();

            return response()->json([
                'message' => is_string($first) && $first !== '' ? $first : 'Confira os dados informados e tente novamente.',
                'errors' => $errors,
                'request_id' => $request->attributes->get('request_id'),
            ], $exception->status);
        });
        $exceptions->render(function (QueryException $exception, Request $request) {
            if (config('app.env') !== 'local') {
                return null;
            }

            $message = $exception->getMessage();
            $databaseAuthFailure = str_contains($message, 'auth_gssapi_client')
                || str_contains($message, 'authentication method unknown to the client')
                || str_contains($message, 'SQLSTATE[HY000] [1045]');

            if (! $databaseAuthFailure || ! $request->expectsHtml()) {
                return null;
            }

            return response()->view('errors.database', status: 503);
        });
    })->create();
