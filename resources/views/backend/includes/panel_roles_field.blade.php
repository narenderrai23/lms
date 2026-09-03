{{--
    Role picker for a portal account (Center / Trainer), for the admin forms.

    Roles are guard-scoped, so the caller passes the guard whose roles to offer.
    Gated by edit_users_permissions on the admin guard, matching how admin user
    roles are handled — an admin without it never sees the field, and the paired
    hidden marker is what tells the controller the field was on the form at all
    (a multi-select with nothing selected posts no key of its own).

    Props (via @include):
      $guard     'center' | 'trainer'
      $selected  array of role names the account already holds
      $help      optional hint text under the field
--}}
@can('edit_users_permissions')
    @php
        $panelRoles = \App\Models\Role::query()
            ->where('guard_name', $guard)
            ->orderBy('name')
            ->pluck('name');
        $selectedRoles = collect($selected ?? [])->map(fn ($r) => (string) $r)->all();
    @endphp

    <div class="row">
        <div class="col-12 mb-3">
            <div class="form-group">
                <label for="roles" class="form-label">{{ __('Roles') }}</label>

                <input type="hidden" name="roles_submitted" value="1">

                <select name="roles[]" id="roles" class="form-select select2" multiple
                        data-placeholder="{{ __('Select roles') }}" style="width:100%;">
                    @foreach ($panelRoles as $roleName)
                        <option value="{{ $roleName }}" @selected(in_array($roleName, $selectedRoles, true))>
                            {{ \Illuminate\Support\Str::headline($roleName) }}
                        </option>
                    @endforeach
                </select>

                <small class="form-text text-muted">
                    {{ $help ?? __('Controls what this account can do in its own portal.') }}
                </small>

                @if ($panelRoles->isEmpty())
                    <div class="alert alert-warning mt-2 mb-0 py-2">
                        <i class="ti ti-alert-triangle me-1"></i>
                        {{ __('No roles exist for this panel yet — run the permission seeder.') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endcan
