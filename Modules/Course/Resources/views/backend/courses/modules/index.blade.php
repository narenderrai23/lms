@extends('backend.layouts.app')

@section('title')
    {{ __($module_action) }} {{ __($module_title) }}
@endsection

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
    <div class="card">
    <x-backend.section-header :title="__($module_title)" :icon="$module_icon" />

    <div class="card-body">
        {{-- ── Filters ─────────────────────────────────────────────── --}}
        <form method="GET" action="{{ route('backend.courses.modules.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-md-4">
                <select name="course_id" class="form-select form-select-sm">
                    <option value="">{{ __('course::text.all_courses') }}</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected(request('course_id') == $course->id)>
                            {{ $course->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <select name="kind" class="form-select form-select-sm">
                    <option value="">{{ __('course::text.all_kinds') }}</option>
                    @foreach(['theory', 'practical', 'live', 'assessment'] as $kind)
                        <option value="{{ $kind }}" @selected(request('kind') === $kind)>
                            {{ __('course::text.kind_' . $kind) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="ti ti-filter"></i> {{ __('Filter') }}
                </button>
                <a href="{{ route('backend.courses.modules.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>@lang('course::text.position')</th>
                        <th>@lang('course::text.module_title')</th>
                        <th>@lang('course::text.course')</th>
                        <th>@lang('course::text.kind')</th>
                        <th>@lang('course::text.content_count')</th>
                        <th>@lang('course::text.requires_trainer_approval')</th>
                        <th class="text-end">@lang('course::text.action')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($modules as $module)
                        <tr>
                            <td>{{ $module->id }}</td>
                            <td>{{ $module->position }}</td>
                            <td><strong>{{ $module->title }}</strong></td>
                            <td>
                                @if($module->course)
                                    <a href="{{ route('backend.courses.show', $module->course->id) }}">
                                        {{ $module->course->title }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="badge bg-info">{{ __('course::text.kind_' . $module->kind) }}</span></td>
                            <td>{{ $module->contents_count }}</td>
                            <td>
                                @if($module->requires_trainer_approval)
                                    <span class="badge bg-success">{{ __('Yes') }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ __('No') }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($module->course)
                                    <a href="{{ route('backend.courses.modules.show', [$module->course->id, $module->id]) }}"
                                        class="btn btn-sm btn-success mt-1" data-toggle="tooltip"
                                        title="{{ __('course::text.view_module') }}">
                                        <i class="ti ti-eye"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="alert alert-info mb-0">
                                    <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer">
        <div class="row align-items-center">
            <div class="col-7">
                <div class="float-left">
                    {{ __('Total') }} {{ $modules->total() }} {{ __('course::text.modules') }}
                </div>
            </div>
            <div class="col-5">
                <div class="float-end">
                    {{-- Bootstrap-5 paginator (the backend is Bootstrap, not Tailwind). --}}
                    {!! $modules->links('pagination::bootstrap-5') !!}
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
