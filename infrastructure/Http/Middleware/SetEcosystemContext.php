<?php

namespace Infrastructure\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Infrastructure\Context\RequestContext;
use Infrastructure\Lib\Helper;

class SetEcosystemContext
{
    public function handle(Request $request, Closure $next)
    {
        /**
         * Ecosystem: puede venir del usuario, token, header, etc.
         */
        RequestContext::setEcosystemFromRequest($request);

        // logger()->debug('RequestContext', [
        //     'user_id' => RequestContext::userId(),
        //     'ecosystem_id' => RequestContext::ecosystemId(),
        //     'roles' => RequestContext::roles(),
        // ]);

        return $next($request);
    }
}
