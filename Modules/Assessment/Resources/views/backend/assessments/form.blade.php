<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            @php
                $field_name = 'name';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = 'required';
            @endphp

            <label for="{{ $field_name }}" class="form-label">
                {{ $field_lable }} {!! field_required($required) !!}
            </label>

            <input
                type="text"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $module_name_singular->$field_name ?? '') }}"
                {{ $required }}
            >
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            @php
                $field_name = 'slug';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label for="{{ $field_name }}" class="form-label">
                {{ $field_lable }} {!! field_required($required) !!}
            </label>

            <input
                type="text"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $module_name_singular->$field_name ?? '') }}"
                {{ $required }}
            >
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            @php
                $field_name = 'status';
                $field_lable = label_case($field_name);
                $required = '';
                $select_options = [
                    '1' => 'Published',
                    '0' => 'Unpublished',
                    '2' => 'Draft',
                ];
            @endphp

            <label for="{{ $field_name }}" class="form-label">
                {{ $field_lable }} {!! field_required($required) !!}
            </label>

            <select
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-select"
                {{ $required }}
            >
                @foreach($select_options as $value => $label)
                    <option value="{{ $value }}"
                        {{ old($field_name, $module_name_singular->$field_name ?? '') == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-3">
        <div class="form-group">
            @php
                $field_name = 'note';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label for="{{ $field_name }}" class="form-label">
                {{ $field_lable }} {!! field_required($required) !!}
            </label>

            <textarea
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                {{ $required }}
            >{{ old($field_name, $module_name_singular->$field_name ?? '') }}</textarea>
        </div>
    </div>
</div>

<x-library.select2 />