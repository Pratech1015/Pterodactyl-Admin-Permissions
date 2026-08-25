@extends('layouts.admin')

@section('title')
    Activity Log
@endsection

@section('content-header')
    <h1>Activity Log<small>Track all admin actions across the panel.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Activity Log</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Activity Log</h3>
                <div class="box-tools pull-right">
                    <form action="{{ route('admin.activity.log') }}" method="GET" class="form-inline">
                        <div class="input-group input-group-sm" style="width:200px;">
                            <input type="text" name="event" class="form-control" value="{{ request()->input('event') }}" placeholder="Event name...">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-default"><i class="fa fa-search"></i></button>
                            </div>
                        </div>
                        <div class="input-group input-group-sm" style="width:140px;margin-left:5px;">
                            <input type="text" name="ip" class="form-control" value="{{ request()->input('ip') }}" placeholder="IP address...">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-default"><i class="fa fa-search"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Event</th>
                            <th>Actor</th>
                            <th>IP</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>
                                    <span data-toggle="tooltip" data-placement="top" title="{{ $log->timestamp }}">
                                        {{ $log->timestamp->diffForHumans() }}
                                    </span>
                                </td>
                                <td><code>{{ $log->event }}</code></td>
                                <td>
                                    @if($log->actor)
                                        @if(isset($log->actor->username))
                                            <a href="{{ route('admin.users.view', $log->actor->id) }}">{{ $log->actor->username }}</a>
                                        @else
                                            {{ $log->actor_type }}#{{ $log->actor_id }}
                                        @endif
                                    @else
                                        <span class="text-muted">System</span>
                                    @endif
                                </td>
                                <td><code>{{ $log->ip }}</code></td>
                                <td>
                                    {{ $log->description ?? '—' }}
                                    @if($log->properties && $log->properties->count())
                                        <button class="btn btn-xs btn-default" data-toggle="collapse" data-target="#props-{{ $log->id }}">
                                            <i class="fa fa-code"></i>
                                        </button>
                                        <div id="props-{{ $log->id }}" class="collapse" style="margin-top:5px;">
                                            <pre style="margin:0;font-size:11px;">{{ json_encode($log->properties->toArray(), JSON_PRETTY_PRINT) }}</pre>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No activity logs found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="box-footer with-border">
                    <div class="col-md-12 text-center">{!! $logs->appends(request()->query())->render() !!}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
