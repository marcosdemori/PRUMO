<?php

namespace App\Providers;

use App\Services\PermissionService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone', 'America/Sao_Paulo'));
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));
            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip|'.$request->ip()),
            ];
        });
        RateLimiter::for('mobile-auth', function (Request $request) {
            $email=Str::lower(trim((string)$request->input('email')));
            return [Limit::perMinute(6)->by($email.'|'.$request->ip()),Limit::perMinute(30)->by('mobile-ip|'.$request->ip())];
        });
        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));
            return [
                Limit::perMinute(3)->by('password|'.$email.'|'.$request->ip()),
                Limit::perMinute(10)->by('password-ip|'.$request->ip()),
            ];
        });
        Blade::if('prumoPermission', fn (string $permission): bool => app(PermissionService::class)->allows(auth()->user(), $permission));
    }
}
