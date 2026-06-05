@props([
    'name',
    'label'        => null,
    'options'      => [],        // array<value,label> | Eloquent collection (uses :optionValue / :optionLabel)
    'selected'     => null,      // currently-selected value (old() is applied automatically)
    'placeholder'  => '-- Select --',
    'required'     => false,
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
@endphp

@php($wrap = $col !== null)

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
            {{ $attributes->merge(['class' => 'form-select select2']) }}
            @if ($required) required @endif
        >
            @if ($placeholder !== false)
                <option value="">{{ $placeholder }}</option>
            @endif

            {{-- DB / array driven options --}}
            <!-- DBG current={{ var_export($current, true) }} type={{ gettype($current) }} keys={{ implode(',', array_keys($items)) }} -->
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
