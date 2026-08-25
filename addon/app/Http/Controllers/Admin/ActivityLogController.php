<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Models\ActivityLog;
use Pterodactyl\Http\Controllers\Controller;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = ActivityLog::query()
            ->with('actor', 'subjects')
            ->orderBy('timestamp', 'desc');

        if ($event = $request->input('event')) {
            $query->where('event', 'like', '%' . $event . '%');
        }

        if ($actorId = $request->input('actor_id')) {
            $query->where('actor_id', $actorId);
        }

        if ($ip = $request->input('ip')) {
            $query->where('ip', $ip);
        }

        $logs = $query->paginate(min($request->input('per_page', 50), 100))
            ->appends($request->query());

        return view('admin.activity.index', ['logs' => $logs]);
    }
}
