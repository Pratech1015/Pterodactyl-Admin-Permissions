<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            throw new AccessDeniedHttpException();
        }

        if ($request->user()->root_admin) {
            return $next($request);
        }

        if ($request->user()->adminRoles()->count() === 0) {
            throw new AccessDeniedHttpException();
        }

        $permission = $this->resolvePermissionFromRoute($request);

        if ($permission) {
            $hasPermission = $request->user()->adminRoles()
                ->whereHas('permissions', function ($query) use ($permission) {
                    $query->where('permission', $permission);
                })
                ->exists();

            if (!$hasPermission) {
                throw new AccessDeniedHttpException();
            }
        }

        return $next($request);
    }

    protected function resolvePermissionFromRoute(Request $request): ?string
    {
        $routeName = $request->route()?->getName();
        if (!$routeName) {
            return null;
        }

        $routePermissions = config('permissions.route_permissions', []);

        if (isset($routePermissions[$routeName])) {
            return $routePermissions[$routeName];
        }

        return null;
    }
}
