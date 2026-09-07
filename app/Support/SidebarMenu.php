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
 *   • web / center / trainer guards → Spatie permission check on that guard
 *     (User, Center and Trainer all use HasRoles). See
 *     docs/ROLES_AND_PERMISSIONS.md for the per-panel permission catalogue.
 *   • student guard → no permission layer, so items are shown to anyone
 *     authenticated on that guard.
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
    /** Guards whose users carry Spatie roles, and so get permission-filtered menus. */
    private const PERMISSIONED_GUARDS = ['web', 'center', 'trainer'];

    /** Fallback icon class used when a menu item declares none. */
    public const DEFAULT_ICON = 'ti ti-point';

    /** Heading a top-level item falls under when it declares no 'section'. */
    public const DEFAULT_SECTION = 'Main Menu';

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
     * The active guard for the current request. Returns one of:
     * web | student | trainer | center, or null when no panel guard is
     * authenticated.
     *
     * The URL decides first. Several panel guards can be signed into one
     * browser session — a trainer who opens a student's account from their
     * roster holds both `trainer` and `student` — and a fixed precedence list
     * would then render the same menu in every tab (student sorts ahead of
     * trainer, so the trainer's own pages would show the student portal).
     * Falling back to that list still covers URLs outside any panel.
     */
    public static function activeGuard(): ?string
    {
        $requested = app(PanelRedirector::class)->guardForRequestPath(request());

        if ($requested !== null && Auth::guard($requested)->check()) {
            return $requested;
        }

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
     * The route-name patterns that mark a menu item active.
     *
     * A coarse "{resource}.*" wildcard is wrong when siblings share a resource
     * (e.g. courses.index and courses.create both collapse to courses.*), which
     * lights up two items at once. Instead match precisely:
     *   • an explicit 'active' key (string|array) always wins;
     *   • otherwise the item's own route, exactly;
     *   • plus, for an ".index" listing, the resource's .show/.edit pages so that
     *     viewing or editing a record keeps the "All X" item highlighted — but
     *     NOT a sibling .create, which is its own menu item.
     *
     * @return array<int, string>
     */
    public static function activePatterns(array $item): array
    {
        if (! empty($item['active'])) {
            return (array) $item['active'];
        }

        $route = $item['route'] ?? null;

        if ($route === null) {
            return [];
        }

        $patterns = [$route];

        if (Str::endsWith($route, '.index')) {
            $base = Str::beforeLast($route, '.index');
            $patterns[] = $base . '.show';
            $patterns[] = $base . '.edit';
        }

        return $patterns;
    }

    /**
     * Every route-name pattern under an item, its own included, walking the
     * submenu to any depth.
     *
     * A parent is drawn open when *any* descendant is the current page, so the
     * view needs the whole subtree's patterns — collecting only the immediate
     * children would leave a third-level page's grandparent closed.
     *
     * @return array<int, string>
     */
    public static function activeTree(array $item): array
    {
        $patterns = self::activePatterns($item);

        foreach ($item['submenu'] ?? [] as $child) {
            $patterns = array_merge($patterns, self::activeTree($child));
        }

        return array_values(array_unique($patterns));
    }

    /**
     * Decide whether a single menu item is visible to the given guard.
     *
     * Order of checks:
     *   1. The item's route must be registered (Route::has) when one is given.
     *   2. For a guard that carries roles (web / center / trainer), the Spatie
     *      permission (if any) must pass on that guard.
     *   3. The student guard has no permission layer → visible once route exists.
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

        // web / center / trainer all carry Spatie roles now, each on their own
        // guard, so the same permission name resolves independently per panel.
        if (in_array($guard, self::PERMISSIONED_GUARDS, true)) {
            $user = Auth::guard($guard)->user();

            return $user !== null && $user->can($permission);
        }

        // student: no permission layer — guard scope is enough.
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
     * The same filtered tree as {@see self::for()}, split into the titled
     * groups the sidebar renders as `menu-title` headings.
     *
     * A top-level item names its group with a 'section' key; anything without
     * one falls under self::DEFAULT_SECTION. Groups come out in the order their
     * first surviving item appears and items keep their relative order inside a
     * group, so menuItems() stays the only place ordering is decided. A group
     * whose every item was filtered away never appears — no empty headings.
     *
     * @return array<int, array{title: string, items: array<int, array<string, mixed>>}>
     */
    public static function sections(?string $guard = null): array
    {
        $grouped = [];

        foreach (self::for($guard) as $item) {
            $grouped[$item['section'] ?? self::DEFAULT_SECTION][] = $item;
        }

        return array_map(
            static fn (string $title, array $items) => ['title' => $title, 'items' => $items],
            array_keys($grouped),
            $grouped
        );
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
     * Only routes that are actually registered are listed here; the
     * Route::has() gate in self::isVisible() still hides anything that is
     * temporarily unavailable for the current guard/permission.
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
                    'section'    => 'Main Menu',
                    'icon'       => 'ti ti-smart-home',
                    'route'      => 'backend.home',
                    'permission' => 'view_backend',
                ],
                [
                    'title'      => 'Student Management',
                    'section'    => 'Learning',
                    'icon'       => 'ti ti-users',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'All Students',   'icon' => 'ti ti-user',      'route' => 'backend.students.index',  'permission' => 'view_backend'],
                        ['title' => 'Add Student',    'icon' => 'ti ti-user-plus', 'route' => 'backend.students.create', 'permission' => 'view_backend'],
                        ['title' => 'Attendance',     'icon' => 'ti ti-fingerprint', 'route' => 'backend.attendances.index', 'permission' => 'view_attendances'],
                    ],
                ],
                [
                    'title'      => 'Trainer Management',
                    'section'    => 'Learning',
                    'icon'       => 'ti ti-presentation',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'All Trainers', 'icon' => 'ti ti-presentation', 'route' => 'backend.trainers.index',  'permission' => 'view_backend'],
                        ['title' => 'Add Trainer',  'icon' => 'ti ti-presentation', 'route' => 'backend.trainers.create', 'permission' => 'view_backend'],
                    ],
                ],
                [
                    'title'      => 'Center Management',
                    'section'    => 'Learning',
                    'icon'       => 'ti ti-building-community',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'Centers',   'icon' => 'ti ti-building', 'route' => 'backend.centers.index',   'permission' => 'view_backend'],
                        ['title' => 'Countries', 'icon' => 'ti ti-building', 'route' => 'backend.countries.index', 'permission' => 'view_backend'],
                        ['title' => 'States',    'icon' => 'ti ti-building', 'route' => 'backend.states.index',    'permission' => 'view_backend'],
                    ],
                ],
                [
                    'title'      => 'Course Management',
                    'section'    => 'Learning',
                    'icon'       => 'ti ti-book',
                    'permission' => 'view_courses',
                    'submenu'    => [
                        ['title' => 'All Courses',      'icon' => 'ti ti-book',        'route' => 'backend.courses.index',         'permission' => 'view_courses'],
                        ['title' => 'Course Modules',   'icon' => 'ti ti-list-check',  'route' => 'backend.courses.modules.index', 'permission' => 'view_courses'],
                        ['title' => 'Monitor Students', 'icon' => 'ti ti-route',       'route' => 'backend.journey.index',         'permission' => 'view_courses'],
                        ['title' => 'Module Unlocks',   'icon' => 'ti ti-lock-open',   'route' => 'backend.module-unlocks.index',  'permission' => 'view_courses'],
                        ['title' => 'Assessment Retakes', 'icon' => 'ti ti-refresh',   'route' => 'backend.quiz-retakes.index',    'permission' => 'view_courses'],
                        ['title' => 'Create Course',    'icon' => 'ti ti-book',        'route' => 'backend.courses.create',        'permission' => 'create_courses'],
                    ],
                ],

                // ── Reports ──────────────────────────────────────────────
                // Every read-only analysis screen, gathered under one heading
                // rather than buried in the submenu of the thing they report on.
                // Course/content reports need view_courses; the student report is
                // about people and needs view_students.
                [
                    'title'      => 'Course Completion',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-report-analytics',
                    'route'      => 'backend.reports.course-completion',
                    'permission' => 'view_courses',
                ],
                [
                    'title'      => 'Module Completion',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-checklist',
                    'route'      => 'backend.reports.module-completion',
                    'permission' => 'view_courses',
                ],
                [
                    'title'      => 'Student Tracking',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-user-search',
                    'route'      => 'backend.reports.student-tracking',
                    'permission' => 'view_students',
                ],
                [
                    'title'      => 'Assessment Results',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-checkup-list',
                    'route'      => 'backend.quiz-results.index',
                    'permission' => 'view_courses',
                ],
                [
                    'title'      => 'Content Coverage',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-checkbox',
                    'route'      => 'backend.reports.content-coverage',
                    'permission' => 'view_courses',
                ],
                [
                    'title'      => 'Content Uploads',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-cloud-upload',
                    'route'      => 'backend.reports.content-uploads',
                    'permission' => 'view_courses',
                ],
                [
                    'title'      => 'PDF Conversions',
                    'section'    => 'Reports',
                    'icon'       => 'ti ti-file-type-pdf',
                    'route'      => 'backend.reports.pdf-conversions',
                    'permission' => 'view_courses',
                ],
                [
                    'title'      => 'User Management',
                    'section'    => 'Administration',
                    'icon'       => 'ti ti-users',
                    'permission' => 'view_users',
                    'submenu'    => [
                        ['title' => 'Users',     'icon' => 'ti ti-users', 'route' => 'backend.users.index',  'permission' => 'view_users'],
                        ['title' => 'Add User',  'icon' => 'ti ti-users', 'route' => 'backend.users.create', 'permission' => 'add_users'],
                    ],
                ],
                [
                    'title'      => 'Roles & Permissions',
                    'section'    => 'Administration',
                    'icon'       => 'ti ti-shield-check',
                    'permission' => 'view_roles',
                    'submenu'    => [
                        ['title' => 'Roles',    'icon' => 'ti ti-shield-check', 'route' => 'backend.roles.index',  'permission' => 'view_roles'],
                        ['title' => 'Add Role', 'icon' => 'ti ti-shield-check', 'route' => 'backend.roles.create', 'permission' => 'add_roles'],
                    ],
                ],
                [
                    'title'      => 'Mail Management',
                    'section'    => 'Communication',
                    'icon'       => 'ti ti-mail',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'Email Templates', 'icon' => 'ti ti-mail',      'route' => 'backend.email_templates.index',  'permission' => 'view_email_templates'],
                        ['title' => 'Add Template',    'icon' => 'ti ti-mail-plus', 'route' => 'backend.email_templates.create', 'permission' => 'add_email_templates'],
                        ['title' => 'Mail Settings',   'icon' => 'ti ti-settings',  'route' => 'backend.mail-settings.index',    'permission' => 'edit_settings'],
                    ],
                ],
                [
                    'title'      => 'SMS API Manager',
                    'section'    => 'Communication',
                    'icon'       => 'ti ti-message-2',
                    'route'      => 'backend.sms-settings.index',
                    'permission' => 'edit_settings',
                ],
                [
                    'title'      => 'Settings',
                    'section'    => 'System',
                    'icon'       => 'ti ti-settings',
                    'permission' => 'edit_settings',
                    'submenu'    => [
                        ['title' => 'General Settings', 'icon' => 'ti ti-settings',    'route' => 'backend.settings.index',       'permission' => 'edit_settings'],
                        ['title' => 'Login Methods',    'icon' => 'ti ti-shield-lock', 'route' => 'backend.login-methods.index',  'permission' => 'edit_settings'],
                        // Debug-mode toggle. Super-admin only, matching the
                        // manageEnvSettings gate + route middleware.
                        ['title' => 'Environment',      'icon' => 'ti ti-bug',         'route' => 'backend.settings.env.index',
                            'can' => fn () => (bool) Auth::guard('web')->user()?->hasRole('super admin')],
                        ['title' => 'Languages',        'icon' => 'ti ti-language',    'route' => 'backend.languages.index',      'permission' => 'view_languages'],
                        ['title' => 'Translation',      'icon' => 'ti ti-language',    'route' => 'backend.translation-settings.index', 'permission' => 'edit_settings'],
                    ],
                ],
                [
                    'title'      => 'Backup & Logs',
                    'section'    => 'System',
                    'icon'       => 'ti ti-database',
                    'permission' => 'view_backend',
                    'submenu'    => [
                        ['title' => 'Backups',       'icon' => 'ti ti-database',  'route' => 'backend.backups.index', 'permission' => 'view_backups'],
                        ['title' => 'Log Viewer',    'icon' => 'ti ti-file-text', 'route' => 'backend.log-viewer',    'permission' => 'view_logs'],
                        ['title' => 'Redis',         'icon' => 'ti ti-database', 'route' => 'backend.redis.index', 'permission' => 'view_backend'],
                        // Laravel Horizon queue dashboard, embedded in the admin layout.
                        // Super-admin only, matching the viewHorizon gate + route middleware.
                        ['title' => 'Queue Manager', 'icon' => 'ti ti-stack-2', 'route' => 'backend.queue-manager',
                            'can' => fn () => (bool) Auth::guard('web')->user()?->hasRole('super admin')],
                    ],
                ],
                [
                    'title'      => 'Logged In Devices',
                    'section'    => 'Administration',
                    'icon'       => 'ti ti-devices',
                    'route'      => 'backend.devices.index',
                    'permission' => 'view_backend',
                ],
            ],

            // ───────────────────────── STUDENT ─────────────────────────
            // Moved to Modules\Student\Support\SidebarMenu (the student dashboard
            // owns its own navigation). Kept empty here so any legacy
            // SidebarMenu::for('student') call degrades gracefully.
            'student' => [],

            // ───────────────────────── TRAINER ─────────────────────────
            // Each 'permission' matches the can: on that route — a hidden item is a
            // convenience, the route middleware is the actual control.
            'trainer' => [
                ['section' => 'Main Menu',   'title' => 'Dashboard',                  'icon' => 'ti ti-smart-home',        'route' => 'trainer.dashboard',            'permission' => 'view_dashboard'],
                ['section' => 'Teaching',    'title' => 'My Centers',                 'icon' => 'ti ti-building-community','route' => 'trainer.centers.index',        'permission' => 'view_centers'],
                ['section' => 'Teaching',    'title' => 'Students',                   'icon' => 'ti ti-users',             'route' => 'trainer.students.index',       'permission' => 'view_students'],
                ['section' => 'Teaching',    'title' => 'Student Journey',            'icon' => 'ti ti-route',             'route' => 'trainer.journey.index',        'permission' => 'view_journey'],
                ['section' => 'Teaching',    'title' => 'Theory Classes',             'icon' => 'ti ti-calendar-event',    'route' => 'trainer.classes.index',        'permission' => 'view_classes'],
                ['section' => 'Teaching',    'title' => 'Student Attendance',         'icon' => 'ti ti-fingerprint',       'route' => 'trainer.attendance.index',     'permission' => 'view_student_attendance'],
                ['section' => 'Assessments', 'title' => 'Evaluation & Certification', 'icon' => 'ti ti-certificate',       'route' => 'trainer.certificates.index',   'permission' => 'view_certificates'],
                ['section' => 'Assessments', 'title' => 'Module Unlocks',             'icon' => 'ti ti-lock-open',         'route' => 'trainer.module-unlocks.index', 'permission' => 'view_module_unlocks'],
                ['section' => 'Assessments', 'title' => 'Assessment Retakes',         'icon' => 'ti ti-refresh',           'route' => 'trainer.retakes.index',        'permission' => 'view_retakes'],
                ['section' => 'Account',     'title' => 'Logged In Devices',          'icon' => 'ti ti-devices',           'route' => 'trainer.devices.index',        'permission' => 'view_devices'],
            ],

            // ───────────────────────── CENTER ─────────────────────────
            'center' => [
                ['section' => 'Main Menu', 'title' => 'Dashboard',         'icon' => 'ti ti-smart-home', 'route' => 'center.dashboard',      'permission' => 'view_dashboard'],
                ['section' => 'Learning',  'title' => 'Students',          'icon' => 'ti ti-users',      'route' => 'center.students.index', 'permission' => 'view_students'],
                ['section' => 'Account',   'title' => 'Logged In Devices', 'icon' => 'ti ti-devices',    'route' => 'center.devices.index',  'permission' => 'view_devices'],
            ],
        ];
    }
}
