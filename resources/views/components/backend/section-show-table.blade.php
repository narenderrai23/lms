@props(['data' => '', 'module_name'])

@php
    $all_columns = method_exists($data, 'getTableColumns') ? $data->getTableColumns() : [];

    // Pull out a primary image (for the header avatar) and a heading/subtitle so
    // the detail page reads like a profile rather than a flat table. Generic —
    // falls back gracefully for models that have none of these columns.
    $imageKeys = ['avatar', 'logo', 'image', 'photo', 'cover_image', 'profile_image'];
    $titleKeys = ['name', 'title', 'full_name'];
    $subKeys   = ['email', 'enrollment_number', 'slug', 'mobile'];

    $imageCol = collect($all_columns)->first(fn ($c) => in_array($c->name, $imageKeys, true) && filled($data->{$c->name} ?? null));
    $imageVal = $imageCol ? $data->{$imageCol->name} : null;

    $headingKey = collect($titleKeys)->first(fn ($k) => filled($data->{$k} ?? null));
    $heading    = $headingKey ? $data->{$headingKey} : ucwords(Str::singular($module_name)).' #'.$data->id;

    $subKey = collect($subKeys)->first(fn ($k) => $k !== $headingKey && filled($data->{$k} ?? null));
    $sub    = $subKey ? $data->{$subKey} : null;

    // Skip the header image and heading (shown above), the id (header badge),
    // and timestamps (shown in the footer) from the field grid.
    $skip = array_filter(array_merge(
        [$imageCol?->name, $headingKey],
        ['id', 'created_at', 'updated_at', 'deleted_at']
    ));

    // Resolve a "{relation}_id" foreign key to the related record's display
    // name (e.g. center_id → the center's name) instead of showing the raw id.
    // Returns null when the column isn't a resolvable BelongsTo. Uses an explicit
    // loadMissing() so it's safe under strict (lazy-loading-disabled) mode.
    $fkLabel = function ($model, $columnName) {
        if ($columnName === 'id' || ! Str::endsWith($columnName, '_id')) {
            return null;
        }

        $relation = Str::camel(Str::beforeLast($columnName, '_id'));
        if (! method_exists($model, $relation)) {
            return null;
        }

        try {
            if (! $model->{$relation}() instanceof \Illuminate\Database\Eloquent\Relations\BelongsTo) {
                return null;
            }
            $model->loadMissing($relation);
            $related = $model->{$relation};
        } catch (\Throwable $e) {
            return null;
        }

        if (! $related) {
            return null;
        }

        foreach (['name', 'title', 'label', 'full_name'] as $attr) {
            if (filled($related->{$attr} ?? null)) {
                return $related->{$attr};
            }
        }

        return '#'.$related->getKey();
    };
@endphp

{{-- Profile header --}}
<div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom flex-wrap">
    @if ($imageVal)
        <img src="{{ asset($imageVal) }}" alt="{{ $heading }}"
             class="rounded-circle border" style="width:76px;height:76px;object-fit:cover;">
    @else
        <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center fw-semibold"
              style="width:76px;height:76px;font-size:1.75rem;">
            {{ strtoupper(Str::substr($heading, 0, 1)) }}
        </span>
    @endif

    <div class="me-auto">
        <h4 class="mb-1">{{ $heading }}</h4>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-secondary-subtle text-secondary">
                {{ ucwords(Str::singular($module_name)) }} · ID {{ $data->id }}
            </span>
            @if ($sub)
                <span class="text-muted fs-12">{{ $sub }}</span>
            @endif
        </div>
    </div>
</div>

{{-- Field grid --}}
<div class="row g-3">
    @forelse ($all_columns as $column)
        @continue(in_array($column->name, $skip, true))
        @php
            $fk    = $fkLabel($data, $column->name);
            $label = $fk !== null ? label_case(Str::beforeLast($column->name, '_id')) : label_case($column->name);
            $value = $fk !== null ? e($fk) : show_column_value($data, $column);
        @endphp

        <div class="col-12 col-md-6 col-xl-4">
            <div class="border rounded-3 p-3 h-100">
                <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:.72rem;letter-spacing:.04em;">
                    {{ __($label) }}
                </div>
                <div class="fw-medium text-break">
                    {!! filled($value) ? $value : '<span class="text-muted">—</span>' !!}
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <p class="text-muted mb-0">@lang('No details to display.')</p>
        </div>
    @endforelse
</div>

@if (\Illuminate\Support\Facades\View::exists('components.library.lightbox'))
    <x-library.lightbox />
@endif
