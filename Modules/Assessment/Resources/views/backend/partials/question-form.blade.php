{{--
    Shared question form — used by the "Add Question" collapse and each per-row
    "Edit" collapse on the question-bank page.

    @param \Modules\Assessment\Models\AssessmentQuestion  $question  nullable (null = create)
    @param string                               $action    form action URL
--}}
<form action="{{ $action }}" method="POST">
    @csrf
    @if ($question)
        @method('PUT')
    @endif

    <div class="mb-2">
        <label class="form-label">@lang('course::text.question_text')</label>
        {!! field_required('required') !!}
        <textarea name="question" rows="2" class="form-control form-control-sm" required>{{ old('question', $question?->question) }}</textarea>
    </div>

    <div class="row g-2">
        @foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $field)
            <div class="col-12 col-md-6">
                <label class="form-label mb-1">@lang('course::text.option') {{ $letter }}</label>
                {!! field_required('required') !!}
                <div class="input-group input-group-sm">
                    <div class="input-group-text">
                        <input type="radio" class="form-check-input mt-0" name="correct_option"
                            value="{{ $letter }}" required
                            @checked(old('correct_option', $question?->correct_option) === $letter)
                            title="@lang('course::text.correct_answer')">
                    </div>
                    <input type="text" name="{{ $field }}" class="form-control" required
                        value="{{ old($field, $question?->$field) }}">
                </div>
            </div>
        @endforeach
    </div>
    <small class="text-muted d-block mt-1"><i class="ti ti-info-circle"></i> @lang('course::text.correct_answer'):
        @lang('course::text.option') ◉</small>

    <div class="row g-2 mt-1">
        <div class="col-12">
            <label class="form-label">@lang('course::text.topic')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <input type="text" name="topic" maxlength="255" class="form-control form-control-sm"
                value="{{ old('topic', $question?->topic) }}">
        </div>
        <div class="col-12">
            <label class="form-label">@lang('course::text.explanation')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <textarea name="explanation" rows="2" class="form-control form-control-sm">{{ old('explanation', $question?->explanation) }}</textarea>
        </div>
    </div>

    <div class="mt-2">
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="ti ti-device-floppy"></i> @lang('course::text.save_question')
        </button>
    </div>
</form>
