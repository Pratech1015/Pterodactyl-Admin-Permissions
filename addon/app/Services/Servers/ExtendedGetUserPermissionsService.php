<?php

namespace Pterodactyl\Services\Servers;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;

class ExtendedGetUserPermissionsService extends GetUserPermissionsService
{
    /**
     * Returns the server specific permissions that a user has. This checks
     * if they are an admin or a subuser for the server. If no permissions are
     * found, an empty array is returned.
     *
     * Extends the core service so users holding the delegated "admin.servers.view"
     * permission receive the same effective permission set as root administrators.
     */
    public function handle(Server $server, User $user): array
    {
        if (!$user->root_admin && $user->hasAdminPermission('admin.servers.view')) {
            return ['*', 'admin.websocket.errors', 'admin.websocket.install', 'admin.websocket.transfer'];
        }

        return parent::handle($server, $user);
    }
}
