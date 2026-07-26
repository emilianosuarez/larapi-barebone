<?php

namespace Infrastructure\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Spatie\Permission\Models\Role;
use Infrastructure\Lib\Helper;
use Infrastructure\Lib\Constants;

class Acl
{
    public function handle($request, Closure $next)
    {
        if (Auth::guest()) {
            throw UnauthorizedException::notLoggedIn();
        }

        if (! Helper::aclEnabled()) {
            return $next($request);
        }

        $user = $this->setEcosystemFromUser($request);
        $permissionNameAuto = $this->getPermissionName();

        $rolesOrPermissions = is_array($permissionNameAuto)
            ? $permissionNameAuto
            : explode('|', $permissionNameAuto);

        $permissions = [];

        foreach ($rolesOrPermissions as $permissionName) {
            $permissions[$permissionName] = false;
        }

        $roles = $user->getRoleNames();

        // Check if some of the roles users has the permissions needed
        foreach ($roles as $roleName) {
            $role = Role::findByName($roleName);
            foreach ($rolesOrPermissions as $permissionName) {
                try {
                    if ($role->hasPermissionTo($permissionName)) {
                        $permissions[$permissionName] = true;
                    }
                } catch (PermissionDoesNotExist $e) {
                    // The endpoint requires a permission that has never been
                    // created (e.g. nobody has POSTed /api/permissions for
                    // it yet). Treat that the same as "this role doesn't
                    // have it" instead of letting spatie's
                    // InvalidArgumentException surface as an unrelated 500.
                }
            }
        }

        if (! $this->hasAllPermissionsNeeded($permissions)) {
            throw UnauthorizedException::forRolesOrPermissions($rolesOrPermissions);
        }

        return $next($request);
    }

    private function hasAllPermissionsNeeded($permissions)
    {
        foreach ($permissions as $permission) {
            if (! $permission) {
                return false;
            }
        }
        return true;
    }

    private function getPermissionName()
    {
        $currentAction = \Route::current()->action['controller'];

        $uri = \Route::current()->uri;
        $uri = str_replace(Constants::API_PREFIX, '', $uri);
        $uri = preg_replace('/\{[^}]+\}/', '', $uri);
        $uri = str_replace('//', '/', $uri);
        $uriParts = explode('/', $uri);
        $prefixName = $uriParts[0];

        
        for ($i = 1; $i < count($uriParts); $i++) {
            $prefixName .= ucfirst($uriParts[$i]);
        }

        list($controller, $method) = explode('@', $currentAction);

        $permission = $prefixName . '.' . $method;

        return lcfirst($permission);
    }

    private function setEcosystemFromUser($request)
    {
        $product = $request->input('x-bookler-product', null);
        $authUser = Helper::getAuthUser();
        $activeUser = $authUser && $authUser->isActive();

        if (! $activeUser) {
            throw new UnauthorizedHttpException('Challenge', 'Unauthorized');
        }

        Helper::setEcosystemFromUser($authUser, $product);
        return $authUser;
    }
}
