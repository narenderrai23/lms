@props([
    'data'          => '',
    'module_name'   => '',
    'module_path'   => '',
    'module_title'  => '',
    'module_icon'   => '',
    'module_action' => '',
])

<div class="card">
    <x-backend.section-header :title="__($module_title)" :icon="$module_icon" />

    @if ($slot->isNotEmpty())
        <div class="card-body">
            {{ $slot }}
        </div>
    @else
        <div class="card-body">
            <div class="row mt-4">
                <div class="col">
                    <form
                        action="{{ route("backend.$module_name.store") }}"
                        method="POST"
                        enctype="multipart/form-data"
                    >
                        @csrf

                    @include("$module_path.$module_name.form")

                    <div class="row">
                        <div class="col-6">
                            <x-backend.buttons.create>Create</x-backend.buttons.create>
                        </div>
                    </div>

                    </form>

                    {{-- Cancel button outside the form to prevent accidental form submission --}}
                    <div class="row">
                        <div class="col-12 mt-3">
                            <div class="float-end">
                                <x-backend.buttons.cancel />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card-footer">
        <div class="row">
            <div class="col">
                @if ($data != '')
                    <small class="text-muted float-end text-end">
                        @lang('Updated at'): {{ $data->updated_at->diffForHumans() }},
                        <br class="d-block d-sm-none" />
                        @lang('Created at'): {{ $data->created_at->isoFormat('LLLL') }}
                    </small>
                @endif
            </div>
        </div>
    </div>
</div>
