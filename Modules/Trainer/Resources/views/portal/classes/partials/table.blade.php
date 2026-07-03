@if ($rows->isEmpty())
    <div class="alert alert-light border mb-0"><i class="ti ti-info-circle"></i> {{ $empty }}</div>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('When') }}</th>
                    <th>{{ __('Topic') }}</th>
                    <th>{{ __('Batch / Course') }}</th>
                    <th class="text-center">{{ __('Mode') }}</th>
                    <th class="text-center">{{ __('Attendance') }}</th>
                    <th class="text-center">{{ __('Status') }}</th>
                    <th class="text-end">@lang('course::text.action')</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $s)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $s->scheduled_at->format('d M Y') }}</div>
                            <small class="text-muted">{{ $s->scheduled_at->format('g:i A') }} · {{ $s->duration_min }}m</small>
                        </td>
                        <td>
                            <a href="{{ route('trainer.classes.show', $s->id) }}" class="fw-semibold text-decoration-none">{{ $s->topic }}</a>
                            @if ($s->module)<small class="text-muted d-block">{{ $s->module->title }}</small>@endif
                        </td>
                        <td>
                            {{ $s->batch?->name ?? '—' }}
                            <small class="text-muted d-block">{{ $s->batch?->course?->title }}</small>
                        </td>
                        <td class="text-center">
                            @if ($s->mode === 'online')
                                @if ($s->meeting_link)
                                    <a href="{{ $s->meeting_link }}" target="_blank" rel="noopener" class="badge bg-info-subtle text-info text-decoration-none"><i class="ti ti-video me-1"></i>{{ __('Join') }}</a>
                                @else
                                    <span class="badge bg-info-subtle text-info"><i class="ti ti-video me-1"></i>{{ __('Online') }}</span>
                                @endif
                            @else
                                <span class="badge bg-secondary-subtle text-secondary"><i class="ti ti-building me-1"></i>{{ $s->room ?: __('Offline') }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($s->attendances_count > 0)
                                <span class="badge bg-success-subtle text-success">{{ $s->attendances_count }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">{!! $s->status_label !!}</td>
                        <td class="text-end">
                            <a href="{{ route('trainer.classes.show', $s->id) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                <i class="ti ti-clipboard-check"></i>{{ __('Attendance') }}
                            </a>
                            <a href="{{ route('trainer.classes.destroy', $s->id) }}" data-method="DELETE"
                               data-confirm="{{ __('Remove this class?') }}"
                               class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-trash"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
