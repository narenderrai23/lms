{{--
 Grouped permission picker, shared by roles create/edit.

 Permissions follow the "{action}_{resource}" convention (view_courses,
 add_courses, …), so we group by the resource part and render one card per
 group with a "select all" switch. Falls back to the whole name when a
 permission has no underscore.

 Props (via @include):
   $permissions  Collection of Permission models
   $checked      array of already-selected permission names
--}}
@php
    use Illuminate\Support\Str;

    $checkedNames = collect($checked ?? []);

    $groups = collect($permissions)
        ->groupBy(function ($p) {
            $parts = explode('_', $p->name, 2);
            return count($parts) === 2 ? $parts[1] : $parts[0];
        })
        ->sortKeys();

    // The action verb ("view", "add", …) humanised for the checkbox label.
    $verb = function ($name) {
        $parts = explode('_', $name, 2);
        return Str::headline(count($parts) === 2 ? $parts[0] : $name);
    };
@endphp

<div class="row g-3" id="permissions-picker">
    @forelse ($groups as $group => $perms)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="border rounded p-3 h-100">
                <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">
                    <strong>{{ Str::headline($group) }}</strong>
                    <div class="form-check form-switch m-0">
                        <input type="checkbox"
                               class="form-check-input perm-group-all"
                               id="perm-all-{{ $loop->index }}"
                               data-group="{{ $loop->index }}"
                               aria-label="{{ __('Select all') }} {{ Str::headline($group) }}">
                        <label class="form-check-label small text-muted" for="perm-all-{{ $loop->index }}">{{ __('All') }}</label>
                    </div>
                </div>

                @foreach ($perms as $permission)
                    <div class="form-check">
                        <input type="checkbox"
                               name="permissions[]"
                               id="permission-{{ $permission->id }}"
                               class="form-check-input perm-item"
                               data-group="{{ $loop->parent->index }}"
                               value="{{ $permission->name }}"
                               aria-label="{{ $permission->name }}"
                               {{ $checkedNames->contains($permission->name) ? 'checked' : '' }}>
                        <label for="permission-{{ $permission->id }}" class="form-check-label">
                            {{ $verb($permission->name) }}
                            <span class="text-muted small">({{ $permission->name }})</span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="col-12 text-muted">{{ __('No permissions available.') }}</div>
    @endforelse
</div>

@once
    @push('after-scripts')
        <script>
            // Per-group "select all" switch + tri-state sync for the permission picker.
            (function () {
                var root = document.getElementById('permissions-picker');
                if (!root) return;

                function items(g) { return root.querySelectorAll('.perm-item[data-group="' + g + '"]'); }

                function syncGroup(g) {
                    var all = root.querySelector('.perm-group-all[data-group="' + g + '"]');
                    if (!all) return;
                    var list = items(g), checked = 0;
                    list.forEach(function (i) { if (i.checked) checked++; });
                    all.checked = list.length > 0 && checked === list.length;
                    all.indeterminate = checked > 0 && checked < list.length;
                }

                root.querySelectorAll('.perm-group-all').forEach(function (all) {
                    all.addEventListener('change', function () {
                        items(all.dataset.group).forEach(function (i) { i.checked = all.checked; });
                    });
                });

                root.querySelectorAll('.perm-item').forEach(function (i) {
                    i.addEventListener('change', function () { syncGroup(i.dataset.group); });
                });

                // Initialise each group's switch state (checked / indeterminate).
                var seen = {};
                root.querySelectorAll('.perm-item').forEach(function (i) {
                    if (!seen[i.dataset.group]) { seen[i.dataset.group] = 1; syncGroup(i.dataset.group); }
                });
            })();
        </script>
    @endpush
@endonce
