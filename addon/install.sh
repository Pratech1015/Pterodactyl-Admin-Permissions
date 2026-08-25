#!/bin/bash

# Pterodactyl Admin Permissions Manager - Installation Script
# This script installs the permission manager addon into a Pterodactyl Panel installation.

set -e

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Detect panel path
PANEL_PATH="${1:-/var/www/pterodactyl}"

echo -e "${YELLOW}Pterodactyl Admin Permissions Manager Installer${NC}"
echo "====================================================="
echo ""

# Check if panel path exists
if [ ! -d "$PANEL_PATH" ]; then
    echo -e "${RED}Error: Pterodactyl panel not found at $PANEL_PATH${NC}"
    echo "Usage: $0 [panel-path]"
    echo "Example: $0 /var/www/pterodactyl"
    exit 1
fi

# Check if artisan exists
if [ ! -f "$PANEL_PATH/artisan" ]; then
    echo -e "${RED}Error: Laravel artisan not found at $PANEL_PATH/artisan${NC}"
    echo "Please provide the correct path to your Pterodactyl panel installation."
    exit 1
fi

echo -e "${GREEN}Panel found at: $PANEL_PATH${NC}"
echo ""

# Get script directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Define backup function
create_backup() {
    local file="$1"
    if [ -f "$file" ] && [ ! -f "${file}.bak" ]; then
        cp "$file" "${file}.bak"
        echo -e "${GREEN}Created backup of $(basename "$file")${NC}"
    fi
}

# Define validation & restore function
validate_php_file() {
    local file="$1"
    if ! php -l "$file" > /dev/null 2>&1; then
        echo -e "${RED}Syntax validation failed for $(basename "$file")!${NC}"
        if [ -f "${file}.bak" ]; then
            echo -e "${YELLOW}Restoring backup of $(basename "$file")...${NC}"
            cp "${file}.bak" "$file"
        fi
        return 1
    fi
    return 0
}

# Determine web server user/group from existing files (e.g., storage or bootstrap/cache)
PANEL_OWNER=$(stat -c '%U' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || stat -c '%U' "$PANEL_PATH/storage" 2>/dev/null || echo "www-data")
PANEL_GROUP=$(stat -c '%G' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || stat -c '%G' "$PANEL_PATH/storage" 2>/dev/null || echo "www-data")

echo -e "${YELLOW}Detected panel file owner: $PANEL_OWNER:$PANEL_GROUP${NC}"
echo ""

echo -e "${YELLOW}Step 1: Copying addon files...${NC}"

# Create addon directories in panel
mkdir -p "$PANEL_PATH/app/Http/Middleware"
mkdir -p "$PANEL_PATH/app/Http/Middleware/Api/Client/Server"
mkdir -p "$PANEL_PATH/app/Http/Controllers/Admin"
mkdir -p "$PANEL_PATH/app/Http/Controllers/Api/Client"
mkdir -p "$PANEL_PATH/app/Models/Traits"
mkdir -p "$PANEL_PATH/app/Policies"
mkdir -p "$PANEL_PATH/app/Services/Servers"
mkdir -p "$PANEL_PATH/config"
mkdir -p "$PANEL_PATH/routes"
mkdir -p "$PANEL_PATH/resources/views/admin/roles"
mkdir -p "$PANEL_PATH/resources/views/admin/activity"

