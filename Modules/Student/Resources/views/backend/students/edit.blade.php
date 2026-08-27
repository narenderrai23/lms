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
@php
    $student = $$module_name_singular;
    $wizardSteps = [
        ['label' => __('Basic Info'),          'icon' => 'ti ti-user'],
        ['label' => __('Education'),           'icon' => 'ti ti-school'],
        ['label' => __('Identity & Contact'),  'icon' => 'ti ti-id-badge-2'],
        ['label' => __('Medical & Documents'), 'icon' => 'ti ti-stethoscope'],
    ];
@endphp

<x-backend.layouts.edit :data="$student" :module_name="$module_name" :module_path="$module_path" :module_title="$module_title" :module_icon="$module_icon" :module_action="$module_action">

    {{-- Step indicator --}}
    <ul class="wizard-nav nav nav-justified mb-4" role="tablist">
        @foreach ($wizardSteps as $i => $s)
            <li class="nav-item">
                <button type="button" class="wiz-tab {{ $i === 0 ? 'active' : '' }}" data-step="{{ $i + 1 }}">
                    <span class="wiz-badge">{{ $i + 1 }}</span>
                    <i class="{{ $s['icon'] }}"></i>
                    <span class="d-none d-sm-inline">{{ $s['label'] }}</span>
                </button>
            </li>
        @endforeach
    </ul>

    <form id="student-wizard-form" action="{{ route("backend.$module_name.update", $student) }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')

        @include("$module_path.$module_name.form", ['wizard' => true, 'data' => $student])

        <div class="d-flex justify-content-between align-items-center mt-4">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light wiz-prev" disabled>
                    <i class="ti ti-arrow-left me-1"></i>{{ __('Previous') }}
                </button>
                <a href="{{ route("backend.$module_name.show", $student) }}" class="btn btn-white">
                    {{ __('Cancel') }}
                </a>
                @can('delete_' . $module_name)
                    {{-- Submits the separate delete form below — nesting a form
                         inside the wizard form is invalid HTML. --}}
                    <button type="submit" form="student-delete-form" class="btn btn-outline-danger"
                            onclick="return confirm('{{ __('Are you sure you want to delete this student?') }}');">
                        <i class="ti ti-trash me-1"></i>{{ __('Delete') }}
                    </button>
                @endcan
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary wiz-next">
                    {{ __('Next') }}<i class="ti ti-arrow-right ms-1"></i>
                </button>
                {{-- Always-visible submit: the whole form posts together, so the
                     student can be updated from any wizard step. --}}
                <button type="submit" class="btn btn-success">
                    <i class="ti ti-device-floppy me-1"></i>{{ __('Update') }}
                </button>
            </div>
        </div>
    </form>

    @can('delete_' . $module_name)
        <form id="student-delete-form" class="d-none" method="POST"
              action="{{ route("backend.$module_name.destroy", $student) }}">
            @csrf
            @method('DELETE')
        </form>
    @endcan

</x-backend.layouts.edit>
@endsection

@push('after-styles')
<style>
    .wizard-nav { border-bottom: 1px solid var(--bs-border-color); padding-bottom: .75rem; }
    .wizard-nav .wiz-tab {
        display: flex; align-items: center; justify-content: center; gap: .4rem;
        width: 100%; border: 0; background: transparent; padding: .5rem;
        color: var(--bs-secondary-color); font-weight: 500; cursor: pointer;
    }
    .wizard-nav .wiz-tab .wiz-badge {
        display: inline-flex; align-items: center; justify-content: center;
        width: 1.75rem; height: 1.75rem; border-radius: 50%;
        background: var(--bs-secondary-bg); color: var(--bs-secondary-color); font-size: .8rem;
    }
    .wizard-nav .wiz-tab.active { color: var(--bs-primary); }
    .wizard-nav .wiz-tab.active .wiz-badge,
    .wizard-nav .wiz-tab.done .wiz-badge { background: var(--bs-primary); color: #fff; }
</style>
@endpush

@push('after-scripts')
<script>
    (function () {
        var form = document.getElementById('student-wizard-form');
        if (!form) return;

        var steps = Array.prototype.slice.call(form.querySelectorAll('.wizard-step'));
        var tabs  = Array.prototype.slice.call(document.querySelectorAll('.wizard-nav .wiz-tab'));
        var prev  = form.querySelector('.wiz-prev');
        var next  = form.querySelector('.wiz-next');
        var lasts = Array.prototype.slice.call(form.querySelectorAll('.wiz-last'));
        var total = steps.length;
        var current = 1;

        function show(n) {
            current = Math.min(Math.max(n, 1), total);
            steps.forEach(function (s) {
                var on = parseInt(s.getAttribute('data-step'), 10) === current;
                s.classList.toggle('d-none', !on);
                // Re-trigger the entrance animation each time the step is shown.
                s.classList.remove('animate__animated', 'animate__fadeIn', 'animate__faster');
                if (on) {
                    void s.offsetWidth; // force reflow so the animation restarts
                    s.classList.add('animate__animated', 'animate__fadeIn', 'animate__faster');
                }
            });
            tabs.forEach(function (t) {
                var step = parseInt(t.getAttribute('data-step'), 10);
                t.classList.toggle('active', step === current);
                t.classList.toggle('done', step < current);
            });
            prev.disabled = current === 1;
            next.classList.toggle('d-none', current === total);
            lasts.forEach(function (el) { el.classList.toggle('d-none', current !== total); });
        }

        next.addEventListener('click', function () { show(current + 1); });
        prev.addEventListener('click', function () { show(current - 1); });
        tabs.forEach(function (t) {
            t.addEventListener('click', function () { show(parseInt(t.getAttribute('data-step'), 10)); });
        });

        show(1);
    })();
</script>
@endpush