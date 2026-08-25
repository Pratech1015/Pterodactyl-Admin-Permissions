#!/bin/bash

# Pterodactyl Admin Permissions Manager - Uninstallation Script

set -e

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

PANEL_PATH="${1:-/var/www/pterodactyl}"

echo -e "${YELLOW}Pterodactyl Admin Permissions Manager Uninstaller${NC}"
echo "====================================================="
echo ""

if [ ! -d "$PANEL_PATH" ]; then
    echo -e "${RED}Error: Pterodactyl panel not found at $PANEL_PATH${NC}"
    exit 1
fi

# Detect web server user/group
PANEL_OWNER=$(stat -c '%U' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || stat -c '%U' "$PANEL_PATH/storage" 2>/dev/null || echo "www-data")
PANEL_GROUP=$(stat -c '%G' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || stat -c '%G' "$PANEL_PATH/storage" 2>/dev/null || echo "www-data")

run_artisan() {
    local cmd=$1
    if [ "$(id -u)" -eq 0 ]; then
        if id "$PANEL_OWNER" >/dev/null 2>&1; then
            sudo -u "$PANEL_OWNER" php "$PANEL_PATH/artisan" $cmd
        else
            php "$PANEL_PATH/artisan" $cmd
        fi
    else
        php "$PANEL_PATH/artisan" $cmd
    fi
}

echo -e "${YELLOW}Step 1: Restoring service provider configuration...${NC}"

PROVIDERS_FILE=""
if [ -f "$PANEL_PATH/bootstrap/providers.php" ]; then
    PROVIDERS_FILE="$PANEL_PATH/bootstrap/providers.php"
elif [ -f "$PANEL_PATH/config/app.php" ]; then
    PROVIDERS_FILE="$PANEL_PATH/config/app.php"
fi

if [ -n "$PROVIDERS_FILE" ]; then
    if [ -f "${PROVIDERS_FILE}.bak" ]; then
        cp "${PROVIDERS_FILE}.bak" "$PROVIDERS_FILE"
        rm "${PROVIDERS_FILE}.bak"
        echo -e "${GREEN}Restored original $(basename "$PROVIDERS_FILE") configuration from backup.${NC}"
    else
        sed -i '/AdminPermissionsServiceProvider/d' "$PROVIDERS_FILE"
        echo -e "${YELLOW}Warning: Backup not found. Cleaned references in $(basename "$PROVIDERS_FILE") safely.${NC}"
    fi
else
    echo -e "${YELLOW}Warning: Configuration files not found, skipping.${NC}"
fi
echo ""

echo -e "${YELLOW}Step 2: Restoring core files from backups...${NC}"

MIDDLEWARE_FILE="$PANEL_PATH/app/Http/Middleware/AdminAuthenticate.php"
if [ -f "${MIDDLEWARE_FILE}.bak" ]; then
    cp "${MIDDLEWARE_FILE}.bak" "$MIDDLEWARE_FILE"
    rm "${MIDDLEWARE_FILE}.bak"
    echo -e "${GREEN}Restored original AdminAuthenticate middleware from backup.${NC}"
else
    echo -e "${YELLOW}Warning: AdminAuthenticate backup not found, skipping.${NC}"
fi

FORMREQUEST_FILE="$PANEL_PATH/app/Http/Requests/Admin/AdminFormRequest.php"
if [ -f "${FORMREQUEST_FILE}.bak" ]; then
    cp "${FORMREQUEST_FILE}.bak" "$FORMREQUEST_FILE"
    rm "${FORMREQUEST_FILE}.bak"
    echo -e "${GREEN}Restored original AdminFormRequest from backup.${NC}"
else
    echo -e "${YELLOW}Warning: AdminFormRequest backup not found, skipping.${NC}"
fi

echo -e "${YELLOW}Restoring original server views...${NC}"
for rel in \
    "resources/views/admin/servers/index.blade.php" \
    "resources/views/admin/servers/view/details.blade.php" \
    "resources/views/admin/servers/view/build.blade.php" \
    "resources/views/admin/servers/view/startup.blade.php" \
    "resources/views/admin/servers/view/database.blade.php" \
    "resources/views/admin/servers/view/manage.blade.php" \
    "resources/views/admin/servers/view/delete.blade.php" \
    "resources/views/admin/servers/view/mounts.blade.php"; do
    file="$PANEL_PATH/$rel"
    if [ -f "${file}.bak" ]; then
        cp "${file}.bak" "$file"
        rm "${file}.bak"
        echo -e "${GREEN}Restored $rel${NC}"
    fi
done