# Copy files
cp "$SCRIPT_DIR/app/Models/AdminRole.php" "$PANEL_PATH/app/Models/"
cp "$SCRIPT_DIR/app/Models/AdminRolePermission.php" "$PANEL_PATH/app/Models/"
cp "$SCRIPT_DIR/app/Models/AdminUserRole.php" "$PANEL_PATH/app/Models/"
cp "$SCRIPT_DIR/app/Models/Traits/HasAdminRoles.php" "$PANEL_PATH/app/Models/Traits/"
cp "$SCRIPT_DIR/app/Http/Middleware/AdminPermissionMiddleware.php" "$PANEL_PATH/app/Http/Middleware/"
mkdir -p "$PANEL_PATH/app/Services/Admin"
cp "$SCRIPT_DIR/app/Services/Admin/AdminRoutePermissionResolver.php" "$PANEL_PATH/app/Services/Admin/"
mkdir -p "$PANEL_PATH/app/Http/Requests/Admin"
cp "$SCRIPT_DIR/app/Http/Requests/Admin/AdminFormRequest.php" "$PANEL_PATH/app/Http/Requests/Admin/"
cp "$SCRIPT_DIR/app/Http/Middleware/InjectSidebarMiddleware.php" "$PANEL_PATH/app/Http/Middleware/"
cp "$SCRIPT_DIR/app/Http/Middleware/Api/Client/Server/ExtendedAuthenticateServerAccess.php" "$PANEL_PATH/app/Http/Middleware/Api/Client/Server/"
cp "$SCRIPT_DIR/app/Http/Controllers/Admin/AdminRoleController.php" "$PANEL_PATH/app/Http/Controllers/Admin/"
cp "$SCRIPT_DIR/app/Http/Controllers/Admin/ActivityLogController.php" "$PANEL_PATH/app/Http/Controllers/Admin/"
cp "$SCRIPT_DIR/app/Http/Controllers/Api/Client/ExtendedClientController.php" "$PANEL_PATH/app/Http/Controllers/Api/Client/"
cp "$SCRIPT_DIR/app/Policies/ExtendedServerPolicy.php" "$PANEL_PATH/app/Policies/"
cp "$SCRIPT_DIR/app/Services/Servers/ExtendedGetUserPermissionsService.php" "$PANEL_PATH/app/Services/Servers/"
cp "$SCRIPT_DIR/app/Services/Servers/ImplicitSubuserService.php" "$PANEL_PATH/app/Services/Servers/"
cp "$SCRIPT_DIR/app/Providers/AdminPermissionsServiceProvider.php" "$PANEL_PATH/app/Providers/"
cp "$SCRIPT_DIR/config/permissions.php" "$PANEL_PATH/config/permissions.php"
cp "$SCRIPT_DIR/config/admin-logs.php" "$PANEL_PATH/config/admin-logs.php"
cp "$SCRIPT_DIR/routes/admin.php" "$PANEL_PATH/routes/admin-roles.php"
cp "$SCRIPT_DIR/routes/admin-activity.php" "$PANEL_PATH/routes/admin-activity.php"
cp -r "$SCRIPT_DIR/resources/views/admin/roles/"* "$PANEL_PATH/resources/views/admin/roles/"
cp "$SCRIPT_DIR/resources/views/admin/activity/index.blade.php" "$PANEL_PATH/resources/views/admin/activity/index.blade.php"

# Copy auto-update script
chmod +x "$SCRIPT_DIR/pap-update.sh"
cp "$SCRIPT_DIR/pap-update.sh" "$PANEL_PATH/pap-update.sh"
chmod +x "$PANEL_PATH/pap-update.sh"

# Validate added PHP files
for file in "$PANEL_PATH/app/Models/AdminRole.php" \
            "$PANEL_PATH/app/Models/AdminRolePermission.php" \
            "$PANEL_PATH/app/Models/AdminUserRole.php" \
            "$PANEL_PATH/app/Models/Traits/HasAdminRoles.php" \
            "$PANEL_PATH/app/Http/Middleware/AdminPermissionMiddleware.php" \
            "$PANEL_PATH/app/Services/Admin/AdminRoutePermissionResolver.php" \
            "$PANEL_PATH/app/Http/Requests/Admin/AdminFormRequest.php" \
            "$PANEL_PATH/app/Http/Middleware/InjectSidebarMiddleware.php" \
            "$PANEL_PATH/app/Http/Middleware/Api/Client/Server/ExtendedAuthenticateServerAccess.php" \
            "$PANEL_PATH/app/Http/Controllers/Admin/AdminRoleController.php" \
            "$PANEL_PATH/app/Http/Controllers/Admin/ActivityLogController.php" \
            "$PANEL_PATH/app/Http/Controllers/Api/Client/ExtendedClientController.php" \
            "$PANEL_PATH/app/Policies/ExtendedServerPolicy.php" \
            "$PANEL_PATH/app/Services/Servers/ExtendedGetUserPermissionsService.php" \
            "$PANEL_PATH/app/Services/Servers/ImplicitSubuserService.php" \
            "$PANEL_PATH/app/Providers/AdminPermissionsServiceProvider.php" \
            "$PANEL_PATH/config/permissions.php" \
            "$PANEL_PATH/config/admin-logs.php" \
            "$PANEL_PATH/routes/admin-roles.php" \
            "$PANEL_PATH/routes/admin-activity.php"; do
    if [ -f "$file" ]; then
        if ! validate_php_file "$file"; then
            echo -e "${RED}Installation aborted due to a syntax error in copied files.${NC}"
            exit 1
        fi
    fi
