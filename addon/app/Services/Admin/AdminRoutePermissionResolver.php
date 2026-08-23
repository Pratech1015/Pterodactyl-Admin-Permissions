<?php

namespace Pterodactyl\Services\Admin;

use Illuminate\Support\Str;

/**
 * Resolves the delegated-admin permission required for an admin route.
 *
 * Lookup order:
 *  1. Route name mapping        (config permissions.route_permissions)
 *  2. Method + URI regex map    (config permissions.route_uri_permissions)
 *
 * Many Pterodactyl write endpoints (POST/PATCH/DELETE) have no route name,
 * so they can only be matched by their URI pattern. Returns null when no
 * permission applies — callers treat that as root-only.
 */
class AdminRoutePermissionResolver
{
    /**
     * Resolves the required permission for the given route.
     */
    public function resolve(?string $routeName, string $method, string $path): ?string
    {
        // Treat HEAD like GET so read-only checks stay consistent.
        if (strcasecmp($method, 'HEAD') === 0) {
            $method = 'GET';
        }

        // NOTE: route names contain dots (e.g. admin.servers.view.details), so
        // they cannot be read through config()'s dot notation.
        if ($routeName) {
            $permission = config('permissions.route_permissions', [])[$routeName] ?? null;

            if ($permission) {
                return $permission;
            }
        }

        // Request paths carry no leading or trailing slash; keep patterns in
        // the same shape so the anchored regexes can match.
        $path = trim($path, '/');

        foreach (config('permissions.route_uri_permissions', []) as $pattern => $permission) {
            [$verb, $regex] = array_pad(explode(' ', $pattern, 2), 2, '*');

            if (!Str::is('*', $verb) && strcasecmp($verb, $method) !== 0) {
                continue;
            }

            if (preg_match('~^' . rtrim($regex, '/') . '$~i', $path)) {
                return $permission;
            }
        }

        return null;
    }
}
