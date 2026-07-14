<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseContentWriter;
use Modules\Course\Services\CourseReelsPayload;

/**
 * JSON endpoints for the "Reels" Vue island. Reels are course content of
 * type=reel; create/update/delete delegate to the shared CourseContentWriter
 * (the same service the modules manager uses) and return the refreshed reel list
 * so the island can swap its state in place. The Vue port of the old Livewire
 * ReelsManager.
 */
class CourseReelsController extends Controller
{
    public function __construct(private CourseContentWriter $writer)
    {
    }

    public function store(Request $request, int $course): JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'module_id' => ['required', Rule::exists('course_modules', 'id')->where('course_id', $courseModel->id)],
            'source' => ['required', 'in:upload,vimeo'],
            'release_day' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [
            'title.required' => 'Reel title is required.',
            'module_id.required' => 'Please choose a module.',
        ]);

        $module = CourseModule::where('course_id', $courseModel->id)->findOrFail($data['module_id']);

        $reel = $this->writer->create($courseModel, $module, $this->reelData($request));

        logUserAccess("Course Reel Store | Course: {$courseModel->id} | Module: {$module->id} | Reel: {$reel->id}");

        return response()->json([
            'notice' => 'Reel uploaded.',
            'reels' => CourseReelsPayload::reels($courseModel),
        ]);
    }

    public function update(Request $request, int $course, int $reel): JsonResponse
    {
        $courseModel = Course::findOrFail($course);
        $reelModel = $this->resolveReel($courseModel, $reel);

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source' => ['required', 'in:upload,vimeo'],
            'release_day' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [
            'title.required' => 'Reel title is required.',
        ]);

        $this->writer->update($courseModel, $reelModel, $this->reelData($request));

        logUserAccess("Course Reel Update | Course: {$courseModel->id} | Reel: {$reelModel->id}");

        return response()->json([
            'notice' => 'Reel updated.',
            'reels' => CourseReelsPayload::reels($courseModel),
        ]);
    }

    public function destroy(int $course, int $reel): JsonResponse
    {
        $courseModel = Course::findOrFail($course);
        $reelModel = $this->resolveReel($courseModel, $reel);

        $this->writer->delete($reelModel);

        logUserAccess("Course Reel Destroy | Course: {$courseModel->id} | Reel: {$reelModel->id}");

        return response()->json([
            'notice' => 'Reel removed.',
            'reels' => CourseReelsPayload::reels($courseModel),
        ]);
    }

    /**
     * Shape the writer payload for a reel. Type is fixed to "reel"; the
     * conditional file/vimeo validation lives in CourseContentWriter.
     *
     * @return array<string, mixed>
     */
    private function reelData(Request $request): array
    {
        return [
            'title' => $request->input('title'),
            'type' => 'reel',
            'source' => $request->input('source'),
            'summary' => null,
            'release_day' => $request->input('release_day'),
            'language' => null,
            'body' => null,
            'vimeo_url' => $request->input('vimeo_url'),
            'upload_token' => $request->input('upload_token'),
        ];
    }

    /** Resolve a reel scoped to this course (404 on a foreign/unknown id). */
    private function resolveReel(Course $course, int $reel): CourseContent
    {
        return CourseContent::where('type', 'reel')
            ->whereHas('module', fn ($q) => $q->where('course_id', $course->id))
            ->findOrFail($reel);
    }
}