done

echo -e "${GREEN}Files copied and validated successfully.${NC}"
echo ""

echo -e "${YELLOW}Step 2: Copying database migrations...${NC}"

# Copy migrations
cp "$SCRIPT_DIR/database/migrations/"*.php "$PANEL_PATH/database/migrations/"

echo -e "${GREEN}Migrations copied.${NC}"
echo ""

echo -e "${YELLOW}Step 3: Registering service provider...${NC}"

# Detect if Laravel uses config/app.php or bootstrap/providers.php (Laravel 11+)
PROVIDERS_FILE=""
if [ -f "$PANEL_PATH/bootstrap/providers.php" ]; then
    PROVIDERS_FILE="$PANEL_PATH/bootstrap/providers.php"
elif [ -f "$PANEL_PATH/config/app.php" ]; then
    PROVIDERS_FILE="$PANEL_PATH/config/app.php"
fi

if [ -n "$PROVIDERS_FILE" ]; then
    create_backup "$PROVIDERS_FILE"
    
    # Idempotent registration check
    if grep -q "AdminPermissionsServiceProvider" "$PROVIDERS_FILE"; then
        echo -e "${GREEN}Service provider already registered in $(basename "$PROVIDERS_FILE").${NC}"
    else
        if [ "$(basename "$PROVIDERS_FILE")" = "providers.php" ]; then
            # Insert before the closing bracket of the return array
            sed -i "/];/i\\    Pterodactyl\\\\Providers\\\\AdminPermissionsServiceProvider::class," "$PROVIDERS_FILE"
        else
            # Insert after AppServiceProvider in config/app.php
            sed -i "/Pterodactyl\\\\Providers\\\\AppServiceProvider/a\\
\\        Pterodactyl\\\\Providers\\\\AdminPermissionsServiceProvider::class," "$PROVIDERS_FILE"
        fi
        
        # Validate syntax
        if ! validate_php_file "$PROVIDERS_FILE"; then
            echo -e "${RED}Failed to register service provider safely. Restoring configuration.${NC}"
            exit 1
        fi
        echo -e "${GREEN}Service provider registered in $(basename "$PROVIDERS_FILE").${NC}"
    fi
else
    echo -e "${RED}Error: Could not locate config/app.php or bootstrap/providers.php.${NC}"
    exit 1
fi
echo ""

echo -e "${YELLOW}Step 4: Installing permission-aware AdminAuthenticate middleware...${NC}"

MIDDLEWARE_FILE="$PANEL_PATH/app/Http/Middleware/AdminAuthenticate.php"
if [ -f "$MIDDLEWARE_FILE" ]; then
    create_backup "$MIDDLEWARE_FILE"

    # Replace with the canonical permission-aware implementation
    cp "$SCRIPT_DIR/app/Http/Middleware/AdminAuthenticate.php" "$MIDDLEWARE_FILE"

    if ! validate_php_file "$MIDDLEWARE_FILE"; then
        echo -e "${RED}Failed to install AdminAuthenticate middleware safely. Restoring.${NC}"
        exit 1
    fi
    echo -e "${GREEN}AdminAuthenticate middleware installed and validated.${NC}"
else
    echo -e "${RED}Error: AdminAuthenticate middleware not found at $MIDDLEWARE_FILE.${NC}"
    exit 1
