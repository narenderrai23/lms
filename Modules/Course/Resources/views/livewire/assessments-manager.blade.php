@php
    $moduleQuizzes = $course->modules->filter(fn ($m) => $m->quiz);
    $finalQuizzes = $course->quizzes->whereNull('course_module_id');
    $noQuizModules = $course->modules->filter(fn ($m) => !$m->quiz);
    $presented = fn ($q) => $q->question_count ? min($q->question_count, $q->questions_count) : $q->questions_count;
    $allQuizzes = $moduleQuizzes->map(fn ($m) => $m->quiz)->concat($finalQuizzes);
    $testCount = $allQuizzes->count();
    $totalQuestions = $allQuizzes->sum('questions_count');
    $perAttempt = $allQuizzes->sum($presented);
    // Modules selectable in the edit form: those with no quiz, plus the one being edited.
    $editOptions = $course->modules->filter(fn ($m) => !$m->quiz || ($m->quiz && $m->quiz->id === $editingQuizId));
@endphp

<div wire:key="assessments-manager-{{ $course->id }}">
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    <div class="card mt-3">
        <x-backend.section-header :title="__('course::text.assessment_tests')" icon="ti ti-clipboard-check">
            @can('edit_courses')
                <button class="btn btn-success btn-sm" type="button" wire:click="startAddQuiz">
                    <i class="ti ti-plus"></i> @lang('course::text.add_assessment_test')
                </button>
            @endcan
        </x-backend.section-header>

        <div class="card-body">
            @can('edit_courses')
                @if ($showAddQuiz)
                    <div class="border rounded p-3 bg-light mb-4">
                        @include('course::livewire.partials.quiz-form-fields', ['submitAction' => 'saveQuiz', 'moduleOptions' => $noQuizModules])
                    </div>
                @endif
            @endcan

            @if ($moduleQuizzes->isEmpty() && $finalQuizzes->isEmpty())
                <div class="alert alert-info mb-0"><i class="ti ti-info-circle"></i> @lang('course::text.no_quizzes')</div>
            @else
                {{-- Summary tiles --}}
                <div class="row g-3 mb-3">
                    <div class="col-6 col-lg-3">
                        <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#eef2ff;color:#6366f1;"><i class="ti ti-clipboard-check"></i></span>
                            <span class="lh-sm"><strong class="d-block">{{ $testCount }}</strong><small class="text-muted">@lang('course::text.assessment_tests')</small></span>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#ecfeff;color:#06b6d4;"><i class="ti ti-help"></i></span>
                            <span class="lh-sm"><strong class="d-block">{{ $totalQuestions }}</strong><small class="text-muted">@lang('course::text.total_questions')</small></span>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#fff7ed;color:#f97316;"><i class="ti ti-dice"></i></span>
                            <span class="lh-sm"><strong class="d-block">{{ $perAttempt }}</strong><small class="text-muted">@lang('course::text.questions_per_attempt')</small></span>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#ecfdf5;color:#10b981;"><i class="ti ti-list-check"></i></span>
                            <span class="lh-sm"><strong class="d-block">{{ $moduleQuizzes->count() }}/{{ $course->modules->count() }}</strong><small class="text-muted">@lang('course::text.coverage')</small></span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>@lang('course::text.assessment_test')</th>
                                <th>@lang('course::text.scope')</th>
                                <th class="text-center">@lang('course::text.questions')</th>
                                <th class="text-center">@lang('course::text.per_attempt')</th>
                                <th class="text-center">@lang('course::text.pass_mark')</th>
                                <th class="text-center">@lang('course::text.time_limit')</th>
                                <th class="text-center">@lang('course::text.status')</th>
                                @can('edit_courses')<th class="text-end">@lang('course::text.action')</th>@endcan
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($moduleQuizzes as $m)
                                @php $q = $m->quiz; @endphp
                                <tr wire:key="quiz-{{ $q->id }}">
                                    <td><i class="ti ti-clipboard-check text-primary me-1"></i>{{ $q->title }}</td>
                                    <td><span class="badge bg-light text-dark">{{ $m->position }}. {{ $m->title }}</span></td>
                                    <td class="text-center"><span class="badge bg-info">{{ $q->questions_count }}</span></td>
                                    <td class="text-center"><span class="badge bg-primary">{{ $presented($q) }}</span></td>
                                    <td class="text-center">{{ $q->pass_percentage }}%</td>
                                    <td class="text-center">{{ $q->time_limit_minutes ? $q->time_limit_minutes . ' ' . __('course::text.minutes') : '—' }}</td>
                                    <td class="text-center"><span class="badge bg-{{ $q->is_published ? 'success' : 'secondary' }}">{{ $q->is_published ? __('course::text.published') : __('course::text.draft') }}</span></td>
                                    @can('edit_courses')
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('backend.courses.quizzes.questions.index', [$course->id, $q->id]) }}" class="btn btn-outline-info btn-sm" title="{{ __('course::text.manage_questions') }}"><i class="ti ti-list-details"></i></a>
                                            <button class="btn btn-outline-primary btn-sm" type="button" wire:click="startEditQuiz({{ $q->id }})" title="{{ __('course::text.edit_assessment_test') }}"><i class="ti ti-pencil"></i></button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="deleteQuiz({{ $q->id }})" wire:confirm="{{ __('course::text.confirm_delete_quiz') }}" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
                                        </td>
                                    @endcan
                                </tr>
                                @if ($editingQuizId === $q->id)
                                    <tr wire:key="edit-quiz-{{ $q->id }}"><td colspan="8" class="bg-light">
                                        @include('course::livewire.partials.quiz-form-fields', ['submitAction' => 'updateQuiz', 'moduleOptions' => $editOptions])
                                    </td></tr>
                                @endif
                            @endforeach

                            @foreach ($finalQuizzes as $q)
                                <tr wire:key="quiz-{{ $q->id }}">
                                    <td><i class="ti ti-award text-warning me-1"></i>{{ $q->title }}</td>
                                    <td><span class="badge bg-warning-subtle text-warning">@lang('course::text.course_level')</span></td>
                                    <td class="text-center"><span class="badge bg-info">{{ $q->questions_count }}</span></td>
                                    <td class="text-center"><span class="badge bg-primary">{{ $presented($q) }}</span></td>
                                    <td class="text-center">{{ $q->pass_percentage }}%</td>
                                    <td class="text-center">{{ $q->time_limit_minutes ? $q->time_limit_minutes . ' ' . __('course::text.minutes') : '—' }}</td>
                                    <td class="text-center"><span class="badge bg-{{ $q->is_published ? 'success' : 'secondary' }}">{{ $q->is_published ? __('course::text.published') : __('course::text.draft') }}</span></td>
                                    @can('edit_courses')
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('backend.courses.quizzes.questions.index', [$course->id, $q->id]) }}" class="btn btn-outline-info btn-sm" title="{{ __('course::text.manage_questions') }}"><i class="ti ti-list-details"></i></a>
                                            <button class="btn btn-outline-primary btn-sm" type="button" wire:click="startEditQuiz({{ $q->id }})" title="{{ __('course::text.edit_assessment_test') }}"><i class="ti ti-pencil"></i></button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="deleteQuiz({{ $q->id }})" wire:confirm="{{ __('course::text.confirm_delete_quiz') }}" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
                                        </td>
                                    @endcan
                                </tr>
                                @if ($editingQuizId === $q->id)
                                    <tr wire:key="edit-quiz-{{ $q->id }}"><td colspan="8" class="bg-light">
                                        @include('course::livewire.partials.quiz-form-fields', ['submitAction' => 'updateQuiz', 'moduleOptions' => $editOptions])
                                    </td></tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($noQuizModules->isNotEmpty())
                    <p class="text-muted fs-12 mt-2 mb-0">
                        <i class="ti ti-info-circle"></i> @lang('course::text.modules_without_quiz', ['count' => $noQuizModules->count()])
                    </p>
                @endif
            @endif
        </div>
    </div>
</div>
