<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Activity Logging
    |--------------------------------------------------------------------------
    |
    | Set to false to disable all admin activity logging. When disabled,
    | no admin actions will be recorded in the activity log. Client-side
    | activity logging is not affected by this setting.
    |
    | This value may also be set in your .env as ADMIN_LOGS=true/false.
    |
    */

    'enabled' => env('ADMIN_LOGS', true),

    /*
    |--------------------------------------------------------------------------
    | Addon Repository Path
    |--------------------------------------------------------------------------
    |
    | Absolute path to the PAP addon git repository. Used by the admin panel
    | to check for updates and apply them. Set via PAP_REPO_PATH in .env.
    |
    */

    'repo_path' => env('PAP_REPO_PATH', ''),
];
