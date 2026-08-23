<?php

namespace Pterodactyl\Services\Servers;

use Pterodactyl\Models\User;

/**
 * Resolves the "implicit subuser" permissions a user receives on every server
 * through their delegated admin roles.
 *
 * Instead of bypassing vanilla permission checks, delegated admins are treated
 * as if they were a subuser of every server with exactly these permissions.
 * Nothing is written to the subusers table, so they never appear in a server's
 * Subusers management area.
 */
class ImplicitSubuserService
{
    /**
     * Maps delegated admin permissions to the effective client-side subuser
     * permissions granted on every server. Must stay in sync across the
     * Extended* overrides.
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
     * Returns the implicit subuser permissions derived from the user's admin
     * roles. Empty array when the user holds no server-related delegation.
     */
    public function permissions(User $user): array
    {
        if ($user->root_admin) {
            return [];
        }

        $permissions = [];

        foreach (self::PERMISSION_MAP as $adminPermission => $abilities) {
            if ($user->hasAdminPermission($adminPermission)) {
                $permissions = array_merge($permissions, $abilities);
            }
        }

        return array_values(array_unique($permissions));
    }

    /**
     * Determines whether the user acts as an implicit subuser of every server.
     */
    public function isImplicitSubuser(User $user): bool
    {
        return $this->permissions($user) !== [];
    }

    /**
     * Determines whether the user may use the admin-style server listings
     * (?type=admin / ?type=admin-all), i.e. browse other people's servers.
     */
    public function canBrowseAllServers(User $user): bool
    {
        return $user->root_admin || $user->hasAdminPermission('admin.servers.view');
    }
}
