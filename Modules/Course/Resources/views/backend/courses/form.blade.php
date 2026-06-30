<div class="row">

    <div class="col-12 col-sm-6 mb-3">
        <div class="form-group">

            @php
                $field_name = 'title';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = 'required';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <input
                type="text"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $data->$field_name ?? '') }}"
                {{ $required }}
            >

        </div>
    </div>

    <div class="col-12 col-sm-6 mb-3">
        <div class="form-group">

            @php
                $field_name = 'slug';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <input
                type="text"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $data->$field_name ?? '') }}"
            >

        </div>
    </div>

</div>

<div class="row">

    <div class="col-12 mb-3">
        <div class="form-group">

            @php
                $field_name = 'summary';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <textarea
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                rows="2"
                placeholder="{{ $field_placeholder }}"
            >{{ old($field_name, $data->$field_name ?? '') }}</textarea>

        </div>
    </div>

</div>

<div class="row mb-3">

    <div class="col-8">
        <div class="form-group">

            @php
                $field_name = 'cover_image';
                $field_lable = 'Thumbnail / Cover Image';
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            {{-- Uppy drag-and-drop dashboard with a live image preview. The chosen
                 file is synced back into the hidden <input> below via DataTransfer
                 so the normal multipart form submit still carries `cover_image`
                 (no backend change required). --}}
            <div
                class="cover-uppy"
                data-uppy-cover
                data-input="{{ $field_name }}"
            ></div>

            <input
                type="file"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="visually-hidden"
                accept="image/*"
                tabindex="-1"
                aria-hidden="true"
            >

        </div>
    </div>

    @php $coverMedia = ($data ?? null) ? $data->getMedia($module_name)->first() : null; @endphp
    @if ($coverMedia)
        @php
            // Fall back to the original when the resized conversion isn't ready yet.
            $coverThumb = $coverMedia->hasGeneratedConversion('thumb300')
                ? $coverMedia->getUrl('thumb300')
                : $coverMedia->getUrl();
        @endphp
        <div class="col-4">
            <div class="float-end">
                <figure class="figure">
                    <a
                        href="{{ asset($coverMedia->getUrl()) }}"
                        data-lightbox="image-set"
                        data-title="{{ $data->title }}"
                    >
                        <img
                            src="{{ asset($coverThumb) }}"
                            class="figure-img img-fluid img-thumbnail rounded"
                            alt="{{ $data->title }}"
                        >
                    </a>
                </figure>

                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        value="image_remove"
                        id="image_remove"
                        name="image_remove"
                    >

                    <label class="form-check-label" for="image_remove">
                        Remove this image
                    </label>
                </div>
            </div>
        </div>

        <x-library.lightbox />
    @endif

</div>

<div class="row">

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">

            @php
                $field_name = 'duration_weeks';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <input
                type="number"
                min="1"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $data->$field_name ?? 4) }}"
            >

        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">

            @php
                $field_name = 'fee_min';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <input
                type="number"
                step="0.01"
                min="0"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $data->$field_name ?? '') }}"
            >

        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">

            @php
                $field_name = 'fee_max';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <input
                type="number"
                step="0.01"
                min="0"
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                placeholder="{{ $field_placeholder }}"
                value="{{ old($field_name, $data->$field_name ?? '') }}"
            >

        </div>
    </div>

</div>

<div class="row">

    <div class="col-12 mb-3">
        <div class="form-group">

            @php
                $field_name = 'description';
                $field_lable = label_case($field_name);
                $field_placeholder = $field_lable;
                $required = '';
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <textarea
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-control"
                rows="4"
                placeholder="{{ $field_placeholder }}"
            >{{ old($field_name, $data->$field_name ?? '') }}</textarea>

        </div>
    </div>

</div>

<div class="row">

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">

            @php
                $field_name = 'status';
                $field_lable = label_case($field_name);
                $required = 'required';

                $select_options = [
                    '1' => 'Active',
                    '0' => 'Inactive',
                ];
            @endphp

            <label
                for="{{ $field_name }}"
                class="form-label"
            >
                {{ $field_lable }}
            </label>

            {!! field_required($required) !!}

            <select
                name="{{ $field_name }}"
                id="{{ $field_name }}"
                class="form-select"
                {{ $required }}
            >

                @foreach ($select_options as $key => $value)

                    <option
                        value="{{ $key }}"
                        {{ (string) old($field_name, $data->$field_name ?? '1') === (string) $key ? 'selected' : '' }}
                    >
                        {{ $value }}
                    </option>

                @endforeach

            </select>

        </div>
    </div>

</div>

@push('after-styles')
    <link href="{{ asset('assets/plugins/uppy/uppy.min.css') }}" rel="stylesheet">
    <style>
        /* Cover-image Uppy uploader (course create/edit form) */
        .cover-uppy {
            --uppy-accent: #f97316;
        }

        .cover-uppy .uppy-Dashboard-inner {
            width: 100% !important;
            min-height: 220px;
            border-radius: 0.5rem;
            border: 1px dashed #d1d5db;
        }

        .cover-uppy .uppy-Dashboard--isDraggingOver .uppy-Dashboard-AddFiles,
        .cover-uppy .uppy-Dashboard-inner:hover .uppy-Dashboard-AddFiles {
            border-color: var(--uppy-accent);
            background: #fff7ed;
        }

        .cover-uppy .uppy-Dashboard-browse {
            color: var(--uppy-accent);
        }
    </style>
@endpush

@push('after-scripts')
    <script src="{{ asset('assets/plugins/uppy/uppy.min.js') }}"></script>
    <script src="{{ asset('assets/js/cover-image-uppy.js') }}"></script>
@endpush
