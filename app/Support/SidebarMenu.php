<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Centralized, dynamic sidebar configuration for the LMS.
 *
 * One file owns every panel's menu. The Blade view asks this class for the
 * already-filtered tree via SidebarMenu::for($guard) and just renders it.
 *
 * Visibility rules (see {@see self::isVisible()}):
 *   • Admin (web) guard  → Spatie permission check (User has HasRoles).
 *   • student / trainer / center guards → no permission layer in this codebase,
 *     so items are shown to anyone authenticated on that guard.
 *   • Every item is additionally gated by Route::has() — an item whose route is
 *     not registered yet is hidden, so the menu fills in as modules are built.
 *   • A parent submenu is hidden automatically once all its children are hidden.
 *
 * Permission naming follows the existing convention in
 * app/Models/Permission.php: view_*, add_*, create_*, edit_*, delete_*,
 * restore_*, plus view_backend / edit_settings / view_logs.
 */
class SidebarMenu
{
    /** Fallback icon class used when a menu item declares none. */
    public const DEFAULT_ICON = 'ti ti-point';

    /**
     * Resolve a menu item's icon to a CSS class. Items now carry the full
     * Tabler Icons class directly (e.g. "ti ti-book"); this just guards
     * against a missing/empty icon by falling back to a neutral default.
     */
    public static function icon(?string $icon): string
    {
        return ($icon && trim($icon) !== '') ? $icon : self::DEFAULT_ICON;
    }

    /**
     * The active guard for the current request, preferring an explicit panel
     * order. Returns one of: web | student | trainer | center, or null when no
     * panel guard is authenticated.
     */
    public static function activeGuard(): ?string
    {
        foreach (['web', 'student', 'trainer', 'center'] as $guard) {
            if (Auth::guard($guard)->check()) {
                return $guard;
            }
        }

        return null;
    }

