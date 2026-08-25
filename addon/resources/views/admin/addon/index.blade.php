@extends('layouts.admin')

@section('title')
    Addon Manager
@endsection

@section('content-header')
    <h1>Addon Manager<small>Pterodactyl Admin Permissions</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Addon</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        @if(session('success'))
            <div class="callout callout-success">
                <p>{{ session('success') }}</p>
            </div>
        @endif
        @if(session('error'))
            <div class="callout callout-danger">
                <p>{{ session('error') }}</p>
            </div>
        @endif

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Addon Status</h3>
            </div>
            <div class="box-body">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <td style="width:200px;"><strong>Installed Version</strong></td>
                            <td>
                                <code>{{ $currentShort }}</code>
                                @if($currentDate)
                                    <span class="text-muted" style="margin-left:8px;">{{ $currentDate }}</span>
                                @endif
                            </td>
                        </tr>
                        @if($repoValid && $remoteHash)
                        <tr>
                            <td><strong>Latest Available</strong></td>
                            <td>
                                <code>{{ $remoteShort }}</code>
                                @if($remoteDate)
                                    <span class="text-muted" style="margin-left:8px;">{{ $remoteDate }}</span>
                                @endif
                            </td>
                        </tr>
                        @endif
                        <tr>
                            <td><strong>Status</strong></td>
                            <td>
                                @if(!$repoValid)
                                    <span class="label label-warning"><i class="fa fa-exclamation-triangle"></i> Repository not configured</span>
                                @elseif($updateAvailable)
                                    <span class="label label-info"><i class="fa fa-arrow-up"></i> {{ $commitsAhead }} update(s) available</span>
                                @else
                                    <span class="label label-success"><i class="fa fa-check"></i> Up to date</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        @if(!$repoValid)
        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-info-circle"></i> Repository Not Configured</h3>
            </div>
            <div class="box-body">
                <p>To enable panel-based updates, set <code>PAP_REPO_PATH</code> in your <code>.env</code> file to the absolute path of the addon git repository.</p>
                <pre style="margin:0;">PAP_REPO_PATH=/path/to/Pterodactyl-Admin-Permissions</pre>
            </div>
        </div>
        @endif

        @if($repoValid && $updateAvailable && auth()->user()->hasAdminPermission('admin.addon.update'))
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-download"></i> Update Available</h3>
            </div>
            <div class="box-body">
                <p><strong>{{ $commitsAhead }}</strong> new commit(s) since your installed version:</p>
                <ul style="list-style:disc;padding-left:20px;">
                    @foreach($changelog as $line)
                        <li><code>{{ $line }}</code></li>
                    @endforeach
                </ul>
                <br>
                <form action="{{ route('admin.addon.update') }}" method="POST" onsubmit="return confirm('This will pull the latest changes and rebuild caches. Continue?');">
                    @csrf
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fa fa-download"></i> Update Now
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
