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
     *
     * Two families of permissions feed this map:
     *  - admin.servers.* (admin panel delegation, coarse grained)
     *  - client.*        (dedicated main-panel permissions, fine grained)
     *
     * Both work standalone: holding only client.control.console makes the
     * user an implicit subuser with console access on every server.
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

        // Dedicated main-panel ("client side") permissions.
        'client.control.console' => [
            'websocket.connect',
            'control.console',
        ],

        'client.control.start' => [
            'control.start',
        ],

        'client.control.stop' => [
            'control.stop',
        ],

        'client.control.restart' => [
            'control.restart',
        ],

        'client.files.view' => [
            'file.read',
        ],

        'client.files.manage' => [
            'file.read',
            'file.create',
            'file.update',
            'file.delete',
            'file.archive',
        ],

        'client.backups' => [
            'backup.read',
            'backup.create',
            'backup.delete',
            'backup.download',
            'backup.restore',
        ],

        'client.databases' => [
            'database.read',
            'database.create',
            'database.update',
            'database.delete',
        ],

        'client.schedules' => [
            'schedule.read',
            'schedule.create',
            'schedule.update',
            'schedule.delete',
        ],

        'client.settings.rename' => [
            'settings.rename',
        ],

        'client.settings.reinstall' => [
            'settings.reinstall',
        ],
    ];

    /**
     * Returns the implicit subuser permissions derived from the user's roles.
     * Empty array when the user holds no server-related delegation.
     */
    public function permissions(User $user): array
    {
        if ($user->root_admin) {
            return [];
        }

        $permissions = [];

        foreach (self::PERMISSION_MAP as $delegatedPermission => $abilities) {
            if ($user->hasAdminPermission($delegatedPermission)) {
                $permissions = array_merge($permissions, $abilities);
            }
        }

        // The client API's ServerTransformer always includes allocations and
        // crashes when the requesting user lacks allocation.read (the server
        // relation is not loaded and lazy loading is disabled), so the read
        // ability must be granted explicitly. It is gated behind the
        // dedicated network permission - delegated admins holding
        // admin.servers.view already receive it via the map above.
        if ($user->hasAdminPermission('client.network')) {
            $permissions = array_merge($permissions, ['allocation.read']);
        }

        return array_values(array_unique($permissions));
    }

    /**
     * Determines whether the user acts as an implicit subuser of every server,
     * i.e. holds at least one permission that maps to server abilities.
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
        if ($user->root_admin) {
            return true;
        }

        // The network permission participates in server browsing like every
        // other delegated permission, so its holders can use the admin-style
        // listings too (their own allocations visibility still applies).
        if ($user->hasAdminPermission('client.network')) {
            return true;
        }

        foreach (array_keys(self::PERMISSION_MAP) as $permission) {
            if ($user->hasAdminPermission($permission)) {
                return true;
            }
        }

        return false;
    }
}
