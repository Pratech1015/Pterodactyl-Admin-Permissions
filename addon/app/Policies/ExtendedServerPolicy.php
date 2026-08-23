<?php

namespace Pterodactyl\Policies;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;

class ExtendedServerPolicy extends ServerPolicy
{
    /**
     * Maps client API abilities to the delegated admin permissions that allow them.
     *
     * Abilities not listed here (files, backups, databases, schedules, subusers)
     * are NEVER granted through admin roles and always fall back to the regular
     * subuser permission check.
     */
    protected const ABILITY_MAP = [
        // admin.servers.view — read-only access + console
        // (Pterodactyl bundles console input under control.console)
        'websocket.connect' => 'admin.servers.view',
        'control.console'   => 'admin.servers.view',
        'activity.read'     => 'admin.servers.view',
        'allocation.read'   => 'admin.servers.view',
        'startup.read'      => 'admin.servers.view',

        // admin.servers.manage — power actions
        // (kill is gated by control.stop in Pterodactyl >= 1.11)
        'control.start'     => 'admin.servers.manage',
        'control.stop'      => 'admin.servers.manage',
        'control.restart'   => 'admin.servers.manage',

        // admin.servers.update — server details & startup configuration
        'settings.rename'       => 'admin.servers.update',
        'startup.update'        => 'admin.servers.update',
        'startup.docker-image'  => 'admin.servers.update',

        // admin.servers.reinstall
        'settings.reinstall' => 'admin.servers.reinstall',
    ];

    /**
     * Runs before any of the functions are called. Root admins and server owners
     * pass unconditionally. Delegated admins only pass for abilities explicitly
     * mapped to an admin permission they hold; everything else falls through to
     * the regular subuser permission check.
     */
    public function before(User $user, string $ability, Server $server): bool
    {
        if ($user->root_admin || $server->owner_id === $user->id) {
            return true;
        }

        $requiredPermission = self::ABILITY_MAP[$ability] ?? null;

        if ($requiredPermission !== null && $user->hasAdminPermission($requiredPermission)) {
            return true;
        }

        return $this->checkPermission($user, $server, $ability);
    }
}
