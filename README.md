# Pterodactyl Admin Permissions Manager

An open-source role-based permission management system for the [Pterodactyl Panel](https://pterodactyl.io/). This addon allows you to create granular admin roles with specific permissions, so you can delegate admin tasks without giving full root access.

## Features

- **Role-based access control** - Create roles with fine-grained permissions
- **Granular permissions** - Control access to every admin panel section (servers, nodes, users, databases, etc.)
- **User assignment** - Assign one or more roles to non-root-admin users
- **Smart sidebar** - Admin sidebar only shows menu items the user has permission to access; unauthorized sections are hidden
- **Admin navbar button** - Users with admin roles see an admin cog icon in the user panel navbar for quick access
- **Root admin preserved** - Root administrators retain full access by default
- **No Wings modification needed** - Panel-only addon
- **Clean install/uninstall** - Scripts handle backup, validation, and rollback automatically

## Requirements

- Pterodactyl Panel v1.15.0+
- PHP 8.1+
- MySQL/MariaDB
- Node.js & Yarn (for frontend asset compilation)

## Installation

```bash
# Clone the repository
git clone https://github.com/Pratech1015/Pterodactyl-Admin-Permissions.git
cd Pterodactyl-Admin-Permissions

# Run the installer (default panel path: /var/www/pterodactyl)
bash addon/install.sh

# Or specify a custom panel path
bash addon/install.sh /path/to/pterodactyl
```

The installer will:
1. Copy addon files into the panel directory
2. Register the service provider in `config/app.php`
3. Patch `AdminAuthenticate` middleware with permission-aware access control
4. Patch the `User` model with the `HasAdminRoles` trait
5. Run database migrations
6. Clear and rebuild all caches

## Uninstallation

```bash
bash addon/uninstall.sh /path/to/pterodactyl
```

The uninstaller will:
1. Restore all patched files from backups
2. Drop addon database tables
3. Remove addon files
4. Clear caches

## Updating

To update the addon to the latest version:

```bash
# 1. Go to the cloned repository directory
cd Pterodactyl-Admin-Permissions

# 2. Uninstall the addon from your panel (restores original files)
bash addon/uninstall.sh /path/to/pterodactyl

# 3. Pull the latest changes
git pull

# 4. Reinstall the addon with the new version
bash addon/install.sh /path/to/pterodactyl
```

> **Note:** Uninstalling drops the roles, permissions, and user assignments from the database. Back up your data first if you need to keep it:
> ```bash
> mysqldump -u <user> -p <database> admin_roles admin_role_permissions admin_user_roles > roles_backup.sql
> ```

## Manual Installation

If you prefer to install manually:

1. Copy the files from `addon/` into your Pterodactyl panel directory
2. Run `php artisan migrate` to create the database tables
3. Register `AdminPermissionsServiceProvider` in `config/app.php`
4. Add the `HasAdminRoles` trait to `app/Models/User.php`
5. Replace `app/Http/Middleware/AdminAuthenticate.php` with the permission-aware version from the addon
6. Add `InjectSidebarMiddleware` to the HTTP kernel
7. Run `php artisan config:cache && php artisan route:cache`

## Permissions

### Dashboard
| Permission | Description |
|---|---|
| `admin.dashboard.view` | View admin dashboard |

### Users
| Permission | Description |
|---|---|
| `admin.users.view` | View user list |
| `admin.users.create` | Create new users |
| `admin.users.update` | Update user details |
| `admin.users.delete` | Delete users |

### Servers
| Permission | Description |
|---|---|
| `admin.servers.view` | View server list |
| `admin.servers.create` | Create new servers |
| `admin.servers.update` | Update server details |
| `admin.servers.delete` | Delete servers |
| `admin.servers.manage` | Manage server state (start/stop/restart) |
| `admin.servers.suspend` | Suspend servers |
| `admin.servers.reinstall` | Reinstall servers |
| `admin.servers.transfer` | Transfer servers |

### Nodes
| Permission | Description |
|---|---|
| `admin.nodes.view` | View node list |
| `admin.nodes.create` | Create new nodes |
| `admin.nodes.update` | Update node settings |
| `admin.nodes.delete` | Delete nodes |
| `admin.nodes.allocations` | Manage node allocations |
| `admin.nodes.configuration` | View node configuration |
| `admin.nodes.system_information` | View node system information |

### Databases
| Permission | Description |
|---|---|
| `admin.databases.view` | View database hosts |
| `admin.databases.create` | Create database hosts |
| `admin.databases.update` | Update database hosts |
| `admin.databases.delete` | Delete database hosts |

### Locations
| Permission | Description |
|---|---|
| `admin.locations.view` | View locations |
| `admin.locations.create` | Create locations |
| `admin.locations.update` | Update locations |

### Nests & Eggs
| Permission | Description |
|---|---|
| `admin.nests.view` | View nests |
| `admin.nests.create` | Create nests |
| `admin.nests.update` | Update nests |
| `admin.nests.delete` | Delete nests |
| `admin.nests.eggs.view` | View eggs |
| `admin.nests.eggs.create` | Create eggs |
| `admin.nests.eggs.update` | Update eggs |
| `admin.nests.eggs.delete` | Delete eggs |
| `admin.nests.eggs.import` | Import eggs |
| `admin.nests.eggs.export` | Export eggs |
| `admin.nests.eggs.variables` | Manage egg variables |
| `admin.nests.eggs.scripts` | Manage egg scripts |

### Mounts
| Permission | Description |
|---|---|
| `admin.mounts.view` | View mounts |
| `admin.mounts.create` | Create mounts |
| `admin.mounts.update` | Update mounts |
| `admin.mounts.delete` | Delete mounts |

### Application API
| Permission | Description |
|---|---|
| `admin.api.view` | View application API keys |
| `admin.api.create` | Create application API keys |
| `admin.api.delete` | Delete application API keys |

### Settings
| Permission | Description |
|---|---|
| `admin.settings.view` | View panel settings |
| `admin.settings.update` | Update panel settings |
| `admin.settings.mail` | View mail settings |
| `admin.settings.mail.update` | Update mail settings |
| `admin.settings.mail.test` | Send test emails |
| `admin.settings.advanced` | View advanced settings |
| `admin.settings.advanced.update` | Update advanced settings |

### Roles
| Permission | Description |
|---|---|
| `admin.roles.view` | View admin roles |
| `admin.roles.create` | Create admin roles |
| `admin.roles.update` | Update admin roles |
| `admin.roles.delete` | Delete admin roles |
| `admin.roles.assign` | Assign roles to users |

### Client-Side Permissions (Main Panel)

These permissions grant abilities on the **main panel** (server list, console, files, etc.) across all servers, without touching the admin panel. They work **standalone**: a user with only `client.control.console` sees every server in their dashboard with console access and nothing else.

| Permission | Description |
|---|---|
| `client.control.console` | View & use the server console |
| `client.control.start` | Start servers |
| `client.control.stop` | Stop servers (incl. kill) |
| `client.control.restart` | Restart servers |
| `client.network` | View server network allocations & notes (Network tab) |
| `client.files.view` | View & download server files |
| `client.files.manage` | Create, edit & delete server files |
| `client.backups` | View, create, download & restore backups |
| `client.databases` | View & manage server databases |
| `client.schedules` | View & manage schedules |
| `client.settings.rename` | Rename servers |
| `client.settings.reinstall` | Reinstall servers |

## How It Works

1. **AdminAuthenticate middleware** intercepts all admin routes. Root admins pass through unchanged. Non-root-admin users must have at least one role assigned, and the specific permission for the requested route is checked against their role permissions.

2. **InjectSidebarMiddleware** dynamically injects the Roles link into the admin sidebar and filters sidebar items so non-root-admin users only see sections they have permission for. For users with roles accessing the user panel, an admin cog icon is injected into the navbar.

3. **Route-to-permission mapping** is defined in `config/permissions.php` under the `route_permissions` key. Routes not listed in the mapping require `root_admin` (default Pterodactyl behavior).

4. **Client panel server access (implicit subusers)** — users holding delegated server permissions are treated as an *implicit subuser of every server*. Vanilla checks are never bypassed: the core owner/subuser/root gates still run first, and the addon simply merges the mapped abilities below on top of whatever real subuser permissions the user already has. Because nothing is ever written to the `subusers` table, delegated admins **never appear in a server's Subusers management area** — that tab only reads real database rows.

5. **Console tab visibility** — vanilla marks the client panel's Console tab with `permission:null`, so every subuser sees it even without console or power permissions. The addon patches the SPA router chunk (located by content marker during install) to gate it on any `control.*` ability. Users without console/power permissions no longer see the tab; direct URLs to `/server/<id>` show an "Access Denied" screen instead of a broken console.

### Client-Side Ability Mapping

Delegated users only receive the abilities explicitly mapped to permissions they hold. Abilities not granted (e.g. subuser management) are **never** given through roles — they still require being an actual subuser of that specific server, exactly like vanilla Pterodactyl. Network visibility is opt-in: `allocation.read` is granted through `client.network` (or `admin.servers.view`); without it the Network tab stays empty.

| Permission | Client-side abilities granted |
|---|---|
| `admin.servers.view` | `websocket.connect`, `control.console` (view & console input), `activity.read`, `startup.read`, `allocation.read` |
| `admin.servers.manage` | `control.start`, `control.stop` (incl. kill), `control.restart` |
| `admin.servers.update` | `settings.rename`, `startup.update`, `startup.docker-image` |
| `admin.servers.reinstall` | `settings.reinstall` |
| `admin.servers.suspend`, `.transfer`, `.create`, `.delete` | *(none — admin-panel-only concepts)* |
| `client.control.console` | `websocket.connect`, `control.console` |
| `client.control.start` / `.stop` / `.restart` | matching `control.*` ability |
| `client.network` | `allocation.read` |
| `client.files.view` | `file.read` |
| `client.files.manage` | `file.create`, `file.update`, `file.delete`, `file.archive` (+ read) |
| `client.backups` | `backup.read`, `.create`, `.delete`, `.download`, `.restore` |
| `client.databases` | `database.read`, `.create`, `.update`, `.delete` |
| `client.schedules` | `schedule.read`, `.create`, `.update`, `.delete` |
| `client.settings.rename` | `settings.rename` |
| `client.settings.reinstall` | `settings.reinstall` |

## Usage

1. Log in as a root administrator
2. Navigate to **Admin > Roles** in the sidebar
3. Create a new role with the desired permissions
4. Assign the role to users via the **User Role Assignments** section
5. Users with roles will only see and access the sections their permissions allow
6. The admin sidebar automatically hides sections the user cannot access

## License

MIT License - see [LICENSE](LICENSE) for details.
