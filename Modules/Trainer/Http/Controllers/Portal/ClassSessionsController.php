<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Course\Models\Batch;
use Modules\Course\Models\ClassAttendance;
use Modules\Course\Models\ClassSession;
use Modules\Student\Models\Student;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: schedule theory classes for a batch and record attendance.
 */
class ClassSessionsController extends Controller
{
    use ScopesToTrainer;

    public function index(): View
    {
        $batchIds = $this->batchIds();

        $sessions = ClassSession::with(['batch.course:id,title', 'batch.center:id,name', 'module:id,title'])
            ->withCount('attendances')
            ->whereIn('batch_id', $batchIds)
            ->orderByDesc('scheduled_at')
            ->get();

        $upcoming = $sessions->filter(fn ($s) => $s->status === 1 && $s->scheduled_at->gte(now()->startOfDay()))->values();
        $past     = $sessions->reject(fn ($s) => $s->status === 1 && $s->scheduled_at->gte(now()->startOfDay()))->values();

        return view('trainer::portal.classes.index', compact('upcoming', 'past'));
    }

    public function create(): View
    {
        $batches = $this->trainerBatches();

        // batchId => [{id,title}] of that batch's course modules, for the
        // dependent "topic module" select on the form.
        $modulesByBatch = $batches->mapWithKeys(fn (Batch $b) => [
            $b->id => ($b->course?->modules ?? collect())
                ->map(fn ($m) => ['id' => $m->id, 'title' => $m->title])
                ->values(),
        ]);

        return view('trainer::portal.classes.create', compact('batches', 'modulesByBatch'));
    }

    public function store(Request $request): RedirectResponse
    {
        $batchIds = $this->batchIds();

        $data = $request->validate([
            'batch_id'         => ['required', 'integer', 'in:'.implode(',', $batchIds ?: [0])],
            'course_module_id' => ['nullable', 'integer', 'exists:course_modules,id'],
            'topic'            => ['required', 'string', 'max:200'],
            'scheduled_at'     => ['required', 'date'],
            'duration_min'     => ['required', 'integer', 'min:5', 'max:600'],
            'mode'             => ['required', 'in:online,offline'],
            'meeting_link'     => ['nullable', 'url', 'max:500', 'required_if:mode,online'],
            'room'             => ['nullable', 'string', 'max:100'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ]);

        // A chosen module must belong to the batch's course.
        if (! empty($data['course_module_id'])) {
            $batch = Batch::find($data['batch_id']);
            $valid = $batch && $batch->course?->modules()->whereKey($data['course_module_id'])->exists();
            abort_unless($valid, 422);
        }

        ClassSession::create([
            ...$data,
            'trainer_id' => $this->trainer()->id,
            'status'     => 1,
        ]);

        flash(__('Theory class scheduled.'))->success();

        return redirect()->route('trainer.classes.index');
    }

    public function show(int $session): View
    {
        $session = $this->resolveSession($session);
        $session->load(['batch.course:id,title', 'batch.center:id,name', 'module:id,title']);

        // Roster: students at the batch's center enrolled in the batch's course.
        // Robust even when older enrollments have no batch_id set.
        $roster = Student::where('center_id', $session->batch->center_id)
            ->whereHas('enrollments', fn ($q) => $q->where('course_id', $session->batch->course_id))
            ->orderBy('name')
            ->get(['id', 'name', 'enrollment_number']);

        $marks = $session->attendances()->get()->keyBy('student_id');

        return view('trainer::portal.classes.show', compact('session', 'roster', 'marks'));
    }

    public function saveAttendance(Request $request, int $session): RedirectResponse
    {
        $session = $this->resolveSession($session);

        $data = $request->validate([
            'attendance'            => ['required', 'array'],
            'attendance.*'          => ['in:0,1,2'],
            'remarks'               => ['nullable', 'array'],
            'remarks.*'             => ['nullable', 'string', 'max:255'],
            'mark_completed'        => ['nullable', 'boolean'],
        ]);

        // Only students on this session's roster may be marked.
        $rosterIds = Student::where('center_id', $session->batch->center_id)
            ->whereHas('enrollments', fn ($q) => $q->where('course_id', $session->batch->course_id))
            ->pluck('id')
            ->map('intval')
            ->flip();

        $trainerId = $this->trainer()->id;

        foreach ($data['attendance'] as $studentId => $status) {
            if (! $rosterIds->has((int) $studentId)) {
                continue;
            }

            ClassAttendance::updateOrCreate(
                ['class_session_id' => $session->id, 'student_id' => (int) $studentId],
                [
                    'status'    => (int) $status,
                    'remarks'   => $data['remarks'][$studentId] ?? null,
                    'marked_by' => $trainerId,
                ],
            );
        }

        // Marking attendance usually means the class has been held.
        if ($request->boolean('mark_completed') && $session->status === 1) {
            $session->update(['status' => 2]);
        }

        flash(__('Attendance saved.'))->success();

        return redirect()->route('trainer.classes.show', $session->id);
    }

    public function updateStatus(Request $request, int $session): RedirectResponse
    {
        $session = $this->resolveSession($session);

        $data = $request->validate(['status' => ['required', 'in:0,1,2']]);
        $session->update(['status' => (int) $data['status']]);

        flash(__('Class status updated.'))->success();

        return back();
    }

    public function destroy(int $session): RedirectResponse
    {
        $session = $this->resolveSession($session);
        $session->delete();

        flash(__('Theory class removed.'))->success();

        return redirect()->route('trainer.classes.index');
    }

    /** Batches this trainer may schedule for (at their centers), with modules. */
    private function trainerBatches()
    {
        return Batch::with(['course:id,title', 'course.modules:id,course_id,title,position', 'center:id,name'])
            ->whereIn('center_id', $this->centerIds())
            ->where('status', '!=', 0)
            ->orderBy('name')
            ->get();
    }

    /** Load a session and ensure it belongs to one of the trainer's batches. */
    private function resolveSession(int $id): ClassSession
    {
        $session = ClassSession::with('batch')->findOrFail($id);

        abort_unless(in_array((int) $session->batch_id, $this->batchIds(), true), 403);

        return $session;
    }
}
