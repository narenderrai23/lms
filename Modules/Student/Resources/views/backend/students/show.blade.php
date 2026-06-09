@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            @if (Route::has("backend.$module_name.trashed"))
                @can('restore_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.trashed") }}"
                           class="btn btn-white d-flex align-items-center">
                            <i class="ti ti-trash me-2"></i>{{ __('Trashed') }}
                        </a>
                    </div>
                @endcan
            @endif

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.create") }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
{{-- Standard student detail table (same layout used by other modules). --}}
<x-backend.layouts.show :data="$student" :module_name="$module_name" :module_path="$module_path"
    :module_title="$module_title" :module_icon="$module_icon" :module_action="$module_action" />

{{-- ── Enrolled Courses & Progress ────────────────────────────────── --}}
<div class="card mt-3">
    <x-backend.section-header :title="__('course::text.enrolled_courses')" icon="ti ti-book">
        @can('add_enrollments')
            @if($availableCourses->isNotEmpty())
                <button class="btn btn-success btn-sm" type="button"
                        data-bs-toggle="modal" data-bs-target="#assignCourseModal">
                    <i class="ti ti-plus"></i> @lang('course::text.assign_course')
                </button>
            @endif
        @endcan
    </x-backend.section-header>

    <div class="card-body">
        @forelse($student->enrollments as $enrollment)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2">
                <div>
                    <strong>{{ $enrollment->course?->title ?? '—' }}</strong>
                    {!! $enrollment->status_label !!}
                    @if($enrollment->started_at)
                        <small class="text-muted ms-1">{{ $enrollment->started_at->isoFormat('ll') }}</small>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress" style="height:16px;width:120px;">
                        @php $pct = $enrollment->progressPercent(); @endphp
                        <div class="progress-bar bg-success" style="width: {{ $pct }}%;">{{ $pct }}%</div>
                    </div>
                    <a href="{{ route('backend.enrollments.show', $enrollment->id) }}"
                       class="btn btn-info btn-sm" title="@lang('course::text.view_progress')">
                        <i class="ti ti-eye"></i>
                    </a>
                    @can('delete_enrollments')
                    <form action="{{ route('backend.enrollments.destroy', $enrollment->id) }}" method="POST"
                          onsubmit="return confirm('{{ __('course::text.confirm_unenroll') }}');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="redirect" value="student">
                        <button class="btn btn-outline-danger btn-sm" title="@lang('course::text.unenroll')">
                            <i class="ti ti-trash"></i>
                        </button>
                    </form>
                    @endcan
                </div>
            </div>
        @empty
            <div class="alert alert-info mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_enrollments')
            </div>
        @endforelse
    </div>
</div>

{{-- ── Assign Course modal ────────────────────────────────────────── --}}
@can('add_enrollments')
    @if($availableCourses->isNotEmpty())
        <div class="modal fade" id="assignCourseModal" tabindex="-1" aria-labelledby="assignCourseModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('backend.enrollments.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="redirect" value="student">
                        <input type="hidden" name="status" value="1">

                        <div class="modal-header">
                            <h5 class="modal-title" id="assignCourseModalLabel">
                                <i class="ti ti-book"></i> @lang('course::text.assign_course')
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                        </div>

                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">@lang('course::text.course')</label>
                                    {!! field_required('required') !!}
                                    <select name="course_id" class="form-select" required>
                                        <option value="">{{ __('course::text.select_course') }}</option>
                                        @foreach($availableCourses as $course)
                                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">@lang('course::text.started_at')</label>
                                    <input type="date" name="started_at" class="form-control"
                                           value="{{ now()->toDateString() }}">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">@lang('course::text.expires_at')</label>
                                    <input type="date" name="expires_at" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-plus"></i> @lang('course::text.assign')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endcan
@endsection
