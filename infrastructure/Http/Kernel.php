<?php

namespace Infrastructure\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Infrastructure\Lib\Constants;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        \Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode::class,
        \Infrastructure\Http\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \Infrastructure\Http\Middleware\Cors::class,
        \Infrastructure\Http\Middleware\TransformData::class,
        // \Infrastructure\Http\Middleware\GlobalSettings::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'api-base' => [
            'throttle:api',
            'bindings',
            'set.ecosystem',
        ],
        'api-protected' => [
            'throttle:api',
            'bindings',
            'auth',
            'set.ecosystem',
            'acl',
        ],
        'api-owner' => [
            'throttle:api',
            'bindings',
            'auth',
            'set.ecosystem',
            'acl',
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \Infrastructure\Auth\Middleware\AccessTokenChecker::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'set.ecosystem' => \Infrastructure\Http\Middleware\SetEcosystemContext::class,
        'active.user' => \Infrastructure\Auth\Middleware\EnsureUserIsActive::class,
        'acl' => \Infrastructure\Http\Middleware\Acl::class,
    ];
}
