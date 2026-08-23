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
                // Friendly landing: users without dashboard.view who hit the bare
                // /admin area get sent to their first permitted section instead
                // of a hard 403.
                if ($request->route()->getName() === 'admin.index' && $request->isMethod('GET')) {
                    $fallback = $this->firstAccessibleAdminPath($request->user());

                    if ($fallback !== null) {
                        return redirect($fallback);
                    }
                }

                throw new AccessDeniedHttpException();
            }
        } else {
            // No mapping applies (e.g. unnamed write endpoints with no URI
            // pattern) — stay root-only, matching vanilla behaviour.
            throw new AccessDeniedHttpException();
        }

        return $next($request);
    }

    protected function resolvePermissionFromRoute(Request $request): ?string
    {
        return app(\Pterodactyl\Services\Admin\AdminRoutePermissionResolver::class)
            ->resolve(
                $request->route()?->getName(),
                $request->getMethod(),
                $request->path()
            );
    }

    /**
     * Returns the URL of the first admin section the user may access,
     * following the configured fallback order.
     */
    protected function firstAccessibleAdminPath($user): ?string
    {
        // NOTE: route names contain dots (e.g. admin.roles.index), so they must
        // be looked up with plain array access — config()'s dot notation would
        // treat them as nested paths.
        $routePermissions = config('permissions.route_permissions', []);

        foreach (config('permissions.fallback_routes', []) as $routeName) {
            $required = $routePermissions[$routeName] ?? null;

            if (!$required) {
                continue;
            }

            $hasPermission = $user->adminRoles()
                ->whereHas('permissions', function ($query) use ($required) {
                    $query->where('permission', $required);
                })
                ->exists();

            if (!$hasPermission) {
                continue;
            }

            $route = app('router')->getRoutes()->getByName($routeName);

            if ($route) {
                return '/' . $route->uri();
            }
        }

        return null;
    }
}
