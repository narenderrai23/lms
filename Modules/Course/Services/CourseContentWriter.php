<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Course\Jobs\ConvertPdfToImages;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Domain logic for creating / updating / deleting course content, shared by the
 * backend CourseContentsController and the Livewire managers (modules / reels).
 *
 * HTTP-agnostic: conditional-rule failures throw ValidationException, which the
 * controller renders as a redirect-back-with-errors and Livewire surfaces via
 * @error — so both entry points behave identically without duplicating logic.
 *
 * The caller is responsible for base-field validation (title/type/source/...):
 * the controller uses Store/UpdateCourseContentRequest, the Livewire component
 * uses its own rules(). This service handles the *conditional* rules (body /
 * vimeo_url / file) and persistence.
 *
 * Expected $data keys: title, type, source, summary, release_day, language,
 * body, vimeo_url, upload_token.
 */
class CourseContentWriter
{
    public function __construct(private ChunkedUploadClaimer $claimer)
    {
    }

    /**
     * Create a content row under the given module. Returns the new content.
     */
    public function create(Course $course, CourseModule $module, array $data): CourseContent
    {
        $type      = $data['type'] ?? null;
        $source    = $data['source'] ?? null;
        $isVimeo   = $source === 'vimeo';
        $isMarkmap = $source === 'markmap';
        $isText    = $source === 'text';

        $this->guardSourceForType($source, $type);
        $vimeoId  = $isVimeo ? $this->requireVimeoId($data) : null;
        if ($isMarkmap || $isText) {
            $this->requireBody($data, $isMarkmap);
        }

        $uploaded = null;
        if (! $isVimeo && ! $isMarkmap && ! $isText) {
            $uploaded = $this->claimer->claim($data['upload_token'] ?? null);

            if (! $uploaded) {
                throw ValidationException::withMessages(['file' => 'Please choose a file to upload.']);
            }

            if ($error = $this->claimer->validateFor($uploaded, $type)) {
                $this->claimer->discard($data['upload_token'] ?? null);
                throw ValidationException::withMessages(['file' => $error]);
            }
        }

        $content = DB::transaction(function () use ($data, $course, $module, $isVimeo, $isMarkmap, $isText, $vimeoId, $uploaded, $type) {
            $nextPosition = (int) $module->contents()->max('position') + 1;

            $attributes = [
                'title'       => $data['title'],
                'summary'     => $data['summary'] ?? null,
                'type'        => $type,
                'source'      => $isVimeo ? 'vimeo' : ($isMarkmap ? 'markmap' : ($isText ? 'text' : 'upload')),
                'position'    => $nextPosition,
                'release_day' => (int) (($data['release_day'] ?? null) ?: 1),
                'language'    => ($data['language'] ?? null) ?: ($course->language_default ?? 'en'),
            ];

            if ($isMarkmap || $isText) {
                $attributes += [
                    'body'         => $data['body'] ?? null,
                    'storage_disk' => 'local',
                    'storage_path' => null,
                ];
            } elseif ($isVimeo) {
                $attributes += [
                    'external_id'  => $vimeoId,
                    'external_url' => trim($data['vimeo_url']),
                    'storage_disk' => 'local',
                    'storage_path' => null,
                ];
            } else {
                // Stored on the private "local" disk (storage/app/...), never web-served.
                $path = $uploaded->store("course-content/{$course->id}", 'local');

                $attributes += [
                    'storage_disk' => 'local',
                    'storage_path' => $path,
                    'mime'         => $uploaded->getMimeType(),
                    'size_bytes'   => $uploaded->getSize(),
                ];

                if ($type === 'pdf') {
                    $attributes['pages_status'] = 'pending';
                }
            }

            return $module->contents()->create($attributes);
        });

        if (! $isVimeo && ! $isMarkmap && ! $isText) {
            $this->claimer->discard($data['upload_token'] ?? null);
        }

        if (! $isVimeo && $content->usesFlipbook()) {
            ConvertPdfToImages::dispatch($content->id);
        }

        return $content;
    }

