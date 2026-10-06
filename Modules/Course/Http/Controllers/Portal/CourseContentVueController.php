<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Enums\ContentType;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\ContentViewerData;
use Modules\Course\Services\VimeoMetadata;
use Modules\Course\Services\WatchRedisStore;

/**
 * Vue-island version of the student content viewer (course::livewire.course-content-page).
 *
 * A parallel, opt-in implementation living at .../contents/{content}/vue, built
 * as a Vue 3 single-page island instead of the Livewire page. The existing
 * Livewire route (student.portal.courses.content) is untouched and remains the
 * default; this one is for evaluating the Vue rewrite side by side.
 *
 *   show() — renders the Blade host that boots the Vue app with an initial JSON
 *            payload (outline tree + current selection + breadcrumb).
 *   data() — the same payload as JSON, fetched by the Vue app when the student
 *            picks another lesson (client-side navigation via the History API).
 *
 * Both re-apply the same student-scoped gates as CourseContentPage::mount so the
 * Vue page can never surface — or deep-link to — a lesson the student can't reach.
 */
class CourseContentVueController extends Controller
{
    /** Render the Vue host page for the opening lesson. */
    public function show(int $course, int $module, int $content)
    {
        [$enrollment, $mod, $lesson] = $this->resolve($course, $module, $content);

        return view('course::portal.courses.content-vue', [
            'payload' => $this->payload($enrollment, $mod, $lesson),
        ]);
    }

    /** JSON payload for a client-side lesson switch. */
    public function data(int $course, int $module, int $content): JsonResponse
    {
        [$enrollment, $mod, $lesson] = $this->resolve($course, $module, $content);

        return response()->json($this->payload($enrollment, $mod, $lesson));
    }

    /**
     * Resolve + gate the requested lesson for the authenticated student.
     * Mirrors CourseContentPage::mount: enrolled (active) → module unlocked.
     * Returns [enrollment, module, content].
     *
     * @return array{0: CourseEnrollment, 1: CourseModule, 2: CourseContent}
     */
    private function resolve(int $course, int $module, int $content): array
    {
        $student = Auth::guard('student')->user();

        $enrollment = CourseEnrollment::with(['course.modules.contents', 'course.modules.quiz'])
            ->where('student_id', $student->id)
            ->where('course_id', $course)
            ->active()
            ->firstOrFail();

        $mod = $enrollment->course->modules->firstWhere('id', $module) ?? abort(404);
        abort_unless($enrollment->isModuleUnlocked($mod), 423, 'Module is locked.');

        $lesson = $mod->contents->firstWhere('id', $content) ?? abort(404);

        return [$enrollment, $mod, $lesson];
    }

