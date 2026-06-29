@props([
    'title' => '',
    'icon' => null,
    'subtitle' => null,
    'module_name' => '',
    'data' => null,
])
 <!-- card header start -->
<div {{ $attributes->class('card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3') }}>
    <div class="my-auto">
        <h5 class="mb-0">
            @if ($icon)
                <i class="{{ $icon }}"></i>
            @endif
            {{ $title }}
        </h5>
        @if ($subtitle)
            <p class="card-text text-muted mb-0">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="d-flex my-xl-auto right-content align-items-center flex-wrap row-gap-3">
            {{ $slot }}

        {{-- Record actions. Edit/Show need the record id (only when $data is given),
         and the button for the page you're already on is suppressed — so the
         show page offers Edit + List, and the edit page offers Show + List. --}}
        @php $currentRoute = Route::currentRouteName(); @endphp

        @if ($data && Route::has("backend.$module_name.edit") && $currentRoute !== "backend.$module_name.edit")
            @can('edit_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.edit", $data) }}" class="btn btn-outline-success d-flex align-items-center">
                        <i class="ti ti-edit me-2"></i>{{ __('Edit') }}
                    </a>
                </div>
            @endcan
        @endif

        @if ($data && Route::has("backend.$module_name.show") && $currentRoute !== "backend.$module_name.show")
            @can('view_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.show", $data) }}"
                        class="btn btn-info d-flex align-items-center">
                        <i class="ti ti-eye me-2"></i>{{ __('Show') }}
                    </a>
                </div>
            @endcan
        @endif

        @if (Route::has("backend.$module_name.index"))
            @can('view_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.index") }}" class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-list me-2"></i>{{ __('List') }}
                    </a>
                </div>
            @endcan
        @endif
    </div>
</div>
 <!-- card header start -->
