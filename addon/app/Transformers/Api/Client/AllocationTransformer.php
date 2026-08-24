<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\Allocation;

class AllocationTransformer extends BaseClientTransformer
{
    /**
     * Return the resource name for the JSONAPI output.
     */
    public function getResourceName(): string
    {
        return 'allocation';
    }

    public function transform(Allocation $model): array
    {
        return [
            'id' => $model->id,
            'ip' => $model->ip,
            'ip_alias' => $model->ip_alias,
            'port' => $model->port,
            'notes' => $model->notes,
            // Vanilla dereferences $model->server unconditionally, which
            // fatals when the server relation is not loaded (lazy loading
            // is disabled in this codebase).
            'is_default' => $model->server?->allocation_id === $model->id,
        ];
    }
}
