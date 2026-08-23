<?php

namespace Pterodactyl\Policies;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Servers\ImplicitSubuserService;

class ExtendedServerPolicy extends ServerPolicy
{
    /**
     * Runs before any of the functions are called.
     *
     * Vanilla behaviour is preserved: root admins and server owners pass, and
     * real subusers are checked against their stored permissions. The only
     * addition is the "implicit subuser" spoof — users holding delegated admin
     * permissions are treated as if they were a subuser of every server with
     * exactly the abilities mapped in ImplicitSubuserService. Abilities outside
     * that mapping are still denied, so there is no blanket grant.
     */
    public function before(User $user, string $ability, Server $server): bool
    {
        if ($user->root_admin || $server->owner_id === $user->id) {
            return true;
        }

        // Real subuser permissions always take precedence.
        if ($this->checkPermission($user, $server, $ability)) {
            return true;
        }

        $implicit = app(ImplicitSubuserService::class)->permissions($user);

        return in_array($ability, $implicit);
    }
}