    /**
     * True when the named route matches the current request — used to mark an
     * item (or its parent) active. Accepts wildcard patterns (e.g. courses.*).
     */
    public static function isActive(string ...$patterns): bool
    {
        foreach ($patterns as $pattern) {
            if ($pattern && Route::has(self::baseName($pattern)) === false && ! Str::contains($pattern, '*')) {
                // exact route not registered — can't be active
                continue;
            }

            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decide whether a single menu item is visible to the given guard.
     *
     * Order of checks:
     *   1. The item's route must be registered (Route::has) when one is given.
     *   2. For the admin (web) guard, the Spatie permission (if any) must pass.
     *   3. Other guards have no permission layer → visible once route exists.
     */
    public static function isVisible(array $item, string $guard): bool
    {
        $route = $item['route'] ?? null;

        // Hide until the route exists. Items without a route are containers
        // (pure submenu parents) and are judged solely by their children.
        if ($route !== null && ! Route::has($route)) {
            return false;
        }

        // A custom gate closure always wins when provided.
        if (isset($item['can']) && is_callable($item['can'])) {
            return (bool) $item['can']();
        }

        $permission = $item['permission'] ?? null;

        if ($permission === null) {
            return true;
        }

        // Spatie permissions only exist on the admin (web) User model.
        if ($guard === 'web') {
            $user = Auth::guard('web')->user();

            return $user !== null && $user->can($permission);
        }

        // student / trainer / center: no permission system — guard scope is enough.
        return true;
    }

    /**
     * Return the fully resolved, permission-filtered menu tree for a guard,
     * ready for the Blade view to render. Empty submenu parents are dropped.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function for(?string $guard = null): array
    {
        $guard ??= self::activeGuard() ?? 'web';

        $sections = self::menuItems()[$guard] ?? [];

        return self::filter($sections, $guard);
    }

    /**
     * Recursively filter a list of items for the given guard, removing anything
     * the user can't see and collapsing parents whose children all disappeared.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected static function filter(array $items, string $guard): array
    {
        $result = [];

        foreach ($items as $item) {
            $hasSubmenu = ! empty($item['submenu']);

            if ($hasSubmenu) {
                $children = self::filter($item['submenu'], $guard);

                // Hide the parent when every child is inaccessible.
                if (empty($children)) {
                    continue;
                }

                // The parent container itself may still carry a permission.
                if (! self::parentVisible($item, $guard)) {
                    continue;
                }

                $item['submenu'] = $children;
                $result[] = $item;

                continue;
            }

            if (self::isVisible($item, $guard)) {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * A submenu parent has no route of its own, so it is visible when its
     * (optional) permission passes. Children visibility is handled separately.
     */
    protected static function parentVisible(array $item, string $guard): bool
    {
        if (isset($item['can']) && is_callable($item['can'])) {
            return (bool) $item['can']();
        }

        $permission = $item['permission'] ?? null;

        if ($permission === null) {
            return true;
        }

        if ($guard === 'web') {
            $user = Auth::guard('web')->user();

            return $user !== null && $user->can($permission);
        }

        return true;
    }

    /** Strip a trailing wildcard so Route::has() can be tested on the base. */
    protected static function baseName(string $pattern): string
    {
        return rtrim(Str::beforeLast($pattern, '*'), '.');
    }

    /**
     * The single source of truth for every panel's menu, keyed by guard.
     *
     * Route names use each panel's real prefix:
     *   admin   → backend.*
     *   student → student.*
     *   trainer → trainer.*
     *   center  → center.*
     *
     * Many routes below are not registered yet; those items stay hidden until
     * their module ships (see self::isVisible()). They are listed now so the
     * menu is complete and self-documenting as the LMS grows.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function menuItems(): array
    {
        return [
            // ───────────────────────── ADMIN (web guard) ─────────────────────────
            'web' => [
                [
                    'title'      => 'Dashboard',
                    'icon'       => 'ti ti-smart-home',
                    'route'      => 'backend.home',
                    'permission' => 'view_backend',
                ],
                [
                    'title'      => 'Student Management',
                    'icon'       => 'ti ti-users',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'All Students',   'icon' => 'ti ti-user',      'route' => 'backend.students.index',  'permission' => 'view_backend'],
                        ['title' => 'Add Student',    'icon' => 'ti ti-user-plus', 'route' => 'backend.students.create', 'permission' => 'view_backend'],
                    ],
                ],
                [
                    'title'      => 'Trainer Management',
                    'icon'       => 'ti ti-presentation',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'All Trainers', 'icon' => 'ti ti-presentation', 'route' => 'backend.trainers.index',  'permission' => 'view_backend'],
                        ['title' => 'Add Trainer',  'icon' => 'ti ti-presentation', 'route' => 'backend.trainers.create', 'permission' => 'view_backend'],
                    ],
                ],
                [
                    'title'      => 'Center Management',
                    'icon'       => 'ti ti-building-community',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'Centers',   'icon' => 'ti ti-building', 'route' => 'backend.centers.index',   'permission' => 'view_backend'],
                        ['title' => 'Regionals', 'icon' => 'ti ti-building', 'route' => 'backend.regionals.index', 'permission' => 'view_backend'],
                        ['title' => 'Countries', 'icon' => 'ti ti-building', 'route' => 'backend.countries.index', 'permission' => 'view_backend'],
                        ['title' => 'States',    'icon' => 'ti ti-building', 'route' => 'backend.states.index',    'permission' => 'view_backend'],
                    ],
                ],
                [
                    'title'      => 'Course Management',
                    'icon'       => 'ti ti-book',
                    'permission' => 'view_courses',
                    'submenu'    => [
                        ['title' => 'All Courses',     'icon' => 'ti ti-book', 'route' => 'backend.courses.index',  'permission' => 'view_courses'],
                        ['title' => 'Course Modules',  'icon' => 'ti ti-list-check', 'route' => 'backend.courses.modules.index', 'permission' => 'view_courses'],
                        ['title' => 'Create Course',   'icon' => 'ti ti-book', 'route' => 'backend.courses.create', 'permission' => 'create_courses'],
                    ],
                ],
                [
                    'title'      => 'Ebook Library',
                    'icon'       => 'ti ti-book',
                    'permission' => 'view_ebooks',
                    'submenu'    => [
                        ['title' => 'All Ebooks',  'icon' => 'ti ti-book', 'route' => 'backend.ebooks.index',  'permission' => 'view_ebooks'],
                        ['title' => 'Add Ebook',   'icon' => 'ti ti-book', 'route' => 'backend.ebooks.create', 'permission' => 'create_ebooks'],
                    ],
                ],
                [
                    'title'      => 'Video Library',
                    'icon'       => 'ti ti-player-play',
                    'permission' => 'view_videos',
                    'submenu'    => [
                        ['title' => 'All Videos', 'icon' => 'ti ti-player-play', 'route' => 'backend.videos.index',  'permission' => 'view_videos'],
                        ['title' => 'Add Video',  'icon' => 'ti ti-player-play', 'route' => 'backend.videos.create', 'permission' => 'create_videos'],
                    ],
                ],
                [
                    'title'      => 'Quiz Management',
                    'icon'       => 'ti ti-help',
                    'permission' => 'view_quizzes',
                    'submenu'    => [
                        ['title' => 'All Quizzes', 'icon' => 'ti ti-help', 'route' => 'backend.quizzes.index',  'permission' => 'view_quizzes'],
                        ['title' => 'Create Quiz', 'icon' => 'ti ti-help', 'route' => 'backend.quizzes.create', 'permission' => 'create_quizzes'],
                    ],
                ],
                [
                    'title'      => 'Assignment Management',
                    'icon'       => 'ti ti-clipboard',
                    'permission' => 'view_assignments',
                    'submenu'    => [
                        ['title' => 'All Assignments',   'icon' => 'ti ti-clipboard', 'route' => 'backend.assignments.index',  'permission' => 'view_assignments'],
                        ['title' => 'Create Assignment', 'icon' => 'ti ti-clipboard', 'route' => 'backend.assignments.create', 'permission' => 'create_assignments'],
                    ],
                ],
                [
                    'title'      => 'Certificate Management',
                    'icon'       => 'ti ti-certificate',
                    'permission' => 'view_certificates',
                    'submenu'    => [
                        ['title' => 'All Certificates',   'icon' => 'ti ti-certificate', 'route' => 'backend.certificates.index',    'permission' => 'view_certificates'],
                        ['title' => 'Certificate Templates', 'icon' => 'ti ti-certificate', 'route' => 'backend.certificates.templates', 'permission' => 'edit_certificates'],
                    ],
                ],
                [
                    'title'      => 'Reports & Analytics',
                    'icon'       => 'ti ti-chart-bar',
                    'permission' => 'view_reports',
                    'submenu'    => [
                        ['title' => 'Reports',   'icon' => 'ti ti-chart-bar',  'route' => 'backend.reports.index',   'permission' => 'view_reports'],
                        ['title' => 'Analytics', 'icon' => 'ti ti-chart-bar', 'route' => 'backend.analytics.index', 'permission' => 'view_reports'],
                    ],
                ],
                [
                    'title'      => 'Notifications',
                    'icon'       => 'ti ti-bell',
                    'route'      => 'backend.notifications.index',
                    'permission' => 'view_backend',
                ],
                [
                    'title'      => 'User Management',
                    'icon'       => 'ti ti-users',
                    'permission' => 'view_users',
                    'submenu'    => [
                        ['title' => 'Users',     'icon' => 'ti ti-users', 'route' => 'backend.users.index',  'permission' => 'view_users'],
                        ['title' => 'Add User',  'icon' => 'ti ti-users', 'route' => 'backend.users.create', 'permission' => 'add_users'],
                    ],
                ],
                [
                    'title'      => 'Roles & Permissions',
                    'icon'       => 'ti ti-shield-check',
                    'permission' => 'view_roles',
                    'submenu'    => [
                        ['title' => 'Roles',    'icon' => 'ti ti-shield-check', 'route' => 'backend.roles.index',  'permission' => 'view_roles'],
                        ['title' => 'Add Role', 'icon' => 'ti ti-shield-check', 'route' => 'backend.roles.create', 'permission' => 'add_roles'],
                    ],
                ],
                [
                    'title'      => 'Mail Management',
                    'icon'       => 'ti ti-mail',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'Email Templates', 'icon' => 'ti ti-mail',      'route' => 'backend.email_templates.index',  'permission' => 'view_email_templates'],
                        ['title' => 'Add Template',    'icon' => 'ti ti-mail-plus', 'route' => 'backend.email_templates.create', 'permission' => 'add_email_templates'],
                        ['title' => 'Mail Settings',   'icon' => 'ti ti-settings',  'route' => 'backend.mail-settings.index',    'permission' => 'edit_settings'],
                    ],
                ],
                [
                    'title'      => 'Settings',
                    'icon'       => 'ti ti-settings',
                    'permission' => 'edit_settings',
                    'submenu'    => [
                        ['title' => 'General Settings', 'icon' => 'ti ti-settings',    'route' => 'backend.settings.index',       'permission' => 'edit_settings'],
                        ['title' => 'Login Methods',    'icon' => 'ti ti-shield-lock', 'route' => 'backend.login-methods.index',  'permission' => 'edit_settings'],
                    ],
                ],
                [
                    'title'      => 'Backup & Logs',
                    'icon'       => 'ti ti-database',
                    'permission' => 'view_backups',
                    'submenu'    => [
                        ['title' => 'Backups',    'icon' => 'ti ti-database',  'route' => 'backend.backups.index', 'permission' => 'view_backups'],
                        ['title' => 'Log Viewer', 'icon' => 'ti ti-file-text', 'route' => 'log-viewer.index',      'permission' => 'view_logs'],
                        ['title' => 'Redis',      'icon' => 'ti ti-database', 'route' => 'backend.redis.index', 'permission' => 'view_backend'],
                    ],
                ],
                [
                    'title'      => 'Logged In Devices',
                    'icon'       => 'ti ti-devices',
                    'route'      => 'backend.devices.index',
                    'permission' => 'view_backend',
                ],
            ],

            // ───────────────────────── STUDENT ─────────────────────────
            'student' => [
                ['title' => 'Dashboard',     'icon' => 'ti ti-smart-home',  'route' => 'student.dashboard'],
                ['title' => 'My Courses',    'icon' => 'ti ti-book',       'route' => 'student.portal.courses.index'],
                ['title' => 'My Learning',   'icon' => 'ti ti-chart-line',    'route' => 'student.learning.index'],
                ['title' => 'Video Lessons', 'icon' => 'ti ti-player-play', 'route' => 'student.videos.index'],
                ['title' => 'Ebooks',        'icon' => 'ti ti-book',      'route' => 'student.ebooks.index'],
                ['title' => 'Assignments',   'icon' => 'ti ti-clipboard', 'route' => 'student.assignments.index'],
                ['title' => 'Quizzes',       'icon' => 'ti ti-help', 'route' => 'student.quizzes.index'],
                ['title' => 'Certificates',  'icon' => 'ti ti-certificate', 'route' => 'student.certificates.index'],
                ['title' => 'Logged In Devices', 'icon' => 'ti ti-devices', 'route' => 'student.devices.index'],
                ['title' => 'Profile',       'icon' => 'ti ti-user', 'route' => 'student.profile.edit'],
            ],

            // ───────────────────────── TRAINER ─────────────────────────
            'trainer' => [
                ['title' => 'Dashboard', 'icon' => 'ti ti-smart-home', 'route' => 'trainer.dashboard'],
                [
                    'title'   => 'Course Management',
                    'icon'    => 'ti ti-book',
                    'submenu' => [
                        ['title' => 'My Courses',   'icon' => 'ti ti-book', 'route' => 'trainer.courses.index'],
                        ['title' => 'Create Course','icon' => 'ti ti-book', 'route' => 'trainer.courses.create'],
                    ],
                ],
                ['title' => 'Lesson Management',    'icon' => 'ti ti-list',   'route' => 'trainer.lessons.index'],
                ['title' => 'Video Library',        'icon' => 'ti ti-player-play',    'route' => 'trainer.videos.index'],
                ['title' => 'Ebook Library',        'icon' => 'ti ti-book',         'route' => 'trainer.ebooks.index'],
                ['title' => 'Assignment Management','icon' => 'ti ti-clipboard', 'route' => 'trainer.assignments.index'],
                ['title' => 'Quiz Management',      'icon' => 'ti ti-help',    'route' => 'trainer.quizzes.index'],
                ['title' => 'Student Progress',     'icon' => 'ti ti-chart-line',     'route' => 'trainer.progress.index'],
                ['title' => 'Reports',              'icon' => 'ti ti-chart-bar',      'route' => 'trainer.reports.index'],
                ['title' => 'Logged In Devices',    'icon' => 'ti ti-devices', 'route' => 'trainer.devices.index'],
                ['title' => 'Profile',              'icon' => 'ti ti-user',    'route' => 'trainer.profile.edit'],
            ],

            // ───────────────────────── CENTER ─────────────────────────
            'center' => [
                ['title' => 'Dashboard', 'icon' => 'ti ti-smart-home', 'route' => 'center.dashboard'],
                [
                    'title'   => 'Student Enrollment',
                    'icon'    => 'ti ti-user-plus',
                    'submenu' => [
                        ['title' => 'Enroll Student', 'icon' => 'ti ti-user-plus', 'route' => 'center.enrollments.create'],
                        ['title' => 'Enrollments',    'icon' => 'ti ti-user-plus', 'route' => 'center.enrollments.index'],
                    ],
                ],
                ['title' => 'Student Management', 'icon' => 'ti ti-users',                'route' => 'center.students.index'],
                ['title' => 'Trainer Management', 'icon' => 'ti ti-presentation',  'route' => 'center.trainers.index'],
                ['title' => 'Course Access',      'icon' => 'ti ti-key',                 'route' => 'center.courses.index'],
                ['title' => 'Reports',            'icon' => 'ti ti-chart-bar',           'route' => 'center.reports.index'],
                ['title' => 'Notifications',      'icon' => 'ti ti-bell',                'route' => 'center.notifications.index'],
                ['title' => 'Logged In Devices',  'icon' => 'ti ti-devices',      'route' => 'center.devices.index'],
                ['title' => 'Profile',            'icon' => 'ti ti-user',         'route' => 'center.profile.edit'],
            ],
        ];
    }
}
