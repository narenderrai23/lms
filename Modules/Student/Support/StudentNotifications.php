<?php

namespace Modules\Student\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Modules\Course\Models\Certificate;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;

/**
 * Derived student notifications for the portal topbar bell.
 *
 * Deliberately computed from data the app already persists (no notifications
 * table, no read-state) so it stays low-cost: upcoming access expiries and
 * recently issued certificates. Cached briefly per student because the topbar
 * renders on every portal page.
 */
class StudentNotifications
{
    /**
     * @return array<int, array{icon:string, tone:string, title:string, text:string, url:string}>
     */
    public static function for(Student $student): array
    {
        return Cache::remember("student_notifications:{$student->id}", now()->addMinutes(5), function () use ($student) {
            $items = collect();
            $courseUrl = fn ($id) => Route::has('student.portal.courses.show')
                ? route('student.portal.courses.show', $id)
                : route('student.dashboard');

            // Access ending soon — active enrollments expiring within 7 days.
            CourseEnrollment::with('course:id,title')
                ->where('student_id', $student->id)
                ->active()
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(7)])
                ->orderBy('expires_at')
                ->get()
                ->each(function ($e) use ($items, $courseUrl) {
                    $days = (int) ceil(now()->diffInDays($e->expires_at, false));
                    $items->push([
                        'icon'  => 'ti ti-alarm',
                        'tone'  => $days <= 3 ? 'rose' : 'amber',
                        'title' => __('Access ending soon'),
                        'text'  => ($e->course?->title ?? __('A course')).' — '
                                   .($days <= 0 ? __('expires today') : trans_choice('{1}:n day left|[2,*]:n days left', $days, ['n' => $days])),
                        'url'   => $courseUrl($e->course_id),
                        'at'    => $e->expires_at,
                    ]);
                });

            // Certificate issued — within the last 30 days.
            $certUrl = Route::has('student.certificates.index')
                ? route('student.certificates.index')
                : route('student.dashboard');

            Certificate::with('course:id,title')
                ->where('student_id', $student->id)
                ->where('status', 1)
                ->whereNotNull('issued_at')
                ->where('issued_at', '>=', now()->subDays(30))
                ->orderByDesc('issued_at')
                ->get()
                ->each(function ($c) use ($items, $certUrl) {
                    $items->push([
                        'icon'  => 'ti ti-certificate',
                        'tone'  => 'emerald',
                        'title' => __('Certificate issued'),
                        'text'  => $c->course?->title ?? __('Course completed'),
                        'url'   => $certUrl,
                        'at'    => $c->issued_at,
                    ]);
                });

            // Newest first; drop the sort key from the payload.
            return $items->sortByDesc('at')
                ->take(8)
                ->map(fn ($i) => collect($i)->except('at')->all())
                ->values()
                ->all();
        });
    }
}
