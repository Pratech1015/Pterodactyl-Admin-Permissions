<?php

namespace Pterodactyl\Services\Servers;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;

class ExtendedGetUserPermissionsService extends GetUserPermissionsService
{
    /**
     * Returns the server specific permissions that a user has.
     *
     * Vanilla behaviour (root admin / owner / real subuser) is preserved; the
     * implicit subuser permissions derived from delegated admin roles are
     * merged on top. The result is what the frontend uses to render controls
     * and what Wings enforces on the websocket connection.
     */
    public function handle(Server $server, User $user): array
    {
        $permissions = parent::handle($server, $user);

        if (in_array('*', $permissions)) {
            return $permissions;
        }

        $implicit = app(ImplicitSubuserService::class)->permissions($user);

        return array_values(array_unique(array_merge($permissions, $implicit)));
    }
}
