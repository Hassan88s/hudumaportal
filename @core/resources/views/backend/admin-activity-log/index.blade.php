@extends('backend.admin-master')

@section('site-title'){{ __('Admin Activity Log') }}@endsection

@section('content')
<div class="col-lg-12 col-ml-12 padding-bottom-30">
    <div class="row">
        <div class="col-12 mt-5">
            <div class="card">
                <div class="card-body">
                    <x-msg.error/>
                    <x-msg.success/>

                    <div class="header-wrap d-flex justify-content-between align-items-center margin-bottom-20 flex-wrap">
                        <h4 class="header-title mb-0">{{ __('Admin Activity Log') }}</h4>
                        <span class="text-muted">{{ sprintf(__('%s entries'), number_format($logs->total())) }}</span>
                    </div>

                    <form method="GET" action="{{ route('admin.activity.log') }}" class="margin-bottom-20">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label class="small text-muted">{{ __('Admin') }}</label>
                                <select name="admin_id" class="form-control">
                                    <option value="">{{ __('All admins') }}</option>
                                    @foreach($admins as $a)
                                        <option value="{{ $a->admin_id }}" @selected(request('admin_id') == $a->admin_id)>
                                            {{ $a->admin_name ?: __('Unknown') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small text-muted">{{ __('Event') }}</label>
                                <select name="event" class="form-control">
                                    <option value="">{{ __('All events') }}</option>
                                    @foreach($events as $e)
                                        <option value="{{ $e }}" @selected(request('event') === $e)>{{ $e }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small text-muted">{{ __('From') }}</label>
                                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small text-muted">{{ __('To') }}</label>
                                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="small text-muted">{{ __('Search') }}</label>
                                <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                                       placeholder="{{ __('Action, name, email or IP') }}">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('Filter') }}</button>
                        <a href="{{ route('admin.activity.log') }}" class="btn btn-secondary btn-sm">{{ __('Reset') }}</a>
                    </form>

                    <div class="table-wrap table-responsive">
                        <table class="table table-hover">
                            <thead class="text-capitalize">
                            <tr>
                                <th>{{ __('When') }}</th>
                                <th>{{ __('Admin') }}</th>
                                <th>{{ __('Event') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>{{ __('IP Address') }}</th>
                                <th>{{ __('Details') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td style="white-space:nowrap">
                                        {{ $log->created_at?->format('d M Y, H:i') }}
                                    </td>
                                    <td>
                                        {{ $log->admin_name ?: __('Unknown') }}
                                        @if($log->admin_roles)
                                            <br><small class="text-muted">{{ $log->admin_roles }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $log->badgeClass() }}">{{ $log->eventLabel() }}</span>
                                    </td>
                                    <td>{{ $log->description }}</td>
                                    <td><small>{{ $log->ip }}</small></td>
                                    <td>
                                        <a href="{{ route('admin.activity.log.show', $log->id) }}"
                                           class="btn btn-sm btn-outline-primary">{{ __('View') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted" style="padding:30px">
                                        {{ __('No activity recorded yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($logs->hasPages())
                        <div style="padding:10px 0">{{ $logs->links() }}</div>
                    @endif

                    <hr>

                    <form method="POST" action="{{ route('admin.activity.log.prune') }}"
                          onsubmit="return confirm('{{ __('Permanently delete log entries older than the chosen number of days? This cannot be undone.') }}')">
                        @csrf
                        <div class="d-flex align-items-end flex-wrap" style="gap:10px">
                            <div>
                                <label class="small text-muted">{{ __('Delete entries older than (days)') }}</label>
                                <input type="number" name="days" value="365" min="7" max="3650" class="form-control" style="max-width:160px">
                            </div>
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('Prune old entries') }}</button>
                        </div>
                        <small class="text-muted d-block mt-2">
                            {{ __('The log grows with every admin action. Pruning is itself recorded.') }}
                        </small>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
