<?php

namespace Infrastructure\Auth\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Infrastructure\Lib\Helper;
use Infrastructure\Context\RequestContext;

class AccessTokenChecker
{
    public function __construct(
        private Authenticate $authenticate
    ) {}

    public function handle($request, Closure $next)
    {
        try {
            if (strpos($request->header('Authorization'), 'Bearer') === false) {
                $request->headers->set('Authorization', 'Bearer ' . $request->header('Authorization'));
            }

            auth()->shouldUse('api');

            if (! auth()->check()) {
                throw new UnauthorizedHttpException('Bearer', 'Unauthorized');
            }

            $user = Helper::getAuthUser();
            $activeUser = $user && $user->isActive();

            if (! $activeUser) {
                throw new UnauthorizedHttpException('Challenge', 'Unauthorized');
            }

            RequestContext::setUserId($user->id);
            // RequestContext::setRoles($user->roles ?? []);

            // Le dice a Auth Manager "Este es el usuario autenticado para ESTE request"
            auth()->setUser($user);
        } catch (AuthenticationException $e) {
            throw new UnauthorizedHttpException('Bearer', 'Unauthorized');
        }

        return $next($request);
    }
}
