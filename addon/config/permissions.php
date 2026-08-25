<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Permissions Configuration
    |--------------------------------------------------------------------------
    |
    | Define all available admin permissions grouped by section.
    | These permissions map to admin panel routes and features.
    |
    */

    'permissions' => [
        'dashboard' => [
            'admin.dashboard.view' => 'View admin dashboard',
        ],

        'users' => [
            'admin.users.view' => 'View user list',
            'admin.users.create' => 'Create new users',
            'admin.users.update' => 'Update user details',
            'admin.users.delete' => 'Delete users',
        ],

        'servers' => [
            'admin.servers.view' => 'View server list',
            'admin.servers.create' => 'Create new servers',
            'admin.servers.update' => 'Update server details',
            'admin.servers.delete' => 'Delete servers',
            'admin.servers.manage' => 'Manage server state (start/stop/restart)',
            'admin.servers.suspend' => 'Suspend servers',
            'admin.servers.reinstall' => 'Reinstall servers',
            'admin.servers.transfer' => 'Transfer servers',
        ],

        'nodes' => [
            'admin.nodes.view' => 'View node list',
            'admin.nodes.create' => 'Create new nodes',
            'admin.nodes.update' => 'Update node settings',
            'admin.nodes.delete' => 'Delete nodes',
            'admin.nodes.allocations' => 'Manage node allocations',
            'admin.nodes.configuration' => 'View node configuration',
            'admin.nodes.system_information' => 'View node system information',
        ],

        'databases' => [
            'admin.databases.view' => 'View database hosts',
            'admin.databases.create' => 'Create database hosts',
            'admin.databases.update' => 'Update database hosts',
            'admin.databases.delete' => 'Delete database hosts',
        ],

        'locations' => [
            'admin.locations.view' => 'View locations',
            'admin.locations.create' => 'Create locations',
            'admin.locations.update' => 'Update locations',
        ],

        'nests' => [
            'admin.nests.view' => 'View nests',
            'admin.nests.create' => 'Create nests',
            'admin.nests.update' => 'Update nests',
            'admin.nests.delete' => 'Delete nests',
            'admin.nests.eggs.view' => 'View eggs',
            'admin.nests.eggs.create' => 'Create eggs',
            'admin.nests.eggs.update' => 'Update eggs',
            'admin.nests.eggs.delete' => 'Delete eggs',
            'admin.nests.eggs.import' => 'Import eggs',
            'admin.nests.eggs.export' => 'Export eggs',
            'admin.nests.eggs.variables' => 'Manage egg variables',
            'admin.nests.eggs.scripts' => 'Manage egg scripts',
        ],

        'mounts' => [
            'admin.mounts.view' => 'View mounts',
            'admin.mounts.create' => 'Create mounts',
            'admin.mounts.update' => 'Update mounts',
            'admin.mounts.delete' => 'Delete mounts',
        ],

        'api' => [
            'admin.api.view' => 'View application API keys',
            'admin.api.create' => 'Create application API keys',
            'admin.api.delete' => 'Delete application API keys',
        ],

        'settings' => [
            'admin.settings.view' => 'View panel settings',
            'admin.settings.update' => 'Update panel settings',
            'admin.settings.mail' => 'View mail settings',
            'admin.settings.mail.update' => 'Update mail settings',
            'admin.settings.mail.test' => 'Send test emails',
            'admin.settings.advanced' => 'View advanced settings',
            'admin.settings.advanced.update' => 'Update advanced settings',
        ],

        'client' => [
            'client.control.console' => 'View & use the server console (main panel)',
            'client.control.start' => 'Start servers (main panel)',
            'client.control.stop' => 'Stop servers, incl. kill (main panel)',
            'client.control.restart' => 'Restart servers (main panel)',
            'client.network' => 'View server network allocations & notes (main panel)',
            'client.files.view' => 'View & download server files (main panel)',
            'client.files.manage' => 'Create, edit & delete server files (main panel)',
            'client.backups' => 'View, create, download & restore backups (main panel)',
            'client.databases' => 'View & manage server databases (main panel)',
            'client.schedules' => 'View & manage schedules (main panel)',
            'client.settings.rename' => 'Rename servers (main panel)',
            'client.settings.reinstall' => 'Reinstall servers (main panel)',
        ],

        'activity' => [
            'admin.activity.view' => 'View activity logs',
        ],

        'roles' => [
            'admin.roles.view' => 'View admin roles',
            'admin.roles.create' => 'Create admin roles',
            'admin.roles.update' => 'Update admin roles',
            'admin.roles.delete' => 'Delete admin roles',
            'admin.roles.assign' => 'Assign roles to users',
        ],

        'addon' => [
            'admin.addon.view' => 'View addon status',
            'admin.addon.update' => 'Update addon from admin panel',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Landing Fallback Order
    |--------------------------------------------------------------------------
    |
    | When a role user without admin.dashboard.view opens /admin, they are
    | redirected to the first section in this ordered list whose permission
    | they hold.
    |
    */

    'fallback_routes' => [
        'admin.roles.index',
        'admin.activity.log',
        'admin.servers',
        'admin.users',
        'admin.nodes',
        'admin.databases',
        'admin.locations',
        'admin.nests',
        'admin.mounts',
        'admin.api',
        'admin.settings',
    ],

    /*
    |--------------------------------------------------------------------------
    | URI Pattern Permissions (unnamed write routes)
    |--------------------------------------------------------------------------
    |
    | Most Pterodactyl write endpoints have no route name, so they cannot be
    | gated through route_permissions above. Each entry here is
    | "METHOD regex" => permission, matched against the request path. Use "*"
    | as the method to match any verb. Routes matching neither map require
    | root_admin.
    |
    */

    'route_uri_permissions' => [
        // Users
        'POST admin/users/new' => 'admin.users.create',
        'PATCH admin/users/view/[^/]+' => 'admin.users.update',

        // Servers
        'POST admin/servers/new' => 'admin.servers.create',
        'POST|PATCH admin/servers/view/[^/]+/build' => 'admin.servers.update',
        'POST|PATCH admin/servers/view/[^/]+/details' => 'admin.servers.update',
        'POST|PATCH admin/servers/view/[^/]+/startup' => 'admin.servers.update',
        'POST|PATCH admin/servers/view/[^/]+/database' => 'admin.servers.update',
        'POST admin/servers/view/[^/]+/delete' => 'admin.servers.delete',

        // Nodes
        'POST admin/nodes/new' => 'admin.nodes.create',
        'POST admin/nodes/view/[^/]+/allocation' => 'admin.nodes.allocations',
        'PATCH admin/nodes/view/[^/]+/settings' => 'admin.nodes.update',

        // Databases / Locations / Mounts
        'POST admin/databases' => 'admin.databases.create',
        'PATCH admin/databases/view/[^/]+' => 'admin.databases.update',
        'DELETE admin/databases/view/[^/]+' => 'admin.databases.delete',
        'POST admin/locations' => 'admin.locations.create',
        'PATCH admin/locations/view/[^/]+' => 'admin.locations.update',
        'POST admin/mounts' => 'admin.mounts.create',
        'PATCH admin/mounts/view/[^/]+' => 'admin.mounts.update',
        'DELETE admin/mounts/[^/]+/(eggs|nodes)/.*' => 'admin.mounts.update',

        // Nests & eggs
        'POST admin/nests/new' => 'admin.nests.create',
        'PATCH|DELETE admin/nests/view/[^/]+' => 'admin.nests.update',
        'POST admin/nests/egg/new' => 'admin.nests.eggs.create',
        'PUT|PATCH admin/nests/egg/[^/]+' => 'admin.nests.eggs.update',
        'DELETE admin/nests/egg/[^/]+' => 'admin.nests.eggs.delete',
        'PATCH admin/nests/egg/[^/]+/scripts' => 'admin.nests.eggs.scripts',
        'POST|PATCH|DELETE admin/nests/egg/[^/]+/variables(/.*)?' => 'admin.nests.eggs.variables',

        // Settings & API keys
        'PATCH admin/settings' => 'admin.settings.update',
        'PATCH admin/settings/advanced' => 'admin.settings.advanced.update',
        'PATCH admin/settings/mail' => 'admin.settings.mail.update',
        'POST admin/api/new' => 'admin.api.create',
    ],

    /*
    |--------------------------------------------------------------------------
    | Route to Permission Mapping
    |--------------------------------------------------------------------------
    |
    | Maps admin route names to the required permission.
    | Routes not listed here require root_admin (default Pterodactyl behavior).
    |
    */

    'route_permissions' => [
        // Dashboard
        'admin.index' => 'admin.dashboard.view',

        // Users
        'admin.users' => 'admin.users.view',
        'admin.users.json' => 'admin.users.view',
        'admin.users.view' => 'admin.users.update',
        'admin.users.new' => 'admin.users.create',
        'admin.users.delete' => 'admin.users.delete',

        // Servers
        'admin.servers' => 'admin.servers.view',
        'admin.servers.new' => 'admin.servers.create',
        'admin.servers.view' => 'admin.servers.view',
        'admin.servers.view.details' => 'admin.servers.update',
        'admin.servers.view.build' => 'admin.servers.update',
        'admin.servers.view.startup' => 'admin.servers.update',
        'admin.servers.view.database' => 'admin.servers.update',
        'admin.servers.view.mounts' => 'admin.servers.update',
        'admin.servers.view.mounts.store' => 'admin.servers.update',
        'admin.servers.view.manage' => 'admin.servers.manage',
        'admin.servers.view.manage.toggle' => 'admin.servers.manage',
        'admin.servers.view.manage.suspension' => 'admin.servers.manage',
        'admin.servers.view.manage.reinstall' => 'admin.servers.manage',
        'admin.servers.view.manage.transfer' => 'admin.servers.transfer',
        'admin.servers.view.delete' => 'admin.servers.delete',
        'admin.servers.view.database.delete' => 'admin.servers.update',
        'admin.servers.view.mounts.delete' => 'admin.servers.update',

        // Nodes
        'admin.nodes' => 'admin.nodes.view',
        'admin.nodes.new' => 'admin.nodes.create',
        'admin.nodes.view' => 'admin.nodes.view',
        'admin.nodes.view.settings' => 'admin.nodes.update',
        'admin.nodes.view.configuration' => 'admin.nodes.configuration',
        'admin.nodes.view.configuration.token' => 'admin.nodes.configuration',
        'admin.nodes.view.allocation' => 'admin.nodes.allocations',
        'admin.nodes.view.allocation.removeBlock' => 'admin.nodes.allocations',
        'admin.nodes.view.allocation.setAlias' => 'admin.nodes.allocations',
        'admin.nodes.view.allocation.removeSingle' => 'admin.nodes.allocations',
        'admin.nodes.view.allocation.removeMultiple' => 'admin.nodes.allocations',
        'admin.nodes.view.servers' => 'admin.nodes.view',
        'admin.nodes.view.delete' => 'admin.nodes.delete',

        // Databases
        'admin.databases' => 'admin.databases.view',
        'admin.databases.view' => 'admin.databases.view',

        // Locations
        'admin.locations' => 'admin.locations.view',
        'admin.locations.view' => 'admin.locations.view',

        // Nests
        'admin.nests' => 'admin.nests.view',
        'admin.nests.new' => 'admin.nests.create',
        'admin.nests.view' => 'admin.nests.view',
        'admin.nests.egg.new' => 'admin.nests.eggs.create',
        'admin.nests.egg.view' => 'admin.nests.eggs.view',
        'admin.nests.egg.export' => 'admin.nests.eggs.export',
        'admin.nests.egg.import' => 'admin.nests.eggs.import',
        'admin.nests.egg.variables' => 'admin.nests.eggs.variables',
        'admin.nests.egg.variables.edit' => 'admin.nests.eggs.variables',
        'admin.nests.egg.scripts' => 'admin.nests.eggs.scripts',

        // Mounts
        'admin.mounts' => 'admin.mounts.view',
        'admin.mounts.view' => 'admin.mounts.view',
        'admin.mounts.eggs' => 'admin.mounts.update',
        'admin.mounts.nodes' => 'admin.mounts.update',

        // Settings
        'admin.settings' => 'admin.settings.view',
        'admin.settings.mail' => 'admin.settings.mail',
        'admin.settings.mail.test' => 'admin.settings.mail.test',
        'admin.settings.advanced' => 'admin.settings.advanced',

        // API
        'admin.api.index' => 'admin.api.view',
        'admin.api.new' => 'admin.api.create',
        'admin.api.delete' => 'admin.api.delete',

        // Roles (documentation of the per-route middleware in routes/admin-roles.php)
        'admin.roles.index' => 'admin.roles.view',
        'admin.roles.permissions' => 'admin.roles.view',
        'admin.roles.create' => 'admin.roles.create',
        'admin.roles.store' => 'admin.roles.create',
        'admin.roles.edit' => 'admin.roles.update',
        'admin.roles.update' => 'admin.roles.update',
        'admin.roles.delete' => 'admin.roles.delete',
        'admin.roles.assign' => 'admin.roles.assign',
        'admin.roles.remove' => 'admin.roles.assign',

        // Activity Log
        'admin.activity.log' => 'admin.activity.view',

        // Addon
        'admin.addon.index' => 'admin.addon.view',
        'admin.addon.update' => 'admin.addon.update',
    ],
];
