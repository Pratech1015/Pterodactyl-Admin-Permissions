@extends('layouts.admin')

@section('title', 'Create Admin Role')

@section('content-header')
    <h1>Create Admin Role<small>Create a new role with specific permissions</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.roles.index') }}">Roles</a></li>
        <li class="active">Create</li>
    </ol>
@endsection

@section('content')
<style>
    .perm-item {
        padding: 8px 10px;
        margin-bottom: 6px;
        border-radius: 4px;
        border: 1px solid #ddd;
        background: #f9f9f9;
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .perm-item:hover {
        border-color: #bbb;
    }
    .perm-item input[type="checkbox"] {
        margin-right: 8px;
    }
    .perm-item label {
        font-weight: 500;
        color: #555;
        cursor: pointer;
        margin-bottom: 0;
    }
    .perm-item small {
        color: #999;
        font-size: 11px;
        margin-left: 22px;
        display: block;
        margin-top: 2px;
    }
    .perm-item.checked {
        background: #d4edda;
        border-color: #28a745;
    }
    .perm-item.checked label {
        color: #155724;
    }
    .perm-item.checked small {
        color: #1e7e34;
    }
    .section-header {
        text-transform: uppercase;
        color: #605ca8;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
        border-bottom: 2px solid #605ca8;
        padding-bottom: 6px;
        margin-bottom: 12px;
    }
</style>

<div class="row">
    <div class="col-xs-12">
        <form action="{{ route('admin.roles.store') }}" method="POST">
            @csrf
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Role Information</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="name">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required maxlength="191" placeholder="e.g., Server Manager">
                        <p class="help-block">A unique name for this role.</p>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3" maxlength="500" placeholder="Optional description for this role">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Permissions</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-success" id="selectAll"><i class="fa fa-check-square-o"></i> Select All</button>
                        <button type="button" class="btn btn-xs btn-warning" id="deselectAll"><i class="fa fa-square-o"></i> Deselect All</button>
                    </div>
                </div>
                <div class="box-body">
                    @foreach ($permissions as $section => $sectionPermissions)
                        <div class="permission-section" style="margin-bottom: 20px;">
                            <h4 class="section-header">{{ ucfirst(str_replace('_', ' ', $section)) }}</h4>
                            <div class="row">
                                @foreach ($sectionPermissions as $permissionKey => $permissionDescription)
                                    <div class="col-md-4 col-sm-6">
                                        <div class="perm-item" onclick="this.querySelector('input').click()">
                                            <label>
                                                <input type="checkbox" name="permissions[]" value="{{ $permissionKey }}"
                                                    {{ in_array($permissionKey, old('permissions', [])) ? 'checked' : '' }}
                                                    onchange="togglePerm(this)">
                                                {{ $permissionDescription }}
                                            </label>
                                            <small>{{ $permissionKey }}</small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="box-footer">
                <a href="{{ route('admin.roles.index') }}" class="btn btn-default">Cancel</a>
                <button type="submit" class="btn btn-primary pull-right">Create Role</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        function togglePerm(cb) {
            var item = $(cb).closest('.perm-item');
            if (cb.checked) {
                item.addClass('checked');
            } else {
                item.removeClass('checked');
            }
        }

        $(function() {
            $('input[name="permissions[]"]').each(function() { togglePerm(this); });

            $('#selectAll').on('click', function() {
                $('input[name="permissions[]"]').prop('checked', true).each(function() { togglePerm(this); });
            });
            $('#deselectAll').on('click', function() {
                $('input[name="permissions[]"]').prop('checked', false).each(function() { togglePerm(this); });
            });
        });
    </script>
@endsection
