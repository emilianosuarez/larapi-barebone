<?php

namespace Infrastructure\Http;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Infrastructure\Lib\Constants;

class RouteServiceProvider extends ServiceProvider
{
    private $apiPrefix = 'api';

    public function boot(): void
    {
        parent::boot();

        Route::prefix($this->apiPrefix)->group(function () {
            $this->loadApiRoutes();
        });

        RateLimiter::for($this->apiPrefix, function (Request $request) {
            // Example: 60 requests per minutes by IP or user
            return Limit::perMinute(60)->by(
                $request->user()?->id ?: $request->ip()
            );
        });
    }

    protected function loadApiRoutes(): void
    {
        $apiPath = base_path($this->apiPrefix);

        if (! File::isDirectory($apiPath)) {
            return;
        }

        $infrastructurePath = base_path('infrastructure');

        $this->loadRoutesFromPath($apiPath);
        $this->loadRoutesFromPath($infrastructurePath);
    }

    private function loadRoutesFromPath($path): void
    {
        foreach (File::directories($path) as $modulePath) {
            $public = $modulePath . '/routes_public.php';
            $protected = $modulePath . '/routes_protected.php';
            $owner = $modulePath . '/routes_owner.php';
            $route = $modulePath . '/routes.php';

            if (File::exists($public)) {
                Route::middleware('api-base')->group($public);
            }

            if (File::exists($protected)) {
                Route::middleware('api-protected')->group($protected);
            }

            if (File::exists($owner)) {
                Route::middleware('api-owner')->group($owner);
            }

            // Default routes
            if (File::exists($route)) {
                Route::middleware('api-protected')->group($route);
            }
        }
    }
}