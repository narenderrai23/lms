@props(['module_name' => '', 'icon' => 'ti ti-trash', 'title' => 'Trash', 'small' => '', 'class' => ''])

{{--
    "Trash" toolbar link — jumps from an Active listing to that module's trash
    list. Only shown to users who may restore the module's records, and only
    when the module actually has a `<module>.trashed` route registered.
--}}
@if ($module_name && Route::has("backend.{$module_name}.trashed"))
    @can("restore_{$module_name}")
        <a
            class="btn btn-outline-secondary {{ $small == 'true' ? 'btn-sm' : '' }} {{ $class }} m-1"
            data-toggle="tooltip"
            href="{{ route("backend.{$module_name}.trashed") }}"
            title="{{ __($title) }}"
            aria-label="{{ __($title) }}"
        >
            <i class="{{ $icon }}" aria-hidden="true"></i>
            {!! $slot->isNotEmpty() ? '&nbsp;' . $slot : '&nbsp;' . __($title) !!}
        </a>
    @endcan
@endif
