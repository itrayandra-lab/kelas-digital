<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\RolePermissionMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'course.access' => \App\Http\Middleware\EnsureCourseAccess::class,
            'role.permission' => RolePermissionMiddleware::class,
        ]);

        // Only Cloudflare (https://www.cloudflare.com/ips) may say who the visitor is. Trusting everyone let any
        // client fake its IP in X-Forwarded-For and walk past the login and chat limits.
        $middleware->trustProxies(at: [
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
            '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
            '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
            '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
            '2a06:98c0::/29', '2c0f:f248::/32',
        ]);

        // AuthenticateSession signs out other sessions once a password changes (SSO takes over an account by resetting it).
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class, \Illuminate\Session\Middleware\AuthenticateSession::class]);

        $middleware->validateCsrfTokens(except: [
            'payment/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
