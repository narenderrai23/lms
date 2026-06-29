{{--
    Shared Assessment Test (quiz) form — used by both the "Add" collapse and the
    per-row "Edit" collapse on the course show page.

    @param \Modules\Course\Models\Course      $course
    @param \Modules\Assessment\Models\ModuleAssessment  $quiz           nullable (null = create)
    @param \Illuminate\Support\Collection      $moduleOptions  CourseModule list selectable as scope
    @param string                              $action         form action URL
--}}
<form action="{{ $action }}" method="POST">
    @csrf
    @if ($quiz)
        @method('PUT')
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.quiz_title')</label>
            {!! field_required('required') !!}
            <input type="text" name="title" class="form-control form-control-sm" required
                value="{{ old('title', $quiz?->title) }}">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.scope')</label>
            <select name="course_module_id" class="form-select form-select-sm">
                <option value="">@lang('course::text.no_module_scope')</option>
                @foreach ($moduleOptions as $opt)
                    <option value="{{ $opt->id }}"
                        @selected((string) old('course_module_id', $quiz?->course_module_id) === (string) $opt->id)>
                        {{ $opt->position }}. {{ $opt->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.pass_mark')</label>
            {!! field_required('required') !!}
            <div class="input-group input-group-sm">
                <input type="number" name="pass_percentage" class="form-control" min="0" max="100" required
                    value="{{ old('pass_percentage', $quiz?->pass_percentage ?? 70) }}">
                <span class="input-group-text">%</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.questions_per_attempt_field')</label>
            <input type="number" name="question_count" class="form-control form-control-sm" min="1"
                placeholder="@lang('course::text.all_questions')"
                value="{{ old('question_count', $quiz?->question_count) }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.time_limit_minutes_field')</label>
            <input type="number" name="time_limit_minutes" class="form-control form-control-sm" min="1" max="1440"
                placeholder="—" value="{{ old('time_limit_minutes', $quiz?->time_limit_minutes) }}">
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.quiz_instructions')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <textarea name="instructions" rows="2" class="form-control form-control-sm">{{ old('instructions', $quiz?->instructions) }}</textarea>
        </div>
        <div class="col-12 col-md-6">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="is_published" value="1"
                    id="quiz-pub-{{ $quiz?->id ?? 'new' }}"
                    @checked(old('is_published', $quiz?->is_published ?? true))>
                <label class="form-check-label" for="quiz-pub-{{ $quiz?->id ?? 'new' }}">
                    @lang('course::text.publish_quiz')
                </label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="shuffle_questions" value="1"
                    id="quiz-shq-{{ $quiz?->id ?? 'new' }}"
                    @checked(old('shuffle_questions', $quiz?->shuffle_questions ?? true))>
                <label class="form-check-label" for="quiz-shq-{{ $quiz?->id ?? 'new' }}">
                    @lang('course::text.shuffle_questions')
                </label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="shuffle_options" value="1"
                    id="quiz-sho-{{ $quiz?->id ?? 'new' }}"
                    @checked(old('shuffle_options', $quiz?->shuffle_options ?? true))>
                <label class="form-check-label" for="quiz-sho-{{ $quiz?->id ?? 'new' }}">
                    @lang('course::text.shuffle_options')
                </label>
            </div>
        </div>

        <div class="col-12 mt-2">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="ti ti-device-floppy"></i> @lang('course::text.save_assessment_test')
            </button>
        </div>
    </div>
</form>
