@extends('backend.layouts.app')

@section('title', __('Schedule Class'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Schedule Class')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('trainer.classes.index') }}">{{ __('Theory Classes') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-plus">{{ __('Schedule') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card">
            <x-backend.section-header :title="__('Schedule a Theory Class')" icon="ti ti-calendar-plus" />

            <div class="card-body">
                @if ($batches->isEmpty())
                    <div class="alert alert-warning mb-0">
                        <i class="ti ti-alert-triangle"></i>
                        {{ __('You have no active batches at your centers yet. A batch is needed before you can schedule a class.') }}
                    </div>
                @else
                    <form action="{{ route('trainer.classes.store') }}" method="POST" class="row g-3" id="classForm">
                        @csrf

                        <div class="col-12 col-md-6">
                            <label class="form-label">{{ __('Batch') }} <span class="text-danger">*</span></label>
                            <select name="batch_id" id="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required>
                                <option value="">{{ __('Select') }}…</option>
                                @foreach ($batches as $b)
                                    <option value="{{ $b->id }}" @selected(old('batch_id') == $b->id)>
                                        {{ $b->name }} — {{ $b->course?->title }}@if($b->center) ({{ $b->center->name }})@endif
                                    </option>
                                @endforeach
                            </select>
                            @error('batch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">{{ __('Topic Module') }} <small class="text-muted">({{ __('optional') }})</small></label>
                            <select name="course_module_id" id="course_module_id" class="form-select">
                                <option value="">{{ __('General / none') }}</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">{{ __('Topic') }} <span class="text-danger">*</span></label>
                            <input type="text" name="topic" maxlength="200" value="{{ old('topic') }}"
                                   class="form-control @error('topic') is-invalid @enderror" required
                                   placeholder="{{ __('e.g. Introduction to skin anatomy') }}">
                            @error('topic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-5">
                            <label class="form-label">{{ __('Date & time') }} <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}"
                                   class="form-control @error('scheduled_at') is-invalid @enderror" required>
                            @error('scheduled_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="form-label">{{ __('Duration (min)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="duration_min" min="5" max="600" value="{{ old('duration_min', 60) }}"
                                   class="form-control @error('duration_min') is-invalid @enderror" required>
                            @error('duration_min') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label">{{ __('Mode') }} <span class="text-danger">*</span></label>
                            <select name="mode" id="mode" class="form-select" required>
                                <option value="offline" @selected(old('mode', 'offline') === 'offline')>{{ __('Offline (in-person)') }}</option>
                                <option value="online" @selected(old('mode') === 'online')>{{ __('Online') }}</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6 mode-online" style="{{ old('mode') === 'online' ? '' : 'display:none;' }}">
                            <label class="form-label">{{ __('Meeting link') }}</label>
                            <input type="url" name="meeting_link" value="{{ old('meeting_link') }}"
                                   class="form-control @error('meeting_link') is-invalid @enderror" placeholder="https://…">
                            @error('meeting_link') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6 mode-offline" style="{{ old('mode', 'offline') === 'online' ? 'display:none;' : '' }}">
                            <label class="form-label">{{ __('Room / venue') }}</label>
                            <input type="text" name="room" maxlength="100" value="{{ old('room') }}" class="form-control" placeholder="{{ __('e.g. Lab 2') }}">
                        </div>

                        <div class="col-12">
                            <label class="form-label">{{ __('Notes') }}</label>
                            <textarea name="notes" rows="2" maxlength="1000" class="form-control" placeholder="{{ __('Optional notes for this class') }}">{{ old('notes') }}</textarea>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1">
                                <i class="ti ti-calendar-plus"></i>{{ __('Schedule Class') }}
                            </button>
                            <a href="{{ route('trainer.classes.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('after-scripts')
<script type="module">
    const modulesByBatch = @json($modulesByBatch);
    const oldModule = @json(old('course_module_id'));

    const batchSel = document.getElementById('batch_id');
    const moduleSel = document.getElementById('course_module_id');
    const modeSel = document.getElementById('mode');
    const form = document.getElementById('classForm');

    function rebuildModules() {
        if (!batchSel || !moduleSel) return;
        const mods = modulesByBatch[batchSel.value] || [];
        moduleSel.replaceChildren();
        const none = document.createElement('option');
        none.value = '';
        none.textContent = @json(__('General / none'));
        moduleSel.appendChild(none);
        mods.forEach(m => {
            const o = document.createElement('option');
            o.value = m.id;
            o.textContent = m.title;
            if (String(oldModule) === String(m.id)) o.selected = true;
            moduleSel.appendChild(o);
        });
    }

    function toggleMode() {
        if (!modeSel || !form) return;
        const online = modeSel.value === 'online';
        form.querySelectorAll('.mode-online').forEach(el => el.style.display = online ? '' : 'none');
        form.querySelectorAll('.mode-offline').forEach(el => el.style.display = online ? 'none' : '');
    }

    if (batchSel) { batchSel.addEventListener('change', rebuildModules); rebuildModules(); }
    if (modeSel) { modeSel.addEventListener('change', toggleMode); toggleMode(); }
</script>
@endpush
