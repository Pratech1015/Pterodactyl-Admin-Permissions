<?php

namespace Pterodactyl\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

abstract class AdminFormRequest extends FormRequest
{
    /**
     * The rules to apply to the incoming form request.
     */
    abstract public function rules(): array;

    /**
     * Determine if the user is an admin and has permission to access this
     * form controller in the first place.
     *
     * Vanilla Pterodactyl only allows root admins here. This addon extends
     * that: users with delegated roles may pass when the current route's
     * mapped permission (see config/permissions.php) is held by any of their
     * roles. Routes without a mapping stay root-only.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (is_null($user)) {
            return false;
        }

        if ($user->root_admin) {
            return true;
        }

        if ($user->adminRoles()->count() === 0) {
            return false;
        }

        $permission = $this->resolveRoutePermission();

        if (!$permission) {
            return false;
        }

        return $user->hasAdminPermission($permission);
    }

    /**
     * Returns the permission required for the current route.
     */
    protected function resolveRoutePermission(): ?string
    {
        return app(\Pterodactyl\Services\Admin\AdminRoutePermissionResolver::class)
            ->resolve(
                $this->route()?->getName(),
                $this->getMethod(),
                $this->path()
            );
    }

    /**
     * Return only the fields that we are interested in from the request.
     * This will include empty fields as a null value.
     */
    public function normalize(?array $only = null): array
    {
        return $this->only($only ?? array_keys($this->rules()));
    }
}