    /**
     * Build the full page state the Vue app renders from: course meta, the
     * current selection, the breadcrumb trail and the outline tree (every module
     * flagged unlocked, its lessons listed) — the same data the Blade outline
     * component derives, shaped as plain arrays for the client.
     */
    private function payload(CourseEnrollment $enrollment, CourseModule $module, CourseContent $content): array
    {
        $courseId = $enrollment->course_id;

        // The course-wise Final Assessment hangs off the last module when that is an
        // empty "Final Exam" placeholder (no content, no test of its own).
        $finalQuiz = ModuleAssessment::finalFor($courseId);
        $lastModule = $enrollment->course->modules->sortByDesc('position')->first();
        $finalHost = ($finalQuiz && $lastModule && $lastModule->contents->isEmpty() && ! $lastModule->quiz)
            ? $lastModule->id
            : null;

        $outline = $enrollment->course->modules->map(function (CourseModule $m) use ($enrollment, $courseId, $module, $content, $finalQuiz, $finalHost) {
            $unlocked = $enrollment->isModuleUnlocked($m);

            // Lessons only — reels and FAQs live in their own cards, not the outline.
            $lessons = $unlocked
                ? $m->contents
                    ->reject(fn (CourseContent $c) => in_array($c->type, ['reel', 'faq'], true))
                    ->map(function (CourseContent $c) use ($courseId, $m, $content) {
                        // Provide the module so the module_title accessor resolves
                        // without a lazy load.
                        $c->setRelation('module', $m);

                        return [
                            'id' => $c->id,
                            'title' => $c->module_title,
                            'type' => $c->type,
                            'icon' => ContentType::iconFor($c->type),
                            'color' => ContentType::colorFor($c->type),
                            'isCurrent' => $c->id === $content->id,
                            'pageUrl' => route('student.portal.courses.content', [$courseId, $m->id, $c->id]),
                            'dataUrl' => route('student.portal.courses.content.data', [$courseId, $m->id, $c->id]),
                        ];
                    })
                    ->values()
                : collect();

            return [
                'id' => $m->id,
                'position' => $m->position,
                'title' => $m->title,
                'unlocked' => $unlocked,
                'isOpen' => $m->id === $module->id,
                'lessons' => $lessons,
                'quiz' => match (true) {
                    $unlocked && $m->quiz && $m->quiz->is_published
                        => ['id' => $m->quiz->id, 'url' => route('student.quizzes.show', $m->quiz->id), 'label' => 'Assessment Test'],
                    $unlocked && $m->id === $finalHost
                        => ['id' => $finalQuiz->id, 'url' => route('student.quizzes.show', $finalQuiz->id), 'label' => $finalQuiz->title],
                    default => null,
                },
            ];
        })->values();

        // Course FAQ accordion — every FAQ lesson in an unlocked module across the
        // course, surfaced on every page (same as the Livewire course.faq-card). Typed
        // answers expand inline (pre-rendered HTML with auto-linked URLs);
        // uploaded answers (PDF/image) link out to their own lesson page.
        $faqs = $enrollment->course->modules
            ->filter(fn (CourseModule $m) => $enrollment->isModuleUnlocked($m))
            ->flatMap(fn (CourseModule $m) => $m->contents
                ->where('type', 'faq')
                ->map(function (CourseContent $c) use ($courseId, $m, $content) {
                    $isText = $c->source === 'text';

                    return [
                        'id' => $c->id,
                        'title' => $c->title,
                        'isText' => $isText,
                        'html' => $isText ? preg_replace(
                            '~(https?://[^\s<]+)~',
                            '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>',
                            nl2br(e(trim((string) $c->body)))
                        ) : '',
                        'summary' => $c->summary,
                        'isCurrent' => $c->id === $content->id,
                        'pageUrl' => route('student.portal.courses.content', [$courseId, $m->id, $c->id]),
                        'dataUrl' => route('student.portal.courses.content.data', [$courseId, $m->id, $c->id]),
                    ];
                }))
            ->values();

        // Media descriptor + (for videos) the watch-tracking hook: the endpoint
        // the player heartbeats to, plus the resume position / current progress
        // read back from any existing content_views row.
        $viewer = ContentViewerData::for($content);
        if (isset($viewer['video'])) {
            $view = ContentView::where('course_enrollment_id', $enrollment->id)
                ->where('course_content_id', $content->id)
                ->first();

            // Authoritative duration: the value already recorded for this student,
            // else the content's cached runtime (fetched once from Vimeo oEmbed for
            // Vimeo lessons). Seeding it lets the client compute % from the very
            // first heartbeat and resume before the player reports its own duration.
            $duration = (int) ($view->duration_seconds ?? 0);
            if ($duration <= 0 && ($viewer['video']['mode'] ?? null) === 'vimeo') {
                $duration = VimeoMetadata::durationFor($content) ?? 0;
            }
            if ($duration <= 0) {
                $duration = (int) ($content->duration_seconds ?? 0);
            }

            // Overlay the live Redis hot state (if any) so the current lesson
            // reflects the freshest position/percent, not a value up to a sync
            // interval old. Falls back to the durable row if Redis is unavailable.
            $hot = null;
            try {
                $hot = WatchRedisStore::peek((int) $enrollment->student_id, (int) $content->id);
            } catch (\Throwable $e) {
                // Redis down — the DB row is authoritative enough.
            }

            $viewer['video']['track'] = [
                'url' => route('student.portal.content.video-progress', $content->id),
                'position' => (int) ($hot['position_seconds'] ?? $view->position_seconds ?? 0),
                'duration' => max($duration, (int) ($hot['duration_seconds'] ?? 0)),
                'percent' => (int) ($hot['watch_percent'] ?? $view->watch_percent ?? 0),
                'completed' => ! empty($hot['completed_at']) || $view?->completed_at !== null,
            ];
        }

        return [
            'course' => [
                'id' => $courseId,
                'title' => $enrollment->course->title,
            ],
            'current' => [
                'moduleId' => $module->id,
                'contentId' => $content->id,
                'moduleTitle' => $module->title,
                'title' => $content->title,
                'type' => $content->type,
                'icon' => ContentType::iconFor($content->type),
                'color' => ContentType::colorFor($content->type),
                'pageUrl' => route('student.portal.courses.content', [$courseId, $module->id, $content->id]),
            ],
            // Media descriptor for the current lesson — the Vue app renders the
            // .protected-viewer DOM from this and the shared orchestrator mounts
            // the right library (DFlip / markmap / Panzoom / Vimeo).
            'viewer' => $viewer,
            'breadcrumb' => [
                ['label' => __('My Courses'), 'url' => route('student.portal.courses.index')],
                ['label' => $enrollment->course->title, 'url' => route('student.portal.courses.show', $courseId)],
                ['label' => $module->title, 'url' => route('student.portal.courses.module', [$courseId, $module->id])],
                ['label' => $content->title, 'url' => null],
            ],
            'outline' => $outline,
            'faqs' => $faqs,
            'reels' => $this->reels($enrollment),
        ];
    }