echo -e "${YELLOW}Restoring original API transformers...${NC}"
for rel in \
    "app/Transformers/Api/Client/AllocationTransformer.php" \
    "app/Transformers/Api/Client/ServerTransformer.php"; do
    file="$PANEL_PATH/$rel"
    if [ -f "${file}.bak" ]; then
        cp "${file}.bak" "$file"
        rm "${file}.bak"
        echo -e "${GREEN}Restored $rel${NC}"
    fi
done

echo -e "${YELLOW}Restoring original ActivityLogService...${NC}"
ACTIVITY_LOG_SERVICE="$PANEL_PATH/app/Services/Activity/ActivityLogService.php"
if [ -f "${ACTIVITY_LOG_SERVICE}.bak" ]; then
    cp "${ACTIVITY_LOG_SERVICE}.bak" "$ACTIVITY_LOG_SERVICE"
    rm "${ACTIVITY_LOG_SERVICE}.bak"
    echo -e "${GREEN}Restored original ActivityLogService from backup.${NC}"
fi

echo -e "${YELLOW}Restoring original admin controllers (activity logging removed)...${NC}"
for rel in \
    "app/Http/Controllers/Admin/ServersController.php" \
    "app/Http/Controllers/Admin/Servers/CreateServerController.php" \
    "app/Http/Controllers/Admin/Servers/ServerTransferController.php" \
    "app/Http/Controllers/Admin/UserController.php" \
    "app/Http/Controllers/Admin/NodesController.php" \
    "app/Http/Controllers/Admin/LocationController.php" \
    "app/Http/Controllers/Admin/DatabaseController.php" \
    "app/Http/Controllers/Admin/MountController.php" \
    "app/Http/Controllers/Admin/Nests/NestController.php" \
    "app/Http/Controllers/Admin/Nests/EggController.php" \
    "app/Http/Controllers/Admin/ApiController.php" \
    "app/Http/Controllers/Admin/Settings/IndexController.php" \
    "app/Http/Controllers/Admin/Settings/MailController.php"; do
    file="$PANEL_PATH/$rel"
    if [ -f "${file}.bak" ]; then
        cp "${file}.bak" "$file"
        rm "${file}.bak"
        echo -e "${GREEN}Restored $rel${NC}"
    fi
done

