<?php

namespace Pterodactyl\Services\Servers;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;

class ExtendedGetUserPermissionsService extends GetUserPermissionsService
{
    /**
     * Maps delegated admin permissions to the effective client-side permissions
     * returned to the frontend and Wings. Must stay in sync with the ability
     * map in ExtendedServerPolicy.
     */
    protected const PERMISSION_MAP = [
        'admin.servers.view' => [
            'websocket.connect',
            'control.console',
            'activity.read',
            'allocation.read',
            'startup.read',
        ],

        'admin.servers.manage' => [
            'control.start',
            'control.stop',
            'control.restart',
        ],

        'admin.servers.update' => [
            'settings.rename',
            'startup.update',
            'startup.docker-image',
        ],

        'admin.servers.reinstall' => [
            'settings.reinstall',
        ],
    ];

    /**
     * Returns the server specific permissions that a user has. This checks
     * if they are an admin or a subuser for the server. If no permissions are
     * found, an empty array is returned.
     *
     * Extends the core service so users holding delegated admin permissions
     * receive exactly the abilities mapped above — never a blanket grant.
     */
    public function handle(Server $server, User $user): array
    {
        if ($user->root_admin || $user->id === $server->owner_id) {
            return parent::handle($server, $user);
        }

        $permissions = [];

        foreach (self::PERMISSION_MAP as $adminPermission => $abilities) {
            if ($user->hasAdminPermission($adminPermission)) {
                $permissions = array_merge($permissions, $abilities);
            }
        }

        $permissions = array_values(array_unique($permissions));

        // Delegated admins with no server-related permission fall through to the
        // regular subuser lookup so their per-server access is preserved.
        if ($permissions === []) {
            return parent::handle($server, $user);
        }

        return $permissions;
    }
}
