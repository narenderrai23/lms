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
    @php
        // One card per panel. Roles are guard-scoped and never mix, so a shared
        // table only forced the reader to sort them out by eye.
        $panels = [
            'web'     => ['label' => __('Admin'),   'icon' => 'ti ti-shield-lock',        'accent' => 'primary',
                          'hint'  => __('Roles for the admin backend.')],
            'center'  => ['label' => __('Center'),  'icon' => 'ti ti-building-community', 'accent' => 'info',
                          'hint'  => __('Roles for center logins in the center portal.')],
            'trainer' => ['label' => __('Trainer'), 'icon' => 'ti ti-chalkboard',         'accent' => 'success',
                          'hint'  => __('Roles for trainer logins in the trainer portal.')],
        ];
    @endphp

    @foreach ($guards as $guard)
        @php
            $panel = $panels[$guard] ?? ['label' => Str::headline($guard), 'icon' => $module_icon, 'accent' => 'secondary', 'hint' => null];
            $panelRoles = $$module_name[$guard] ?? collect();
        @endphp

        <div class="card mb-3">
            <x-backend.section-header :title="$panel['label'] . ' ' . __($module_title)" :icon="$panel['icon']">
                <span class="badge bg-{{ $panel['accent'] }}-subtle text-{{ $panel['accent'] }} border">
                    {{ trans_choice(':count role|:count roles', $panelRoles->count(), ['count' => $panelRoles->count()]) }}
                </span>
            </x-backend.section-header>

            <div class="card-body">
                @if ($panel['hint'])
                    <p class="text-muted small mb-3">{{ $panel['hint'] }}</p>
                @endif

                @if ($panelRoles->isEmpty())
                    <div class="alert alert-light border mb-0">
                        <i class="ti ti-info-circle me-1"></i>
                        {{ __('No roles defined for this panel yet.') }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table-hover table-bordered table mb-0">
                            <thead>
                                <tr class="text-center">
                                    <th>{{ __("labels.backend.$module_name.fields.name") }}</th>
                                    <th>{{ __("labels.backend.$module_name.fields.permissions") }}</th>
                                    <th>{{ __("labels.backend.$module_name.fields.users_count") }}</th>
                                    <th>{{ __('labels.backend.action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($panelRoles as $module_name_singular)
                                    <tr>
                                        <td>
                                            <strong>{{ $module_name_singular->name }}</strong>
                                        </td>
                                        <td>
                                            @php
                                                $permGroups = $module_name_singular->permissions
                                                    ->groupBy(function ($p) {
                                                        $parts = explode('_', $p->name, 2);
                                                        return count($parts) === 2 ? $parts[1] : $parts[0];
                                                    })
                                                    ->sortKeys();
                                            @endphp
                                            @forelse ($permGroups as $group => $perms)
                                                <div class="mb-1">
                                                    <span class="fw-semibold me-2">{{ Str::headline($group) }}:</span>
                                                    @foreach ($perms as $permission)
                                                        <span class="badge bg-light text-dark border me-1">{{ Str::headline(explode('_', $permission->name, 2)[0]) }}</span>
                                                    @endforeach
                                                </div>
                                            @empty
                                                <span class="text-muted">{{ __('No permissions assigned.') }}</span>
                                            @endforelse
                                        </td>
                                        <td class="text-center">
                                            {{-- Spatie's users() relation is bound to the web-guard
                                                 User model, so the count is meaningless (always 0)
                                                 for center / trainer roles. --}}
                                            @if ($guard === 'web')
                                                <span class="badge bg-primary">{{ $module_name_singular->users_count }}</span>
                                            @else
                                                <span class="text-muted">&mdash;</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @can('edit_' . $module_name)
                                                <x-backend.buttons.edit
                                                    title="{{ __('Edit') }} {{ ucwords(Str::singular($module_name)) }}"
                                                    route='{!! route("backend.$module_name.edit", $module_name_singular) !!}' small="true" />
                                            @endcan

                                            <x-backend.buttons.show
                                                title="{{ __('Show') }} {{ ucwords(Str::singular($module_name)) }}"
                                                route='{!! route("backend.$module_name.show", $module_name_singular) !!}' small="true" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
@endsection
