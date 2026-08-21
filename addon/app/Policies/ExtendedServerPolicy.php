<?php

namespace Pterodactyl\Policies;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;

class ExtendedServerPolicy extends ServerPolicy
{
    /**
     * Runs before any of the functions are called. Used to determine if user is root admin,
     * or holds the delegated "admin.servers.view" permission — if so, ignore permissions.
     */
    public function before(User $user, string $ability, Server $server): bool
    {
        if ($user->root_admin || $server->owner_id === $user->id) {
            return true;
        }

        if ($user->hasAdminPermission('admin.servers.view')) {
            return true;
        }

        return $this->checkPermission($user, $server, $ability);
    }
}