fi
echo ""

echo -e "${YELLOW}Step 5: Installing role-aware AdminFormRequest...${NC}"

FORMREQUEST_FILE="$PANEL_PATH/app/Http/Requests/Admin/AdminFormRequest.php"
if [ -f "$FORMREQUEST_FILE" ]; then
    create_backup "$FORMREQUEST_FILE"

    # Replace with the role-aware implementation so admin form writes
    # respect delegated permissions instead of requiring root_admin.
    cp "$SCRIPT_DIR/app/Http/Requests/Admin/AdminFormRequest.php" "$FORMREQUEST_FILE"

    if ! validate_php_file "$FORMREQUEST_FILE"; then
        echo -e "${RED}Failed to install AdminFormRequest safely. Restoring.${NC}"
        exit 1
    fi
    echo -e "${GREEN}AdminFormRequest installed and validated.${NC}"
else
    echo -e "${RED}Error: AdminFormRequest not found at $FORMREQUEST_FILE.${NC}"
    exit 1
fi
echo ""

echo -e "${YELLOW}Step 6: Installing permission-gated server views...${NC}"

# These blades hide controls the viewing admin has no permission for.
# The originals are backed up so uninstall can restore them.
declare -A SERVER_VIEWS=(
    ["index.blade.php"]="resources/views/admin/servers/index.blade.php"
    ["details.blade.php"]="resources/views/admin/servers/view/details.blade.php"
    ["build.blade.php"]="resources/views/admin/servers/view/build.blade.php"
    ["startup.blade.php"]="resources/views/admin/servers/view/startup.blade.php"
    ["database.blade.php"]="resources/views/admin/servers/view/database.blade.php"
    ["manage.blade.php"]="resources/views/admin/servers/view/manage.blade.php"
    ["delete.blade.php"]="resources/views/admin/servers/view/delete.blade.php"
    ["mounts.blade.php"]="resources/views/admin/servers/view/mounts.blade.php"
)

VIEWS_OK=1
for name in "${!SERVER_VIEWS[@]}"; do
    source_file="$SCRIPT_DIR/${SERVER_VIEWS[$name]}"
    target_rel="${SERVER_VIEWS[$name]}"
    target="$PANEL_PATH/$target_rel"

    if [ ! -f "$source_file" ]; then
        echo -e "${RED}Error: $source_file not found.${NC}"
        VIEWS_OK=0
        continue
    fi

    if [ -f "$target" ]; then
        create_backup "$target"
    fi

    mkdir -p "$(dirname "$target")"
    cp "$source_file" "$target"

    echo -e "${GREEN}Installed $target_rel${NC}"
done

if [ "$VIEWS_OK" -ne 1 ]; then
    echo -e "${RED}Some server views could not be installed.${NC}"
    exit 1
fi
echo ""

echo -e "${YELLOW}Step 7: Installing permission-gated API transformers...${NC}"

# These replace vanilla transformers so the client API can omit network
# data for users without the allocation.read ability without crashing.
declare -A TRANSFORMERS=(
    ["AllocationTransformer.php"]="app/Transformers/Api/Client/AllocationTransformer.php"
    ["ServerTransformer.php"]="app/Transformers/Api/Client/ServerTransformer.php"
)

TRANSFORMERS_OK=1
for name in "${!TRANSFORMERS[@]}"; do
    source_file="$SCRIPT_DIR/${TRANSFORMERS[$name]}"
    target_rel="${TRANSFORMERS[$name]}"
    target="$PANEL_PATH/$target_rel"

    if [ ! -f "$source_file" ]; then
        echo -e "${RED}Error: $source_file not found.${NC}"
        TRANSFORMERS_OK=0
        continue
    fi

    if [ -f "$target" ]; then
        create_backup "$target"
    fi

    mkdir -p "$(dirname "$target")"
    cp "$source_file" "$target"

    if ! validate_php_file "$target"; then
        TRANSFORMERS_OK=0
        continue
    fi

    echo -e "${GREEN}Installed $target_rel${NC}"
