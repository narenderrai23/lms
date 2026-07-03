@extends('backend.layouts.app')

@section('title', __('course::text.manage_modules'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.manage_modules')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.module-unlocks.index') }}">{{ __('course::text.module_unlocks') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-lock-open">{{ $enrollment->student?->name }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.manage_modules')" icon="ti ti-lock-open">
        <a href="{{ route('backend.module-unlocks.index') }}" class="btn btn-sm btn-white d-inline-flex align-items-center gap-1">
            <i class="ti ti-arrow-left"></i>@lang('course::text.back_to_list')
        </a>
    </x-backend.section-header>

    <div class="card-body">
        {{-- Student + course summary --}}
        <div class="d-flex flex-wrap gap-4 mb-4">
            <div>
                <div class="text-muted small">@lang('course::text.student')</div>
                <div class="fw-semibold">
                    <i class="ti ti-user me-1 text-muted"></i>{{ $enrollment->student?->name ?? '—' }}
                    @if ($enrollment->student?->enrollment_number)
                        <small class="text-muted">({{ $enrollment->student->enrollment_number }})</small>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-muted small">@lang('course::text.center')</div>
                <div class="fw-semibold"><i class="ti ti-building me-1 text-muted"></i>{{ $enrollment->student?->center?->name ?? '—' }}</div>
            </div>
            <div>
                <div class="text-muted small">@lang('course::text.course')</div>
                <div class="fw-semibold"><i class="ti ti-book me-1 text-muted"></i>{{ $enrollment->course?->title ?? '—' }}</div>
            </div>
        </div>

        @if ($modules->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:3rem;">#</th>
                            <th>@lang('course::text.module_progress')</th>
                            <th class="text-center">@lang('course::text.unlocked')</th>
                            <th class="text-center" style="width:10rem;">@lang('course::text.manual_unlock')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $module)
                            <tr>
                                <td class="text-muted">{{ $module->position }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $module->title }}</span>
                                    @if ($module->requires_trainer_approval)
                                        <span class="badge bg-info-subtle text-info ms-1"><i class="ti ti-thumb-up"></i> {{ __('course::text.approve') }}</span>
                                    @endif
                                    @if ($module->is_completed)
                                        <span class="badge bg-success-subtle text-success ms-1"><i class="ti ti-check"></i> {{ __('course::text.completed') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($module->unlocked)
                                        <span class="badge bg-success-subtle text-success"><i class="ti ti-lock-open"></i> {{ __('course::text.unlocked') }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary"><i class="ti ti-lock"></i> {{ __('course::text.locked') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @can('edit_courses')
                                        {{-- Toggle the per-student manual override. A hidden 0 field
                                             ensures un-checking posts unlock=0. --}}
                                        <form action="{{ route('backend.module-unlocks.toggle', $enrollment->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="course_module_id" value="{{ $module->id }}">
                                            <input type="hidden" name="unlock" value="0">
                                            <div class="form-check form-switch d-inline-block m-0">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                       name="unlock" value="1"
                                                       id="unlock_{{ $module->id }}"
                                                       onchange="this.form.submit()"
                                                       @checked($module->manually_unlocked)>
                                                <label class="form-check-label visually-hidden" for="unlock_{{ $module->id }}">
                                                    {{ __('course::text.manual_unlock') }} — {{ $module->title }}
                                                </label>
                                            </div>
                                        </form>
                                    @else
                                        @if ($module->manually_unlocked)
                                            <span class="badge bg-success-subtle text-success"><i class="ti ti-lock-open"></i> {{ __('course::text.unlocked') }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
