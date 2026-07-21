{{--
    Select field — the single select component for admin forms.

    Merged from the former `form.select2` component (this file's behaviour) and
    the unused Tailwind `forms.select` (which contributed the `disabled` prop).
    The old components/form/ directory held only select2 and is gone; everything
    now lives under components/forms/.

    Markup is Bootstrap 5. The `select2` class is what the `library.select2`
    component's initialiser binds to — include that component on the page for the
    searchable dropdown, or pass :searchable="false" here for a plain native
    select.

    NOTE: component tags are written without angle brackets throughout this
    comment on purpose. Blade compiles component tags BEFORE it strips comments,
    so a literal x-tag in prose is resolved as a real component and blows up if
    it does not exist.

    Usage:
        x-forms.select name="status" :label="__('Status')" col="col-12 col-sm-3"
                       :options="[1 => 'Active', 0 => 'Inactive']"
                       :selected="$model->status ?? ''" required

        x-forms.select name="regional_id" :label="__('Regional')"
                       :options="\Modules\Center\Models\Regional::orderBy('name')->get()"
                       :selected="$model->regional_id ?? ''"
--}}
@props([
    'name',
    'label'        => null,
    'options'      => [],        // array<value,label> | Eloquent collection (uses :optionValue / :optionLabel)
    'selected'     => null,      // currently-selected value (old() is applied automatically)
    'placeholder'  => '-- Select --',   // pass false to omit the empty first option
    'required'     => false,
    'disabled'     => false,
    'searchable'   => true,      // false → plain native select (no select2 binding)
    'id'           => null,
    'optionValue'  => 'id',      // when :options is a model collection
    'optionLabel'  => 'name',    // when :options is a model collection
    'col'          => null,      // e.g. 'col-12 col-sm-3' — wraps the field in a grid column
])

@php
    $fieldId = $id ?? $name;

    // old() wins; otherwise fall back to the passed-in :selected value.
    $current = old($name, $selected);

    // Normalise :options into a [value => label] map.
    $items = [];
    if ($options instanceof \Illuminate\Support\Collection || (is_object($options) && method_exists($options, 'pluck'))) {
        $items = $options->pluck($optionLabel, $optionValue)->all();
    } elseif (is_array($options)) {
        $items = $options;
    }

    $wrap = $col !== null;
@endphp

@if ($wrap)
<div class="{{ $col }} mb-3">
@endif

    <div class="form-group">
        @if ($label)
            <label for="{{ $fieldId }}" class="form-label">{{ $label }}</label>
            @if ($required)
                {!! field_required('required') !!}
            @endif
        @endif

        <select
            name="{{ $name }}"
            id="{{ $fieldId }}"
            {{ $attributes->merge(['class' => 'form-select'.($searchable ? ' select2' : '')]) }}
            @if ($required) required @endif
            @if ($disabled) disabled @endif
        >
            @if ($placeholder !== false)
                <option value="">{{ $placeholder }}</option>
            @endif

            {{-- DB / array driven options. Compared as strings so an int key
                 still matches a string value coming back from old(). --}}
            @foreach ($items as $value => $text)
                <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option>
            @endforeach

            {{-- Static <option> markup passed via the slot --}}
            {{ $slot }}
        </select>

        @error($name)
            <span class="text-danger small">{{ $message }}</span>
        @enderror
    </div>

@if ($wrap)
</div>
@endif
