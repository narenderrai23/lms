@extends('backend.layouts.app')

@section('title', __('Course Completion Detail'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Course Completion Detail')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.reports.course-completion') }}">{{ __('Course Completion') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-user">{{ $enrollment->student?->name ?? __('Student') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="row g-3">
    {{-- Summary --}}
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h4 class="mb-1"><i class="ti ti-user me-1 text-muted"></i>{{ $enrollment->student?->name ?? '—' }}
                            @if ($enrollment->student?->enrollment_number)
                                <small class="text-muted">({{ $enrollment->student->enrollment_number }})</small>
                            @endif
                        </h4>
                        <div class="text-muted">
                            <i class="ti ti-book me-1"></i>{{ $enrollment->course?->title ?? '—' }}
                            <span class="mx-2">·</span>
                            <i class="ti ti-building-community me-1"></i>{{ $enrollment->student?->center?->name ?? '—' }}
                        </div>
                    </div>
                    <div>{!! $enrollment->status_label !!}</div>
                </div>

                <div class="row text-center mt-4 g-3">
                    <div class="col-6 col-md-3">
                        <div class="border rounded py-3">
                            <div class="h3 mb-0">{{ $progress }}%</div>
                            <small class="text-muted">{{ __('Overall progress') }}</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded py-3">
                            <div class="h3 mb-0">{{ $stats['completed'] }} / {{ $stats['total'] }}</div>
                            <small class="text-muted">{{ __('Videos watched') }}</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded py-3">
                            <div class="h3 mb-0">{{ $stats['percent'] }}%</div>
                            <small class="text-muted">{{ __('Video coverage') }}</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded py-3">
                            <div class="h3 mb-0">{{ \Modules\Course\Models\ContentView::secondsForHumans($stats['watchTime']) }}</div>
                            <small class="text-muted">{{ __('Total watch time') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Per-video breakdown --}}
    <div class="col-12">
        <div class="card">
            <x-backend.section-header :title="__('Video lessons')" icon="ti ti-video" />
            <div class="card-body">
                @if ($lessons->isEmpty())
                    <div class="alert alert-light border mb-0">
                        <i class="ti ti-info-circle"></i> {{ __('This course has no video lessons.') }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Module') }}</th>
                                    <th>{{ __('Lesson') }}</th>
                                    <th style="min-width: 160px;">{{ __('Watched') }}</th>
                                    <th class="text-center">{{ __('Watch time') }}</th>
                                    <th class="text-center">{{ __('Plays') }}</th>
                                    <th class="text-center">{{ __('First played') }}</th>
                                    <th class="text-center">{{ __('Speed') }}</th>
                                    <th class="text-center">{{ __('Status') }}</th>
                                    <th class="text-end">{{ __('Last seen') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lessons as $lesson)
                                    <tr>
                                        <td class="text-muted">{{ $lesson['module'] }}</td>
                                        <td>
                                            {{ $lesson['title'] }}
                                            {{-- Per-view sessions: each play's start%→end% and time spent --}}
                                            @if ($lesson['sessions']->isNotEmpty())
                                                <div class="mt-1 small text-muted">
                                                    @foreach ($lesson['sessions'] as $i => $s)
                                                        <div>
                                                            <i class="ti ti-player-play" style="font-size:.8em;"></i>
                                                            {{ __('View') }} {{ $i + 1 }}:
                                                            {{ $s['startPercent'] }}% → {{ $s['endPercent'] }}%
                                                            · {{ $s['spent'] }}
                                                            @if ($s['startedAt']) · {{ $s['startedAt']->format('d M H:i') }} @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar bg-{{ $lesson['completed'] ? 'success' : 'primary' }}"
                                                         style="width: {{ $lesson['percent'] }}%"></div>
                                                </div>
                                                <small class="text-muted" style="min-width: 34px;">{{ $lesson['percent'] }}%</small>
                                            </div>
                                        </td>
                                        <td class="text-center">{{ $lesson['watchTime'] }}</td>
                                        <td class="text-center">{{ $lesson['playCount'] ?: '—' }}</td>
                                        <td class="text-center text-muted">{{ $lesson['firstPlayed'] ? $lesson['firstPlayed']->format('d M H:i') : '—' }}</td>
                                        <td class="text-center">
                                            @if ($lesson['rate'] > 0)
                                                <span class="badge {{ $lesson['rate'] > 1 ? 'bg-warning text-dark' : 'bg-light text-dark' }}">{{ rtrim(rtrim(number_format($lesson['rate'], 2), '0'), '.') }}×</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($lesson['completed'])
                                                <span class="badge bg-success">{{ __('Watched') }}</span>
                                            @elseif ($lesson['percent'] > 0)
                                                <span class="badge bg-warning text-dark">{{ __('In progress') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ __('Not started') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-muted">
                                            {{ $lesson['lastSeen'] ? $lesson['lastSeen']->diffForHumans() : '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