    /**
     * Course-wide reels for the strip + full-screen feed (the Vue counterpart of
     * the old course.reels-strip Livewire component). Reels are kept out of the
     * lesson outline and surfaced here instead — a strip of every reel (locked
     * ones shown but not playable) plus the unlocked subset as feed slides.
     *
     * @return array{strip: array, feed: array, watermark: string}
     */
    private function reels(CourseEnrollment $enrollment): array
    {
        $student = Auth::guard('student')->user();
        $watermark = ($student->name ?? 'Student').' · '.($student->enrollment_number ?? $student->email);

        $strip = [];
        $feed = [];
        $feedIndex = 0;

        foreach ($enrollment->course->modules as $module) {
            $unlocked = $enrollment->isModuleUnlocked($module);

            foreach ($module->contents->where('type', 'reel') as $reel) {
                $isVimeo = $reel->source === 'vimeo' && $reel->external_id;

                $feedPos = null;
                if ($unlocked) {
                    // Signed, TTL'd URL for uploaded reels. Seeded once into the
                    // embedded payload (the strip/feed render with v-once), so use a
                    // generous 1h TTL — long enough that a reel opened later still plays.
                    $src = $isVimeo ? null : ContentStreamController::signedUrl($reel, 3600);

                    $feedPos = $feedIndex;
                    $feed[] = [
                        'index' => $feedIndex,
                        'title' => $reel->title,
                        'mode' => $isVimeo ? 'vimeo' : 'file',
                        'vimeoId' => $isVimeo ? (string) $reel->external_id : null,
                        'src' => $src,
                    ];
                    $feedIndex++;
                }

                $strip[] = [
                    'id' => $reel->id,
                    'title' => $reel->title,
                    'unlocked' => $unlocked,
                    'feedIndex' => $feedPos,
                    'isVimeo' => (bool) $isVimeo,
                    'thumb' => $unlocked
                        ? ($isVimeo
                            ? route('student.portal.reel-thumb', $reel->external_id)
                            : ContentStreamController::signedUrl($reel, 3600))
                        : null,
                ];
            }
        }

        return ['strip' => $strip, 'feed' => $feed, 'watermark' => $watermark];
    }
}
