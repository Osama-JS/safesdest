<div class="row g-4">
    <!-- معلومات أساسية -->
    <div class="col-12">
        <div class="card bg-label-secondary border-0 shadow-none">
            <div class="card-header border-bottom pb-3">
                <h6 class="card-title mb-0"><i class="ti ti-info-circle me-1"></i> {{ __('Basic Information') }}</h6>
            </div>
            <div class="card-body pt-3">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <span class="text-muted d-block mb-1">{{ __('User') }}</span>
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-sm me-2">
                                <span class="avatar-initial rounded-circle bg-primary"><i class="ti ti-user"></i></span>
                            </div>
                            <span class="fw-medium text-heading">{{ $log->user ? $log->user->name : __('Unknown') }}</span>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <span class="text-muted d-block mb-1">{{ __('Affected Table & Record ID') }}</span>
                        <span class="badge bg-label-info">{{ $log->table_name }}</span>
                        @if($log->record_id)
                            <span class="badge bg-label-primary font-monospace ms-1">{{ __('ID') }}: #{{ $log->record_id }}</span>
                        @endif
                    </div>
                    <div class="col-md-6 mb-3 mb-md-0">
                        <span class="text-muted d-block mb-1">{{ __('Action Type') }}</span>
                        @if($log->action == 'إنشاء')
                            <span class="badge bg-label-success"><i class="ti ti-plus me-1"></i> {{ __($log->action) }}</span>
                        @elseif($log->action == 'تحديث')
                            <span class="badge bg-label-warning"><i class="ti ti-edit me-1"></i> {{ __($log->action) }}</span>
                        @elseif($log->action == 'تعديل إجباري')
                            <span class="badge bg-danger text-white"><i class="ti ti-shield-lock me-1"></i> {{ __($log->action) }}</span>
                        @elseif($log->action == 'حذف')
                            <span class="badge bg-label-danger"><i class="ti ti-trash me-1"></i> {{ __($log->action) }}</span>
                        @else
                            <span class="badge bg-label-primary"><i class="ti ti-activity me-1"></i> {{ __($log->action) }}</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block mb-1">{{ __('Operation Date & IP') }}</span>
                        <span class="d-block text-heading"><i class="ti ti-calendar me-1"></i> {{ $log->created_at->format('Y-m-d h:i A') }}</span>
                        <span class="d-block text-muted small mt-1"><i class="ti ti-network me-1"></i> {{ $log->ip_address ?? __('Not available') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- التفاصيل والتغييرات -->
    <div class="col-12">
        <div class="card border border-label-primary shadow-none">
            <div class="card-header border-bottom pb-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0"><i class="ti ti-list-details me-1"></i> {{ __('Data Details') }}</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-borderless mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Field Name') }}</th>
                                @if(in_array($log->action, ['تحديث', 'حذف', 'تعديل إجباري']))
                                    <th class="text-danger">{{ __('Old Value') }}</th>
                                @endif
                                @if(in_array($log->action, ['تحديث', 'إنشاء', 'تعديل إجباري']))
                                    <th class="text-success">{{ __('New Value') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $keys = [];
                                if (is_array($log->old_values)) {
                                    $keys = array_merge($keys, array_keys($log->old_values));
                                }
                                if (is_array($log->new_values)) {
                                    $keys = array_merge($keys, array_keys($log->new_values));
                                }
                                $keys = array_unique($keys);
                            @endphp

                            @forelse($keys as $key)
                                <tr>
                                    <td class="fw-medium"><code>{{ $key }}</code></td>
                                    
                                    @if(in_array($log->action, ['تحديث', 'حذف', 'تعديل إجباري']))
                                        <td>
                                            @if(isset($log->old_values[$key]))
                                                @if(is_array($log->old_values[$key]))
                                                    <pre class="mb-0 text-wrap">{{ json_encode($log->old_values[$key], JSON_UNESCAPED_UNICODE) }}</pre>
                                                @else
                                                    {{ $log->old_values[$key] }}
                                                @endif
                                            @else
                                                <span class="text-muted fst-italic">{{ __('Empty') }}</span>
                                            @endif
                                        </td>
                                    @endif

                                    @if(in_array($log->action, ['تحديث', 'إنشاء', 'تعديل إجباري']))
                                        <td>
                                            @if(isset($log->new_values[$key]))
                                                @if(is_array($log->new_values[$key]))
                                                    <pre class="mb-0 text-wrap">{{ json_encode($log->new_values[$key], JSON_UNESCAPED_UNICODE) }}</pre>
                                                @else
                                                    {{ $log->new_values[$key] }}
                                                @endif
                                            @else
                                                <span class="text-muted fst-italic">{{ __('Empty') }}</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">{{ __('No details to display') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
