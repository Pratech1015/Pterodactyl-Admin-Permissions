<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Pterodactyl\Models\Server;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Pterodactyl\Models\Filters\MultiFieldServerFilter;
use Pterodactyl\Transformers\Api\Client\ServerTransformer;
use Pterodactyl\Http\Requests\Api\Client\GetServersRequest;
use Pterodactyl\Services\Servers\ImplicitSubuserService;

class ExtendedClientController extends ClientController
{
    /**
     * Return all the servers available to the client making the API request.
     *
     * Vanilla behaviour is preserved. The only change: implicit subusers
     * (users holding delegated admin permissions) are treated as if they were
     * a subuser of every server, so their regular server list includes servers
     * they can administer, and ?type=admin / ?type=admin-all behave like they
     * do for root admins.
     */
    public function index(GetServersRequest $request): array
    {
        $user = $request->user();
        $transformer = $this->getTransformer(ServerTransformer::class);
        $implicit = app(ImplicitSubuserService::class);

        // Start the query builder and ensure we eager load any requested relationships from the request.
        $builder = QueryBuilder::for(
            Server::query()->with($this->getIncludesForTransformer($transformer, ['node']))
        )->allowedFilters([
            'uuid',
            'name',
            'description',
            'external_id',
            AllowedFilter::custom('*', new MultiFieldServerFilter()),
        ]);

        $canBrowseAll = $implicit->canBrowseAllServers($user);

        $type = $request->input('type');
        // Either return all the servers the user has access to because they are an admin `?type=admin` or
        // just return all the servers the user has access to because they are the owner or a subuser of the
        // server. If ?type=admin-all is passed all servers on the system will be returned to the user, rather
        // than only servers they can see because they are an admin.
        if (in_array($type, ['admin', 'admin-all'])) {
            // If they aren't an admin and don't hold the delegated servers view
            // permission, don't fail the request — just make it a query that will
            // never return any results back.
            if (!$canBrowseAll) {
                $builder->whereRaw('1 = 2');
            } else {
                $accessible = $user->accessibleServers()->pluck('id')->all();

                $builder = $type === 'admin-all'
                    ? $builder
                    : $builder->whereNotIn('servers.id', $accessible);
            }
        } elseif ($type === 'owner') {
            $builder = $builder->where('servers.owner_id', $user->id);
        } else {
            // Vanilla semantics: the regular listing only contains servers the
            // user owns or is a real subuser of. Implicit subusers reach other
            // people's servers through the "others' servers" toggle
            // (?type=admin), exactly like root admins do.
            if (!$user->root_admin) {
                $builder = $builder->whereIn('servers.id', $user->accessibleServers()->pluck('id')->all());
            }
        }

        $servers = $builder->paginate(min($request->query('per_page', 50), 100))->appends($request->query());

        return $this->fractal->transformWith($transformer)->collection($servers)->toArray();
    }
}
