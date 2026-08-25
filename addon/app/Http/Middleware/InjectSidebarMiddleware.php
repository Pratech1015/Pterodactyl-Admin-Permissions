<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectSidebarMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if (!$user) {
            return $response;
        }

        $hasAdminAccess = $user->root_admin || $user->adminRoles()->count() > 0;

        if (!$hasAdminAccess) {
            return $response;
        }

        if (!$request->isMethod('GET')) {
            return $response;
        }

        if (!$response->headers->get('content-type')
            || !str_contains($response->headers->get('content-type'), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (!$content) {
            return $response;
        }

        $path = $request->getPathInfo();

        if (str_starts_with($path, '/admin')) {
            $content = $this->injectAdminSidebar($content, $request, $user);
        } elseif (!$user->root_admin && $user->adminRoles()->count() > 0) {
            // Role users get root_admin=true in the client SPA so the
            // dashboard's "show other servers" toggle appears. Client-only
            // users additionally need every /admin link hidden, since the
            // admin area itself is closed to them.
            $content = $this->patchUserAdminAccess($content, $this->hasAdminAreaAccess($user));
        }

        $response->setContent($content);
        return $response;
    }

    /**
     * Whether the user holds at least one admin-area permission. Users with
     * only client-side permissions (implicit subusers) must not see links to
     * the admin area - it would lead to 403s everywhere.
     */
    protected function hasAdminAreaAccess($user): bool
    {
        foreach ($user->getAdminPermissions() as $permission) {
            if (str_starts_with($permission, 'admin.')) {
                return true;
            }
        }

        return false;
    }

    protected function injectAdminSidebar(string $content, Request $request, $user): string
    {
        if ($user->root_admin) {
            $content = $this->addRolesSidebarItem($content, $request);
            return $content;
        }

        // Section pages admit users holding any sibling permission too, so the
        // sidebar must apply the same rule: hide a section link only when the
        // user has neither its view permission nor any sibling.
        $sections = [
            '/admin/settings' => 'admin.settings.view',
            '/admin/api' => 'admin.api.view',
            '/admin/databases' => 'admin.databases.view',
            '/admin/locations' => 'admin.locations.view',
            '/admin/nodes' => 'admin.nodes.view',
            '/admin/servers' => 'admin.servers.view',
            '/admin/users' => 'admin.users.view',
            '/admin/mounts' => 'admin.mounts.view',
            '/admin/nests' => 'admin.nests.view',
            '/admin/roles' => 'admin.roles.view',
            '/admin/activity' => 'admin.activity.view',
            '/admin/addon' => 'admin.addon.view',
        ];

        $hidden = [];
        foreach ($sections as $path => $permission) {
            if (!$user->hasAdminSectionAccess($permission)) {
                $hidden[] = $path;
            }
        }

        $content = $this->addRolesSidebarItem($content, $request);

        if ($hidden === []) {
            return $content;
        }

        $hiddenJson = json_encode($hidden);

        $filterScript = '<script>
(function() {
    var hiddenPaths = ' . $hiddenJson . ';
        var items = document.querySelectorAll(".sidebar-menu li");
        var i, li, a, href, pathname;
        for (i = 0; i < items.length; i++) {
            li = items[i];
            a = li.querySelector("a");
            if (!a) continue;
            href = a.getAttribute("href");
            if (!href) continue;
            try {
                pathname = new URL(href, location.origin).pathname;
            } catch(e) {
                pathname = href;
            }
            for (var h = 0; h < hiddenPaths.length; h++) {
                var path = hiddenPaths[h];
                if (pathname === path || pathname.indexOf(path + "/") === 0) {
                    li.style.display = "none";
                    break;
                }
            }
        }
    var headers = document.querySelectorAll(".sidebar-menu .header");
    for (i = 0; i < headers.length; i++) {
        var next = headers[i].nextElementSibling;
        var hasVisible = false;
        while (next && !next.classList.contains("header")) {
            if (next.style.display !== "none") hasVisible = true;
            next = next.nextElementSibling;
        }
        if (!hasVisible) headers[i].style.display = "none";
    }
})();
</script>';

        $pos = strrpos($content, '</ul>');
        if ($pos !== false) {
            $endUl = $pos + 5;
            $content = substr_replace($content, $filterScript, $endUl, 0);
        }

        return $content;
    }

    protected function addRolesSidebarItem(string $content, Request $request): string
    {
        $rolesActive = str_starts_with($request->route()?->getName() ?? '', 'admin.roles') ? 'active' : '';
        $activityActive = str_starts_with($request->route()?->getName() ?? '', 'admin.activity') ? 'active' : '';
        $addonActive = str_starts_with($request->route()?->getName() ?? '', 'admin.addon') ? 'active' : '';

        $sidebarItem = '
                        <li class="' . $rolesActive . '">
                            <a href="' . route('admin.roles.index') . '">
                                <i class="fa fa-shield"></i> <span>Roles</span>
                            </a>
                        </li>
                        <li class="' . $activityActive . '">
                            <a href="' . route('admin.activity.log') . '">
                                <i class="fa fa-list"></i> <span>Activity Log</span>
                            </a>
                        </li>
                        <li class="' . $addonActive . '">
                            <a href="' . route('admin.addon.index') . '">
                                <i class="fa fa-puzzle-piece"></i> <span>Addon</span>
                            </a>
                        </li>';

        if (preg_match('/href="[^"]*\/admin\/nests"/', $content, $matches, PREG_OFFSET_CAPTURE)) {
            $pos = $matches[0][1];
            $liClosePos = strpos($content, '</li>', $pos);
            if ($liClosePos !== false) {
                $insertPos = $liClosePos + 5;
                $content = substr_replace($content, $sidebarItem, $insertPos, 0);
            }
        } else {
            $pos = strrpos($content, '</ul>');
            if ($pos !== false) {
                $content = substr_replace($content, $sidebarItem, $pos, 0);
            }
        }

        return $content;
    }

    protected function patchUserAdminAccess(string $content, bool $adminAreaAccess = true): string
    {
        $patch = '<script>
if (window.PterodactylUser && !window.PterodactylUser.root_admin) {
    window.PterodactylUser.root_admin = true;
}
</script>';

        if (!$adminAreaAccess) {
            $patch .= '<style>a[href^="/admin"]{display:none !important;}</style>';
        }

        $pos = strpos($content, 'PterodactylUser =');
        if ($pos !== false) {
            $endPos = strpos($content, '</script>', $pos);
            if ($endPos !== false) {
                $content = substr_replace($content, $patch, $endPos + 9, 0);
            }
        }

        return $content;
    }
}
