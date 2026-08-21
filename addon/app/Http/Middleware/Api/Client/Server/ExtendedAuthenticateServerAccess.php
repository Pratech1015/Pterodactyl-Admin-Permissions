<?php

namespace Pterodactyl\Http\Middleware\Api\Client\Server;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Pterodactyl\Exceptions\Http\Server\ServerStateConflictException;

class ExtendedAuthenticateServerAccess extends AuthenticateServerAccess
{
    /**
     * Authenticate that this server exists and is not suspended or marked as installing.
     *
     * Extends the core middleware so users holding the delegated
     * "admin.servers.view" permission can access servers they neither own nor
     * are a subuser of, mirroring root administrator behaviour on the main panel.
     */
    public function handle(Request $request, \Closure $next): mixed
    {
        /** @var \Pterodactyl\Models\User $user */
        $user = $request->user();
        $server = $request->route()->parameter('server');

        if (!$server instanceof Server) {
            throw new NotFoundHttpException(trans('exceptions.api.resource_not_found'));
        }

        $isAdminViewer = $user->root_admin || $user->hasAdminPermission('admin.servers.view');

        // At the very least, ensure that the user trying to make this request is the
        // server owner, a subuser, or an administrator (root or delegated). We'll leave
        // it up to the controllers to authenticate more detailed permissions if needed.
        if ($user->id !== $server->owner_id && !$isAdminViewer) {
            // Check for subuser status.
            if (!$server->subusers->contains('user_id', $user->id)) {
                throw new NotFoundHttpException(trans('exceptions.api.resource_not_found'));
            }
        }

        try {
            $server->validateCurrentState();
        } catch (ServerStateConflictException $exception) {
            // Still allow users to get information about their server if it is installing or
            // being transferred.
            if (!$request->routeIs('api:client:server.view')) {
                if (($server->isSuspended() || $server->node->isUnderMaintenance()) && !$request->routeIs('api:client:server.resources')) {
                    throw $exception;
                }
                if (!$isAdminViewer || !$request->routeIs($this->except)) {
                    throw $exception;
                }
            }
        }

        $request->attributes->set('server', $server);

        return $next($request);
    }
}
