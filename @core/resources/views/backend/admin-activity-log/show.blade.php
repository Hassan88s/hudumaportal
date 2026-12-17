@extends('backend.admin-master')

@section('site-title'){{ __('Activity Detail') }}@endsection

@section('content')
<div class="col-lg-12 col-ml-12 padding-bottom-30">
    <div class="row">
        <div class="col-12 mt-5">
            <div class="card">
                <div class="card-body">
                    <div class="header-wrap d-flex justify-content-between align-items-center margin-bottom-20">
                        <h4 class="header-title mb-0">{{ __('Activity Detail') }}</h4>
                        <a href="{{ route('admin.activity.log') }}" class="btn btn-secondary btn-sm">{{ __('Back to log') }}</a>
                    </div>

                    <table class="table">
                        <tbody>
                        <tr>
                            <th style="width:220px">{{ __('When') }}</th>
                            <td>{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Admin') }}</th>
                            <td>
                                {{ $log->admin_name ?: __('Unknown') }}
                                @if($log->admin_email)<br><small class="text-muted">{{ $log->admin_email }}</small>@endif
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __('Role') }}</th>
                            <td>{{ $log->admin_roles ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Event') }}</th>
                            <td><span class="badge bg-{{ $log->badgeClass() }}">{{ $log->eventLabel() }}</span></td>
                        </tr>
                        <tr>
                            <th>{{ __('Action') }}</th>
                            <td>{{ $log->description ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Route') }}</th>
                            <td><code>{{ $log->route_name ?: '—' }}</code></td>
                        </tr>
                        <tr>
                            <th>{{ __('Request') }}</th>
                            <td><code>{{ $log->method }}</code> {{ $log->url }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('IP Address') }}</th>
                            <td>{{ $log->ip ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Browser') }}</th>
                            <td><small>{{ $log->user_agent ?: '—' }}</small></td>
                        </tr>
                        </tbody>
                    </table>

                    <h5 class="margin-top-30">{{ __('Submitted data') }}</h5>
                    <p class="text-muted small">
                        {{ __('Passwords, API keys and card fields are replaced with [redacted] before the entry is saved.') }}
                    </p>

                    @if($log->properties)
                        <pre style="background:#f6f8fa;padding:15px;border-radius:5px;overflow:auto;max-height:420px">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    @else
                        <p class="text-muted">{{ __('Nothing was submitted with this action.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