done

if [ "$TRANSFORMERS_OK" -ne 1 ]; then
    echo -e "${RED}Some API transformers could not be installed.${NC}"
    exit 1
fi
echo ""

echo -e "${YELLOW}Step 8: Patching client SPA console visibility...${NC}"

# Vanilla marks the Console tab with permission:null so every subuser sees
# it (and lands on an "Access Denied" screen for direct URLs). Gate it on
# any control.* ability so only users with console or power permissions
# get the tab. The chunk is located by content marker, not filename, so it
# survives asset hash changes between panel releases.
CONSOLE_PATCHED=0
for asset in "$PANEL_PATH"/public/assets/*.js; do
    [ -f "$asset" ] || continue
    if grep -q 'permission:null,name:"Console"' "$asset"; then
        create_backup "$asset"
        sed -i 's|{path:"/",permission:null,name:"Console"|{path:"/",permission:"control.*",name:"Console"|' "$asset"
        if grep -q 'permission:"control.\*",name:"Console"' "$asset"; then
            echo -e "${GREEN}Patched $(basename "$asset") (Console tab gated on control.*)${NC}"
            CONSOLE_PATCHED=1
        else
            echo -e "${RED}Failed to patch $(basename "$asset")${NC}"
            if [ -f "${asset}.bak" ]; then cp "${asset}.bak" "$asset"; fi
        fi
        break
    fi
done

if [ "$CONSOLE_PATCHED" -ne 1 ]; then
    echo -e "${YELLOW}Warning: no SPA asset matched the console router marker. The Console tab will stay visible for all users.${NC}"
fi
echo ""

echo -e "${YELLOW}Step 9: Patching User model...${NC}"

USER_MODEL="$PANEL_PATH/app/Models/User.php"
if [ -f "$USER_MODEL" ]; then
    create_backup "$USER_MODEL"
    
    if ! grep -q "HasAdminRoles" "$USER_MODEL"; then
        # Add use statement after namespace or namespace use block
        sed -i "/use Pterodactyl\\\\Traits\\\\Helpers\\\\AvailableLanguages;/a\\
use Pterodactyl\\\\Models\\\\Traits\\\\HasAdminRoles;" "$USER_MODEL"

        # Add trait usage after AvailableLanguages trait usage
        sed -i "/use AvailableLanguages;/a\\
    use HasAdminRoles;" "$USER_MODEL"

        if ! validate_php_file "$USER_MODEL"; then
            echo -e "${RED}Failed to patch User model safely. Restoring.${NC}"
            exit 1
        fi
        echo -e "${GREEN}User model patched and validated with HasAdminRoles trait.${NC}"
    else
        echo -e "${GREEN}User model already patched with HasAdminRoles trait.${NC}"
    fi
else
    echo -e "${RED}Error: User model not found at $USER_MODEL.${NC}"
    exit 1
fi
echo ""

echo -e "${YELLOW}Step 9.5: Installing activity-logging admin controllers...${NC}"

# These controllers are identical to the vanilla Pterodactyl ones except with
# Activity::event() calls added after each write action.
declare -A ACTIVITY_CONTROLLERS=(
    ["app/Http/Controllers/Admin/ServersController.php"]="app/Http/Controllers/Admin/ServersController.php"
    ["app/Http/Controllers/Admin/Servers/CreateServerController.php"]="app/Http/Controllers/Admin/Servers/CreateServerController.php"
    ["app/Http/Controllers/Admin/Servers/ServerTransferController.php"]="app/Http/Controllers/Admin/Servers/ServerTransferController.php"
    ["app/Http/Controllers/Admin/UserController.php"]="app/Http/Controllers/Admin/UserController.php"
    ["app/Http/Controllers/Admin/NodesController.php"]="app/Http/Controllers/Admin/NodesController.php"
    ["app/Http/Controllers/Admin/LocationController.php"]="app/Http/Controllers/Admin/LocationController.php"
    ["app/Http/Controllers/Admin/DatabaseController.php"]="app/Http/Controllers/Admin/DatabaseController.php"
    ["app/Http/Controllers/Admin/MountController.php"]="app/Http/Controllers/Admin/MountController.php"
    ["app/Http/Controllers/Admin/Nests/NestController.php"]="app/Http/Controllers/Admin/Nests/NestController.php"
    ["app/Http/Controllers/Admin/Nests/EggController.php"]="app/Http/Controllers/Admin/Nests/EggController.php"
    ["app/Http/Controllers/Admin/ApiController.php"]="app/Http/Controllers/Admin/ApiController.php"
    ["app/Http/Controllers/Admin/Settings/IndexController.php"]="app/Http/Controllers/Admin/Settings/IndexController.php"
    ["app/Http/Controllers/Admin/Settings/MailController.php"]="app/Http/Controllers/Admin/Settings/MailController.php"
)

CONTROLLERS_OK=1
for name in "${!ACTIVITY_CONTROLLERS[@]}"; do
    source_file="$SCRIPT_DIR/${ACTIVITY_CONTROLLERS[$name]}"
    target="$PANEL_PATH/${ACTIVITY_CONTROLLERS[$name]}"

    if [ ! -f "$source_file" ]; then
        echo -e "${RED}Warning: $source_file not found, skipping.${NC}"
        continue
    fi

    if [ -f "$target" ]; then
        create_backup "$target"
    fi

    mkdir -p "$(dirname "$target")"
    cp "$source_file" "$target"

    if ! validate_php_file "$target"; then
        echo -e "${RED}Failed to install $(basename "$target") safely.${NC}"
        CONTROLLERS_OK=0
        continue
    fi

    echo -e "${GREEN}Installed ${ACTIVITY_CONTROLLERS[$name]}${NC}"
done

if [ "$CONTROLLERS_OK" -ne 1 ]; then
    echo -e "${YELLOW}Warning: Some activity-logging controllers had issues.${NC}"
fi
echo ""

echo -e "${YELLOW}Step 9.6: Patching ActivityLogService for admin-logs toggle...${NC}"

ACTIVITY_LOG_SERVICE="$PANEL_PATH/app/Services/Activity/ActivityLogService.php"
if [ -f "$ACTIVITY_LOG_SERVICE" ]; then
    create_backup "$ACTIVITY_LOG_SERVICE"

    # If the admin-logs check is not yet present, inject it before the try block in log()
    if ! grep -q "admin-logs.enabled" "$ACTIVITY_LOG_SERVICE"; then
        sed -i '/try {/i\
        if (str_starts_with((string) $activity->event, '\''admin:'\'') \&\& !config('\''admin-logs.enabled'\'', true)) {\
            $this->reset();\
            return $activity;\
        }\
' "$ACTIVITY_LOG_SERVICE"

        if ! validate_php_file "$ACTIVITY_LOG_SERVICE"; then
            echo -e "${RED}Failed to patch ActivityLogService safely. Restoring.${NC}"
            exit 1
        fi
        echo -e "${GREEN}ActivityLogService patched with admin-logs toggle.${NC}"
    else
        echo -e "${GREEN}ActivityLogService already patched with admin-logs toggle.${NC}"
    fi
else
    echo -e "${YELLOW}Warning: ActivityLogService.php not found, skipping patch.${NC}"
fi
echo ""

# Run Laravel commands as the appropriate web server user (if possible) or root and fix permissions
run_artisan() {
    local cmd="$1"
    if [ "$(id -u)" -eq 0 ]; then
        # Running as root, try running as the web user or fall back to root and then fix permissions
        if id "$PANEL_OWNER" >/dev/null 2>&1; then
            sudo -u "$PANEL_OWNER" php "$PANEL_PATH/artisan" $cmd
        else
            php "$PANEL_PATH/artisan" $cmd
        fi
    else
        # Not root, run directly
        php "$PANEL_PATH/artisan" $cmd
    fi
}

echo -e "${YELLOW}Step 10: Running database migrations...${NC}"
run_artisan "migrate --force"
echo -e "${GREEN}Database migrations completed successfully.${NC}"
echo ""

echo -e "${YELLOW}Step 11: Clearing and rebuilding caches...${NC}"
run_artisan "config:clear"
run_artisan "route:clear"
run_artisan "view:clear"
run_artisan "config:cache"
run_artisan "route:cache"
run_artisan "view:cache"
echo -e "${GREEN}Caches successfully optimized.${NC}"
echo ""

# Ensure all permissions and ownerships are correct on bootstrap/cache and storage
if [ "$(id -u)" -eq 0 ]; then
    echo -e "${YELLOW}Step 12: Fixing file ownership to $PANEL_OWNER:$PANEL_GROUP...${NC}"
    chown -R "$PANEL_OWNER:$PANEL_GROUP" "$PANEL_PATH/bootstrap/cache" "$PANEL_PATH/storage"
    echo -e "${GREEN}Ownership and permissions verified.${NC}"
    echo ""
fi

echo -e "${YELLOW}Step 13: Configuring auto-updater...${NC}"

# Save repo path and auto-update toggle to .env (idempotent)
if [ ! -f "$PANEL_PATH/.env" ]; then
    echo -e "${RED}Warning: .env file not found, skipping auto-updater setup.${NC}"
else
    # PAP_REPO_PATH — only set if not already present
    if ! grep -q "^PAP_REPO_PATH=" "$PANEL_PATH/.env"; then
        echo "" >> "$PANEL_PATH/.env"
        echo "# Pterodactyl Admin Permissions addon repo path (for auto-updates)" >> "$PANEL_PATH/.env"
        echo "PAP_REPO_PATH=$SCRIPT_DIR" >> "$PANEL_PATH/.env"
        echo -e "${GREEN}Set PAP_REPO_PATH in .env${NC}"
    else
        echo -e "${GREEN}PAP_REPO_PATH already set in .env${NC}"
    fi

    # PAP_AUTO_UPDATE — only set if not already present
    if ! grep -q "^PAP_AUTO_UPDATE=" "$PANEL_PATH/.env"; then
        echo "" >> "$PANEL_PATH/.env"
        echo "# Enable/disable PAP auto-updates (true|false, default: true)" >> "$PANEL_PATH/.env"
        echo "PAP_AUTO_UPDATE=true" >> "$PANEL_PATH/.env"
        echo -e "${GREEN}Set PAP_AUTO_UPDATE=true in .env${NC}"
    else
        echo -e "${GREEN}PAP_AUTO_UPDATE already set in .env${NC}"
    fi

    # Install cron job (every minute, idempotent)
    CRON_LINE="* * * * * $PANEL_PATH/pap-update.sh >> /dev/null 2>&1"
    CRON_MARKER="# PAP auto-update"

    if crontab -l 2>/dev/null | grep -qF "$CRON_MARKER"; then
        echo -e "${GREEN}Cron job already installed.${NC}"
    else
        (crontab -l 2>/dev/null; echo "$CRON_LINE  $CRON_MARKER") | crontab -
        echo -e "${GREEN}Cron job installed (every minute).${NC}"
    fi
fi
echo ""

echo "====================================================="
echo -e "${GREEN}Installation completed successfully!${NC}"
echo ""
echo "Notes:"
echo "  - Added dynamic sidebar link without modifying blade layouts."
echo "  - Ensured all patched files have valid PHP syntax."
echo "  - Restored proper owner/permissions on cache and storage directories."
echo ""
echo "Auto-updater:"
echo "  - PAP_AUTO_UPDATE=true  (set to false in .env to disable)"
echo "  - PAP_REPO_PATH=$SCRIPT_DIR"
echo "  - Cron runs every minute, checks for new commits, and applies them."
echo "  - Run manually: bash $PANEL_PATH/pap-update.sh"
echo ""
echo "Next steps:"
echo "  1. Log in to your Pterodactyl admin area."
echo "  2. Go to the brand new 'Roles' section in the sidebar."
echo "  3. Create roles and assign permissions as needed."
echo ""
echo "To uninstall, run: bash $SCRIPT_DIR/uninstall.sh $PANEL_PATH"
echo "====================================================="
