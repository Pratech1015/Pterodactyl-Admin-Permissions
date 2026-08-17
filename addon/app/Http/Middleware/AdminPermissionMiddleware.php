<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AdminPermissionMiddleware
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (!$user) {
            throw new AccessDeniedHttpException();
        }

        if ($user->root_admin) {
            return $next($request);
        }

        if ($user->adminRoles()->count() === 0) {
            throw new AccessDeniedHttpException();
        }

        if (!$permission) {
            $permission = $this->resolvePermissionFromRoute($request);
        }

        if (!$permission) {
            return $next($request);
        }

        $hasPermission = $user->adminRoles()
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('permission', $permission);
            })
            ->exists();

        if (!$hasPermission) {
            throw new AccessDeniedHttpException();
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
