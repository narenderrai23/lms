@extends('backend.layouts.app')

@section("title")
    {{ $$module_name_singular->name }} - {{ $$module_name_singular->username }} - {{ __($module_action) }}
    {{ __($module_title) }}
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
    <x-backend.layouts.show :data="$user">
        <x-backend.section-header :title="$$module_name_singular->name" :icon="$module_icon">
                <a
                    class="btn btn-outline-primary btn-sm m-1"
                    data-toggle="tooltip"
                    href="{{ route("backend.users.index") }}"
                    title="List"
                >
                    <i class="ti ti-list"></i>
                    List
                </a>
                <x-backend.buttons.edit
                    title="{{ __('Edit') }} {{ ucwords(Str::singular($module_name)) }}"
                    route='{!! route("backend.$module_name.edit", $$module_name_singular) !!}'
                    :small="true"
                />
        </x-backend.section-header>

        <div class="row">
            <div class="col">
                <div class="table-responsive">
                    <table class="table-bordered table-hover table">
                        <tr>
                            <th>{{ __("labels.backend.users.fields.avatar") }}</th>
                            <td>
                                <img
                                    class="user-profile-image img-fluid img-thumbnail"
                                    src="{{ asset($$module_name_singular->avatar) }}"
                                    style="max-height: 200px; max-width: 200px"
                                />
                            </td>
                        </tr>

                        @php
                            $fields_array = [
                                ["name" => "username", "type" => "text"],
                                ["name" => "name", "type" => "text"],
                                ["name" => "email", "type" => "text"],
                                ["name" => "mobile", "type" => "text"],
                                ["name" => "gender", "type" => "text"],
                                ["name" => "date_of_birth", "type" => "date"],
                                ["name" => "last_ip", "type" => "text"],
                                ["name" => "login_count", "type" => "text"],
                                ["name" => "last_login", "type" => "datetime"],
                            ];
                        @endphp

                        @foreach ($fields_array as $item)
                            @php
                                $field_name = $item["name"];
                            @endphp

                            <tr>
                                <th>{{ __(label_case($field_name)) }}</th>
                                <td>{{ $user->$field_name }}</td>
                            </tr>
                        @endforeach

                        <tr>
                            <th>{{ __("labels.backend.users.fields.password") }}</th>
                            <td>
                                <a
                                    class="btn btn-outline-outline-primary btn-sm"
                                    href="{{ route("backend.users.changePassword", $user->id) }}"
                                >
                                    Change password
                                </a>
                            </td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.users.fields.social") }}</th>
                            <td>
                                <ul class="list-unstyled">
                                    @foreach ($user->providers as $provider)
                                        <li>
                                            @php
    $providerIcons = ['github' => 'ti ti-brand-github', 'google' => 'ti ti-brand-google', 'facebook' => 'ti ti-brand-facebook', 'twitter' => 'ti ti-brand-twitter', 'linkedin' => 'ti ti-brand-linkedin'];
    $providerIcon = $providerIcons[$provider->provider] ?? 'ti ti-link';
@endphp
                                            <i class="{{ $providerIcon }}"></i>
                                            {{ label_case($provider->provider) }}
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.users.fields.status") }}</th>
                            <td>{!! $user->status_label !!}</td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.users.fields.confirmed") }}</th>
                            <td>
                                {!! $user->confirmed_label !!}
                                @if ($user->email_verified_at == null)
                                        <a
                                            class="btn btn-outline-primary btn-sm mt-1"
                                            data-toggle="tooltip"
                                            href="{{ route("backend.users.emailConfirmationResend", $user->id) }}"
                                            title="Send Confirmation Email"
                                        >
                                            <i class="ti ti-mail"></i>
                                            Send Confirmation Reminder
                                        </a>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __("labels.backend.users.fields.roles") }}</th>
                            <td>
                                @if ($user->getRoleNames()->count() > 0)
                                    <ul>
                                        @foreach ($user->getRoleNames() as $role)
                                            <li>{{ ucwords($role) }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __("labels.backend.users.fields.permissions") }}</th>
                            <td>
                                @php
                                    $permGroups = $user->getAllPermissions()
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
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.users.fields.created_at") }}</th>
                            <td>
                                {{ $user->created_at }} by User:{{ $user->created_by }}
                                <br />
                                <small>({{ $user->created_at->diffForHumans() }})</small>
                            </td>
                        </tr>

                        <tr>
                            <th>{{ __("labels.backend.users.fields.updated_at") }}</th>
                            <td>
                                {{ $user->updated_at }} by User:{{ $user->updated_by }}
                                <br />
                                <small>({{ $user->updated_at->diffForHumans() }})</small>
                            </td>
                        </tr>

                        <tr>
                            <th>{{ __("Deleted At") }}</th>
                            <td>
                                @if ($user->deleted_at != null)
                                        {{ $user->deleted_at }} by User:{{ $user->deleted_by }}
                                        <br />
                                        <small>({{ $user->deleted_at->diffForHumans() }})</small>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="py-4 text-end">
                    @if ($user->status != 2)
                        <a
                            class="btn btn-outline-danger mt-1"
                            data-method="PATCH"
                            data-token="{{ csrf_token() }}"
                            data-toggle="tooltip"
                            data-confirm="Are you sure?"
                            href="{{ route("backend.users.block", $user) }}"
                            title="{{ __("labels.backend.block") }}"
                        >
                            <i class="ti ti-ban"></i>
                            @lang("Block")
                        </a>
                    @endif

                    @if ($user->status == 2)
                        <a
                            class="btn btn-outline-info mt-1"
                            data-method="PATCH"
                            data-token="{{ csrf_token() }}"
                            data-toggle="tooltip"
                            data-confirm="Are you sure?"
                            href="{{ route("backend.users.unblock", $user) }}"
                            title="{{ __("labels.backend.unblock") }}"
                        >
                            <i class="ti ti-check"></i>
                            @lang("Unblock")
                        </a>
                    @endif

                    <a
                        class="btn btn-outline-danger mt-1"
                        data-method="DELETE"
                        data-token="{{ csrf_token() }}"
                        data-toggle="tooltip"
                        data-confirm="Are you sure?"
                        href="{{ route("backend.users.destroy", $user) }}"
                        title="{{ __("labels.backend.delete") }}"
                    >
                        <i class="ti ti-trash"></i>
                        @lang("Delete")
                    </a>
                    @if ($user->email_verified_at == null)
                        <a
                            class="btn btn-outline-primary mt-1"
                            data-toggle="tooltip"
                            href="{{ route("backend.users.emailConfirmationResend", $user->id) }}"
                            title="Send Confirmation Email"
                        >
                            <i class="ti ti-mail"></i>
                            @lang("Email Confirmation")
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </x-backend.layouts.show>
@endsection

