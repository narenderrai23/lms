<?php

namespace Modules\Student\Support;

use App\Support\SidebarMenu as BaseSidebarMenu;

/**
 * Sidebar menu for the Student portal/dashboard.
 *
 * Split out of the shared {@see \App\Support\SidebarMenu} so the student panel
 * owns its own navigation in one place. Only the item list lives here; the
 * filtering, route gating, active-state and icon helpers are inherited from the
 * base class (every item is still hidden until its route is registered).
 *
 * Usage in the portal layout:
 *   $menu = \Modules\Student\Support\SidebarMenu::for();
 */
class SidebarMenu extends BaseSidebarMenu
{
    /**
     * The student menu, in display order.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(): array
    {
        return [
            ['title' => 'Dashboard',         'icon' => 'ti ti-smart-home',  'route' => 'student.dashboard'],
            ['title' => 'My Courses',        'icon' => 'ti ti-book',        'route' => 'student.portal.courses.index', 'active' => 'student.portal.courses.*'],
            ['title' => 'My Learning',       'icon' => 'ti ti-chart-line',  'route' => 'student.learning.index'],
            ['title' => 'Completion Report', 'icon' => 'ti ti-report-analytics', 'route' => 'student.portal.reports.course-completion', 'active' => 'student.portal.reports.*'],
            ['title' => 'Calendar',          'icon' => 'ti ti-calendar-event', 'route' => 'student.portal.calendar'],
            ['title' => 'Attendance',        'icon' => 'ti ti-calendar-stats', 'route' => 'student.portal.attendance.calendar'],
            ['title' => 'Video Lessons',     'icon' => 'ti ti-player-play', 'route' => 'student.videos.index'],
            ['title' => 'Ebooks',            'icon' => 'ti ti-book',        'route' => 'student.ebooks.index'],
            ['title' => 'Assignments',       'icon' => 'ti ti-clipboard',   'route' => 'student.assignments.index'],
            ['title' => 'Assessment Tests',  'icon' => 'ti ti-clipboard-check', 'route' => 'student.quizzes.index'],
            ['title' => 'Certificates',      'icon' => 'ti ti-certificate', 'route' => 'student.certificates.index'],
            ['title' => 'Logged In Devices', 'icon' => 'ti ti-devices',     'route' => 'student.devices.index'],
            ['title' => 'Profile',           'icon' => 'ti ti-user',        'route' => 'student.profile.edit'],
        ];
    }

    /**
     * Resolved, route-filtered student menu ready for the Blade view. The guard
     * is always 'student' here, regardless of any argument.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function for(?string $guard = 'student'): array
    {
        return static::filter(static::items(), 'student');
    }
}
