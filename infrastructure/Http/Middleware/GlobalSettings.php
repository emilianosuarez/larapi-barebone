<?php

namespace Infrastructure\Http\Middleware;

use Closure;
use Infrastructure\Context\RequestContext;
use Infrastructure\Lib\Helper;

class GlobalSettings
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        RequestContext::setEcosystemFromRequest($request);
        return $next($request);
    }
}
