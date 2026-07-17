<div class="text-end">
    {{-- Opt-in "Assign Course" trigger for the shared modal (students list page).
         Pass ->with('assignCourse', true) when rendering this partial. --}}
    @if (($assignCourse ?? false) && auth()->user()?->can('add_enrollments'))
        @php
            // Courses this student is already enrolled in — fed to the modal so it can
            // list their details on top and exclude them from the "assign" dropdown.
            // Only enrollment columns/accessors that are already loaded are used here
            // (no progress: that needs course.modules + completions, not loaded on the
            // list page where lazy-loading is disabled).
            $enrollStatuses = [
                1 => ['Active', 'success'],
                0 => ['Inactive', 'secondary'],
                2 => ['Pending', 'warning'],
                3 => ['Completed', 'info'],
            ];
            $enrolledCourses = collect($data->enrollments ?? [])
                ->filter(fn ($e) => $e->course?->id)
                ->map(function ($e) use ($enrollStatuses) {
                    [$label, $class] = $enrollStatuses[(int) $e->status] ?? ['Unknown', 'secondary'];

                    return [
                        'id'           => $e->course->id,
                        'title'        => $e->course->title,
                        'status'       => $label,
                        'status_class' => $class,
                        'started_at'   => $e->started_at?->format('d M Y'),
                        'expires_at'   => $e->expires_at?->format('d M Y'),
                        'expired'      => (bool) $e->is_expired,
                    ];
                })
                ->values();
        @endphp
        <button
            type="button"
            class="btn btn-success btn-sm m-1 assign-course-btn"
            data-bs-toggle="modal"
            data-bs-target="#assignCourseModal"
            data-student-id="{{ $data->id }}"
            data-student-name="{{ $data->name }}"
            data-enrolled-courses="{{ $enrolledCourses->toJson() }}"
            title="{{ __('course::text.assign_course') }}"
            aria-label="{{ __('course::text.assign_course') }}"
        >
            <i class="ti ti-book" aria-hidden="true"></i>
        </button>
    @endif

    {{-- Passwordless "magic link" login. Opt-in per list by passing the target
         panel type, e.g. ->with('magicLinkType', 'student'). --}}
    @if (($magicLinkType ?? false) && auth()->user()?->can('generate_magic_link'))
        {{-- One-click login: mints the one-time link and logs straight in — the
             new tab lands on the user's dashboard, skipping the "Continue Sign
             In" confirmation page (admin stays logged in here). Opt-in with
             ->with('magicLinkDirect', true). --}}
        @if ($magicLinkDirect ?? false)
            <button
                type="button"
                class="btn btn-outline-success btn-sm m-1 magic-link-login-btn"
                data-generate-url="{{ route('backend.magic-link.generate', ['type' => $magicLinkType, 'id' => $data->id]) }}"
                data-login-url="{{ route('magic-link.complete', ['type' => $magicLinkType, 'id' => $data->id]) }}"
                data-name="{{ $data->name ?? $data->email ?? $data->id }}"
                title="{{ __('Login as this user') }}"
                aria-label="{{ __('Login as this user') }}"
            >
                <i class="ti ti-login-2" aria-hidden="true"></i>
            </button>
        @endif

        <button
            type="button"
            class="btn btn-outline-warning btn-sm m-1 magic-link-btn"
            data-generate-url="{{ route('backend.magic-link.generate', ['type' => $magicLinkType, 'id' => $data->id]) }}"
            data-name="{{ $data->name ?? $data->email ?? $data->id }}"
            title="{{ __('Magic link login') }}"
            aria-label="{{ __('Magic link login') }}"
        >
            <i class="ti ti-link" aria-hidden="true"></i>
        </button>
    @endif

    @can("edit_{$module_name}")
        <a
            class="btn btn-outline-primary btn-sm m-1"
            href="{{ route("backend.{$module_name}.edit", $data) }}"
            data-toggle="tooltip"
            title="{{ __('Edit') }} {{ ucwords(Str::singular($module_name)) }}"
            aria-label="{{ __('Edit') }} {{ ucwords(Str::singular($module_name)) }}"
        >
            <i class="ti ti-pencil" aria-hidden="true"></i>
        </a>
    @endcan

    <a
        class="btn btn-info btn-sm m-1"
        href="{{ route("backend.{$module_name}.show", $data) }}"
        data-toggle="tooltip"
        title="{{ __('Show') }} {{ ucwords(Str::singular($module_name)) }}"
        aria-label="{{ __('Show') }} {{ ucwords(Str::singular($module_name)) }}"
    >
        <i class="ti ti-eye" aria-hidden="true"></i>
    </a>

    {{-- Soft-delete → moves the record to Trash (restorable). Opt-in per list via
         ->with('showDelete', true). The data-method="DELETE" link is turned into
         a method-spoofed form submit by the delegated handler in
         backend/layouts/app.blade.php. --}}
    @if (($showDelete ?? false) && auth()->user()?->can("delete_{$module_name}"))
        <a
            class="btn btn-outline-danger btn-sm m-1"
            href="{{ route("backend.{$module_name}.destroy", $data) }}"
            data-method="DELETE"
            data-token="{{ csrf_token() }}"
            data-confirm="{{ __('Move this :name to trash?', ['name' => strtolower(Str::singular(str_replace('_', ' ', $module_name)))]) }}"
            data-toggle="tooltip"
            title="{{ __('Delete') }} {{ ucwords(Str::singular($module_name)) }}"
            aria-label="{{ __('Delete') }} {{ ucwords(Str::singular($module_name)) }}"
        >
            <i class="ti ti-trash" aria-hidden="true"></i>
        </a>
    @endif
</div>
