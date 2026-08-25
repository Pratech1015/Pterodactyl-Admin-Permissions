@extends('layouts.admin')

@section('title', 'Admin Roles')

@section('content-header')
    <h1>Admin Roles<small>Manage administrator roles and permissions</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Roles</li>
    </ol>
@endsection

@section('content')
@if(session('alert'))
<div class="alert alert-{{ session('alert')[0] }} alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    {{ session('alert')[1] }}
</div>
@endif
<div class="row">
    <div class="col-xs-12">
        @if($update['repoValid'] && $update['updateAvailable'] && auth()->user()->hasAdminPermission('admin.addon.update'))
        <div class="box box-info" style="margin-bottom:15px;">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-arrow-up"></i> Addon Update Available</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-8">
                        <p style="margin:0 0 5px;"><strong>{{ $update['commitsAhead'] }}</strong> new commit(s) since installed version (<code>{{ $update['currentShort'] }}</code>):</p>
                        <ul style="list-style:disc;padding-left:20px;margin:0 0 10px;">
                            @foreach($update['changelog'] as $line)
                                <li><code>{{ $line }}</code></li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="col-md-4 text-right">
                        <form action="{{ route('admin.roles.update.addon') }}" method="POST" onsubmit="return confirm('This will pull the latest changes and rebuild caches. Continue?');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fa fa-download"></i> Update Now
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @elseif($update['repoValid'] && !$update['updateAvailable'])
        <div class="box box-success collapsed-box" style="margin-bottom:15px;">
            <div class="box-header with-border" data-widget="collapse" style="cursor:pointer;">
                <h3 class="box-title"><i class="fa fa-check"></i> Addon is up to date</h3>
                <div class="box-tools pull-right">
                    <button type="button" class="btn btn-box-tool"><i class="fa fa-plus"></i></button>
                </div>
            </div>
            <div class="box-body" style="display:none;">
                <p>Installed: <code>{{ $update['currentShort'] }}</code>@if($update['currentDate']) <span class="text-muted">({{ $update['currentDate'] }})</span>@endif</p>
            </div>
        </div>
        @elseif(!$update['repoValid'] && auth()->user()->root_admin)
        <div class="callout callout-warning" style="margin-bottom:15px;">
            <p><i class="fa fa-info-circle"></i> <strong>PAP_REPO_PATH</strong> not set in <code>.env</code>. Update checking is disabled.</p>
        </div>
        @endif
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Roles</h3>
                <div class="box-tools pull-right">
                    @if (auth()->user()->hasAdminPermission('admin.roles.create'))
                        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Create New Role
                        </a>
                    @endif
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Permissions</th>
                            <th>Users</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                <td>{{ $role->id }}</td>
                                <td>
                                    <strong>{{ $role->name }}</strong>
                                    @if ($role->is_default)
                                        <span class="label label-info" style="margin-left:4px;">Default</span>
                                    @endif
                                </td>
                                <td>{{ $role->description ?: '—' }}</td>
                                <td>
                                    @php $permNames = collect($role->permissions ?? [])->pluck('permission')->values(); @endphp
                                    <span class="label label-primary" data-toggle="tooltip" data-placement="top" title="{{ $permNames->implode(', ') }}" style="cursor:help;">
                                        {{ $role->permissions_count }} {{ str('permission')->plural($role->permissions_count) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($role->users_count > 0)
                                        <span class="label label-success">{{ $role->users_count }} {{ str('user')->plural($role->users_count) }}</span>
                                    @else
                                        <span class="label label-default">0</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if (auth()->user()->hasAdminPermission('admin.roles.update'))
                                        <a href="{{ route('admin.roles.edit', ['id' => $role->id]) }}" class="btn btn-xs btn-default" data-toggle="tooltip" title="Edit Role">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                    @endif
                                    @if (!$role->is_default && auth()->user()->hasAdminPermission('admin.roles.delete'))
                                        <form action="{{ route('admin.roles.delete', ['id' => $role->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this role?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger" data-toggle="tooltip" title="Delete Role">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">No roles have been created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xs-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">User Role Assignments</h3>
                <div class="box-tools pull-right">
                    @if (auth()->user()->hasAdminPermission('admin.roles.assign'))
                        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#assignRoleModal">
                            <i class="fa fa-plus"></i> Assign Role
                        </button>
                    @endif
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Root Admin</th>
                            <th>Assigned Roles</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $usersWithRoles = $users->filter(function ($user) {
                                return $user->root_admin || $user->adminRoles()->count() > 0;
                            });
                        @endphp
                        @forelse ($usersWithRoles as $user)
                            <tr>
                                <td>
                                    @if (auth()->user()->hasAdminPermission('admin.users.update'))
                                        <a href="{{ route('admin.users.view', ['user' => $user->id]) }}">{{ $user->username }}</a>
                                    @else
                                        {{ $user->username }}
                                    @endif
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @if ($user->root_admin)
                                        <span class="label label-danger">Root Admin</span>
                                    @else
                                        <span class="label label-default">No</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->adminRoles->count() > 0)
                                        @foreach ($user->adminRoles as $role)
                                            <span class="label label-primary" style="margin-right:3px;">
                                                {{ $role->name }}
                                                @if (!$user->root_admin && auth()->user()->hasAdminPermission('admin.roles.assign'))
                                                    <form action="{{ route('admin.roles.remove') }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                                                        <input type="hidden" name="role_id" value="{{ $role->id }}">
                                                        <button type="submit" class="btn-link" style="color:white;text-decoration:none;" data-toggle="tooltip" title="Remove Role">
                                                            <i class="fa fa-times"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if (auth()->user()->hasAdminPermission('admin.users.update'))
                                        <a href="{{ route('admin.users.view', ['user' => $user->id]) }}" class="btn btn-xs btn-default" data-toggle="tooltip" title="View User">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No users have been assigned roles yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Assign Role Modal -->
@if (auth()->user()->hasAdminPermission('admin.roles.assign'))
<div class="modal fade" id="assignRoleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.roles.assign') }}" method="POST">
                @csrf
                <div class="modal-header bg-aqua">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-user-plus"></i> Assign Role to User</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="user_id">Select User</label>
                        <select name="user_id" id="user_id" class="form-control select2" required>
                            <option value="">— Select a User —</option>
                            @foreach ($users as $user)
                                @if (!$user->root_admin)
                                    <option value="{{ $user->id }}">{{ $user->username }} ({{ $user->email }})</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="role_id">Select Role</label>
                        <select name="role_id" id="role_id" class="form-control" required>
                            <option value="">— Select a Role —</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Role</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('footer-scripts')
    @parent
    <script>
        $('[data-toggle="tooltip"]').tooltip();
    </script>
@endsection
