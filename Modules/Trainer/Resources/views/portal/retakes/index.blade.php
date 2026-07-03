@extends('backend.layouts.app')

@section('title', __('course::text.retake_assignments'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.retake_assignments')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-refresh">{{ __('course::text.retake_assignments') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.retake_assignments')" icon="ti ti-refresh">
        <div class="ms-auto" style="max-width: 260px;">
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="ti ti-search"></i></span>
                <input type="text" id="retakeStudentSearch" class="form-control"
                       placeholder="{{ __('Search students') }}…" autocomplete="off">
            </div>
        </div>
    </x-backend.section-header>

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __("A student's first attempt is free. Grant a retake to let a student take an Assessment Test again — each grant allows one more attempt.") }}
        </p>

        @if ($students->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i>
                {{ __('No students are enrolled in a course with a published Assessment Test yet.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="retakeStudentsTable">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th class="text-center">@lang('course::text.assessment_test')</th>
                            <th class="text-center">{{ __('Pending retakes') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr data-search="{{ Str::lower($student['name'].' '.$student['enrollment_number']) }}">
                                <td>
                                    <i class="ti ti-user me-1 text-muted"></i>{{ $student['name'] }}
                                    @if ($student['enrollment_number'])
                                        <small class="text-muted">({{ $student['enrollment_number'] }})</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary">{{ $student['quizzes']->count() }}</span>
                                </td>
                                <td class="text-center">
                                    @if ($student['grants']->isNotEmpty())
                                        <span class="badge bg-warning text-dark">{{ $student['grants']->count() }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                                            data-bs-toggle="modal" data-bs-target="#retakeModal"
                                            data-student-id="{{ $student['id'] }}"
                                            data-student-name="{{ $student['name'] }}{{ $student['enrollment_number'] ? ' ('.$student['enrollment_number'].')' : '' }}"
                                            data-quizzes="{{ json_encode($student['quizzes'], JSON_UNESCAPED_UNICODE) }}"
                                            data-grants="{{ json_encode($student['grants'], JSON_UNESCAPED_UNICODE) }}">
                                        <i class="ti ti-refresh"></i>{{ __('Manage retakes') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div id="retakeStudentsEmpty" class="alert alert-light border mt-3 d-none">
                <i class="ti ti-search-off"></i> {{ __('No students match your search.') }}
            </div>
        @endif
    </div>
</div>

{{-- ── Manage Retakes modal (shared; student is set per-row via JS) ──────── --}}
<div class="modal fade" id="retakeModal" tabindex="-1" aria-labelledby="retakeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="retakeModalLabel">
                    <i class="ti ti-refresh"></i> {{ __('course::text.retake_assignments') }}
                    <small class="text-muted">— <span class="retake-student-name"></span></small>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
            </div>

            <div class="modal-body">
                {{-- Grant a retake to this student --}}
                <form action="{{ route('trainer.retakes.store') }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="student_id" id="retake_student_id" value="">
                    <div class="col-12 col-md-6">
                        <label class="form-label text-muted">@lang('course::text.assessment_test')</label>
                        <select name="module_assessment_id" id="retake_quiz_id" class="form-select form-select-sm" required>
                            <option value="">{{ __('Select') }}…</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-muted">@lang('course::text.note')</label>
                        <input type="text" name="note" maxlength="255" class="form-control form-control-sm"
                               placeholder="@lang('course::text.retake_note_ph')">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                            <i class="ti ti-plus"></i>@lang('course::text.grant')
                        </button>
                    </div>
                </form>

                <hr>

                <div class="fw-semibold mb-2">
                    <i class="ti ti-checks"></i> {{ __('Pending retakes') }}
                </div>
                <div class="retake-grants-list list-group"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('after-scripts')
<script type="module">
    const modal = document.getElementById('retakeModal');

    const L = {
        grantedBy: @json(__('course::text.granted_by')),
        grantedOn: @json(__('course::text.granted_on')),
        revoke:    @json(__('course::text.revoke')),
        confirm:   @json(__('course::text.confirm_revoke_retake')),
        none:      @json(__('course::text.no_pending_retakes')),
        select:    @json(__('Select')) + '…',
    };

    // ── Populate the shared modal from the clicked student row ────────────
    if (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            modal.querySelector('#retake_student_id').value = btn.getAttribute('data-student-id') || '';
            modal.querySelector('.retake-student-name').textContent = btn.getAttribute('data-student-name') || '';

            let quizzes = [], grants = [];
            try { quizzes = JSON.parse(btn.getAttribute('data-quizzes') || '[]'); } catch (e) { quizzes = []; }
            try { grants  = JSON.parse(btn.getAttribute('data-grants')  || '[]'); } catch (e) { grants  = []; }

            // Rebuild the Assessment Test dropdown for this student.
            const select = modal.querySelector('#retake_quiz_id');
            select.replaceChildren();
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = L.select;
            select.appendChild(placeholder);
            quizzes.forEach(q => {
                const opt = document.createElement('option');
                opt.value = q.id;
                opt.textContent = q.label;
                select.appendChild(opt);
            });

            // Reset the note field.
            const note = modal.querySelector('input[name="note"]');
            if (note) note.value = '';

            // Rebuild this student's pending grants list.
            const list = modal.querySelector('.retake-grants-list');
            if (!grants.length) {
                const empty = document.createElement('div');
                empty.className = 'text-muted small';
                empty.textContent = L.none;
                list.replaceChildren(empty);
                return;
            }

            list.replaceChildren(...grants.map(g => {
                const item = document.createElement('div');
                item.className = 'list-group-item d-flex justify-content-between align-items-start gap-2';

                const left = document.createElement('div');

                const title = document.createElement('div');
                title.className = 'fw-semibold';
                title.textContent = g.quiz; // textContent => no HTML injection
                left.appendChild(title);

                if (g.course) {
                    const course = document.createElement('small');
                    course.className = 'text-muted d-block';
                    course.textContent = g.course;
                    left.appendChild(course);
                }

                const meta = document.createElement('small');
                meta.className = 'text-muted d-block mt-1';
                const by = [
                    g.granted_by_type ? g.granted_by_type.charAt(0).toUpperCase() + g.granted_by_type.slice(1) : null,
                    g.granted_by,
                ].filter(Boolean).join(' · ');
                meta.textContent = [
                    by ? `${L.grantedBy}: ${by}` : null,
                    g.granted_on ? `${L.grantedOn}: ${g.granted_on}` : null,
                ].filter(Boolean).join('  ·  ');
                left.appendChild(meta);

                if (g.note) {
                    const noteEl = document.createElement('small');
                    noteEl.className = 'd-block mt-1';
                    const icon = document.createElement('i');
                    icon.className = 'ti ti-message-2 me-1 text-muted';
                    noteEl.appendChild(icon);
                    noteEl.appendChild(document.createTextNode(g.note));
                    left.appendChild(noteEl);
                }

                // Revoke: a data-method link handled by the global backend handler
                // (spoofs a DELETE form submit with the page CSRF token).
                const revoke = document.createElement('a');
                revoke.href = g.revoke_url;
                revoke.setAttribute('data-method', 'DELETE');
                revoke.setAttribute('data-confirm', L.confirm);
                revoke.className = 'btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 flex-shrink-0';
                const rIcon = document.createElement('i');
                rIcon.className = 'ti ti-x';
                revoke.appendChild(rIcon);
                revoke.appendChild(document.createTextNode(L.revoke));

                item.append(left, revoke);
                return item;
            }));
        });
    }

    // ── Client-side search over the student table ─────────────────────────
    const search = document.getElementById('retakeStudentSearch');
    const table = document.getElementById('retakeStudentsTable');
    const emptyMsg = document.getElementById('retakeStudentsEmpty');
    if (search && table) {
        search.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            let visible = 0;
            table.querySelectorAll('tbody tr').forEach(tr => {
                const match = (tr.getAttribute('data-search') || '').includes(q);
                tr.classList.toggle('d-none', !match);
                if (match) visible++;
            });
            if (emptyMsg) emptyMsg.classList.toggle('d-none', visible !== 0);
        });
    }
</script>
@endpush