    /**
     * Update an existing content row (metadata, source swap, file replace).
     * Returns the refreshed content.
     */
    public function update(Course $course, CourseContent $content, array $data): CourseContent
    {
        $type      = $data['type'] ?? null;
        $source    = $data['source'] ?? null;
        $isVimeo   = $source === 'vimeo';
        $isMarkmap = $source === 'markmap';
        $isText    = $source === 'text';

        $this->guardSourceForType($source, $type);
        $vimeoId  = $isVimeo ? $this->requireVimeoId($data) : null;
        if ($isMarkmap || $isText) {
            $this->requireBody($data, $isMarkmap);
        }

        $uploaded = null;
        if (! $isVimeo && ! $isMarkmap && ! $isText) {
            // A new chunked file is required only when switching away from a
            // source with no existing file to keep; otherwise it's optional.
            $needsFile = $content->source !== 'upload' || ! $content->storage_path;
            $uploaded  = $this->claimer->claim($data['upload_token'] ?? null);

            if ($needsFile && ! $uploaded) {
                throw ValidationException::withMessages(['file' => 'Please choose a file to upload.']);
            }

            if ($uploaded && ($error = $this->claimer->validateFor($uploaded, $type))) {
                $this->claimer->discard($data['upload_token'] ?? null);
                throw ValidationException::withMessages(['file' => $error]);
            }
        }

        // Path of any old upload that becomes obsolete; deleted only after commit.
        $obsoletePath = null;

        DB::transaction(function () use ($data, $course, $content, $type, $isVimeo, $isMarkmap, $isText, $vimeoId, $uploaded, &$obsoletePath) {
            $attributes = [
                'title'       => $data['title'],
                'summary'     => $data['summary'] ?? null,
                'type'        => $type,
                'source'      => $isVimeo ? 'vimeo' : ($isMarkmap ? 'markmap' : ($isText ? 'text' : 'upload')),
                'release_day' => (int) (($data['release_day'] ?? null) ?: 1),
                'language'    => ($data['language'] ?? null) ?: ($course->language_default ?? 'en'),
            ];

            if ($isMarkmap || $isText) {
                if ($content->source === 'upload' && $content->storage_path) {
                    $obsoletePath = ['disk' => $content->storage_disk, 'path' => $content->storage_path];
                }

                $attributes += [
                    'body'         => $data['body'] ?? null,
                    'external_id'  => null,
                    'external_url' => null,
                    'storage_disk' => 'local',
                    'storage_path' => null,
                    'mime'         => null,
                    'size_bytes'   => null,
                ];
            } elseif ($isVimeo) {
                if ($content->source === 'upload' && $content->storage_path) {
                    $obsoletePath = ['disk' => $content->storage_disk, 'path' => $content->storage_path];
                }

                $attributes += [
                    'external_id'  => $vimeoId,
                    'external_url' => trim($data['vimeo_url']),
                    'body'         => null,
                    'storage_disk' => 'local',
                    'storage_path' => null,
                    'mime'         => null,
                    'size_bytes'   => null,
                ];
            } else {
                $attributes += [
                    'external_id'  => null,
                    'external_url' => null,
                    'body'         => null,
                ];

                if ($uploaded) {
                    if ($content->source === 'upload' && $content->storage_path) {
                        $obsoletePath = ['disk' => $content->storage_disk, 'path' => $content->storage_path];
                    }

                    $path = $uploaded->store("course-content/{$course->id}", 'local');

                    $attributes += [
                        'storage_disk' => 'local',
                        'storage_path' => $path,
                        'mime'         => $uploaded->getMimeType(),
                        'size_bytes'   => $uploaded->getSize(),
                    ];
                }
            }

            $content->update($attributes);
        });

        // Remove the superseded file outside the transaction so a storage error
        // can't roll back a committed DB change (worst case: a harmless orphan).
        if ($obsoletePath) {
            Storage::disk($obsoletePath['disk'])->delete($obsoletePath['path']);
        }

        if ($uploaded) {
            $this->claimer->discard($data['upload_token'] ?? null);
        }

        // Reconcile the flipbook page images with the content's new state.
        $content->refresh();

        if ($content->usesFlipbook()) {
            if ($uploaded || ! $content->flipbookReady()) {
                $content->update(['pages_status' => 'pending']);
                ConvertPdfToImages::dispatch($content->id);
            }
        } elseif ($content->pages_dir || $content->pages_status) {
            Storage::disk('local')->deleteDirectory($content->pages_dir);
            $content->update([
                'pages_dir'    => null,
                'page_count'   => null,
                'pages_status' => null,
            ]);
        }

        return $content;
    }

    /**
     * Soft-delete a content row. The stored file is intentionally kept so the
     * record can be restored; file cleanup happens only on force-delete.
     */
    public function delete(CourseContent $content): void
    {
        $content->delete();
    }

    /**
     * Vimeo is only meaningful for video/reel, markmap only for mindmap, text
     * only for notes. Throws ValidationException('source') otherwise.
     */
    private function guardSourceForType(?string $source, ?string $type): void
    {
        if ($source === 'vimeo' && ! in_array($type, ['video', 'reel'], true)) {
            throw ValidationException::withMessages(['source' => 'Vimeo links are only available for video or reel content.']);
        }

        if ($source === 'markmap' && $type !== 'mindmap') {
            throw ValidationException::withMessages(['source' => 'Interactive outlines are only available for mind map content.']);
        }

        if ($source === 'text' && $type !== 'notes') {
            throw ValidationException::withMessages(['source' => 'Typed text is only available for notes content.']);
        }
    }

    /**
     * Require the body text for markmap / typed-notes sources.
     */
    private function requireBody(array $data, bool $isMarkmap): void
    {
        $body = $data['body'] ?? null;

        if (! is_string($body) || trim($body) === '' || mb_strlen($body) > 20000) {
            throw ValidationException::withMessages([
                'body' => $isMarkmap ? 'Please enter the mind map outline.' : 'Please enter the notes text.',
            ]);
        }
    }

    /**
     * Require and parse a Vimeo link. Returns the parsed id.
     */
    private function requireVimeoId(array $data): string
    {
        $url = $data['vimeo_url'] ?? null;

        if (! is_string($url) || trim($url) === '' || mb_strlen($url) > 500) {
            throw ValidationException::withMessages(['vimeo_url' => 'Please paste a Vimeo video link.']);
        }

        $vimeoId = CourseContent::parseVimeoId($url);

        if (! $vimeoId) {
            throw ValidationException::withMessages(['vimeo_url' => 'That does not look like a valid Vimeo link or id.']);
        }

        return $vimeoId;
    }
}
