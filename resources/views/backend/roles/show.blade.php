@extends('backend.layouts.app')

@section("title")
        {{ $$module_name_singular->name }} - {{ __($module_action) }} - {{ __($module_title) }}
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

@section("content")
    <x-backend.layouts.show :data="$$module_name_singular">
        <x-backend.section-header :title="$$module_name_singular->name" :icon="$module_icon">
                <x-backend.buttons.edit
                    class="ms-1"
                    title="{{ __('Edit') }} {{ ucwords(Str::singular($module_name)) }}"
                    route='{!! route("backend.$module_name.edit", $$module_name_singular) !!}'
                    :small="true"
                />
        </x-backend.section-header>

        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="table-responsive">
                    <table class="table-bordered table-hover table">
                        <tr>
                            <th>{{ __("labels.backend.$module_name.fields.name") }}</th>
                            <td>{{ $$module_name_singular->name }}</td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.$module_name.fields.permissions") }}</th>
                            <td>
                                @php
                                    $permGroups = $$module_name_singular->permissions
                                        ->groupBy(function ($p) {
                                            $parts = explode('_', $p->name, 2);
                                            return count($parts) === 2 ? $parts[1] : $parts[0];
                                        })
                                        ->sortKeys();
                                @endphp
                                @forelse ($permGroups as $group => $perms)
                                    <div class="mb-2">
                                        <span class="fw-semibold me-2">{{ Str::headline($group) }}:</span>
                                        @foreach ($perms as $permission)
                                            <span class="badge bg-light text-dark border me-1">{{ Str::headline(explode('_', $permission->name, 2)[0]) }}</span>
                                        @endforeach
                                    </div>
                                @empty
                                    <span class="text-muted">{{ __('No permissions assigned.') }}</span>
                                @endforelse
                            </td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.$module_name.fields.created_at") }}</th>
                            <td>
                                {{ $$module_name_singular->created_at }}
                                <br />
                                <small>({{ $$module_name_singular->created_at->diffForHumans() }})</small>
                            </td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.$module_name.fields.updated_at") }}</th>
                            <td>
                                {{ $$module_name_singular->updated_at }}
                                <br />
                                <small>({{ $$module_name_singular->updated_at->diffForHumans() }})</small>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <div class="table-responsive">
                    <table class="table-bordered table">
                        <thead>
                            <tr>
                                <th>
                                    {{-- A role's holders come from its own guard's model, so this
                                         is Centers or Trainers for a portal role, not Users. --}}
                                    {{ __('List of :panel', ['panel' => $holderLabel]) }} (
                                    <small>Total: {{ $users->count() }}</small>
                                    )
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr>
                                    <td>
                                        @if (Route::has($holderRoute))
                                            <a href="{{ route($holderRoute, $user->id) }}">{{ $user->name }}</a>
                                        @else
                                            {{ $user->name }}
                                        @endif
                                        <span class="float-end">{!! $user->status_label !!}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-muted">
                                        {{ __('No :panel hold this role yet.', ['panel' => Str::lower($holderLabel)]) }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-backend.layouts.show>
@endsection