echo -e "${YELLOW}Restoring original client SPA assets...${NC}"
for file in "$PANEL_PATH"/public/assets/*.js.bak; do
    if [ -f "$file" ]; then
        target="${file%.bak}"
        cp "$file" "$target"
        rm "$file"
        echo -e "${GREEN}Restored $(basename "$target")${NC}"
    fi
done

USER_MODEL="$PANEL_PATH/app/Models/User.php"
if [ -f "${USER_MODEL}.bak" ]; then
    cp "${USER_MODEL}.bak" "$USER_MODEL"
    rm "${USER_MODEL}.bak"
    echo -e "${GREEN}Restored original User model from backup.${NC}"
else
    sed -i '/HasAdminRoles/d' "$USER_MODEL" 2>/dev/null || true
    echo -e "${YELLOW}Warning: User model backup not found. Cleaned trait references safely.${NC}"
fi
echo ""

echo -e "${YELLOW}Step 3: Clearing caches to apply configuration changes...${NC}"
run_artisan "config:clear"
run_artisan "route:clear"
run_artisan "view:clear"
echo -e "${GREEN}Caches successfully cleared.${NC}"
echo ""

echo -e "${YELLOW}Step 4: Dropping database tables...${NC}"

# Use a temporary PHP file to safely drop tables (avoids tinker quoting issues)
DROP_SCRIPT=$(mktemp /tmp/drop_tables_XXXXXX.php)
cat > "$DROP_SCRIPT" << 'PHP'
<?php
require __DIR__ . '/../pterodactyl-test/vendor/autoload.php';
$app = require_once __DIR__ . '/../pterodactyl-test/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Schema::dropIfExists('admin_user_roles');
Illuminate\Support\Facades\Schema::dropIfExists('admin_role_permissions');
Illuminate\Support\Facades\Schema::dropIfExists('admin_roles');
echo "Addon database tables dropped.\n";
PHP

# Simpler approach: use a file relative to panel path
DROP_SCRIPT="$PANEL_PATH/bootstrap/drop_admin_tables.php"
cat > "$DROP_SCRIPT" << 'DROPEOF'
<?php
require dirname(__DIR__) . '/vendor/autoload.php';
$app = require_once dirname(__DIR__) . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Schema::dropIfExists('admin_user_roles');
Illuminate\Support\Facades\Schema::dropIfExists('admin_role_permissions');
Illuminate\Support\Facades\Schema::dropIfExists('admin_roles');
echo "Addon database tables dropped.\n";
DROPEOF

if [ "$(id -u)" -eq 0 ]; then
    if id "$PANEL_OWNER" >/dev/null 2>&1; then
        sudo -u "$PANEL_OWNER" php "$DROP_SCRIPT"
    else
        php "$DROP_SCRIPT"
    fi
else
    php "$DROP_SCRIPT"
fi

rm -f "$DROP_SCRIPT"
echo -e "${GREEN}Database cleaned up successfully.${NC}"
echo ""

echo -e "${YELLOW}Step 5: Removing copied addon files...${NC}"

rm -f "$PANEL_PATH/app/Models/AdminRole.php"
rm -f "$PANEL_PATH/app/Models/AdminRolePermission.php"
rm -f "$PANEL_PATH/app/Models/AdminUserRole.php"
rm -f "$PANEL_PATH/app/Models/Traits/HasAdminRoles.php"
rm -f "$PANEL_PATH/app/Http/Middleware/AdminPermissionMiddleware.php"
rm -f "$PANEL_PATH/app/Http/Middleware/InjectSidebarMiddleware.php"
rm -f "$PANEL_PATH/app/Http/Middleware/Api/Client/Server/ExtendedAuthenticateServerAccess.php"
rm -f "$PANEL_PATH/app/Http/Controllers/Admin/AdminRoleController.php"
rm -f "$PANEL_PATH/app/Http/Controllers/Admin/ActivityLogController.php"
rm -f "$PANEL_PATH/app/Http/Controllers/Api/Client/ExtendedClientController.php"
rm -f "$PANEL_PATH/app/Policies/ExtendedServerPolicy.php"
rm -f "$PANEL_PATH/app/Services/Servers/ExtendedGetUserPermissionsService.php"
rm -f "$PANEL_PATH/app/Services/Servers/ImplicitSubuserService.php"
rm -f "$PANEL_PATH/app/Providers/AdminPermissionsServiceProvider.php"
rm -f "$PANEL_PATH/config/permissions.php"
rm -f "$PANEL_PATH/config/admin-logs.php"
rm -f "$PANEL_PATH/routes/admin-roles.php"
rm -f "$PANEL_PATH/routes/admin-activity.php"
rm -rf "$PANEL_PATH/resources/views/admin/roles"
rm -rf "$PANEL_PATH/resources/views/admin/activity"

# Remove auto-updater
rm -f "$PANEL_PATH/pap-update.sh"

# Remove copied migrations
rm -f "$PANEL_PATH/database/migrations/"*_create_admin_roles_table.php

echo -e "${GREEN}Addon files removed.${NC}"
echo ""

echo -e "${YELLOW}Step 6: Removing auto-updater cron job and env vars...${NC}"

# Remove cron entry
if crontab -l 2>/dev/null | grep -qF "# PAP auto-update"; then
    crontab -l 2>/dev/null | grep -vF "# PAP auto-update" | crontab -
    echo -e "${GREEN}Removed PAP cron job.${NC}"
fi

# Remove env vars from .env
if [ -f "$PANEL_PATH/.env" ]; then
    sed -i '/^PAP_REPO_PATH=/d' "$PANEL_PATH/.env"
    sed -i '/^PAP_AUTO_UPDATE=/d' "$PANEL_PATH/.env"
    sed -i '/^# Pterodactyl Admin Permissions addon repo path/d' "$PANEL_PATH/.env"
    sed -i '/^# Enable\/disable PAP auto-updates/d' "$PANEL_PATH/.env"
    echo -e "${GREEN}Removed PAP env vars from .env.${NC}"
fi
echo ""

echo -e "${YELLOW}Step 7: Rebuilding final clean caches...${NC}"
run_artisan "config:cache"
run_artisan "route:cache"
run_artisan "view:cache"
echo -e "${GREEN}Caches rebuilt.${NC}"
echo ""

if [ "$(id -u)" -eq 0 ]; then
    echo -e "${YELLOW}Step 7: Re-verifying panel file ownership to $PANEL_OWNER:$PANEL_GROUP...${NC}"
    chown -R "$PANEL_OWNER:$PANEL_GROUP" "$PANEL_PATH/bootstrap/cache" "$PANEL_PATH/storage"
    echo -e "${GREEN}Ownership and permissions verified.${NC}"
    echo ""
fi

echo "====================================================="
echo -e "${GREEN}Uninstallation completed successfully!${NC}"
echo "====================================================="
